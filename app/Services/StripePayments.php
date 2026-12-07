<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Support\Money;
use App\Support\Notify;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

/**
 * Optional card payments through Stripe's own hosted checkout page. Mohit makes
 * a payment link in the admin (rent, a deposit, a short stay) and sends it; the
 * payer is taken to Stripe, so card details never touch this site. The payment
 * is recorded from Stripe's signed webhook, never from the "thank you" page,
 * because a payer may close the browser before it loads.
 *
 * Needs STRIPE_SECRET (a restricted key with "Checkout Sessions: write") and
 * STRIPE_WEBHOOK_SECRET in .env. The API version is the one this SDK release
 * is built for (2026-11-18.endive).
 */
class StripePayments
{
    /** Tags these checkouts in the Stripe Dashboard. */
    public const INTEGRATION_ID = 'tyrian_payment_link_wqzmkdtr';

    public function __construct(private ?StripeClient $client = null) {}

    public static function enabled(): bool
    {
        return filled(config('services.stripe.secret')) && filled(config('services.stripe.webhook_secret'));
    }

    /** The Stripe page to send the payer to: the open one if there is one, or a new one. */
    public function checkoutUrl(PaymentRequest $request): string
    {
        if ($request->stripe_session_id) {
            try {
                $open = $this->client()->checkout->sessions->retrieve($request->stripe_session_id);
                if ($open->status === 'open' && $open->url) {
                    return $open->url;
                }
            } catch (ApiErrorException $e) {
                Log::info('Stripe: making a new checkout page', ['request' => $request->uuid, 'error' => $e->getMessage()]);
            }
        }

        $params = [
            'mode' => 'payment',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'gbp',
                    'unit_amount' => $request->amount,
                    'product_data' => ['name' => mb_substr($request->description, 0, 200)],
                ],
            ]],
            'client_reference_id' => $request->uuid,
            'metadata' => ['payment_request' => $request->uuid],
            'payment_intent_data' => [
                'description' => mb_substr(setting('brand_name').': '.$request->description, 0, 255),
                'metadata' => ['payment_request' => $request->uuid],
            ],
            'success_url' => route('pay.done', $request).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('pay.show', $request),
            'integration_identifier' => self::INTEGRATION_ID,
        ];
        if ($request->payer_email) {
            $params['customer_email'] = $request->payer_email;
        }

        $session = $this->client()->checkout->sessions->create($params, [
            // A double click makes one checkout page, not two.
            'idempotency_key' => 'pay-'.$request->uuid.'-'.now()->format('YmdHi'),
        ]);

        $request->forceFill(['stripe_session_id' => $session->id])->save();

        return (string) $session->url;
    }

    /**
     * Record a payment from checkout.session.completed or .async_payment_succeeded.
     * Does nothing while the session is still unpaid (a bank payment that clears
     * later), and nothing the second time Stripe sends the same event.
     */
    public function fulfil(Session $session): ?Payment
    {
        if ($session->payment_status === 'unpaid') {
            return null;
        }

        $uuid = $session->metadata['payment_request'] ?? $session->client_reference_id;
        if (! $uuid) {
            return null;
        }

        return DB::transaction(function () use ($uuid, $session) {
            $request = PaymentRequest::query()->where('uuid', $uuid)->lockForUpdate()->first();
            if (! $request) {
                Log::warning('Stripe: payment for an unknown payment link', ['uuid' => $uuid, 'session' => $session->id]);

                return null;
            }
            if ($request->status === 'paid') {
                return $request->payment;
            }

            $amount = (int) $session->amount_total;
            if ($amount !== (int) $request->amount) {
                Log::warning('Stripe: amount paid differs from the link', ['uuid' => $uuid, 'paid' => $amount, 'asked' => $request->amount]);
            }

            $payment = Payment::query()->create([
                'tenancy_id' => $request->tenancy_id,
                'booking_id' => $request->booking_id,
                'amount' => $amount,
                'paid_on' => now()->toDateString(),
                'method' => 'stripe',
                'reference' => is_string($session->payment_intent) ? $session->payment_intent : $session->id,
                'note' => mb_substr('Paid online: '.$request->description, 0, 255),
            ]);

            $request->forceFill(['status' => 'paid', 'paid_at' => now(), 'payment_id' => $payment->id, 'stripe_session_id' => $session->id])->save();

            Activity::log('payment_online', Money::format($amount).' paid online: '.$request->description, $payment);
            Notify::admins(
                Money::format($amount).' paid online',
                array_filter([$request->description.'.', $request->payer_name ? 'Paid by '.$request->payer_name.'.' : null, 'It has been added to the money records.']),
                $request->tenancy_id ? route('admin.tenancies.show', $request->tenancy_id) : route('admin.money.index'),
                'See it',
                kind: 'payment',
                text: Money::format($amount).' paid online: '.$request->description.'.',
            );

            return $payment;
        });
    }

    /** A bank payment that didn't go through (checkout.session.async_payment_failed). */
    public function failed(Session $session): void
    {
        $request = PaymentRequest::query()->where('uuid', $session->metadata['payment_request'] ?? $session->client_reference_id)->first();
        if (! $request) {
            return;
        }

        Activity::log('payment_failed', 'Online payment failed: '.$request->description, $request->tenancy ?? null);
        Notify::admins('An online payment did not go through', [$request->description.'.', 'The payment link still works if they want to try again.'], route('admin.money.index'), 'Open money',
            kind: 'payment_failed', text: 'Online payment did not go through: '.$request->description.'.');
    }

    private function client(): StripeClient
    {
        return $this->client ??= new StripeClient(['api_key' => (string) config('services.stripe.secret')]);
    }
}
