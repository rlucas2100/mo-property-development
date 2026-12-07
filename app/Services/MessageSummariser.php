<?php

namespace App\Services;

use App\Jobs\SummariseWithClaude;
use App\Models\Issue;
use App\Models\Message;
use App\Support\Catalog;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The "short version" of a long tenant message, made on the server with no outside
 * service: up to five key points in the tenant's own words, what they are asking for,
 * money and dates mentioned, safety risks, how urgent it is, and ready-made replies.
 *
 * When Claude is switched on (ClaudeSummaries), a queued job rewrites the points in
 * plainer words a moment later. This version is always made first and stays as the
 * fallback, and its safety checks are kept even when Claude's version replaces it.
 */
class MessageSummariser
{
    public const MAX_POINTS = 5;

    /** Longer points are cut short with an ellipsis. */
    public const POINT_WORDS = 24;

    /** Messages this short are shown more or less as they are. */
    public const SHORT_WORDS = 30;

    /** Long sentences are split at commas and joining words above this length. */
    private const LONG_SENTENCE = 28;

    public const HAZARDS = [
        'gas' => 'Gas or carbon monoxide',
        'fire' => 'Fire or smoke',
        'electric' => 'Electrics or power',
        'water' => 'Water leak or flood',
        'heating' => 'Heating or hot water',
        'security' => 'Locks or break-in',
        'damp' => 'Damp or mould',
        'structure' => 'Ceiling, walls or roof',
        'alarm' => 'Smoke or CO alarm',
        'pests' => 'Pests',
        'vulnerable' => 'Child, pregnancy, illness or disability mentioned',
    ];

    public const TONES = [
        'calm' => 'Calm',
        'worried' => 'Sounds worried',
        'upset' => 'Sounds upset',
        'happy' => 'Sounds happy',
    ];

    private const PRIORITY_ORDER = ['low' => 0, 'routine' => 1, 'urgent' => 2, 'emergency' => 3];

    private const URGENCY_ORDER = ['low' => 0, 'normal' => 1, 'high' => 2];

    // ---------------------------------------------------------------- word lists

    private const PROBLEM = '/\b(?:broken|broke|not working|stopped working|isn\'?t working|doesn\'?t work|won\'?t (?:work|turn on|turn off|start|open|close|shut|lock|flush|drain|come on)|keeps? (?:breaking|leaking|tripping|turning off|cutting out|going off|flashing|beeping)|leak(?:s|ing|ed|y)?|drip(?:s|ping|py)?|flood(?:s|ed|ing)?|damp|mou?ldy?|smell(?:s|y|ing)?|stink(?:s|ing)?|crack(?:s|ed)?|blocked|clogged|no (?:hot water|heating|heat|power|electricity|water|wi-?fi|internet)|cold|freezing|noise|noisy|loud|mice|mouse|rats?|cockroach(?:es)?|bed ?bugs|faulty|fault|error|tripp(?:ed|ing)|sparks?|burning|stuck|jammed|locked out|fell off|came off|hanging off|loose|wobbly|rotten|overflowing)\b/iu';

    private const FIXTURES = '/\b(?:boiler|heating|radiators?|thermostat|hot water|taps?|toilet|loo|sink|shower|bath|pipes?|drains?|washing machine|washer|dryer|fridge|freezer|oven|hob|cooker|dishwasher|microwave|extractor|windows?|doors?|locks?|keys?|handles?|lights?|bulbs?|sockets?|switch(?:es)?|fuse ?box|ceiling|walls?|floor|carpet|roof|gutters?|stairs|mattress|wardrobe|wi-?fi|internet|router|broadband|intercom|buzzer|lift|bins?)\b/iu';

    private const MONEY = '/£\s?\d|\b\d+(?:\.\d{1,2})?\s?(?:pounds|quid|gbp)\b|\b(?:rent|deposit|refund|pay|paid|paying|payment|owe|owed|owing|bills?|council tax|universal credit|housing benefit|standing order|bank transfer|transferred|arrears|late fee|invoice|receipt|money)\b/iu';

    private const MONEY_AMOUNT_WORDS = '/£\s?\d|\b\d+(?:\.\d{1,2})?\s?(?:pounds|quid|gbp)\b/iu';

    private const MONEY_STRONG = '/\b(?:rent|deposit|refund|arrears|owe|owed|owing|payment|paid|universal credit|housing benefit|council tax|bills?|standing order|bank transfer|late fee)\b/iu';

    private const MONEY_WEAK = '/\b(?:pay|paying|money|receipt|invoice|transferred|cash)\b/iu';

    private const PETS = '/\b(?:pets?|dogs?|puppy|cats?|kittens?|rabbits?|hamsters?|guinea pigs?)\b/iu';

    private const REQUEST = '/\?|\b(?:can you|could you|can someone|could someone|can somebody|could somebody|would you|will you|please|i need|we need|i want|we want|i would like|i\'d like|we\'d like|is it possible|let me know|get back to me|send (?:me|someone|somebody|a)|come (?:and|to|round|over)|when (?:will|can|are|is|do)|what (?:time|day)|how (?:long|much|do|can)|am i allowed|is it ok(?:ay)?|asap)\b/iu';

    private const STRONG_ASK = '/\b(?:can you|could you|can someone|could someone|would you|will you|please|i need|we need|i would like|i\'d like|is it possible|asap)\b/iu';

    private const NOTICE = '/\b(?:moving out|move out|moved out|leaving (?:the|my|on)|leave (?:the )?(?:flat|room|house|property)|(?:give|giving|hand in|handing in|serve|serving) (?:you )?(?:my |our )?notice|notice period|end (?:my|the|our) tenancy|ending (?:my|the|our) tenancy|last day|found (?:a new place|somewhere)|new place|vacate)\b/iu';

    private const COMPLAINT = '/\b(?:complain(?:t|ts|ing|ed)?|not happy|unhappy|disappointed|fed up|sick of|ridiculous|unacceptable|disgusting|disgrace|rude|unfair|ignored|ignoring|no ?one|nobody|still (?:not|hasn\'?t|haven\'?t|isn\'?t|no)|again|every (?:day|night|time|week)|for (?:days|weeks|months|ages)|neighbou?rs?|flat ?mates?|house ?mates?|noise|noisy|loud|party|parties|smoking|shouting|dirty|messy)\b/iu';

    private const QUESTION = '/\?|^(?:can i|could i|am i|is it|do i|do you|does|what|when|where|why|how|would it|are we|are you|is there)\b/iu';

    private const URGENT_WORDS = '/\b(?:urgent(?:ly)?|asap|emergency|immediately|straight away|right away|right now|as soon as possible|today if possible)\b/iu';

    private const NO_RUSH = '/\b(?:no rush|not urgent|no hurry|whenever (?:you can|you get a chance|suits|is convenient)|when you (?:get a chance|have time)|no worries if not|not a big deal)\b/iu';

    private const UPSET = '/\b(?:ridiculous|unacceptable|disgusting|disgrace(?:ful)?|appalling|terrible|awful|shocking|furious|angry|livid|fed up|sick of|joke|outrageous|useless|worst|not good enough|had enough|fuming|pathetic)\b|!{2,}/iu';

    private const WORRIED = '/\b(?:worried|worrying|scared|frightened|anxious|nervous|concerned|panic(?:king)?|stress(?:ed|ful)?|afraid|unsafe|not safe|dangerous)\b/iu';

