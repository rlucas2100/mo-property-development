<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Charge;
use App\Models\Tenancy;
use App\Support\Catalog;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Something a tenant owes besides the automatic rent: a share of bills, or
 * damage beyond normal wear and tear. (Fees for viewings, references or
 * contracts are banned by the Tenant Fees Act.)
 */
class ChargeController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $this->pounds($request, ['amount']);
        $data = $request->validate([
            'tenancy_id' => ['required', 'exists:tenancies,id'],
            'kind' => ['required', Rule::in(array_keys(Catalog::CHARGE_KINDS))],
            'description' => ['required', 'string', 'max:160'],
            'due_on' => ['required', 'date'],
            'amount' => ['required', 'integer', 'min:1', 'max:10000000'],
        ]);

        $charge = Charge::query()->create($data);
        $tenancy = Tenancy::query()->with('tenant')->find($charge->tenancy_id);
        Activity::log('charge_added', Money::format($charge->amount).' charge added for '.$tenancy->tenant->fullName().': '.$charge->description, $tenancy);
        $this->toast('Charge added.');

        return back();
    }

    public function destroy(Charge $charge): RedirectResponse
    {
        if ($charge->kind === 'rent' && $charge->due_on->isPast()) {
            $this->toast('Rent that has already fallen due can\'t be deleted. To write it off, record a payment with the note "written off".', 'error');

            return back();
        }

        $charge->delete();
        $this->toast('Charge removed.');

        return back();
    }
}
