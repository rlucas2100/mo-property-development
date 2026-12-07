<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Enquiry;
use App\Models\Viewing;
use App\Support\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ViewingController extends Controller
{
    public function index(Request $request): Response
    {
        $past = $request->boolean('past');

        $viewings = Viewing::query()->with(['property:id,name', 'room:id,name', 'enquiry:id,name'])
            ->when($past, fn ($q) => $q->where('starts_at', '<', now()->startOfDay())->latest('starts_at'),
                fn ($q) => $q->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at'))
            ->paginate(30)->withQueryString()
            ->through(fn (Viewing $v) => [
                'id' => $v->id,
                'name' => $v->name,
                'phone' => $v->phone,
                'email' => $v->email,
                'startsAt' => $v->starts_at->toIso8601String(),
                'minutes' => $v->minutes,
                'status' => $v->status,
                'statusLabel' => Catalog::label(Catalog::VIEWING_STATUSES, $v->status),
                'property' => $v->property?->name,
                'propertyId' => $v->property_id,
                'room' => $v->room?->name,
                'roomId' => $v->room_id,
                'notes' => $v->notes,
                'enquiryUrl' => $v->enquiry ? route('admin.enquiries.show', $v->enquiry) : null,
            ]);

        return Inertia::render('admin/Viewings/Index', [
            'viewings' => $viewings,
            'past' => $past,
            'homes' => Lookups::homes(),
            'statuses' => collect(Catalog::VIEWING_STATUSES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $viewing = Viewing::query()->create($data);

        if ($viewing->enquiry_id) {
            Enquiry::query()->whereKey($viewing->enquiry_id)->whereIn('status', ['new', 'replied'])->update(['status' => 'viewing']);
        }

        Activity::log('viewing_booked', 'Viewing booked with '.$viewing->name.' on '.$viewing->starts_at->format('D j M, g:ia'), $viewing->property);
        $this->toast('Viewing booked for '.$viewing->starts_at->format('l j F \a\t g:ia').'.');

        return back();
    }

    public function update(Request $request, Viewing $viewing): RedirectResponse
    {
        $viewing->update($this->validated($request, partial: true));
        $this->toast('Viewing updated.');

        return back();
    }

    public function destroy(Viewing $viewing): RedirectResponse
    {
        $viewing->delete();
        $this->toast('Viewing removed.');

        return back();
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $sometimes = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'property_id' => [$sometimes, 'exists:properties,id'],
            'room_id' => ['nullable', Rule::exists('rooms', 'id')->where('property_id', $request->integer('property_id') ?: null)],
            'enquiry_id' => ['nullable', 'exists:enquiries,id'],
            'name' => [$sometimes, 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'starts_at' => [$sometimes, 'date'],
            'minutes' => ['nullable', 'integer', 'min:5', 'max:240'],
            'status' => ['sometimes', Rule::in(array_keys(Catalog::VIEWING_STATUSES))],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