    private const HAPPY = '/\b(?:thank you so much|thanks so much|thanks a lot|brilliant|amazing|perfect|lovely|really happy|so happy|appreciated?|you\'re a star|legend|great job|well done|much better)\b/iu';

    // ---------------------------------------------------------------- safety

    private const GAS = '/\b(?:smell(?:s|ing)? (?:of |like )?gas|gas (?:smell|leak|leaking|is leaking)|leaking gas|carbon monoxide|co (?:alarm|detector) (?:is )?(?:going off|beeping|sounding|went off))\b/iu';

    private const FIRE = '/(?<!n\'t )(?<!not )(?<!wont )(?<!to )\b(?:fire(?! ?(?:alarm|door|blanket|extinguisher|exit|safety|risk|escape|up))|flames?|smoke (?:coming|is coming|everywhere|from|pouring)|smoking (?:socket|plug|appliance|oven|wire)|burning smell|smell(?:s|ing)? (?:of )?burning|scorch(?:ed|ing)?)\b/iu';

    private const ELECTRIC_EMERGENCY = '/\b(?:sparks?|sparking|electric(?:al)? shock|got a shock|shocked me|exposed wires?|wires? (?:hanging|sticking|exposed|showing)|(?:socket|plug|switch|fuse ?box)e?s? (?:is |are )?(?:burnt|burned|burning|melted|melting|scorched|smoking|sparking|hot)|no (?:power|electricity|electrics|lights)|power (?:cut|is off|went off|has gone|keeps going off))\b/iu';

    private const ELECTRIC = '/\b(?:keeps? tripping|tripp(?:ed|ing)|fuses? (?:keeps? )?(?:blowing|blown|blew)|lights? (?:keep )?flicker(?:s|ing)?)\b/iu';

    private const WATER_EMERGENCY = '/\b(?:flood(?:s|ed|ing)?|burst|pouring|gushing|through the ceiling|(?:ceiling|light) (?:is )?(?:leaking|dripping|wet|soaked|bulging|sagging|coming down)|water (?:is )?(?:coming|pouring|leaking|dripping|running) (?:in|through|into|from the ceiling|down the walls?)|no (?:running |cold )?water|water (?:is |has been )?(?:off|cut off))\b/iu';

    private const WATER = '/\bleak(?:s|ing|ed|y)?\b/iu';

    private const TAPS = '/\btaps?\b/iu';

    private const HEATING = '/\b(?:no (?:heating|heat|hot water|warm water)|(?:boiler|heating|radiators?|hot water|thermostat)\b[^.!?]{0,40}?\b(?:broken|broke|not working|isn\'?t working|doesn\'?t work|stopped|cold|lukewarm|leaking|fault|error|flashing|red light|won\'?t (?:come on|turn on|fire|light|ignite|work|heat)|keeps (?:turning|cutting|going) (?:off|out)|died|packed up|gone off|cut out|pressure)|(?:freezing|so cold|really cold|very cold) in (?:the|my|our|here)(?: flat| room| house| place| home)?)\b/iu';

    private const NO_HEAT = '/\b(?:no (?:heating|heat|hot water|warm water)|(?:boiler|heating)\b[^.!?]{0,40}?\b(?:broken|broke|not working|isn\'?t working|doesn\'?t work|stopped|won\'?t (?:come on|turn on|fire|light|ignite|work)|died|packed up))\b/iu';

    private const SECURITY_EMERGENCY = '/\b(?:locked out|break[- ]?in|broken into|broke in|burgl(?:ar|ars|ed|ary)|intruders?|someone (?:tried|was trying|has tried) to (?:get|break) in|(?:front |back )?(?:door|lock|window)s? (?:won\'?t|doesn\'?t|does not|can\'?t|cannot) (?:lock|shut|close)|can\'?t (?:lock|shut) the (?:front |back )?door|(?:door|lock|window) (?:is |was |has been )?(?:smashed|kicked in|forced))\b/iu';

    private const SECURITY = '/\b(?:lost (?:my|the|our) keys?|keys? (?:snapped|broke|stuck) in the lock|lock (?:is )?(?:broken|stiff|sticking|jammed))\b/iu';

    private const DAMP = '/\b(?:damp|mou?ldy?|black (?:spots|stuff|marks|patches)|condensation|fungus|mushrooms?)\b/iu';

    private const STRUCTURE_EMERGENCY = '/\b(?:ceiling (?:has )?(?:fell|fallen|collapsed|caved|is coming down|coming down)|(?:wall|floor|roof|stairs?|balcony|banister|handrail)s? (?:has |have |is |are )?(?:collapsed|collapsing|fell|fallen|giving way|coming away|coming down))\b/iu';

    private const STRUCTURE = '/\b(?:(?:big|huge|large|long) cracks?|cracks? (?:in|on|across) the (?:wall|ceiling|floor)|subsidence|roof (?:is )?leaking|tiles? (?:fell|falling|came|have come) off|(?:banister|handrail|stairs?) (?:is |are )?(?:loose|wobbly|broken))\b/iu';

    private const ALARM = '/\b(?:(?:smoke|fire|co|carbon monoxide|heat) (?:alarm|detector)s?\b[^.!?]{0,30}?\b(?:beep(?:s|ing)?|chirp(?:s|ing)?|not working|doesn\'?t work|isn\'?t working|broken|missing|keeps going off|battery|batteries)|alarms? (?:keeps |is )?beeping)\b/iu';

    private const PESTS = '/\b(?:mice|mouse|rats?|rodents?|cockroach(?:es)?|roaches|bed ?bugs|fleas|wasps? nest|wasps|pigeons? (?:nesting|in)|squirrels? in|droppings|infestation|infested)\b/iu';

    private const VULNERABLE = '/\b(?:baby|babies|newborn|toddler|infant|my (?:child|children|kids?|son|daughter|little one|little boy|little girl)|kids|pregnant|pregnancy|elderly|disabled|disability|wheelchair|asthma|asthmatic|copd|chest infection|breathing (?:problems|difficulties)|immune|chemo(?:therapy)?|hospital|carer|vulnerable)\b/iu';

    // ---------------------------------------------------------------- dates and money

    private const MONTHS = 'jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|june?|july?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?';

    private const WEEKDAYS = '(?:mon|tues|wednes|thurs|fri|satur|sun)day';

    private const MONEY_AMOUNT = '/£\s?((?:\d{1,3}(?:,\d{3})+|\d+)(?:\.\d{1,2})?)\s?(k\b)?|\b((?:\d{1,3}(?:,\d{3})+|\d+)(?:\.\d{1,2})?)\s?(?:pounds|quid|gbp)\b/iu';

    // ---------------------------------------------------------------- cleaning up

