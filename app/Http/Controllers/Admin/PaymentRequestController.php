<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\PaymentRequest;
use App\Models\Tenancy;
use App\Services\StripePayments;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * A link someone can use to pay by card through Stripe's secure checkout.
 * The money is recorded when Stripe confirms the payment (by webhook).
 */
class PaymentRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        if (! StripePayments::enabled()) {
            $this->toast('Card payments are not set up yet. Add the Stripe keys first (see the notes in Settings).', 'error');

            return back();
        }

        $this->pounds($request, ['amount']);
        $data = $request->validate([
            'tenancy_id' => ['nullable', 'required_without:booking_id', 'exists:tenancies,id'],
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'description' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'integer', 'min:100', 'max:2500000'],
            'payer_name' => ['nullable', 'string', 'max:120'],
            'payer_email' => ['nullable', 'email', 'max:190'],
        ], [
            'amount.min' => 'Card payments must be at least £1.',
            'amount.max' => 'For more than £25,000, please ask for a bank transfer.',
        ]);

        // Fill in who pays from the tenancy or booking, if not typed.
        if (! empty($data['tenancy_id'])) {
            $tenant = Tenancy::query()->with('tenant')->find($data['tenancy_id'])?->tenant;
            $data['payer_name'] ??= $tenant?->fullName();
            $data['payer_email'] ??= $tenant?->email;
        } elseif (! empty($data['booking_id'])) {
            $booking = Booking::query()->find($data['booking_id']);
            $data['payer_name'] ??= $booking?->guest_name;
            $data['payer_email'] ??= $booking?->guest_email;
        }

        $paymentRequest = PaymentRequest::query()->create($data + ['uuid' => (string) Str::uuid(), 'status' => 'open']);
        Activity::log('payment_request', 'Payment link for '.Money::format($paymentRequest->amount).' made: '.$paymentRequest->description, $paymentRequest->tenancy ?? $paymentRequest->booking);
        $this->toast('Payment link made. Copy it and send it'.($paymentRequest->payer_name ? ' to '.strtok($paymentRequest->payer_name, ' ') : '').'.');

        Inertia::flash('paymentLink', route('pay.show', $paymentRequest));

        return back();
    }

    public function destroy(PaymentRequest $paymentRequest): RedirectResponse
    {
        if ($paymentRequest->status === 'paid') {
            $this->toast('This has already been paid. Refunds are made in Stripe.', 'error');

            return back();
        }

        $paymentRequest->update(['status' => 'cancelled']);
        $this->toast('Payment link cancelled. It no longer works.');

        return back();
    }
}
