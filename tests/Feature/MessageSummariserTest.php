<?php

use App\Jobs\SummariseWithClaude;
use App\Models\Message;
use App\Services\ClaudeSummaries;
use App\Services\MessageSummariser;
use App\Support\Settings;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Queue;

const BOILER_TEXT = "Hi Mohit hope your well. Sorry to bother you again but the boiler has stopped working again since yesterday morning and theres no hot water at all, I've tried resetting it like you showed me but it just keeps flashing red and making a clicking noise. Its really cold in the flat now and my daughter has a cold. Also the kitchen tap is still dripping which I mentioned last month. Can someone come and look at it today or tomorrow? I'm in all day Thursday. Also just to let you know I paid £400 of the rent on Friday and will pay the other £400 on the 15th when I get paid, hope that's ok. Thanks, Sarah";

function shortVersion(string $text, array $context = []): array
{
    return app(MessageSummariser::class)->summarise($text, $context + ['received_at' => '2026-12-06 10:00']);
}

/** A Claude client whose HTTP calls are answered by the given responses and recorded in $history. */
function fakeClaude(array $responses, array &$history): ClaudeSummaries
{
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($history));

    return new ClaudeSummaries(new GuzzleClient(['handler' => $stack]));
}

function claudeReply(array $answer, string $stopReason = 'end_turn'): Response
{
    return new Response(200, ['Content-Type' => 'application/json'], json_encode([
        'id' => 'msg_test',
        'type' => 'message',
        'role' => 'assistant',
        'model' => 'claude-opus-5-5',
        'content' => $stopReason === 'refusal' ? [] : [['type' => 'text', 'text' => json_encode($answer)]],
        'stop_reason' => $stopReason,
        'stop_sequence' => null,
        'stop_details' => null,
        'container' => null,
        'context_management' => null,
        'diagnostics' => null,
        'usage' => ['input_tokens' => 120, 'output_tokens' => 80],
    ]));
}

const CLAUDE_ANSWER = [
    'points' => ['The boiler is broken.', 'It is freezing in the flat.'],
    'ask' => 'Send an engineer.',
    'topic' => 'repair',
    'urgency' => 'normal',
    'priority' => 'urgent',
    'category' => 'heating',
    'hazards' => [],
    'money' => [],
    'dates' => [],
    'tone' => 'worried',
    'reply' => "Hi [name], sorry about the boiler. I'm booking an engineer.\n[me]",
];

it('picks out the key points, the ask, money and dates from a long text', function () {
    $r = shortVersion(BOILER_TEXT);

    expect($r['summary']['points'])->toHaveCount(5)
        ->and($r['summary']['points'][0])->toBe("The boiler has stopped working again since yesterday morning and there's no hot water at all.")
        ->and($r['summary']['points'][4])->toBe('I paid £400 of the rent on Friday and will pay the other £400 on the 15th when I get paid.')
        ->and($r['summary']['ask'])->toBe('Can someone come and look at it today or tomorrow?')
        ->and($r['summary']['short_words'])->toBeLessThan($r['summary']['words'])
        ->and(array_column($r['signals']['money'], 'label'))->toBe(['£400'])
        ->and($r['signals']['dates'])->toContain('Thursday', 'Friday', '15th')
        ->and($r['signals']['sender'])->toBe('Sarah')
        ->and($r['signals']['category'])->toBe('heating')
        ->and($r['topic'])->toBe('repair')
        ->and($r['signals']['topics'])->toContain('money');
});

it('treats no heating in winter with a child at home as an emergency', function () {
    $r = shortVersion(BOILER_TEXT);

    expect($r['priority'])->toBe('emergency')
        ->and($r['urgency'])->toBe('high')
        ->and($r['hazard'])->toBeTrue()
        ->and($r['signals']['hazards'])->toContain('heating', 'vulnerable');
});

it('leaves out greetings, small talk and sign-offs', function () {
    $r = shortVersion(BOILER_TEXT);
    $all = implode(' ', $r['summary']['points']);

    expect($all)->not->toContain('hope your well')
        ->not->toContain('Sorry to bother')
        ->not->toContain('Thanks')
        ->not->toContain('just to let you know')
        ->not->toContain("hope that's ok");
});