    /** Text-speak spelled out, so points read clearly and read aloud properly. */
    private const TIDY = [
        '/\bu\b(?!-)/iu' => 'you',
        '/\bpl[sz]\b/iu' => 'please',
        '/\b(?:thx|thnx|thanx)\b/iu' => 'thanks',
        '/\b(?:tmrw|tmr|tmoz|tomoz|2moro|2morrow)\b/iu' => 'tomorrow',
        '/\btonite\b/iu' => 'tonight',
        '/\b2day\b/iu' => 'today',
        '/\bb4\b/iu' => 'before',
        '/\bmsg\b/iu' => 'message',
        '/\bppl\b/iu' => 'people',
        '/\b(?:coz|cos|cuz)\b/iu' => 'because',
        '/\bbtw\b/iu' => 'by the way',
        '/\bidk\b/iu' => "I don't know",
        '/\bim\b/iu' => "I'm",
        '/\bive\b/iu' => "I've",
        '/\bi\b/u' => 'I',
        '/\bdont\b/iu' => "don't",
        '/\bcant\b/iu' => "can't",
        '/\bwont\b/iu' => "won't",
        '/\bdoesnt\b/iu' => "doesn't",
        '/\bisnt\b/iu' => "isn't",
        '/\bdidnt\b/iu' => "didn't",
        '/\bhasnt\b/iu' => "hasn't",
        '/\bhavent\b/iu' => "haven't",
        '/\bwasnt\b/iu' => "wasn't",
        '/\bcouldnt\b/iu' => "couldn't",
        '/\bwouldnt\b/iu' => "wouldn't",
        '/\btheres\b/iu' => "there's",
        '/\bthats\b/iu' => "that's",
        '/\bwhats\b/iu' => "what's",
        '/\byoure\b/iu' => "you're",
        '/\b(i)ts (?=(?:making|getting|going|leaking|dripping|coming|doing|happening|taking|starting|causing|been|really|so|very|not|just|still|too|always|never|absolutely|ridiculous|broken|freezing|cold|bad|fine)\b)/iu' => "$1t's ",
        '/\btheyre\b/iu' => "they're",
        '/\basap\b/iu' => 'ASAP',
        '/\bwi-?fi\b/iu' => 'Wi-Fi',
    ];

    /** Long phrases come before single words: the first alternative that fits wins. */
    private const FILLER_START = '/^(?:(?:i )?hope (?:you\'re|you are|your|you|all is|everything is) (?:well|ok|okay|good|fine|doing well)|sorry(?: to (?:bother|disturb|trouble|message|text|chase) you)?(?: again)?(?: but)?|i (?:just )?wanted to (?:let you know|say|tell you|ask|mention|update you)(?: that)?|(?:just )?(?:to let you know|letting you know|a quick (?:one|message|update|question)|wanted to (?:let you know|say|ask|mention))(?: that)?|i\'m (?:texting|messaging|writing|contacting) (?:you )?(?:to (?:let you know|say|ask|tell you)|because|about|regarding)(?: that)?|quick question|by the way|to be honest|as i (?:said|mentioned)(?: before)?|like i said|ok(?:ay)?|so|right|anyway?s?|basically|also|plus|and|but|just|tbh|honestly|again|hi|hello|hey)\b[\s,.!:;\-–]*/iu';

    private const FILLER_END = '/[\s,;:\-–]*(?:hope (?:that\'s|that is) (?:ok(?:ay)?|alright|fine)|if (?:that\'s|that is) (?:ok(?:ay)?|alright)|thanks(?: in advance)?|thank you|cheers|lol|haha+|x+|:\)|:\(|please)\s*([.!?]*)$/iu';

    private const PLEASANTRY = '/^(?:(?:hi|hello|hey|hiya|dear)\b|(?:i )?hope (?:you|your|all|everything)\b|how (?:are you|is it going|have you been)\b|thanks?\b|thank you\b|many thanks\b|much appreciated\b|cheers\b|(?:kind |best |warm )?regards\b|best wishes\b|speak (?:soon|later)\b|take care\b|have a (?:good|nice|great|lovely) \w+|sorry (?:for|about) (?:the|this|my) (?:long |late )?(?:message|text|essay|email)\b|sent from my\b|ok(?:ay)?\b|x+$)/iu';

    /** Sentence starters that are not names ("Hi The boiler…"). */
    private const NOT_NAMES = 'The|My|Our|It|Its|There|This|That|Just|Sorry|Hope|Can|Could|So|Is|Are|Please|Im|I|We|Also|Again|Yes|No|Ok|Okay';

    /**
     * Make the short version.
     *
     * @param  array{tenant?: ?string, landlord?: ?string, received_at?: mixed}  $context
     * @return array{summary: array<string, mixed>, signals: array<string, mixed>, topic: string, urgency: string, priority: string, hazard: bool}
     */
    public function summarise(string $text, array $context = []): array
    {
        $when = isset($context['received_at']) && $context['received_at']
            ? CarbonImmutable::parse($context['received_at'])
            : CarbonImmutable::now();

        $tidy = $this->tidy($this->normalise($text));
        [$body, $sender] = $this->stripGreetingAndSignOff($tidy, array_filter([$context['landlord'] ?? setting('contact_name')]));

        $sentences = $this->sentences($body);
        $words = $this->wordCount($text);
        $short = $words <= self::SHORT_WORDS;

        // Score every sentence, drop the small talk.
        $candidates = [];
        foreach ($sentences as $i => $sentence) {
            $clean = $this->stripFillers($sentence);
            if ($clean === '' || $this->isPleasantry($clean)) {
                continue;
            }
            $candidates[] = ['i' => $i, 'text' => $clean, 'score' => $this->score($clean, count($candidates)), 'question' => str_ends_with(rtrim($sentence), '?')];
        }

        $ask = $this->pickAsk($candidates);
        $points = $this->pickPoints($candidates, $ask['i'] ?? null, $short);

        $hazards = $this->hazards($body, $sentences, $when);
        $realHazards = array_diff_key($hazards, ['vulnerable' => true]);
        $topics = $this->topics($body, $sentences, count($realHazards));
        $topic = array_key_first($topics) ?? 'other';
        $tone = $this->tone($body);
        $priority = $this->priority($hazards, $body, $topic);
        $urgency = $this->urgency($priority, $body, $topic, $ask !== null, $tone);
        $name = $this->firstName($context['tenant'] ?? null) ?? $sender;
        $landlord = $this->firstName($context['landlord'] ?? setting('contact_name')) ?? '';

        $hints = $this->hints($body, $topic);
        $pointTexts = array_map(fn (array $c) => $this->asPoint($c['text']), $points);
        $askText = $ask ? $this->asPoint($ask['text'], $ask['question']) : null;

        return [
            'summary' => [
                'points' => $pointTexts,
                'ask' => $askText,
                'source' => 'local',
                'words' => $words,
                'short_words' => $this->wordCount(implode(' ', array_filter([...$pointTexts, $askText]))),
                'already_short' => $short,
                'made_at' => CarbonImmutable::now()->toIso8601String(),
            ],
            'signals' => [
                'money' => $this->money($body),
                'dates' => $this->dates($body),
                'hazards' => array_keys($hazards),
                'topics' => array_keys($topics),
                'category' => $topic === 'repair' || $realHazards !== [] ? $this->repairCategory($body, $realHazards) : null,
                'complaint_category' => in_array('complaint', array_keys($topics), true) ? $this->complaintCategory($body) : null,
                'tone' => $tone,
                'sender' => $sender,
                'priority' => $priority,
                'hints' => $hints,
                'replies' => $this->replies($topic, $hazards, $name, $landlord, $urgency, $ask !== null, $tone, array_column($hints, 'key')),
            ],
            'topic' => $topic,
            'urgency' => $urgency,
            'priority' => $priority,
            'hazard' => $realHazards !== [],
        ];
    }

