<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Enquiry;
use App\Models\Issue;
use App\Models\Message;
use App\Models\Property;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** One box that finds anything: people, homes, repairs, messages, contacts, enquiries. */
class SearchController extends Controller
{
    public function __invoke(Request $request): Response|JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $results = mb_strlen($q) >= 2 ? $this->search($q, $request) : [];

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['q' => $q, 'results' => $results]);
        }

        return Inertia::render('admin/Search', ['q' => $q, 'results' => $results]);
    }

    private function search(string $q, Request $request): array
    {
        $like = '%'.addcslashes($q, '%_\\').'%';
        $user = $request->user();
        $groups = [];

        if ($user->can('manage tenants')) {
            $groups['People'] = Tenant::query()->with('currentTenancy.property', 'currentTenancy.room')
                ->where(function ($w) use ($q, $like) {
                    $w->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)
                        ->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like);
                    // "Priya Sharma": first and last name together.
                    $words = preg_split('/\s+/', $q);
                    if (count($words) >= 2) {
                        $w->orWhere(fn ($both) => $both->where('first_name', 'like', addcslashes($words[0], '%_\\').'%')->where('last_name', 'like', addcslashes(end($words), '%_\\').'%'));
                    }
                })
                ->limit(6)->get()
                ->map(fn (Tenant $t) => ['title' => $t->fullName(), 'detail' => $t->currentTenancy?->placeName() ?? 'No current home', 'url' => route('admin.tenants.show', $t), 'kind' => 'person'])->all();
        }

        if ($user->can('manage properties')) {
            $groups['Homes'] = Property::query()->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('postcode', 'like', $like)->orWhere('address_line_1', 'like', $like))
                ->limit(4)->get()
                ->map(fn (Property $p) => ['title' => $p->name, 'detail' => $p->location_label ?? $p->town, 'url' => route('admin.properties.edit', $p), 'kind' => 'home'])->all();
        }

        if ($user->can('manage repairs')) {
            $groups['Repairs and complaints'] = Issue::query()->with('property:id,name')
                ->where(fn ($w) => $w->where('reference', 'like', $like)->orWhere('title', 'like', $like)->orWhere('reporter_name', 'like', $like))
                ->latest('reported_at')->limit(6)->get()
                ->map(fn (Issue $i) => ['title' => $i->reference.' '.$i->title, 'detail' => $i->property?->name, 'url' => route('admin.issues.show', $i), 'kind' => $i->kind])->all();

            $groups['Contacts'] = Contact::query()->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('company', 'like', $like)->orWhere('trade', 'like', $like))
                ->limit(4)->get()
                ->map(fn (Contact $c) => ['title' => $c->displayName(), 'detail' => $c->phone, 'url' => route('admin.contacts.index', ['q' => $c->name]), 'kind' => 'contact'])->all();
        }

        if ($user->can('manage messages')) {
            $groups['Messages'] = Message::query()->where(fn ($w) => $w->where('from_name', 'like', $like)->orWhere('body', 'like', $like))
                ->latest('received_at')->limit(6)->get()
                ->map(fn (Message $m) => ['title' => ($m->from_name ?: 'Message').': '.str($m->summary['points'][0] ?? $m->body)->limit(70), 'detail' => $m->received_at->format('j M'), 'url' => route('admin.messages.show', $m), 'kind' => 'message'])->all();

            $groups['Enquiries'] = Enquiry::query()->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like))
                ->latest()->limit(4)->get()
                ->map(fn (Enquiry $e) => ['title' => $e->name, 'detail' => $e->created_at->format('j M'), 'url' => route('admin.enquiries.show', $e), 'kind' => 'enquiry'])->all();
        }

        return collect($groups)->filter()->map(fn ($items, $label) => ['label' => $label, 'items' => array_values($items)])->values()->all();
    }
}
