<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Viewing;
use App\Support\Catalog;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Enquiries from the website: rooms, viewings, short stays and questions. */
class EnquiryController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in([...array_keys(Catalog::ENQUIRY_STATUSES), 'open', 'all'])],
            'type' => ['nullable', Rule::in(array_keys(Catalog::ENQUIRY_TYPES))],
        ]);
        $status = $filters['status'] ?? 'open';

        $enquiries = Enquiry::query()->with(['property:id,name', 'room:id,name'])
            ->when($status === 'open', fn ($q) => $q->whereIn('status', ['new', 'replied', 'viewing', 'offered']))
            ->when(! in_array($status, ['open', 'all'], true), fn ($q) => $q->where('status', $status))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->latest()->paginate(25)->withQueryString()
            ->through(fn (Enquiry $e) => $this->row($e));

        return Inertia::render('admin/Enquiries/Index', [
            'enquiries' => $enquiries,
            'filters' => ['status' => $status, 'type' => $filters['type'] ?? null],
            'options' => [
                'statuses' => collect(Catalog::ENQUIRY_STATUSES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
                'types' => collect(Catalog::ENQUIRY_TYPES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            ],
        ]);
    }

    public function show(Enquiry $enquiry): Response
    {
        $enquiry->load(['property', 'room', 'viewings']);

        $first = strtok($enquiry->name, ' ');
        $place = $enquiry->room ? $enquiry->room->name.' at '.$enquiry->property?->name : $enquiry->property?->name;
        $brand = setting('contact_name');

        return Inertia::render('admin/Enquiries/Show', [
            'enquiry' => $this->row($enquiry) + [
                'message' => $enquiry->message,
                'notes' => $enquiry->notes,
                'moveInOn' => $enquiry->move_in_on?->toDateString(),
                'preferredTimes' => $enquiry->preferred_times ?? [],
                'checkIn' => $enquiry->check_in?->toDateString(),
                'checkOut' => $enquiry->check_out?->toDateString(),
                'guests' => $enquiry->guests,
                'propertyId' => $enquiry->property_id,
                'roomId' => $enquiry->room_id,
                'rent' => $enquiry->room ? Money::format($enquiry->room->rent_pcm) : ($enquiry->property?->rent_pcm ? Money::format($enquiry->property->rent_pcm) : null),
            ],
            'viewings' => $enquiry->viewings->map(fn (Viewing $v) => ['id' => $v->id, 'startsAt' => $v->starts_at->toIso8601String(), 'status' => $v->status])->values(),
            'replies' => array_values(array_filter([
                $enquiry->type !== 'short_stay' ? ['label' => 'Offer a viewing', 'text' => "Hi {$first},\n\nThanks for asking about {$place}. It's still available. Would you like to come and see it? I can do weekday evenings or Saturday. Let me know a time that suits you.\n\n{$brand}"] : null,
                $enquiry->type === 'short_stay' ? ['label' => 'Dates are free', 'text' => "Hi {$first},\n\nThanks for your message. Those dates are free at the moment. I'll send you the price and the booking details shortly.\n\n{$brand}"] : null,
                ['label' => 'No longer available', 'text' => "Hi {$first},\n\nThank you for your interest. I'm sorry, but it has now been taken. May I let you know when something similar comes up?\n\n{$brand}"],
                ['label' => 'Ask for more details', 'text' => "Hi {$first},\n\nThanks for getting in touch. Could you tell me a bit more about yourself: when you'd like to move in, and what you do for work or study?\n\n{$brand}"],
            ])),
            'homes' => Lookups::homes(),
            'options' => [
                'statuses' => collect(Catalog::ENQUIRY_STATUSES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            ],
        ]);
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(array_keys(Catalog::ENQUIRY_STATUSES))],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);

        $enquiry->update($data);
        $this->toast('Saved.');

        return back();
    }

    public function destroy(Enquiry $enquiry): RedirectResponse
    {
        $enquiry->delete();
        $this->toast('Enquiry deleted.');

        return to_route('admin.enquiries.index');
    }

    private function row(Enquiry $e): array
    {
        return [
            'id' => $e->id,
            'type' => $e->type,
            'typeLabel' => Catalog::label(Catalog::ENQUIRY_TYPES, $e->type),
            'name' => $e->name,
            'email' => $e->email,
            'phone' => $e->phone,
            'status' => $e->status,
            'statusLabel' => Catalog::label(Catalog::ENQUIRY_STATUSES, $e->status),
            'property' => $e->property?->name,
            'room' => $e->room?->name,
            'short' => $e->type === 'short_stay' && $e->check_in
                ? $e->check_in->format('j M').' to '.$e->check_out?->format('j M Y').($e->guests ? ', '.$e->guests.' guests' : '')
                : str((string) $e->message)->limit(100)->toString(),
            'createdAt' => $e->created_at->toIso8601String(),
            'url' => route('admin.enquiries.show', $e),
        ];
    }
}
