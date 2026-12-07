<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Photo;
use App\Models\Property;
use App\Models\Room;
use App\Services\ImagePipeline;
use App\Support\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Rooms in a home let room by room. Edited on the home's page. */
class RoomController extends Controller
{
    public function store(Request $request, Property $property): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($property, $data['slug'] ?? null ?: $data['name']);

        $room = $property->rooms()->create($data);
        $this->toast($room->name.' added.');

        return back();
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $data = $this->validated($request, $room);
        if (array_key_exists('slug', $data)) {
            $data['slug'] = $data['slug'] ? $this->uniqueSlug($room->property, $data['slug'], $room->id) : $room->slug;
        }

        $room->update($data);
        $this->toast($room->name.' saved.');

        return back();
    }

    public function destroy(Room $room, ImagePipeline $images): RedirectResponse
    {
        if ($room->tenancies()->whereIn('status', ['upcoming', 'active', 'ending'])->exists()) {
            $this->toast('Someone lives in '.$room->name.'. End their tenancy first.', 'error');

            return back();
        }

        $room->photos->each(fn (Photo $p) => $images->delete($p));
        $name = $room->name;
        $room->delete();
        $this->toast($name.' removed.');

        return back();
    }

    private function validated(Request $request, ?Room $room = null): array
    {
        $this->pounds($request, ['rent_pcm']);
        $required = $room ? 'sometimes' : 'required';

        $data = $request->validate([
            'name' => [$required, 'string', 'max:120'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:80', 'alpha_dash:ascii'],
            'room_type' => ['sometimes', Rule::in(array_keys(Catalog::ROOM_TYPES))],
            'size_sqm' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
            'floor' => ['sometimes', 'nullable', 'string', 'max:40'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'features' => ['sometimes', 'nullable', 'array', 'max:20'],
            'features.*' => ['string', 'max:80'],
            'rent_pcm' => [$required, 'integer', 'min:0', 'max:1000000'],
            'bills_included' => ['sometimes', 'boolean'],
            'availability' => ['sometimes', Rule::in(['available', 'let', 'reserved', 'unavailable'])],
            'available_from' => ['sometimes', 'nullable', 'date'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:99'],
        ], [
            'rent_pcm.required' => 'Please enter the monthly rent for this room.',
        ]);

        if (array_key_exists('features', $data)) {
            $data['features'] = collect($data['features'] ?? [])->map(fn ($v) => trim($v))->filter()->values()->all();
        }

        return $data;
    }

    private function uniqueSlug(Property $property, string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'room';
        $slug = $base;
        $n = 2;

        while ($property->rooms()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