    /** Fill in a message's short version and signals (not saved). */
    public function apply(Message $message): Message
    {
        $result = $this->summarise($message->body, [
            'tenant' => $message->tenant?->first_name ?? $message->from_name,
            'received_at' => $message->received_at,
        ]);

        $message->summary = $result['summary'];
        $message->signals = $result['signals'];
        $message->topic = $result['topic'];
        $message->urgency = $result['urgency'];

        return $message;
    }

    /** Fill in a repair or complaint's short version (not saved). Suggestions sit inside the summary. */
    public function applyToIssue(Issue $issue): Issue
    {
        $result = $this->summarise(trim($issue->title."\n".$issue->description), [
            'tenant' => $issue->reporter_name ?? $issue->tenancy?->tenant?->first_name,
            'received_at' => $issue->reported_at,
        ]);

        $issue->summary = $result['summary'] + ['signals' => $result['signals']];
        $issue->hazard = $issue->hazard || $result['hazard'];

        return $issue;
    }

    /** Make the short version, save it, and ask Claude for a better one if that is switched on. */
    public function refresh(Message|Issue $record): void
    {
        $record instanceof Message ? $this->apply($record) : $this->applyToIssue($record);
        $record->save();

        if (ClaudeSummaries::enabled() && ! ($record->summary['already_short'] ?? false)) {
            SummariseWithClaude::dispatch($record)->afterCommit();
        }
    }

    /**
     * Combine Claude's version with the built-in one. Claude's wording wins; the built-in
     * safety checks are kept, and urgency is never lowered.
     *
     * @param  array<string, mixed>  $local  the summarise() result
     * @param  array<string, mixed>  $claude  ClaudeSummaries::summarise() result
     * @return array<string, mixed> the same shape as summarise()
     */
    public function merge(array $local, array $claude, ?string $tenant = null, ?string $landlord = null): array
    {
        $hazards = array_values(array_unique([...$local['signals']['hazards'], ...$claude['hazards']]));
        $priority = $this->higher(self::PRIORITY_ORDER, $local['priority'], $claude['priority']);
        $urgency = $this->higher(self::URGENCY_ORDER, $local['urgency'], $claude['urgency']);

        $name = $this->firstName($tenant) ?? ($local['signals']['sender'] ?? null);
        $landlord = $this->firstName($landlord ?? setting('contact_name')) ?? '';
        $reply = $this->fillReply($claude['reply'], $name, $landlord);

        $result = $local;
        $result['summary'] = array_merge($local['summary'], [
            'points' => array_slice($claude['points'], 0, self::MAX_POINTS),
            'ask' => $claude['ask'],
            'source' => 'claude',
            'local_points' => $local['summary']['points'],
            'local_ask' => $local['summary']['ask'],
            'made_at' => CarbonImmutable::now()->toIso8601String(),
        ]);
        $result['summary']['short_words'] = $this->wordCount(implode(' ', array_filter([...$result['summary']['points'], $claude['ask']])));
        $result['signals'] = array_merge($local['signals'], [
            'money' => $claude['money'] !== [] ? $this->moneyFromStrings($claude['money']) : $local['signals']['money'],
            'dates' => $claude['dates'] !== [] ? array_slice($claude['dates'], 0, 8) : $local['signals']['dates'],
            'hazards' => $hazards,
            'category' => $claude['category'] !== 'none' ? $claude['category'] : $local['signals']['category'],
            'tone' => $claude['tone'],
            'priority' => $priority,
            'replies' => array_slice([
                ['label' => 'Suggested reply', 'text' => $reply],
                ...$local['signals']['replies'],
            ], 0, 3),
        ]);
        $result['topic'] = $claude['topic'];
        $result['urgency'] = $urgency;
        $result['priority'] = $priority;
        $result['hazard'] = array_diff($hazards, ['vulnerable']) !== [];

        return $result;
    }

    // ---------------------------------------------------------------- text handling

    private function normalise(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = str_replace(['‘', '’', '‛', '´', '`'], "'", $text);
        $text = str_replace(['“', '”', '„'], '"', $text);
        $text = str_replace(['…'], '...', $text);
        // Emoji and pictographs confuse read-aloud; the full message still shows them.
        $text = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u', ' ', $text) ?? $text;
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/([!?])\1+/u', '$1', $text) ?? $text;          // "!!!" → "!"
        $text = preg_replace('/\.{4,}/u', '...', $text) ?? $text;

        return trim($text);
    }

    private function tidy(string $text): string
    {
        return preg_replace(array_keys(self::TIDY), array_values(self::TIDY), $text) ?? $text;
    }

    /**
     * Remove "Hi Mohit," at the start and "Thanks, Sarah x" at the end.
     *
     * @param  list<string>  $names  names that may follow the greeting
     * @return array{0: string, 1: ?string} the body, and the sender's name if they signed off with it
     */
    private function stripGreetingAndSignOff(string $text, array $names): array
    {
        $names = array_map(fn ($n) => preg_quote((string) $n, '/'), array_filter($names));
        $known = $names === [] ? '(?!x)x' : implode('|', $names);
        $notNames = self::NOT_NAMES;

        $text = preg_replace(
            '/^\s*(?i:hi+|hello|hey+|hiya|heya|dear|good\s+(?:morning|afternoon|evening)|morning|afternoon|evening)\b'
            ."(?:\s+(?:(?i:there|mate|all|sir|madam|both|guys|everyone|{$known})|(?!(?:{$notNames})\b)[A-Z][a-z]+(?:\s+[A-Z][a-z]+)?))?"
            .'\s*[,!.:;\-–]*\s*/u',
            '',
            $text,
            1,
        ) ?? $text;
        // "Mohit water is pouring through…": the landlord's name on its own at the start.
        $text = preg_replace('/^(?:'.$known.')\b[\s,!:;\-–]*/iu', '', $text, 1) ?? $text;

        $sender = null;
        $text = preg_replace('/\s*sent from my [\w ]+$/iu', '', $text) ?? $text;
        $text = preg_replace(['/\s+x+\s*$/iu', '/\s*(?::\)|:\(|:D|:P)\s*$/u'], '', $text) ?? $text;

        $signOff = '/(?:^|(?<=[.!?\n])|\s)\s*(?i:thanks(?: again| so much| a lot)?|thank you(?: so much| very much)?|many thanks|cheers|kind regards|best regards|warm regards|regards|best wishes|all the best|speak soon|take care|ta)\s*[,!.]*\s*(?:-\s*)?((?:[A-Z][a-z]+)(?:\s+[A-Z][a-z]+)?)?[\s.!]*$/u';
        if (preg_match($signOff, $text, $m)) {
            $sender = $m[1] ?? null;
            $text = rtrim(substr($text, 0, -strlen($m[0])));
            if ($sender !== null && preg_match('/^(?:'.$known.')$/iu', $sender)) {
                $sender = null;   // "Thanks Mohit" names the landlord, not the tenant
            }
        } elseif (preg_match('/(?:\n|(?<=[.!?]))\s*-?\s*((?!(?:'.$notNames.'|Help|Thanks|Cheers|Please|Urgent|Asap|Regards|Sorry)\b)[A-Z][a-z]+(?:\s+[A-Z][a-z]+)?)\s*$/u', $text, $m)
            && ! preg_match('/^(?:'.$known.')$/iu', $m[1])) {
            // A name alone at the end: on its own line, or as the last "sentence".
            $sender = $m[1];
            $text = rtrim(substr($text, 0, -strlen($m[0])));
        }

        return [trim($text), $sender ?: null];
    }

