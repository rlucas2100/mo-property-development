<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\StripePayments;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

/**
 * Stripe tells us here when a payment is made. Every call is checked against
 * the webhook signing secret before anything is done with it. In the Stripe
 * Dashboard, send these events to /{prefix}/stripe/webhook:
 * checkout.session.completed, checkout.session.async_payment_succeeded,
 * checkout.session.async_payment_failed.
 */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, StripePayments $stripe): Response
    {
        $secret = (string) config('services.stripe.webhook_secret');
        abort_if($secret === '', 404);

        try {
            $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $secret);
        } catch (UnexpectedValueException|SignatureVerificationException) {
            return response('Invalid request', 400);
        }

        match ($event->type) {
            'checkout.session.completed', 'checkout.session.async_payment_succeeded' => $stripe->fulfil($event->data->object),
            'checkout.session.async_payment_failed' => $stripe->failed($event->data->object),
            default => null,
        };

        return response('OK', 200);
    }
}
