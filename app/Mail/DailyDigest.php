<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\Enquiry;
use App\Models\Issue;
use App\Models\Message;
use App\Models\Property;
use App\Models\Task;
use App\Models\Tenancy;
use App\Models\Viewing;
use App\Services\ComplianceBoard;
use App\Services\RentLedger;
use App\Support\Catalog;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The 7am email: what needs Mohit today, what is happening today, and what is
 * coming up this week. Short lines, big text, one link each.
 */
class DailyDigest extends Mailable
{
    /** @param array{sections: array<string, list<array{text: string, url: string, kind: string}>>, count: int, date: string} $digest */
    public function __construct(public array $digest) {}

    public function envelope(): Envelope
    {
        $needs = count($this->digest['sections']['needs_you'] ?? []);

        return new Envelope(
            subject: $needs > 0
                ? "{$needs} ".($needs === 1 ? 'thing needs' : 'things need').' you today ('.setting('brand_name').')'
                : 'Your day at a glance ('.setting('brand_name').')',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.digest',
            text: 'mail.digest-text',
            with: [
                'sections' => $this->digest['sections'],
                'date' => $this->digest['date'],
                'brand' => setting('brand_name'),
                'dashboard' => route('admin.dashboard'),
            ],
        );
    }

    /** @return array{sections: array<string, list<array{text: string, url: string, kind: string}>>, count: int, date: string} */
    /** The summary as one short line for a text: counts only, no names. */
    public static function textLine(array $digest): string
    {
        $needs = collect($digest['sections']['needs_you'] ?? [])->countBy('kind');
        $words = [
            'repair' => ['urgent repair', 'urgent repairs'],
            'message' => ['urgent message', 'urgent messages'],
            'rent' => ['tenant behind with rent', 'tenants behind with rent'],
            'certificate' => ['certificate to sort out', 'certificates to sort out'],
        ];
        $parts = $needs->map(fn (int $n, string $kind) => $n.' '.($n === 1 ? ($words[$kind][0] ?? 'thing') : ($words[$kind][1] ?? 'things')))->values();

        $line = 'Good morning.';
        $line .= $parts->isNotEmpty() ? ' Needs you: '.$parts->implode(', ').'.' : ' Nothing urgent.';

        $today = count($digest['sections']['today'] ?? []);
        if ($today > 0) {
            $line .= ' Today: '.$today.' '.($today === 1 ? 'thing' : 'things').' in the diary.';
        }
        $soon = count($digest['sections']['coming_up'] ?? []);
        if ($soon > 0 && $parts->isEmpty() && $today === 0) {
            $line .= ' '.$soon.' coming up this week.';
        }

        return $line;
    }