    /** @return list<string> */
    private function sentences(string $text): array
    {
        // Keep the full stop in "Mr. Shah", "e.g." and "No. 4" from ending a sentence.
        $text = preg_replace(['/\b(Mr|Mrs|Ms|Dr)\./u', '/\be\.g\./iu', '/\bi\.e\./iu', '/\b([ap])\.m\./iu', '/\bNo\.\s?(?=\d)/u'], ['$1', 'eg', 'ie', '$1m', 'No '], $text) ?? $text;

        $parts = preg_split('/(?<=[.!?])["\')\]]*\s+|\n+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $sentences = [];
        foreach ($parts as $part) {
            foreach ($this->splitLong(trim($part)) as $piece) {
                if ($piece !== '') {
                    $sentences[] = $piece;
                }
            }
        }

        return $sentences;
    }

    /** Break up run-on sentences ("…the boiler stopped, I tried resetting it but it keeps flashing…"). @return list<string> */
    private function splitLong(string $sentence): array
    {
        if ($this->wordCount($sentence) <= self::LONG_SENTENCE) {
            return [$sentence];
        }

        $clauseStart = '(?:and\s+|but\s+|so\s+|also\s+|then\s+|plus\s+)?(?:i|i\'m|i\'ve|i\'d|i\'ll|it|it\'s|its|we|we\'re|we\'ve|they|they\'re|he|she|there|there\'s|the|my|our|this|that|can|could|would|will|please|also|now|when|if)\b';
        $pieces = preg_split('/[,;:]\s+(?='.$clauseStart.')|\s+[-–]\s+/iu', $sentence, -1, PREG_SPLIT_NO_EMPTY) ?: [$sentence];

        // Texts with no punctuation at all: split before joining words and new clauses.
        $joins = '(?:but|also|plus|and also|and then|as well as that|and (?:it|it\'s|its|i|i\'m|i\'ve|there\'s|they|they\'re|we|we\'re|he|she|my|now)|there\'s|there is|there are)\s';

        $out = [];
        foreach ($pieces as $piece) {
            if ($this->wordCount($piece) > self::LONG_SENTENCE) {
                $more = preg_split('/\s+(?='.$joins.')/iu', $piece, -1, PREG_SPLIT_NO_EMPTY) ?: [$piece];
                array_push($out, ...$more);
            } else {
                $out[] = $piece;
            }
        }

        // Fold tiny leftovers back into the piece before them.
        $merged = [];
        foreach ($out as $piece) {
            $piece = trim($piece);
            if ($merged !== [] && $this->wordCount($piece) < 4) {
                $merged[count($merged) - 1] .= ', '.$piece;
            } else {
                $merged[] = $piece;
            }
        }

        return $merged;
    }

    private function stripFillers(string $sentence): string
    {
        $s = trim($sentence);
        for ($i = 0; $i < 6; $i++) {
            $next = preg_replace(self::FILLER_START, '', $s, 1) ?? $s;
            if ($next === $s) {
                break;
            }
            $s = trim($next);
        }
        $s = preg_replace(self::FILLER_END, '$1', $s) ?? $s;

        return preg_replace('/^[\s,;:\-–]+|[\s,;:\-–]+$/u', '', $s) ?? $s;
    }

    private function isPleasantry(string $sentence): bool
    {
        if ($this->wordCount($sentence) < 2 && ! str_contains($sentence, '£')) {
            return true;
        }

        return preg_match(self::PLEASANTRY, $sentence) === 1
            && $this->wordCount($sentence) <= 8
            && ! preg_match(self::PROBLEM, $sentence)
            && ! preg_match(self::MONEY, $sentence)
            && ! preg_match(self::STRONG_ASK, $sentence);
    }

    private function score(string $sentence, int $position): int
    {
        $score = 0;
        $score += preg_match(self::PROBLEM, $sentence) ? 3 : 0;
        $score += preg_match(self::MONEY, $sentence) ? 3 : 0;
        $score += preg_match(self::NOTICE, $sentence) ? 4 : 0;
        $score += preg_match(self::REQUEST, $sentence) ? 2 : 0;
        $score += preg_match(self::COMPLAINT, $sentence) ? 2 : 0;
        $score += preg_match(self::FIXTURES, $sentence) ? 1 : 0;
        $score += $this->dates($sentence) !== [] ? 2 : 0;
        $score += $this->sentenceHazards($sentence) !== [] ? 4 : 0;
        $score += preg_match(self::VULNERABLE, $sentence) ? 2 : 0;
        $score += preg_match(self::PETS, $sentence) ? 2 : 0;
        $score -= $this->wordCount($sentence) < 4 ? 2 : 0;
        $score += $position === 0 ? 1 : 0;   // the first real sentence usually says what it is about

        return $score;
    }

    /**
     * The sentence that says what they want: a question or request, preferring firm asks and later ones.
     *
     * @param  list<array{i: int, text: string, score: int, question: bool}>  $candidates
     * @return array{i: int, text: string, score: int, question: bool}|null
     */
    private function pickAsk(array $candidates): ?array
    {
        $best = null;
        $bestScore = 0;
        $count = count($candidates);

        foreach ($candidates as $n => $c) {
            if (! preg_match(self::REQUEST, $c['text']) && ! $c['question']) {
                continue;
            }
            if ($this->wordCount($c['text']) < 3) {
                continue;
            }
            $s = 1;
            $s += $c['question'] ? 3 : 0;
            $s += preg_match(self::STRONG_ASK, $c['text']) ? 2 : 0;
            $s += $n >= $count * 2 / 3 ? 1 : 0;
            $s += preg_match(self::PROBLEM, $c['text']) || preg_match(self::FIXTURES, $c['text']) ? 1 : 0;
            if ($s >= $bestScore) {
                $best = $c;
                $bestScore = $s;
            }
        }

        return $bestScore >= 3 ? $best : null;
    }

    /**
     * Up to five sentences that matter most, in the order the tenant wrote them.
     *
     * @param  list<array{i: int, text: string, score: int, question: bool}>  $candidates
     * @return list<array{i: int, text: string, score: int, question: bool}>
     */
    private function pickPoints(array $candidates, ?int $askIndex, bool $short): array
    {
        $pool = array_values(array_filter($candidates, fn ($c) => $c['i'] !== $askIndex));

        if ($short) {
            return array_slice($pool, 0, self::MAX_POINTS);
        }

        $ranked = $pool;
        usort($ranked, fn ($a, $b) => [$b['score'], $a['i']] <=> [$a['score'], $b['i']]);
        $chosen = array_slice(array_values(array_filter($ranked, fn ($c) => $c['score'] >= 2)), 0, self::MAX_POINTS);

        // Always give at least two points when there are two to give.
        foreach ($ranked as $c) {
            if (count($chosen) >= min(2, count($pool))) {
                break;
            }
            if (! in_array($c, $chosen, true)) {
                $chosen[] = $c;
            }
        }

        usort($chosen, fn ($a, $b) => $a['i'] <=> $b['i']);

        return $chosen;
    }

    private function asPoint(string $text, bool $question = false): string
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $cut = count($words) > self::LONG_SENTENCE;   // a few words over is kept whole
        if ($cut) {
            $words = array_slice($words, 0, self::POINT_WORDS);
        }

        $s = preg_replace('/[\s,;:\-–.!?]+$/u', '', implode(' ', $words)) ?? '';
        // Shouting is hard to read: "RIDICULOUS" becomes "ridiculous" (short forms like ASAP stay).
        $s = preg_replace_callback('/\b[A-Z]{4,}\b/u', fn ($w) => in_array($w[0], ['ASAP', 'EICR', 'HMO', 'PAT', 'DSS'], true) ? $w[0] : mb_strtolower($w[0]), $s) ?? $s;
        $s = mb_strtoupper(mb_substr($s, 0, 1)).mb_substr($s, 1);

        if ($cut) {
            return $s.'…';
        }

        return $s.($question || str_ends_with(trim($text), '?') ? '?' : '.');
    }

