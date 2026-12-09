<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Site\CalendarFeedController;
use App\Models\Activity;
use App\Models\Area;
use App\Models\Booking;
use App\Models\Document;
use App\Models\Photo;
use App\Models\Property;
use App\Models\Room;
use App\Services\ComplianceBoard;
use App\Services\IcalImporter;
use App\Services\ShortLetLimit;
use App\Support\Catalog;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The homes: what the website shows, plus the private details only the admin sees. */
class PropertyController extends Controller
{
    public function index(ComplianceBoard $compliance): Response
    {
        $homes = Property::query()
            ->with(['area:id,name', 'rooms.currentTenancy.tenant', 'photos', 'compliance'])
            ->withCount(['issues as open_issues_count' => fn ($q) => $q->open()])
            ->whereNot('status', 'archived')
            ->orderBy('sort_order')->orderBy('name')
            ->get();

        $board = collect($compliance->build($homes))->keyBy('property.id');
        $nextStays = Booking::query()->let()->where('check_in', '>=', today())
            ->orderBy('check_in')->get()->groupBy('property_id')->map->first();

        return Inertia::render('admin/Properties/Index', [
            'homes' => $homes->map(function (Property $p) use ($board, $nextStays) {
                $rooms = $p->rooms;
                $next = $nextStays->get($p->id);

                return [
                    'id' => $p->id,
                    'slug' => $p->slug,
                    'name' => $p->name,
                    'area' => $p->area?->name,
                    'letType' => $p->let_type,
                    'letTypeLabel' => $p->letTypeLabel(),
                    'status' => $p->status,
                    'availability' => $p->availability,
                    'bedrooms' => $p->bedrooms,
                    'rooms' => $rooms->count(),
                    'roomsLet' => $rooms->filter(fn (Room $r) => $r->currentTenancy !== null)->count(),
                    'roomsFree' => $rooms->where('availability', 'available')->count(),
                    'rent' => match (true) {
                        $p->isShortStay() => $p->nightly_from ? Money::format($p->nightly_from).' a night' : null,
                        $p->letsRooms() => Money::format($rooms->sum('rent_pcm'), false).' a month if full',
                        $p->isFlexible() => collect([$p->rent_pcm ? Money::format($p->rent_pcm, false).' a month' : null, $p->nightly_from ? Money::format($p->nightly_from).' a night' : null])->filter()->implode(' or ') ?: null,
                        default => Money::format($p->rent_pcm, false).' a month',
                    },
                    'openIssues' => $p->open_issues_count,
                    'certificates' => $board->get($p->id)['counts'] ?? [],
                    'nextStay' => $next ? ['guest' => $next->guest_name, 'checkIn' => $next->check_in->toDateString()] : null,
                    'image' => $p->photos->first()?->toImage('(min-width: 768px) 33vw, 100vw', 480),
                    'art' => $p->placeholder_art,
                    'publicUrl' => $p->status === 'published' ? route('properties.show', $p) : null,
                    'url' => route('admin.properties.edit', $p),
                ];
            }),
            'archived' => Property::query()->where('status', 'archived')->orderBy('name')->get(['id', 'name', 'slug'])
                ->map(fn (Property $p) => ['id' => $p->id, 'name' => $p->name, 'url' => route('admin.properties.edit', $p)]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/Properties/Edit', [
            'home' => null,
            'areas' => $this->areas(),
            'options' => Catalog::forAdmin(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? null ?: $data['name']);

        $property = Property::query()->create($data);
        Activity::log('property_created', $property->name.' added', $property);
        $this->toast($property->name.' added. Add rooms and photos next.');

        return to_route('admin.properties.edit', $property);
    }

    public function edit(Property $property, ComplianceBoard $compliance, ShortLetLimit $shortLets): Response
    {
        $property->load(['area', 'rooms.currentTenancy.tenant', 'rooms.photos', 'photos', 'compliance', 'documents']);

        return Inertia::render('admin/Properties/Edit', [
            'home' => $property->only([
                'id', 'slug', 'area_id', 'name', 'headline', 'summary', 'description', 'property_type', 'building', 'let_type', 'flexible',
                'bedrooms', 'bathrooms', 'receptions', 'floor_area_sqm', 'floor_level', 'has_lift', 'outdoor_space', 'furnished',
                'bills_included', 'bills_note', 'council', 'council_tax_band', 'epc_rating', 'has_gas', 'min_nights', 'max_guests',
                'availability', 'address_line_1', 'address_line_2', 'town', 'postcode', 'lat', 'lng', 'location_label',
                'public_lat', 'public_lng', 'virtual_tour_url', 'video_url', 'features', 'house_rules', 'ical_url', 'listing_url',
                'placeholder_art', 'status', 'is_featured', 'sort_order', 'private_notes',
            ]) + [
                'rent_pcm' => Money::toInput($property->rent_pcm),
                'nightly_from' => Money::toInput($property->nightly_from),
                'available_from' => $property->available_from?->toDateString(),
                'ical_synced_at' => $property->ical_synced_at?->toIso8601String(),
                'publicUrl' => route('properties.show', $property),
                'availabilityFeedUrl' => CalendarFeedController::availabilityUrl($property),
                'shortLets' => $property->takesShortStays() ? $shortLets->status($property) : null,
                // Rooms kept from when it was let room by room: out of sight while it's let as a whole.
                'hiddenRooms' => $property->letsRooms() ? 0 : $property->rooms->count(),
                'isSample' => $property->is_sample,
            ],
            'rooms' => $property->rooms->map(fn (Room $r) => [
                'id' => $r->id,
                'slug' => $r->slug,
                'name' => $r->name,
                'room_type' => $r->room_type,
                'size_sqm' => $r->size_sqm,
                'floor' => $r->floor,
                'description' => $r->description,
                'features' => $r->features ?? [],
                'rent_pcm' => Money::toInput($r->rent_pcm),
                'bills_included' => $r->bills_included,
                'availability' => $r->availability,
                'available_from' => $r->available_from?->toDateString(),
                'sort_order' => $r->sort_order,
                'tenant' => $r->currentTenancy?->tenant ? [
                    'name' => $r->currentTenancy->tenant->fullName(),
                    'url' => route('admin.tenancies.show', $r->currentTenancy),
                ] : null,
                'photos' => $r->photos->map(fn (Photo $p) => $this->photo($p))->values(),
                'publicUrl' => route('rooms.show', [$property, $r]),
            ])->values(),
            'photos' => $property->photos->map(fn (Photo $p) => $this->photo($p))->values(),
            'compliance' => $compliance->build($property->newCollection([$property]))[0]['items'] ?? [],
            'documents' => $property->documents->map(fn (Document $d) => $d->toListItem())->values(),
            'areas' => $this->areas(),
            'options' => Catalog::forAdmin(),
        ]);
    }

    public function update(Request $request, Property $property): RedirectResponse
    {
        $data = $this->validated($request, $property);
        if (array_key_exists('slug', $data)) {
            $data['slug'] = $data['slug'] ? $this->uniqueSlug($data['slug'], $property->id) : $property->slug;
        }

        $property->update($data);
        $this->toast('Saved.');

        // The address of the edit page changes with the slug, so go to the new one.
        return to_route('admin.properties.edit', $property->fresh());
    }

    /** Archive: hidden from the website and the admin lists, but its history is kept. */
    public function destroy(Property $property): RedirectResponse
    {
        if ($property->tenancies()->whereIn('status', ['upcoming', 'active', 'ending'])->exists()) {
            $this->toast('People still live in '.$property->name.'. End their tenancies first.', 'error');

            return back();
        }

        $property->update(['status' => 'archived', 'is_featured' => false]);
        Activity::log('property_archived', $property->name.' archived', $property);
        $this->toast($property->name.' archived. It no longer shows on the website.');

        return to_route('admin.properties.index');
    }

    /** Fetch the latest bookings from the Airbnb (or other) calendar link now. */
    public function syncCalendar(Property $property, IcalImporter $importer): RedirectResponse
    {
        $result = $importer->sync($property);

        if ($result['error']) {
            $this->toast($result['error'], 'error');
        } else {
            $changes = $result['added'] + $result['updated'] + $result['cancelled'];
            $this->toast($changes === 0
                ? 'The calendar is up to date.'
                : collect(['added' => 'new', 'updated' => 'changed', 'cancelled' => 'cancelled'])
                    ->filter(fn ($label, $key) => $result[$key] > 0)
                    ->map(fn ($label, $key) => $result[$key].' '.$label)
                    ->implode(', ').'.');
        }

        return back();
    }

    private function validated(Request $request, ?Property $property = null): array
    {
        $this->pounds($request, ['rent_pcm', 'nightly_from']);
        $required = $property ? 'sometimes' : 'required';
        $list = fn (array $items) => Rule::in(array_keys($items));

        $data = $request->validate([
            'name' => [$required, 'string', 'max:160'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:120', 'alpha_dash:ascii'],
            'area_id' => ['sometimes', 'nullable', 'exists:areas,id'],
            'headline' => ['sometimes', 'nullable', 'string', 'max:220'],
            'summary' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'description' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'property_type' => [$required, $list(Catalog::PROPERTY_TYPES)],
            'building' => ['sometimes', 'nullable', 'string', 'max:80'],
            // "flexible" is a whole home that also takes short stays.
            'let_type' => [$required, $list(Catalog::LET_CHOICES)],
            'bedrooms' => ['sometimes', 'integer', 'min:0', 'max:20'],
            'bathrooms' => ['sometimes', 'integer', 'min:0', 'max:10'],
            'receptions' => ['sometimes', 'integer', 'min:0', 'max:10'],
            'floor_area_sqm' => ['sometimes', 'nullable', 'integer', 'min:5', 'max:2000'],
            'floor_level' => ['sometimes', 'nullable', 'string', 'max:40'],
            'has_lift' => ['sometimes', 'boolean'],
            'outdoor_space' => ['sometimes', 'nullable', 'string', 'max:80'],
            'furnished' => ['sometimes', $list(Catalog::FURNISHED)],
            'bills_included' => ['sometimes', 'boolean'],
            'bills_note' => ['sometimes', 'nullable', 'string', 'max:200'],
            'council' => ['sometimes', 'nullable', 'string', 'max:80'],
            'council_tax_band' => ['sometimes', 'nullable', 'in:A,B,C,D,E,F,G,H'],
            'epc_rating' => ['sometimes', 'nullable', 'in:A,B,C,D,E,F,G'],
            'has_gas' => ['sometimes', 'boolean'],
            'rent_pcm' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:10000000'],
            'nightly_from' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1000000'],
            'min_nights' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:365'],
            'max_guests' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:30'],
            'available_from' => ['sometimes', 'nullable', 'date'],
            'availability' => ['sometimes', $list(Catalog::AVAILABILITY)],
            'address_line_1' => ['sometimes', 'nullable', 'string', 'max:160'],
            'address_line_2' => ['sometimes', 'nullable', 'string', 'max:160'],
            'town' => ['sometimes', 'nullable', 'string', 'max:80'],
            'postcode' => ['sometimes', 'nullable', 'string', 'max:12'],
            'lat' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'lng' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'location_label' => ['sometimes', 'nullable', 'string', 'max:160'],
            'public_lat' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'public_lng' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'virtual_tour_url' => ['sometimes', 'nullable', 'url:https', 'max:300'],
            'video_url' => ['sometimes', 'nullable', 'url:https', 'max:300'],
            'features' => ['sometimes', 'nullable', 'array', 'max:30'],
            'features.*' => ['string', 'max:80'],
            'house_rules' => ['sometimes', 'nullable', 'array', 'max:20'],
            'house_rules.*' => ['string', 'max:160'],
            'ical_url' => ['sometimes', 'nullable', 'url:https', 'max:600'],
            'listing_url' => ['sometimes', 'nullable', 'url:https', 'max:300'],
            'placeholder_art' => ['sometimes', $list(Catalog::PLACEHOLDER_ART)],
            'status' => ['sometimes', 'in:draft,published,archived'],
            'is_featured' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'private_notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ], [
            'virtual_tour_url.url' => 'Paste the full link to the tour, starting with https://',
            'video_url.url' => 'Paste the full link to the video, starting with https://',
            'ical_url.url' => 'Paste the full calendar link from Airbnb, starting with https://',
        ]);

        if (array_key_exists('let_type', $data)) {
            $data['flexible'] = $data['let_type'] === 'flexible';
            $data['let_type'] = $data['flexible'] ? 'whole' : $data['let_type'];
        }

        foreach (['features', 'house_rules'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = collect($data[$field] ?? [])->map(fn ($v) => trim($v))->filter()->values()->all();
            }
        }
        if (isset($data['postcode'])) {
            $data['postcode'] = strtoupper(trim($data['postcode']));
        }

        return $data;
    }

    private function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'home';
        $slug = $base;
        $n = 2;

        while (Property::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    private function areas(): array
    {
        return Area::query()->orderBy('region')->orderBy('name')->get(['id', 'name', 'region'])
            ->map(fn (Area $a) => ['id' => $a->id, 'name' => $a->name, 'region' => $a->region])->all();
    }

    private function photo(Photo $p): array
    {
        return $p->toImage('(min-width: 768px) 25vw, 50vw', 480) + ['id' => $p->id, 'alt' => $p->alt, 'caption' => $p->caption];
    }
}
