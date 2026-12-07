<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Services\Sms\Texts;
use App\Support\AlertSettings;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Account > Alerts: each person's text message alerts. The mobile number is
 * confirmed with a code first, so alerts can't go to a mistyped number.
 */
class AlertController extends Controller
{
    public function edit(Request $request, Texts $texts): Response
    {
        $user = $request->user();
        $settings = AlertSettings::for($user);
        $confirmed = AlertSettings::confirmedNumber($user);
        $pending = $texts->pendingNumber($user);

        return Inertia::render('settings/Alerts', [
            'settings' => $settings,
            'phone' => $user->phone,
            'confirmed' => $confirmed !== null,
            'codeSentTo' => $pending ? Phone::display($pending) : null,
            'kinds' => collect(AlertSettings::KINDS)->map(fn (array $kind, string $value) => [
                'value' => $value,
                'label' => $kind['label'],
                'hint' => $kind['hint'],
                'allowed' => AlertSettings::allowed($user, $value),
            ])->values(),
            'service' => [
                'ready' => Texts::gateway()->ready(),
                'switchedOn' => (bool) setting('sms_enabled'),
                'testing' => Texts::gateway()->name() === 'log',
                'settingsUrl' => $user->can('manage settings') ? route('admin.settings.edit') : null,
            ],
            'recent' => Texts::recent($user, 6),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'texts' => ['sometimes', 'boolean'],
            'kinds' => ['sometimes', 'array'],
            'kinds.*' => ['boolean'],
            'quiet_from' => ['sometimes', 'regex:'.AlertSettings::TIME],
            'quiet_to' => ['sometimes', 'regex:'.AlertSettings::TIME],
            'urgent_at_night' => ['sometimes', 'boolean'],
        ], [
            'quiet_from.regex' => 'Please choose a time.',
            'quiet_to.regex' => 'Please choose a time.',
        ]);

        $user = $request->user();
        if (($data['texts'] ?? false) && ! AlertSettings::confirmedNumber($user)) {
            throw ValidationException::withMessages(['texts' => 'Please confirm your mobile number first.']);
        }

        AlertSettings::save($user, array_replace_recursive(AlertSettings::for($user), $data));
        $this->toast('Alert settings saved.');

        return back();
    }

    /** Text a code to the number typed in. */
    public function sendCode(Request $request, Texts $texts): RedirectResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:40']], ['phone.required' => 'Please type your mobile number.']);
        $number = Phone::e164($data['phone']);

        if ($number === null) {
            throw ValidationException::withMessages(['phone' => 'Please check the number. A UK mobile starts with 07.']);
        }

        $result = $texts->sendCode($request->user(), $number);
        if ($result !== true) {
            throw ValidationException::withMessages(['phone' => 'The code could not be sent. '.$result]);
        }

        $this->toast('Code sent to '.Phone::display($number).'. It works for '.Texts::CODE_MINUTES.' minutes.');

        return back();
    }

    /** Check the code and save the number. */
    public function confirm(Request $request, Texts $texts): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:12']], ['code.required' => 'Please type the 6-digit code from the text.']);
        $user = $request->user();

        $result = $texts->confirmCode($user, preg_replace('/\D/', '', $data['code']) ?? '');
        if (! $result['ok']) {
            throw ValidationException::withMessages(['code' => $result['error']]);
        }

        $user->forceFill(['phone' => Phone::display($result['number'])])->save();
        AlertSettings::save($user, ['texts' => true, 'verified' => $result['number']] + AlertSettings::for($user));
        Activity::log('alerts_number', $user->name.' confirmed a mobile number for text alerts ('.Phone::ending($result['number']).')', $user);

        $this->toast('Number confirmed. Text alerts are on. Choose which ones you want below.');

        return back();
    }

    /** Stop texts to this number (the number stays on the account). */
    public function forget(Request $request): RedirectResponse
    {
        $user = $request->user();
        AlertSettings::save($user, ['texts' => false, 'verified' => null] + AlertSettings::for($user));
        $this->toast('Text alerts are off for this number.');

        return back();
    }

    public function test(Request $request, Texts $texts): RedirectResponse
    {
        $result = $texts->test($request->user());

        if ($result !== true) {
            $this->toast('The test text was not sent. '.$result, 'error');
        } else {
            $this->toast('Test text sent. It should arrive within a minute.');
        }

        return back();
    }
}