    private function wordCount(string $text): int
    {
        return count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }

    private function firstName(?string $name): ?string
    {
        $first = trim(explode(' ', trim((string) $name))[0] ?? '');

        if ($first === '') {
            return null;
        }

        // "sarah" or "SARAH" becomes "Sarah"; "O'Neill" stays as written.
        return in_array($first, [mb_strtolower($first), mb_strtoupper($first)], true) ? mb_convert_case($first, MB_CASE_TITLE) : $first;
    }

    // ---------------------------------------------------------------- signals

    /**
     * Safety risks, each with how fast it needs a response.
     *
     * @param  list<string>  $sentences
     * @return array<string, 'emergency'|'urgent'|'note'>
     */
    public function hazards(string $body, array $sentences = [], ?CarbonInterface $when = null): array
    {
        $sentences = $sentences === [] ? $this->sentences($body) : $sentences;
        $winter = in_array(($when ?? CarbonImmutable::now())->month, [10, 11, 12, 1, 2, 3, 4], true);
        $vulnerable = preg_match(self::VULNERABLE, $body) === 1;

        $found = [];
        foreach ($sentences as $sentence) {
            foreach ($this->sentenceHazards($sentence, $winter, $vulnerable) as $key => $level) {
                $found[$key] = ($found[$key] ?? null) === 'emergency' ? 'emergency' : $level;
            }
        }

        // No heating and no hot water together is an emergency in any season.
        if (($found['heating'] ?? null) === 'urgent' && preg_match('/\bheating\b/iu', $body) && preg_match('/\bhot water\b/iu', $body) && preg_match(self::NO_HEAT, $body)) {
            $found['heating'] = 'emergency';
        }

        if ($vulnerable) {
            $found['vulnerable'] = 'note';
        }

        return $found;
    }

    /** @return array<string, 'emergency'|'urgent'> */
    private function sentenceHazards(string $s, bool $winter = true, bool $vulnerable = false): array
    {
        $found = [];
        if (preg_match(self::GAS, $s)) {
            $found['gas'] = 'emergency';
        }
        if (preg_match(self::FIRE, $s)) {
            $found['fire'] = 'emergency';
        }
        if (preg_match(self::ELECTRIC_EMERGENCY, $s)) {
            $found['electric'] = 'emergency';
        } elseif (preg_match(self::ELECTRIC, $s)) {
            $found['electric'] = 'urgent';
        }
        if (preg_match(self::WATER_EMERGENCY, $s)) {
            $found['water'] = 'emergency';
        } elseif (preg_match(self::WATER, $s) && ! preg_match(self::TAPS, $s)) {
            $found['water'] = 'urgent';   // a dripping tap is a routine repair
        }
        if (preg_match(self::HEATING, $s)) {
            $found['heating'] = preg_match(self::NO_HEAT, $s) && ($winter || $vulnerable) ? 'emergency' : 'urgent';
        }
        if (preg_match(self::SECURITY_EMERGENCY, $s)) {
            $found['security'] = 'emergency';
        } elseif (preg_match(self::SECURITY, $s)) {
            $found['security'] = 'urgent';
        }
        if (preg_match(self::DAMP, $s)) {
            $found['damp'] = 'urgent';
        }
        if (preg_match(self::STRUCTURE_EMERGENCY, $s)) {
            $found['structure'] = 'emergency';
        } elseif (preg_match(self::STRUCTURE, $s)) {
            $found['structure'] = 'urgent';
        }
        if (preg_match(self::ALARM, $s)) {
            $found['alarm'] = 'urgent';
        }
        if (preg_match(self::PESTS, $s)) {
            $found['pests'] = 'urgent';
        }

        return $found;
    }

    /**
     * What the message is about, strongest first.
     *
     * @param  list<string>  $sentences
     * @return array<string, int>
     */
    private function topics(string $body, array $sentences, int $hazardCount): array
    {
        $count = fn (string $pattern) => preg_match_all($pattern, $body);
        $questions = 0;
        foreach ($sentences as $s) {
            $questions += preg_match(self::QUESTION, trim($s)) ? 1 : 0;
        }

        $scores = [
            'notice' => 4 * $count(self::NOTICE),
            'repair' => 2 * $count(self::PROBLEM) + 3 * $hazardCount + min(3, $count(self::FIXTURES)),
            'money' => 3 * $count(self::MONEY_AMOUNT_WORDS) + 2 * $count(self::MONEY_STRONG) + $count(self::MONEY_WEAK),
            'complaint' => 2 * $count(self::COMPLAINT),
            // Asking permission (a pet, a guest, decorating) is a question even with "I'd pay for damage" in it.
            'question' => $questions + (preg_match(self::PETS, $body) && preg_match(self::REQUEST, $body) ? 4 : 0),
        ];

        // A repair needs a broken thing, not just a mention of the kitchen.
        if ($count(self::PROBLEM) === 0 && $hazardCount === 0) {
            $scores['repair'] = 0;
        }

        $scores = array_filter($scores);
        // Highest first; on a tie, the order above wins.
        $order = array_flip(['notice', 'repair', 'money', 'complaint', 'question']);
        uksort($scores, fn ($a, $b) => [$scores[$b], $order[$a]] <=> [$scores[$a], $order[$b]]);

        return $scores;
    }