it('puts the safety steps first for a smell of gas', function () {
    $r = shortVersion("there's a really strong smell of gas in the kitchen near the cooker what do i do");

    expect($r['priority'])->toBe('emergency')
        ->and($r['signals']['hazards'])->toBe(['gas'])
        ->and($r['signals']['replies'][0]['label'])->toBe('Safety first')
        ->and($r['signals']['replies'][0]['text'])->toContain('0800 111 999')
        ->and(array_column($r['signals']['replies'], 'label'))->not->toContain('Ask for a photo');
});

it('tells a dripping tap from water coming through the ceiling', function () {
    $tap = shortVersion('Hi, the bathroom tap has been dripping for a few days. Could someone have a look when you get a chance? Thanks');
    $ceiling = shortVersion('Mohit water is pouring through the bathroom ceiling from the flat above!! It is dripping onto the light. Please call me');

    expect($tap['priority'])->toBe('low')
        ->and($tap['signals']['hazards'])->toBe([])
        ->and($ceiling['priority'])->toBe('emergency')
        ->and($ceiling['signals']['category'])->toBe('plumbing')
        ->and($ceiling['summary']['points'][0])->toBe('Water is pouring through the bathroom ceiling from the flat above.');
});

it('spots a pet request and adds the 28-day rule', function () {
    $r = shortVersion("Hiya, quick question, would it be ok if I got a small dog? She's a 2 year old cockapoo and very quiet, fully trained. I'd obviously pay for any damage. Let me know, thanks! Jess x");

    expect($r['topic'])->toBe('question')
        ->and($r['summary']['ask'])->toBe('Would it be ok if I got a small dog?')
        ->and($r['signals']['sender'])->toBe('Jess')
        ->and(array_column($r['signals']['hints'], 'key'))->toContain('pets')
        ->and($r['signals']['replies'][0]['label'])->toBe('About the pet');
});

it('turns text-speak and shouting into plain words', function () {
    $r = shortVersion('hi the mould in the bedroom is getting really bad again theres black spots all over the wall behind the bed and the window frame and its making my baby cough at night. ive been wiping it with bleach but it comes back in a few days. this is the 3rd time ive told u about it and nothing has been done its RIDICULOUS. i need someone to come and sort it properly asap pls');
    $all = implode(' ', $r['summary']['points']);

    expect($all)->toContain("It's making my baby cough at night.")
        ->toContain("I've told you")
        ->not->toContain('RIDICULOUS')
        ->and($r['summary']['ask'])->toBe('I need someone to come and sort it properly ASAP.')
        ->and($r['signals']['tone'])->toBe('upset')
        ->and($r['signals']['hazards'])->toContain('damp', 'vulnerable')
        ->and($r['signals']['dates'])->not->toContain('3rd');
});

it('reads money written in different ways', function () {
    $money = app(MessageSummariser::class)->money('I owe £1,200.50 for rent, gave him 300 quid, and the deposit was £2k');

    expect(array_column($money, 'pence'))->toBe([120050, 30000, 200000]);
});

it('never mistakes the landlord for the sender', function () {
    $r = shortVersion('The washing machine is leaking water all over the kitchen floor. Thanks Mohit');

    expect($r['signals']['sender'])->toBeNull()
        ->and($r['signals']['replies'][0]['text'])->toStartWith('Hi there,');
});

it('greets the tenant by name and signs off as the landlord', function () {
    $r = shortVersion('The front door lock is broken and I can\'t lock the front door', ['tenant' => 'priya patel', 'landlord' => 'Mohit']);

    expect($r['priority'])->toBe('emergency')
        ->and($r['signals']['replies'][0]['text'])->toStartWith('Hi Priya,')->toEndWith("\nMohit");
});

it('keeps a short thank-you short and suggests a welcome reply', function () {
    $r = shortVersion("Thanks so much for sorting the shower so quickly, it's working perfectly now!");

    expect($r['summary']['already_short'])->toBeTrue()
        ->and($r['urgency'])->toBe('low')
        ->and($r['signals']['tone'])->toBe('happy')
        ->and($r['signals']['replies'])->toHaveCount(1)
        ->and($r['signals']['replies'][0]['label'])->toBe("Say you're welcome");
});

it('only uses Claude with a key and the setting switched on', function () {
    config(['services.anthropic.key' => null]);
    expect(ClaudeSummaries::enabled())->toBeFalse();

    config(['services.anthropic.key' => 'test-key']);
    expect(ClaudeSummaries::enabled())->toBeFalse();

    Settings::put(['ai_summaries' => true]);
    expect(ClaudeSummaries::enabled())->toBeTrue();
});

