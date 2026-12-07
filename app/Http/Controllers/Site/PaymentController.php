<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\PaymentRequest;
use App\Services\StripePayments;
use App\Support\Money;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Stripe\Exception\ApiErrorException;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** The page a payment link opens: what it's for, then on to Stripe's secure page. */
class PaymentController extends Controller
{
    public function show(PaymentRequest $paymentRequest): Response
    {
        abort_unless(StripePayments::enabled(), 404);

        return Inertia::render('site/Pay', $this->props($paymentRequest))->withViewData('noindex', true);
    }

    public function checkout(PaymentRequest $paymentRequest, StripePayments $stripe): HttpResponse
    {
        abort_unless(StripePayments::enabled() && $paymentRequest->status === 'open', 404);

        try {
            return Inertia::location($stripe->checkoutUrl($paymentRequest));
        } catch (ApiErrorException $e) {
            report($e);
            $this->toast('The card payment page could not be opened just now. Please try again in a few minutes.', 'error');

            return back();
        }
    }

    public function done(Request $request, PaymentRequest $paymentRequest): Response
    {
        abort_unless(StripePayments::enabled(), 404);

        // Shown only: the payment itself is recorded when Stripe's webhook arrives.
        return Inertia::render('site/Pay', $this->props($paymentRequest) + ['returned' => true])->withViewData('noindex', true);
    }

    private function props(PaymentRequest $pr): array
    {
        $pr->loadMissing('tenancy.property', 'tenancy.room', 'booking.property');

        return [
            'payment' => [
                'uuid' => $pr->uuid,
                'description' => $pr->description,
                'amount' => Money::format($pr->amount),
                'status' => $pr->status,
                'payer' => $pr->payer_name ? strtok($pr->payer_name, ' ') : null,
                'place' => $pr->tenancy?->placeName() ?? $pr->booking?->property?->name,
                'paidAt' => $pr->paid_at?->format('j F Y'),
            ],
            'returned' => false,
        ];
    }
}