    /** @param array<string, string> $hazards */
    private function repairCategory(string $body, array $hazards = []): string
    {
        // A safety risk decides the trade: water through the light is a plumber's job first.
        $byHazard = ['gas' => 'heating', 'water' => 'plumbing', 'heating' => 'heating', 'electric' => 'electrics', 'damp' => 'damp', 'security' => 'doors_windows', 'structure' => 'structure', 'pests' => 'pests', 'alarm' => 'electrics'];
        $worst = array_keys($hazards, 'emergency', true)[0] ?? array_key_first($hazards);
        if ($worst !== null && isset($byHazard[$worst])) {
            return $byHazard[$worst];
        }

        $map = [
            'heating' => '/\b(?:boiler|heating|radiators?|hot water|thermostat)\b/iu',
            'plumbing' => '/\b(?:taps?|toilet|loo|sink|shower|bath|pipes?|drains?|plumbing|water pressure|blocked|leak(?:s|ing)?)\b/iu',
            'electrics' => '/\b(?:sockets?|lights?|bulbs?|fuses?|fuse ?box|tripp(?:ed|ing)|power|electric(?:s|ity|al)?|switch(?:es)?|wiring)\b/iu',
            'damp' => self::DAMP,
            'appliances' => '/\b(?:washing machine|washer|dryer|fridge|freezer|oven|hob|cooker|dishwasher|microwave|extractor)\b/iu',
            'doors_windows' => '/\b(?:doors?|windows?|locks?|keys?|handles?|glass|latch|letterbox)\b/iu',
            'structure' => '/\b(?:ceiling|walls?|floor(?:boards)?|roof|cracks?|stairs|banister)\b/iu',
            'pests' => self::PESTS,
            'outside' => '/\b(?:garden|fence|gutters?|bins?|path|gate|shed|patio|balcony)\b/iu',
            'furniture' => '/\b(?:bed|mattress|sofa|wardrobe|chairs?|table|desk|drawers|shelf|shelves)\b/iu',
            'internet' => '/\b(?:wi-?fi|internet|broadband|router)\b/iu',
        ];

        $best = 'other';
        $bestCount = 0;
        foreach ($map as $category => $pattern) {
            $n = preg_match_all($pattern, $body);
            if ($n > $bestCount) {
                $best = $category;
                $bestCount = $n;
            }
        }

        return array_key_exists($best, Catalog::REPAIR_CATEGORIES) ? $best : 'other';
    }

    private function complaintCategory(string $body): string
    {
        $map = [
            'noise' => '/\b(?:noise|noisy|loud|music|party|parties|shouting|banging)\b/iu',
            'sharers' => '/\b(?:flat ?mates?|house ?mates?|room ?mates?|sharers?)\b/iu',
            'cleanliness' => '/\b(?:dirty|clean(?:ing)?|mess(?:y)?|rubbish|bins?|washing up|hygiene)\b/iu',
            'money' => self::MONEY,
            'service' => '/\b(?:ignored|ignoring|no ?one|nobody|not (?:replied|answered|heard)|haven\'?t heard|no reply|no response|waiting)\b/iu',
            'safety' => '/\b(?:unsafe|not safe|dangerous|scared|threat(?:ened|ening)?|harass(?:ed|ment|ing))\b/iu',
        ];

        $best = 'other';
        $bestCount = 0;
        foreach ($map as $category => $pattern) {
            $n = preg_match_all($pattern, $body);
            if ($n > $bestCount) {
                $best = $category;
                $bestCount = $n;
            }
        }

        return array_key_exists($best, Catalog::COMPLAINT_CATEGORIES) ? $best : 'other';
    }

    private function tone(string $body): string
    {
        $caps = preg_match_all('/\b[A-Z]{4,}\b/u', preg_replace('/\b(?:ASAP|WIFI|EICR|EPC|HMO|DSS)\b/u', '', $body) ?? $body);
        $upset = preg_match_all(self::UPSET, $body) + ($caps >= 2 ? 1 : 0);

        return match (true) {
            $upset >= 2 || ($upset === 1 && preg_match(self::COMPLAINT, $body) === 1) => 'upset',
            preg_match(self::WORRIED, $body) === 1 => 'worried',
            preg_match(self::HAPPY, $body) === 1 && ! preg_match(self::PROBLEM, $body) => 'happy',
            default => 'calm',
        };
    }

    /** @param array<string, string> $hazards */
    private function priority(array $hazards, string $body, string $topic): string
    {
        $levels = array_values(array_diff_key($hazards, ['vulnerable' => true]));

        return match (true) {
            in_array('emergency', $levels, true) => 'emergency',
            in_array('urgent', $levels, true) => 'urgent',
            $topic === 'repair' && preg_match(self::URGENT_WORDS, $body) === 1 => 'urgent',
            preg_match(self::NO_RUSH, $body) === 1 => 'low',
            default => 'routine',
        };
    }

    private function urgency(string $priority, string $body, string $topic, bool $hasAsk, string $tone): string
    {
        return match (true) {
            in_array($priority, ['emergency', 'urgent'], true) => 'high',
            preg_match(self::URGENT_WORDS, $body) === 1 => 'high',
            $priority === 'low',
            ! $hasAsk && in_array($topic, ['other', 'question'], true),
            ! $hasAsk && $tone === 'happy' => 'low',
            default => 'normal',
        };
    }

    /** Amounts of money mentioned, in the order found. @return list<array{pence: int, label: string}> */
    public function money(string $text): array
    {
        preg_match_all(self::MONEY_AMOUNT, $text, $matches, PREG_SET_ORDER);

        $found = [];
        foreach ($matches as $m) {
            $number = ($m[1] ?? '') !== '' ? $m[1] : ($m[3] ?? '');
            $pence = Money::parse(str_replace(',', '', $number));
            if ($pence === null || $pence <= 0) {
                continue;
            }
            if (! empty($m[2])) {
                $pence *= 1000;   // "£1.2k"
            }
            $found[$pence] = ['pence' => $pence, 'label' => Money::format($pence)];
        }

        return array_slice(array_values($found), 0, 6);
    }

    /** @param list<string> $amounts @return list<array{pence: int, label: string}> */
    private function moneyFromStrings(array $amounts): array
    {
        $found = [];
        foreach ($amounts as $amount) {
            foreach ($this->money(str_contains($amount, '£') ? $amount : '£'.$amount) as $m) {
                $found[$m['pence']] = $m;
            }
        }

        return array_slice(array_values($found), 0, 6);
    }

