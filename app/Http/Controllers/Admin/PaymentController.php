<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Tenancy;
use App\Services\RentLedger;
use App\Support\Catalog;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Recording money that has come in: rent, or a payout for a short stay. */
class PaymentController extends Controller
{
    public function store(Request $request, RentLedger $ledger): RedirectResponse
    {
        $this->pounds($request, ['amount']);
        $data = $request->validate([
            'tenancy_id' => ['nullable', 'required_without:booking_id', 'exists:tenancies,id'],
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'amount' => ['required', 'integer', 'min:1', 'max:10000000'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', Rule::in(array_keys(Catalog::PAYMENT_METHODS))],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'tenancy_id.required_without' => 'Please choose who paid.',
            'paid_on.before_or_equal' => 'The payment date can\'t be in the future.',
        ]);

        $payment = Payment::query()->create($data + ['recorded_by' => $request->user()->id]);

        if ($payment->tenancy_id) {
            $tenancy = Tenancy::query()->with('tenant')->find($payment->tenancy_id);
            $balance = $ledger->position($tenancy)['balance'];
            Activity::log('payment_recorded', Money::format($payment->amount).' received from '.$tenancy->tenant->fullName(), $tenancy);
            $this->toast(Money::format($payment->amount).' recorded for '.$tenancy->tenant->first_name.'. '.match (true) {
                $balance > 0 => Money::format($balance).' is still owed.',
                $balance < 0 => 'They are '.Money::format(-$balance).' in credit.',
                default => 'Their rent is up to date.',
            });
        } else {
            $booking = Booking::query()->find($payment->booking_id);
            Activity::log('payment_recorded', Money::format($payment->amount).' received for a stay', $booking);
            $this->toast(Money::format($payment->amount).' recorded.');
        }

        return back();
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        if ($payment->method === 'stripe') {
            $this->toast('Card payments made online can only be refunded in Stripe, not deleted here.', 'error');

            return back();
        }

        Activity::log('payment_deleted', Money::format($payment->amount).' payment from '.$payment->paid_on->format('j M Y').' deleted', $payment->tenancy ?? $payment->booking);
        $payment->delete();
        $this->toast('Payment deleted.');

        return back();
    }
}
