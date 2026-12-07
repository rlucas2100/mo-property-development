<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Each person's choice of text message alerts, kept in users.preferences['alerts'].
 * Texts only go to a number the person has confirmed with a code, only for the
 * kinds they chose, and only for things their role lets them see.
 */
final class AlertSettings
{
    /** What can send a text. "on" is the starting choice; "permission" is who may have it. */
    public const KINDS = [
        'urgent_repair' => [
            'label' => 'Emergency and urgent repairs',
            'hint' => 'Reported by a tenant: a leak, no heating, no hot water, a broken lock.',
            'permission' => 'manage repairs',
            'on' => true,
        ],
        'repair' => [
            'label' => 'Other repairs and complaints',
            'hint' => 'Everyday repairs and complaints from tenants.',
            'permission' => 'manage repairs',
            'on' => false,
        ],
        'message' => [
            'label' => 'Messages from tenants',
            'hint' => 'Sent through their private tenant link. The text says who it is from, not what it says.',
            'permission' => 'manage messages',
            'on' => false,
        ],
        'enquiry' => [
            'label' => 'New enquiries and viewing requests',
            'hint' => 'Someone asking about a room or a home.',
            'permission' => 'manage messages',
            'on' => true,
        ],
        'short_stay' => [
            'label' => 'Short stay requests',
            'hint' => 'Someone asking to book the cottage directly.',
            'permission' => 'manage messages',
            'on' => true,
        ],
        'payment' => [
            'label' => 'Money paid online',
            'hint' => 'Rent or a stay paid by card or bank transfer through the site.',
            'permission' => 'view money',
            'on' => false,
        ],
        'payment_failed' => [
            'label' => 'Online payments that did not go through',
            'hint' => 'So you can ask them to try again.',
            'permission' => 'view money',
            'on' => true,
        ],
        'digest' => [
            'label' => 'A morning summary',
            'hint' => 'One text after your quiet hours end, saying what needs doing that day. Nothing is sent on a quiet day.',
            'permission' => null,
            'on' => false,
        ],
    ];

    /** What each kind is called when several are counted in one text. */
    public const COUNTED = [
        'urgent_repair' => ['urgent repair', 'urgent repairs'],
        'repair' => ['repair or complaint', 'repairs and complaints'],
        'message' => ['message from a tenant', 'messages from tenants'],
        'enquiry' => ['new enquiry', 'new enquiries'],
        'short_stay' => ['short stay request', 'short stay requests'],
        'payment' => ['online payment', 'online payments'],
        'payment_failed' => ['failed payment', 'failed payments'],
        'digest' => ['morning summary', 'morning summaries'],
    ];

    public const TIME = '/^([01]\d|2[0-3]):[0-5]\d$/';

    /** @return array{texts: bool, kinds: array<string, bool>, quiet_from: string, quiet_to: string, urgent_at_night: bool, verified: ?string} */
    public static function defaults(): array
    {
        return [
            'texts' => false,             // the person's own switch for text alerts
            'kinds' => array_map(fn ($kind) => $kind['on'], self::KINDS),
            'quiet_from' => '21:00',
            'quiet_to' => '08:00',
            'urgent_at_night' => true,    // emergencies still text during quiet hours
            'verified' => null,           // the number (+44...) confirmed with a code
        ];
    }

    /** @return array{texts: bool, kinds: array<string, bool>, quiet_from: string, quiet_to: string, urgent_at_night: bool, verified: ?string} */
    public static function normalise(array $values): array
    {
        $out = self::defaults();

        if (array_key_exists('texts', $values)) {
            $out['texts'] = (bool) $values['texts'];
        }
        foreach (array_keys(self::KINDS) as $kind) {
            if (isset($values['kinds']) && is_array($values['kinds']) && array_key_exists($kind, $values['kinds'])) {
                $out['kinds'][$kind] = (bool) $values['kinds'][$kind];
            }
        }
        foreach (['quiet_from', 'quiet_to'] as $key) {
            if (is_string($values[$key] ?? null) && preg_match(self::TIME, $values[$key])) {
                $out[$key] = $values[$key];
            }
        }
        if (array_key_exists('urgent_at_night', $values)) {
            $out['urgent_at_night'] = (bool) $values['urgent_at_night'];
        }
        if (is_string($values['verified'] ?? null) && Phone::e164($values['verified']) === $values['verified']) {
            $out['verified'] = $values['verified'];
        }

        return $out;
    }

    /** @return array{texts: bool, kinds: array<string, bool>, quiet_from: string, quiet_to: string, urgent_at_night: bool, verified: ?string} */
    public static function for(User $user): array
    {
        return self::normalise($user->preferences['alerts'] ?? []);
    }

    public static function save(User $user, array $settings): void
    {
        $preferences = $user->preferences ?? [];
        $preferences['alerts'] = self::normalise($settings);
        $user->forceFill(['preferences' => $preferences])->save();
    }

    /** The confirmed number, or null if the number was changed since it was confirmed. */
    public static function confirmedNumber(User $user): ?string
    {
        $number = Phone::e164($user->phone);

        return $number !== null && self::for($user)['verified'] === $number ? $number : null;
    }

    public static function allowed(User $user, string $kind): bool
    {
        $permission = self::KINDS[$kind]['permission'] ?? null;

        return array_key_exists($kind, self::KINDS) && ($permission === null || $user->can($permission));
    }

    /** The number to text about this kind of alert, or null if this person shouldn't get one. */
    public static function textNumber(User $user, string $kind): ?string
    {
        $settings = self::for($user);
        if (! $settings['texts'] || ! ($settings['kinds'][$kind] ?? false) || ! self::allowed($user, $kind)) {
            return null;
        }

        return self::confirmedNumber($user);
    }

    public static function inQuietHours(array $settings, CarbonImmutable $at): bool
    {
        [$from, $to, $now] = [$settings['quiet_from'], $settings['quiet_to'], $at->format('H:i')];
        if ($from === $to) {
            return false;   // no quiet hours
        }

        return $from < $to ? ($now >= $from && $now < $to) : ($now >= $from || $now < $to);
    }

    /** When the current quiet hours end. */
    public static function quietEnds(array $settings, CarbonImmutable $at): CarbonImmutable
    {
        [$hour, $minute] = array_map('intval', explode(':', $settings['quiet_to']));
        $end = $at->setTime($hour, $minute);

        return $end->lte($at) ? $end->addDay() : $end;
    }
}