it('sends Claude a tidy, private request and reads the answer', function () {
    config(['services.anthropic.key' => 'test-key']);
    $history = [];
    $claude = fakeClaude([claudeReply(CLAUDE_ANSWER)], $history);

    $result = $claude->summarise("Email me at sarah@example.com or ring 07700 900123. The boiler is broken and it's freezing. I paid £400.", '2026-12-06');

    $request = $history[0]['request'];
    $body = json_decode((string) $request->getBody(), true);

    expect((string) $request->getUri())->toEndWith('/v1/messages')
        ->and($request->getHeaderLine('anthropic-beta'))->toContain('server-side-fallback-2026-07-01')
        ->and($body['model'])->toBe('claude-opus-5-5')
        ->and($body['fallbacks'])->toBe('default')
        ->and($body['output_config']['effort'])->toBe('medium')
        ->and($body['output_config']['format']['type'])->toBe('json_schema')
        ->and($body['output_config']['format']['schema']['required'])->toContain('points', 'ask', 'reply')
        ->and($body['messages'][0]['content'])->toContain('Sunday 6 December 2026')
        ->toContain('£400')
        ->not->toContain('sarah@example.com')
        ->not->toContain('07700')
        ->and($result['points'])->toBe(CLAUDE_ANSWER['points'])
        ->and($result['ask'])->toBe('Send an engineer.')
        ->and($result['category'])->toBe('heating');
});

it('falls back quietly when Claude declines or the request fails', function () {
    config(['services.anthropic.key' => 'test-key']);
    $history = [];

    expect(fakeClaude([claudeReply([], 'refusal')], $history)->summarise('The boiler is broken.'))->toBeNull()
        ->and(fakeClaude([new Response(400, ['Content-Type' => 'application/json'], json_encode(['type' => 'error', 'error' => ['type' => 'invalid_request_error', 'message' => 'bad']]))], $history)->summarise('The boiler is broken.'))->toBeNull()
        ->and(fakeClaude([claudeReply(['points' => 'not a list'])], $history)->summarise('The boiler is broken.'))->toBeNull();
});

it("uses Claude's wording but never lowers the urgency or drops a safety risk", function () {
    $summariser = app(MessageSummariser::class);
    $local = $summariser->summarise('There is a smell of gas in the kitchen and the boiler is broken. It is freezing.', ['received_at' => '2026-12-06']);

    $merged = $summariser->merge($local, CLAUDE_ANSWER + [], 'sarah', 'Mohit');

    expect($merged['summary']['source'])->toBe('claude')
        ->and($merged['summary']['points'])->toBe(CLAUDE_ANSWER['points'])
        ->and($merged['summary']['local_points'])->toBe($local['summary']['points'])
        ->and($merged['urgency'])->toBe('high')
        ->and($merged['priority'])->toBe('emergency')
        ->and($merged['signals']['hazards'])->toContain('gas')
        ->and($merged['signals']['replies'][0]['text'])->toBe("Hi Sarah, sorry about the boiler. I'm booking an engineer.\nMohit");
});

it('queues Claude after saving a long message when it is switched on', function () {
    Queue::fake();
    config(['services.anthropic.key' => 'test-key']);
    Settings::put(['ai_summaries' => true]);

    $message = new Message(['channel' => 'sms', 'body' => BOILER_TEXT, 'received_at' => now()]);
    app(MessageSummariser::class)->refresh($message);

    expect($message->fresh()->summary['source'])->toBe('local')
        ->and($message->fresh()->urgency)->toBe('high');
    Queue::assertPushed(SummariseWithClaude::class);
});

it('runs the queued job and saves the merged version', function () {
    config(['services.anthropic.key' => 'test-key']);
    Settings::put(['ai_summaries' => true]);
    $history = [];
    app()->instance(ClaudeSummaries::class, fakeClaude([claudeReply(CLAUDE_ANSWER)], $history));

    $message = Message::create(['channel' => 'sms', 'body' => BOILER_TEXT, 'received_at' => now()]);
    (new SummariseWithClaude($message))->handle(app(ClaudeSummaries::class), app(MessageSummariser::class));

    $message->refresh();
    expect($message->summary['source'])->toBe('claude')
        ->and($message->summary['points'])->toBe(CLAUDE_ANSWER['points'])
        ->and($message->urgency)->toBe('high')   // the built-in check found no heating in December
        ->and($message->signals['hazards'])->toContain('heating');
});
