<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Support\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Tradespeople, the council, freeholders, insurers: everyone worth having to hand. */
class ContactController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'kind' => ['nullable', Rule::in(array_keys(Catalog::CONTACT_KINDS))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $contacts = Contact::query()
            ->withCount(['issues as open_jobs_count' => fn ($q) => $q->open()])
            ->when($filters['kind'] ?? null, fn ($q, $kind) => $q->where('kind', $kind))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('company', 'like', $like)
                    ->orWhere('trade', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->orderByDesc('is_favourite')->orderBy('kind')->orderBy('name')
            ->get()
            ->map(fn (Contact $c) => [
                'id' => $c->id,
                'kind' => $c->kind,
                'kindLabel' => Catalog::label(Catalog::CONTACT_KINDS, $c->kind),
                'trade' => $c->trade,
                'tradeLabel' => $c->trade ? Catalog::label(Catalog::TRADES, $c->trade) : null,
                'name' => $c->name,
                'company' => $c->company,
                'displayName' => $c->displayName(),
                'phone' => $c->phone,
                'email' => $c->email,
                'website' => $c->website,
                'reference' => $c->reference,
                'notes' => $c->notes,
                'is_favourite' => $c->is_favourite,
                'openJobs' => $c->open_jobs_count,
            ]);

        return Inertia::render('admin/Contacts/Index', [
            'contacts' => $contacts,
            'filters' => ['kind' => $filters['kind'] ?? null, 'q' => $filters['q'] ?? ''],
            'kinds' => collect(Catalog::CONTACT_KINDS)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'trades' => collect(Catalog::TRADES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $contact = Contact::query()->create($this->validated($request));
        $this->toast($contact->displayName().' added.');

        return back();
    }

    public function update(Request $request, Contact $contact): RedirectResponse
    {
        $contact->update($this->validated($request, partial: true));
        $this->toast('Saved.');

        return back();
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        $name = $contact->displayName();
        $contact->delete();
        $this->toast($name.' removed.');

        return back();
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'kind' => [$required, Rule::in(array_keys(Catalog::CONTACT_KINDS))],
            'trade' => ['sometimes', 'nullable', Rule::in(array_keys(Catalog::TRADES))],
            'name' => [$required, 'string', 'max:120'],
            'company' => ['sometimes', 'nullable', 'string', 'max:120'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'email' => ['sometimes', 'nullable', 'email', 'max:190'],
            'website' => ['sometimes', 'nullable', 'url', 'max:200'],
            'reference' => ['sometimes', 'nullable', 'string', 'max:80'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'is_favourite' => ['sometimes', 'boolean'],
        ]);
    }
}
