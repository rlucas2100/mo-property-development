<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Document;
use App\Models\Expense;
use App\Support\Catalog;
use App\Support\Money;
use App\Support\TaxYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/** Costs: bills, repairs, certificates, insurance and so on, with receipts. */
class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'year' => ['nullable', 'string', 'max:7'],
            'property' => ['nullable', 'integer'],
            'category' => ['nullable', Rule::in(array_keys(Catalog::EXPENSE_CATEGORIES))],
            'unpaid' => ['nullable', 'boolean'],
        ]);
        $year = TaxYear::fromLabel($filters['year'] ?? null) ?? TaxYear::containing();
        $unpaid = (bool) ($filters['unpaid'] ?? false);

        $query = Expense::query()->with(['property:id,name', 'contact:id,name,company', 'documents', 'issue:id,reference'])
            ->when($unpaid, fn ($q) => $q->whereNull('paid_on'),
                fn ($q) => $q->where(fn ($w) => $w->whereBetween('paid_on', [$year->start()->toDateString(), $year->end()->toDateString()])
                    ->orWhere(fn ($u) => $u->whereNull('paid_on')->whereBetween('due_on', [$year->start()->toDateString(), $year->end()->toDateString()]))))
            ->when($filters['property'] ?? null, fn ($q, $id) => $q->where('property_id', $id))
            ->when($filters['category'] ?? null, fn ($q, $c) => $q->where('category', $c));

        $total = (int) (clone $query)->sum('amount');

        return Inertia::render('admin/Expenses/Index', [
            'expenses' => $query->orderByRaw('paid_on is null desc')->latest('paid_on')->latest('id')
                ->paginate(40)->withQueryString()
                ->through(fn (Expense $e) => $this->row($e)),
            'total' => Money::format($total),
            'filters' => ['year' => $year->label(), 'property' => $filters['property'] ?? null, 'category' => $filters['category'] ?? null, 'unpaid' => $unpaid],
            'years' => collect(range(0, 3))->map(fn ($n) => (new TaxYear(TaxYear::containing()->startYear - $n))->label()),
            'homes' => Lookups::homes(),
            'contacts' => Lookups::contacts(),
            'categories' => collect(Catalog::EXPENSE_CATEGORIES)->map(fn ($c, $value) => ['value' => $value, 'label' => $c['label']])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $expense = Expense::query()->create(collect($data)->except('receipt')->all());
        $failed = $this->attachReceipt($request->file('receipt'), $expense, $request);

        Activity::log('expense_added', Money::format($expense->amount).' cost added: '.$expense->description, $expense->property);
        $this->toast($failed ? 'Cost saved, but the receipt could not be stored. Please try again.' : 'Cost saved.', $failed ? 'error' : 'success');

        return back();
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $data = $this->validated($request, partial: true);
        $expense->update(collect($data)->except('receipt')->all());
        $failed = $this->attachReceipt($request->file('receipt'), $expense, $request);

        $this->toast($failed ? 'Saved, but the receipt could not be stored. Please try again.' : 'Saved.', $failed ? 'error' : 'success');

        return back();
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();
        $this->toast('Cost deleted.');

        return back();
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $this->pounds($request, ['amount']);
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'property_id' => ['sometimes', 'nullable', 'exists:properties,id'],
            'issue_id' => ['sometimes', 'nullable', 'exists:issues,id'],
            'contact_id' => ['sometimes', 'nullable', 'exists:contacts,id'],
            'category' => [$required, Rule::in(array_keys(Catalog::EXPENSE_CATEGORIES))],
            'description' => [$required, 'string', 'max:200'],
            'supplier' => ['sometimes', 'nullable', 'string', 'max:120'],
            'amount' => [$required, 'integer', 'min:1', 'max:100000000'],
            'due_on' => ['sometimes', 'nullable', 'date'],
            'paid_on' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'receipt' => ['sometimes', 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,heic', 'max:20480'],
        ], [
            'paid_on.before_or_equal' => 'The date paid can\'t be in the future. Use "due on" for bills not paid yet.',
        ]);
    }

    /** @return bool true if a receipt was given but could not be stored */
    private function attachReceipt(?UploadedFile $file, Expense $expense, Request $request): bool
    {
        if (! $file) {
            return false;
        }

        try {
            $expense->documents()->create([
                'title' => 'Receipt: '.$expense->description,
                'category' => 'invoice',
                'path' => $file->store('documents/'.now()->format('Y/m'), 'local'),
                'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'mime' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize(),
                'uploaded_by' => $request->user()->id,
            ]);

            return false;
        } catch (Throwable $e) {
            report($e);

            return true;
        }
    }

    private function row(Expense $e): array
    {
        return [
            'id' => $e->id,
            'property_id' => $e->property_id,
            'issue_id' => $e->issue_id,
            'contact_id' => $e->contact_id,
            'category' => $e->category,
            'categoryLabel' => Catalog::label(Catalog::EXPENSE_CATEGORIES, $e->category),
            'description' => $e->description,
            'supplier' => $e->supplier ?? $e->contact?->displayName(),
            'amount' => Money::toInput($e->amount),
            'amountLabel' => Money::format($e->amount),
            'due_on' => $e->due_on?->toDateString(),
            'paid_on' => $e->paid_on?->toDateString(),
            'property' => $e->property?->name,
            'issue' => $e->issue ? ['reference' => $e->issue->reference, 'url' => route('admin.issues.show', $e->issue_id)] : null,
            'receipts' => $e->documents->map(fn (Document $d) => $d->toListItem())->values(),
        ];
    }
}
