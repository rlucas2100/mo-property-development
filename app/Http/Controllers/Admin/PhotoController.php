<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Photo;
use App\Models\Property;
use App\Models\Room;
use App\Services\ImagePipeline;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/** Photos of homes and rooms: upload, put in order, describe, remove. */
class PhotoController extends Controller
{
    public function store(Request $request, ImagePipeline $images): RedirectResponse
    {
        $data = $request->validate([
            'owner_type' => ['required', 'in:property,room'],
            'owner_id' => ['required', 'integer'],
            'photos' => ['required', 'array', 'max:20'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
        ], [
            'photos.*.image' => 'Please choose photos (JPEG, PNG or WebP).',
            'photos.*.max' => 'Each photo must be under 20 MB.',
        ]);

        $owner = $this->owner($data['owner_type'], (int) $data['owner_id']);
        $name = $owner instanceof Room ? $owner->name.' at '.$owner->property->name : $owner->name;

        $added = 0;
        $failed = [];
        foreach ($request->file('photos', []) as $file) {
            try {
                $images->store($file, $owner, ['alt' => $name]);
                $added++;
            } catch (Throwable $e) {
                report($e);
                $failed[] = $file->getClientOriginalName();
            }
        }

        if ($failed !== []) {
            $this->toast(($added ? $added.' added, but ' : '').count($failed).' could not be used: '.implode(', ', array_slice($failed, 0, 3)).'. Please try a JPEG or PNG.', 'error');
        } else {
            $this->toast($added === 1 ? 'Photo added. Describe what it shows, for people using screen readers.' : $added.' photos added. Describe what each one shows, for people using screen readers.');
        }

        return back();
    }

    /** New order from drag and drop: the ids, first to last. */
    public function reorder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['integer'],
        ]);

        $photos = Photo::query()->whereIn('id', $data['ids'])->get()->keyBy('id');
        $owners = $photos->map(fn (Photo $p) => $p->photoable_type.'#'.$p->photoable_id)->unique();
        abort_if($owners->count() > 1, 422, 'Those photos belong to different places.');

        foreach (array_values($data['ids']) as $position => $id) {
            $photos->get($id)?->update(['sort_order' => $position + 1]);
        }

        $this->toast('Order saved. The first photo is the main one.');

        return back();
    }

    public function update(Request $request, Photo $photo): RedirectResponse
    {
        $photo->update($request->validate([
            'alt' => ['sometimes', 'nullable', 'string', 'max:250'],
            'caption' => ['sometimes', 'nullable', 'string', 'max:250'],
        ]));
        $this->toast('Saved.');

        return back();
    }

    public function destroy(Photo $photo, ImagePipeline $images): RedirectResponse
    {
        $images->delete($photo);
        $this->toast('Photo removed.');

        return back();
    }

    private function owner(string $type, int $id): Model
    {
        return $type === 'room'
            ? Room::query()->with('property')->findOrFail($id)
            : Property::query()->findOrFail($id);
    }
}