    /** Days, dates and times mentioned, in the order they appear. @return list<string> */
    public function dates(string $text): array
    {
        $months = self::MONTHS;
        $weekdays = self::WEEKDAYS;
        $patterns = [
            "/\b(?:today|tonight|tomorrow|yesterday|this (?:morning|afternoon|evening|week|weekend|month)|next (?:week|month|weekend|{$weekdays})|last (?:week|month|night|weekend|{$weekdays})|end of (?:the|this|next) (?:month|week)|(?:at|over) the weekend|the other day)\b/iu",
            "/\b{$weekdays}s?\b/iu",
            "/\b\d{1,2}(?:st|nd|rd|th)?\s+(?:of\s+)?(?:{$months})\b/iu",
            "/\b(?:{$months})\s+\d{1,2}(?:st|nd|rd|th)?\b/iu",
            "/\b(?:the )?(?:start|beginning|middle|end) of (?:{$months}|the month|this month|next month|the week|this week|next week)\b/iu",
            '/\b\d{1,2}(?:st|nd|rd|th)\b(?!\s+(?:time|floor|attempt|try|go|room|flat|house|person|one)\b)/iu',
            '/\b\d{1,2}\/\d{1,2}(?:\/\d{2,4})?\b/u',
            '/\b\d{1,2}(?:[:.]\d{2})?\s?(?:am|pm)\b/iu',
            '/\b(?:for|in|over|after) (?:a|one|two|three|four|five|six|seven|eight|nine|ten|\d+) (?:days?|weeks?|months?)\b/iu',
        ];

        $hits = [];
        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $text, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[0] as [$match, $offset]) {
                    $hits[] = [$offset, strlen($match), $match];
                }
            }
        }
        usort($hits, fn ($a, $b) => [$a[0], $b[1]] <=> [$b[0], $a[1]]);

        $found = [];
        $end = -1;
        foreach ($hits as [$offset, $length, $match]) {
            if ($offset < $end) {
                continue;   // inside a longer match ("15th" in "15th of March")
            }
            $end = $offset + $length;
            $label = preg_replace_callback("/\b(?:{$weekdays}s?|{$months})\b/iu", fn ($w) => mb_convert_case($w[0], MB_CASE_TITLE), $match) ?? $match;
            $found[mb_strtolower($label)] = $label;
        }

        return array_slice(array_values($found), 0, 8);
    }

    /**
     * Short "good to know" notes about the rules, from the words used.
     * A guide, not legal advice; the Guide page has the detail.
     *
     * @return list<array{key: string, text: string}>
     */
    public function hints(string $body, string $topic): array
    {
        $rules = [
            'pets' => [
                fn () => preg_match(self::PETS, $body) && preg_match(self::REQUEST, $body),
                'Pet request: reply in writing within 28 days. You can only say no for a good reason.',
            ],
            'notice' => [
                fn () => $topic === 'notice' || preg_match(self::NOTICE, $body),
                "Tenants usually have to give at least 2 months' notice in writing to leave.",
            ],
            'rent_rise' => [
                fn () => preg_match('/\b(?:rent (?:increase|rise|going up|go up|went up|review)|increas(?:e|ing) (?:the|my|our) rent|put (?:the|my|our) rent up|raise (?:the|my|our) rent)\b/iu', $body),
                "Rent can only go up once a year, with a Section 13 notice giving 2 months' warning.",
            ],
            'deposit' => [
                fn () => preg_match('/\bdeposit\b/iu', $body),
                'Deposits must be protected within 30 days, and paid back within 10 days of agreeing the amount.',
            ],
            'access' => [
                fn () => preg_match('/\b(?:come in(?:to)? (?:my|the) (?:room|flat)|let (?:yourself|themselves|himself|herself) in|without (?:asking|notice|telling|permission)|enter(?:ed)? (?:my|the) (?:room|flat)|inspection|walked in)\b/iu', $body),
                "Give at least 24 hours' notice in writing before visiting, unless it's an emergency.",
            ],
            'damp' => [
                fn () => preg_match(self::DAMP, $body),
                'Damp or mould: inspect soon, find the cause and keep a record of what you did.',
            ],
            'benefits' => [
                fn () => preg_match('/\b(?:universal credit|housing benefit|benefits|dss|local housing allowance)\b/iu', $body),
                "You can't turn someone down or treat them worse because they get benefits or have children.",
            ],
        ];

        $hints = [];
        foreach ($rules as $key => [$test, $text]) {
            if ($test()) {
                $hints[] = ['key' => $key, 'text' => $text];
            }
        }

        return array_slice($hints, 0, 2);
    }

    /**
     * Ready-made replies in plain, friendly words. Safety advice comes first.
     *
     * @param  array<string, string>  $hazards
     * @return list<array{label: string, text: string}>
     */
    public function replies(string $topic, array $hazards, ?string $name, string $landlord, string $urgency, bool $hasAsk = true, string $tone = 'calm', array $hintKeys = []): array
    {
        $hi = $name ? "Hi {$name}," : 'Hi there,';
        $sign = $landlord !== '' ? "\n{$landlord}" : '';
        $when = $urgency === 'high' ? 'today' : 'within 2 days';
        $replies = [];

        $safety = match (true) {
            isset($hazards['gas']) => "{$hi} please open the windows, turn the gas off at the meter if you can, don't use switches or flames, go outside and call the gas emergency line on 0800 111 999 now. Then let me know you're safe.",
            isset($hazards['fire']) => "{$hi} if there is any fire or smoke, get everyone out and call 999 first. Then let me know you're safe.",
            ($hazards['electric'] ?? null) === 'emergency' => "{$hi} please don't touch it. If it's safe, switch the power off at the fuse box. I'm arranging an electrician now. If there is smoke or fire, call 999.",
            ($hazards['water'] ?? null) === 'emergency' => "{$hi} thanks for telling me straight away. If you can, turn the water off at the stopcock (often under the kitchen sink) and keep away from wet sockets and lights. I'm arranging a plumber now.",
            ($hazards['security'] ?? null) === 'emergency' => "{$hi} sorry, that sounds worrying. I'm arranging a locksmith now. If someone has broken in or you feel unsafe, please call 999.",
            ($hazards['structure'] ?? null) === 'emergency' => "{$hi} please keep everyone away from that area. I'm arranging for someone to make it safe now.",
            default => null,
        };
        if ($safety) {
            $replies[] = ['label' => 'Safety first', 'text' => $safety.$sign];
        }

        $main = match (true) {
            $safety !== null => null,   // in an emergency, the safety steps are the reply
            isset($hazards['heating']) => ['Book an engineer', "{$hi} sorry about the heating and hot water. I'm booking an engineer as soon as possible and will text you a time {$when}. Does the boiler show an error code or a light?"],
            isset($hazards['damp']) => ['Arrange an inspection', "{$hi} thanks for telling me about the damp. Could you send me a few photos? I'll arrange for someone to inspect it and find the cause."],
            $topic === 'repair' => ['Arrange a repair', "{$hi} sorry about the problem. I'll book someone to come and look. Which days and times suit you this week?"],
            in_array('pets', $hintKeys, true) => ['About the pet', "{$hi} thanks for asking, and for the details. I'll think it over and reply in writing soon."],
            $topic === 'money' => ['About the payment', "{$hi} thanks for letting me know about the payment. I'll check my records and confirm what I've received."],
            $topic === 'notice' => ['About moving out', "{$hi} thanks for letting me know. I'll check the notice dates and send you the details for moving out and getting your deposit back."],
            $topic === 'complaint' => ['Say sorry and look into it', "{$hi} I'm sorry you've had this problem, and thank you for telling me. I'm looking into it and will update you {$when}."],
            $topic === 'question' => ['Answer soon', "{$hi} thanks for asking. Let me check and I'll get back to you {$when}."],
            default => null,
        };
        if ($main) {
            $replies[] = ['label' => $main[0], 'text' => $main[1].$sign];
        }

        if ($safety === null && $topic === 'repair' && ! isset($hazards['damp']) && ! isset($hazards['heating'])) {
            $replies[] = ['label' => 'Ask for a photo', 'text' => "{$hi} could you send me a photo or a short video of it, please? It helps me send the right person.".$sign];
        }

        $replies[] = $tone === 'happy' && ! $hasAsk
            ? ['label' => "Say you're welcome", 'text' => "{$hi} you're welcome, and thanks for letting me know.".$sign]
            : ['label' => "Say you've seen it", 'text' => "{$hi} thanks for your message. I've read it and I'll get back to you {$when}.".$sign];

        return array_slice($replies, 0, 3);
    }

    /** Claude writes [name] and [me]; put the real names in here so they are never sent out. */
    private function fillReply(string $reply, ?string $name, string $landlord): string
    {
        $reply = str_replace('[name]', $name ?? '', $reply);
        $reply = preg_replace('/\b(Hi|Hello|Dear)\s+,/u', '$1,', $reply) ?? $reply;
        $reply = str_replace('[me]', $landlord, $reply);

        return trim(preg_replace('/[ \t]+\n/u', "\n", $reply) ?? $reply);
    }

    /** @param array<string, int> $order */
    private function higher(array $order, string $a, string $b): string
    {
        return ($order[$b] ?? -1) > ($order[$a] ?? -1) ? $b : $a;
    }
}