    public static function gather(?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $needs = [];
        $todayItems = [];
        $soon = [];

        // Repairs that can't wait.
        Issue::query()->open()->with('property:id,name')->whereIn('priority', ['emergency', 'urgent'])->orderByRaw("CASE priority WHEN 'emergency' THEN 0 ELSE 1 END")->limit(8)->get()
            ->each(function (Issue $i) use (&$needs) {
                $needs[] = ['text' => Catalog::PRIORITIES[$i->priority]['label'].": {$i->reference} {$i->title}".($i->property ? " ({$i->property->name})" : '').($i->isOverdue() ? '. Reply is overdue.' : '.'), 'url' => route('admin.issues.show', $i), 'kind' => 'repair'];
            });

        // Messages marked urgent that nobody has dealt with.
        Message::query()->where('status', 'new')->where('urgency', 'high')->latest('received_at')->limit(5)->get()
            ->each(function (Message $m) use (&$needs) {
                $about = $m->summary['ask'] ?? ($m->summary['points'][0] ?? str($m->body)->limit(60)->toString());
                $needs[] = ['text' => 'Message from '.($m->from_name ?: 'a tenant').": {$about}", 'url' => route('admin.messages.show', $m), 'kind' => 'message'];
            });

        // Rent overdue.
        $ledger = app(RentLedger::class);
        Tenancy::query()->current()->with(['tenant', 'property', 'room', 'charges', 'payments'])->get()
            ->each(function (Tenancy $t) use (&$needs, $ledger, $today) {
                $p = $ledger->position($t, $today);
                if ($p['balance'] > 0 && $p['days_overdue'] >= 3) {
                    $needs[] = ['text' => ($t->tenant?->first_name ?? 'A tenant').' owes '.Money::format($p['balance']).' ('.$t->placeName().'), unpaid for '.$p['days_overdue'].' days.', 'url' => route('admin.tenancies.show', $t), 'kind' => 'rent'];
                }
            });

        // Certificates.
        $board = app(ComplianceBoard::class)->totals(Property::query()->where('status', '!=', 'archived')->get());
        foreach ($board['urgent'] as $row) {
            $text = match ($row['state']) {
                'overdue' => "{$row['label']} for {$row['property']} has run out.",
                'missing' => "{$row['label']} for {$row['property']} is not recorded.",
                default => "{$row['label']} for {$row['property']} runs out on ".CarbonImmutable::parse($row['expires_on'])->format('j F').'.',
            };
            if ($row['state'] === 'due_soon') {
                $soon[] = ['text' => $text, 'url' => route('admin.compliance.index'), 'kind' => 'certificate'];
            } else {
                $needs[] = ['text' => $text, 'url' => route('admin.compliance.index'), 'kind' => 'certificate'];
            }
        }

        // Today.
        Viewing::query()->with('property:id,name')->where('status', 'booked')->whereDate('starts_at', $today)->orderBy('starts_at')->get()
            ->each(function (Viewing $v) use (&$todayItems) {
                $todayItems[] = ['text' => $v->starts_at->format('g:ia').": viewing with {$v->name} at {$v->property->name}.", 'url' => route('admin.viewings.index'), 'kind' => 'viewing'];
            });
        Booking::query()->with('property:id,name')->where('status', 'confirmed')
            ->where(fn ($q) => $q->whereDate('check_in', $today)->orWhereDate('check_out', $today))->get()
            ->each(function (Booking $b) use (&$todayItems, $today) {
                $arriving = $b->check_in->isSameDay($today);
                $todayItems[] = ['text' => ($arriving ? 'Guest arriving' : 'Guest leaving').": {$b->property->name}".($arriving ? '' : ' (cleaning needed)').'.', 'url' => route('admin.bookings.edit', $b), 'kind' => 'booking'];
            });
        Issue::query()->open()->with(['property:id,name', 'contact:id,name,company'])->whereDate('scheduled_for', $today)->get()
            ->each(function (Issue $i) use (&$todayItems) {
                $todayItems[] = ['text' => $i->scheduled_for->format('g:ia').": {$i->title} at ".($i->property?->name ?? 'the property').($i->contact ? ' with '.($i->contact->company ?: $i->contact->name) : '').'.', 'url' => route('admin.issues.show', $i), 'kind' => 'repair'];
            });
        $enquiries = Enquiry::query()->where('status', 'new')->where('created_at', '>=', now()->subDay())->count();
        if ($enquiries > 0) {
            $todayItems[] = ['text' => $enquiries.' new '.($enquiries === 1 ? 'enquiry' : 'enquiries').' from the website.', 'url' => route('admin.enquiries.index'), 'kind' => 'enquiry'];
        }

        // Jobs. Reminders for things already listed above (certificates, rent, first replies) are left out.
        Task::query()->open()->whereNotNull('due_on')->whereDate('due_on', '<=', $today->addWeek())
            ->where(fn ($q) => $q->whereNull('auto_key')->orWhere(fn ($w) => $w
                ->where('auto_key', 'not like', 'cert:%')
                ->where('auto_key', 'not like', 'arrears:%')
                ->where('auto_key', 'not like', 'reply:%')))
            ->orderBy('due_on')->limit(8)->get()
            ->each(function (Task $t) use (&$needs, &$todayItems, &$soon, $today) {
                $item = ['url' => route('admin.tasks.index'), 'kind' => 'task'];
                match (true) {
                    $t->due_on->lt($today) => $needs[] = $item + ['text' => "Overdue: {$t->title}"],
                    $t->due_on->isSameDay($today) => $todayItems[] = $item + ['text' => $t->title],
                    default => $soon[] = $item + ['text' => $t->due_on->format('l').": {$t->title}"],
                };
            });
        Tenancy::query()->with(['tenant', 'property', 'room'])->whereNotNull('ends_on')->whereBetween('ends_on', [$today->toDateString(), $today->addWeeks(2)->toDateString()])->get()
            ->each(function (Tenancy $t) use (&$soon) {
                $soon[] = ['text' => ($t->tenant?->first_name ?? 'A tenant').' moves out of '.$t->placeName().' on '.$t->ends_on->format('l j F').'.', 'url' => route('admin.tenancies.show', $t), 'kind' => 'moving'];
            });

        $sections = array_filter(['needs_you' => $needs, 'today' => $todayItems, 'coming_up' => $soon]);

        return [
            'sections' => $sections,
            'count' => array_sum(array_map('count', $sections)),
            'date' => $today->format('l j F Y'),
        ];
    }
}
