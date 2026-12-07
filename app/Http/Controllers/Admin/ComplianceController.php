<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ComplianceItem;
use App\Models\Document;
use App\Models\Property;
use App\Services\ComplianceBoard;
use App\Services\Reminders;
use App\Support\Catalog;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/** Certificates and safety checks for every home, with a traffic light each. */
class ComplianceController extends Controller
{
    public function index(ComplianceBoard $board): Response
    {
        $homes = Property::query()->whereNot('status', 'archived')->with('compliance.documents')
            ->orderBy('sort_order')->orderBy('name')->get();

        $built = collect($board->build($homes))->map(function (array $home) use ($homes) {
            $property = $homes->firstWhere('id', $home['property']['id']);
            $docs = $property->compliance->keyBy('type');

            $home['items'] = collect($home['items'])->map(fn (array $row) => $row + [
                'documents' => $docs->get($row['type'])?->documents->map(fn (Document $d) => $d->toListItem())->values() ?? [],
            ])->all();

            return $home;
        });

        return Inertia::render('admin/Compliance/Index', [
            'homes' => $built->values(),
            'totals' => $board->totals($homes)['counts'],
            'catalogue' => collect(Catalog::COMPLIANCE)->map(fn ($c, $type) => [
                'type' => $type,
                'label' => $c['label'],
                'short' => $c['short'],
                'months' => $c['months'],
                'who' => $c['who'] ?? null,
                'why' => $c['why'],
            ])->values(),
            'contacts' => Lookups::contacts(),
            'dueSoonDays' => Catalog::DUE_SOON_DAYS,
        ]);
    }

    /** Record a certificate or check: when it was done, when it runs out, and a copy. */
    public function update(Request $request, Property $property, string $type, Reminders $reminders): RedirectResponse
    {
        abort_unless(isset(Catalog::COMPLIANCE[$type]), 404);

        $data = $request->validate([
            'done_on' => ['nullable', 'date', 'before_or_equal:today'],
            'expires_on' => ['nullable', 'date', 'after_or_equal:done_on'],
            'reference' => ['nullable', 'string', 'max:120'],
            'contact_id' => ['nullable', 'exists:contacts,id'],
            'notes' => ['nullable', 'string', 'max:500'],
            'not_needed' => ['boolean'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20480'],
        ], [
            'done_on.before_or_equal' => 'The date it was done can\'t be in the future.',
            'expires_on.after_or_equal' => 'The expiry date must be after the date it was done.',
        ]);

        $meta = Catalog::COMPLIANCE[$type];
        if (empty($data['expires_on']) && ! empty($data['done_on']) && $meta['months']) {
            $data['expires_on'] = CarbonImmutable::parse($data['done_on'])->addMonths($meta['months'])->toDateString();
        }

        $item = ComplianceItem::query()->updateOrCreate(
            ['property_id' => $property->id, 'type' => $type],
            collect($data)->except('file')->all() + ['not_needed' => $request->boolean('not_needed')],
        );

        $fileFailed = false;
        if ($file = $request->file('file')) {
            try {
                $path = $file->store('documents/'.now()->format('Y/m'), 'local');
                $item->documents()->create([
                    'title' => $meta['label'].', '.$property->name.($item->done_on ? ' ('.$item->done_on->format('j M Y').')' : ''),
                    'category' => 'certificate',
                    'path' => $path,
                    'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                    'mime' => $file->getMimeType() ?? 'application/octet-stream',
                    'size' => $file->getSize(),
                    'uploaded_by' => $request->user()->id,
                ]);
            } catch (Throwable $e) {
                report($e);
                $fileFailed = true;
            }
        }

        // Close or move the reminder for this certificate straight away.
        try {
            $reminders->sync();
        } catch (Throwable $e) {
            report($e);
        }

        Activity::log('compliance_updated', $meta['label'].' updated for '.$property->name, $property);
        if ($fileFailed) {
            $this->toast('The dates were saved, but the file could not be stored. Please try again.', 'error');
        } else {
            $this->toast($item->not_needed
                ? $meta['short'].' marked as not needed for '.$property->name.'.'
                : $meta['short'].' saved for '.$property->name.($item->expires_on ? '. Next due '.$item->expires_on->format('j F Y').'.' : '.'));
        }

        return back();
    }
}
