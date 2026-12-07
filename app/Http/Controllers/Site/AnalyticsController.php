<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Analytics\Collector;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * Where visitors' browsers report page views, time spent and clicks, if they
 * agreed to statistics (the CollectAnalytics gate checks first). Always
 * answers "OK, nothing to send back", even when something goes wrong.
 */
class AnalyticsController extends Controller
{
    public function __invoke(Request $request, Collector $collector): Response
    {
        $response = response()->noContent();

        try {
            $body = json_decode((string) $request->getContent(), true);
            if (! is_array($body) || strlen((string) $request->getContent()) > 4096) {
                return $response;
            }

            $cookies = $collector->record(
                $request,
                is_string($body['type'] ?? null) ? $body['type'] : 'page_view',
                is_string($body['url'] ?? null) ? $body['url'] : '',
                [
                    'referrer' => is_string($body['referrer'] ?? null) ? $body['referrer'] : null,
                    'seconds' => is_numeric($body['seconds'] ?? null) ? (int) $body['seconds'] : null,
                ],
            );

            foreach ($cookies ?? [] as $cookie) {
                $response->headers->setCookie($cookie);
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $response;
    }
}
