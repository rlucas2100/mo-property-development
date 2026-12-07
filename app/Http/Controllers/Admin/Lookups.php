<?php

namespace App\Http\Controllers\Admin;

use App\Models\Contact;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\User;

/** Small lists for the drop-downs on admin forms. */
final class Lookups
{
    /** Homes with their rooms: [{id, name, letType, rooms: [{id, name}]}] */
    public static function homes(): array
    {
        return Property::query()->where('status', '!=', 'archived')->with('rooms:id,property_id,name')->orderBy('sort_order')->orderBy('name')
            ->get(['id', 'name', 'let_type', 'slug'])
            ->map(fn (Property $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'letType' => $p->let_type,
                'rooms' => $p->rooms->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values(),
            ])->values()->all();
    }

    /** Current and upcoming tenancies: [{id, label, propertyId, roomId, tenantId}] */
    public static function tenancies(bool $includeEnded = false): array
    {
        return Tenancy::query()->with(['tenant', 'property', 'room'])
            ->when(! $includeEnded, fn ($q) => $q->whereIn('status', ['upcoming', 'active', 'ending']))
            ->get()
            ->sortBy(fn (Tenancy $t) => $t->property?->name.' '.$t->room?->name)
            ->map(fn (Tenancy $t) => [
                'id' => $t->id,
                'label' => $t->tenant?->fullName().' ('.$t->placeName().')',
                'tenantName' => $t->tenant?->fullName(),
                'tenantId' => $t->tenant_id,
                'propertyId' => $t->property_id,
                'roomId' => $t->room_id,
                'status' => $t->status,
            ])->values()->all();
    }

    public static function contacts(): array
    {
        return Contact::query()->orderByDesc('is_favourite')->orderBy('name')->get()
            ->map(fn (Contact $c) => ['id' => $c->id, 'name' => $c->displayName(), 'trade' => $c->trade, 'phone' => $c->phone])
            ->values()->all();
    }

    public static function users(): array
    {
        return User::query()->orderBy('name')->get(['id', 'name'])->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name])->all();
    }
}
