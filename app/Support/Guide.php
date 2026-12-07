<?php

namespace App\Support;

/**
 * The landlord guide in the admin: the rules that matter for letting rooms and
 * homes in England, in plain words, with what to do next. Checked against
 * GOV.UK and council guidance on 6 December 2026, and the lodgers topic on
 * 7 December 2026. A guide, not legal advice: the law changes, so check the
 * official links before acting on anything big.
 */
final class Guide
{
    public const CHECKED = '6 December 2026';

    public const TOPICS = [
        'renters-rights-act' => [
            'title' => "The Renters' Rights Act",
            'icon' => 'scale',
            'short' => 'Since 1 May 2026 every tenancy rolls on month to month, Section 21 "no-fault" notices have ended, and there are new rules on rent rises, pets and fairness.',
            'points' => [
                'Section 21 "no-fault" notices no longer work. To end a tenancy you need a legal reason (a "ground"), such as selling, moving in, or serious rent arrears.',
                'Every tenancy is now "periodic": it rolls on with no end date. Tenants can leave by giving 2 months\' notice.',
                'Rent can go up once a year, using Form 4A (a Section 13 notice) with at least 2 months\' notice.',
                'Every tenant with a written tenancy from before 1 May 2026 should have had the government\'s Information Sheet by 31 May 2026.',
                'Pet requests must be answered within 28 days, and you cannot say no without a good reason.',
                'You cannot turn people away for having children or receiving benefits, or accept offers above the advertised rent.',
            ],
            'sections' => [
                ['heading' => 'What changed on 1 May 2026', 'body' => "Assured shorthold tenancies became assured periodic tenancies. There are no fixed terms any more: a tenancy carries on until the tenant gives notice or the landlord uses one of the legal grounds to end it.\n\nRent review clauses in old agreements stopped counting. Rent now goes up through the Section 13 process instead (see Putting the rent up)."],
                ['heading' => 'The Information Sheet', 'body' => "The government's \"Renters' Rights Act Information Sheet 2026\" had to be given to tenants with written tenancies by 31 May 2026. Give the document itself, printed or attached to an email. A link to it on its own doesn't count.\n\nIf anyone hasn't had it, give it to them now. Councils can fine up to £7,000 for not doing it. The tenancy pages show who still needs it."],
                ['heading' => 'Fines and enforcement', 'body' => 'Councils have had stronger powers since 27 December 2025, including fines of up to £7,000, and up to £40,000 for serious or repeated breaches. In some cases tenants can also claim back rent through a rent repayment order.'],
                ['heading' => 'What happens next', 'body' => "The landlord database opens on 15 December 2026, region by region. A landlord ombudsman is expected around 2028. Awaab's Law (strict deadlines for damp, mould and emergencies) has no start date for private landlords yet: the consultation closes on 18 December 2026. The Decent Homes Standard will apply to private rented homes from 2035."],
                ['heading' => 'Lodgers are different', 'body' => 'These rules are for tenants. A lodger lives in your own home, shares your kitchen, bathroom or living room, and has far fewer rights. See Lodgers.'],
            ],
            'actions' => [
                'Check every tenant has been given the Information Sheet.',
                'Don\'t serve Section 21 notices: they no longer work.',
                'Use Form 4A for any rent rise, at least 2 months before it starts.',
            ],
            'links' => [
                ['label' => "Renters' Rights Act: an overview for landlords (GOV.UK)", 'url' => 'https://www.gov.uk/guidance/renters-rights-act-an-overview-for-landlords'],
                ['label' => "The Renters' Rights Act Information Sheet 2026 (GOV.UK)", 'url' => 'https://www.gov.uk/government/publications/the-renters-rights-act-information-sheet-2026'],
                ['label' => "Guide to the Renters' Rights Act (GOV.UK)", 'url' => 'https://www.gov.uk/government/publications/guide-to-the-renters-rights-act/guide-to-the-renters-rights-act'],
                ['label' => 'Implementing the Act: the roadmap (GOV.UK)', 'url' => 'https://www.gov.uk/government/publications/renters-rights-act-2025-implementation-roadmap/implementing-the-renters-rights-act-2025-our-roadmap-for-reforming-the-private-rented-sector'],
            ],
            'related' => ['lodgers', 'rent-increases', 'ending-tenancies', 'pets', 'fair-letting'],
        ],

        'lodgers' => [
            'title' => 'Lodgers',
            'icon' => 'bed-double',
            'checked' => '7 December 2026',     // added after the rest; the others use CHECKED
            'short' => 'A lodger rents a room in the home you live in. Lodgers have far fewer rights than tenants: the Renters\' Rights Act rules for tenants don\'t cover them.',
            'points' => [
                'A lodger lives in your own home and shares a kitchen, bathroom or living room with you or your family. If you don\'t live there, the people renting rooms are almost always tenants, whatever their agreement calls them.',
                'Lodgers don\'t have assured tenancies, so the Renters\' Rights Act rules for tenants don\'t apply to them. There are no Section 8 notices and no Form 4A.',
                'To end the agreement, give "reasonable notice": usually one rent period, so a month if they pay monthly. You don\'t need a court order.',
                'The rent is what you both agree, and a lodger has no right to challenge it. Agree any rise in writing before it starts.',
                'You don\'t have to protect a lodger\'s deposit in a scheme. The Tenant Fees Act still applies: no fees, a deposit of no more than 5 weeks\' rent, and a holding deposit of no more than 1 week\'s rent.',
                'You can include bills in a lodger\'s rent. If you charge for gas or electricity separately, you can\'t charge more than you paid.',
            ],
            'sections' => [
                ['heading' => 'Lodger or tenant?', 'body' => "It depends on who lives there, not on what the agreement calls it.\n\nShares your home: you or your family live there and share a kitchen, bathroom or living room with them. They are an \"excluded occupier\", with the fewest rights.\n\nLives in your home but shares nothing: for example, a self-contained part of your house. They have \"basic protection\".\n\nYou don't live there: they are almost always a tenant, with the full rights in the Renters' Rights Act, even if the agreement says \"lodger\" or \"licence\"."],
                ['heading' => 'Two things to watch in a family', 'body' => "In a purpose-built block of flats, such as a former council block, you must live in the same flat. Living in another flat in the block doesn't count.\n\nIf a relative lives in the home but the owner doesn't, the lodger rules may not apply, and the person renting the room could be a full tenant. Get advice before relying on them."],
                ['heading' => 'When it ends', 'body' => "A lodger who shares your home: give reasonable notice, usually one rent period. It doesn't have to be in writing, but write it down anyway. When the notice runs out you can change the lock on their room, even if their things are still inside, but you must let them collect their belongings. Never use or threaten force.\n\nA lodger with basic protection: give a written notice to quit of at least 4 weeks. If they don't leave, you need a court order.\n\nA lodger who wants to leave gives the notice in your agreement: usually 4 weeks if they pay weekly, or a month if they pay monthly."],
                ['heading' => 'Tax and council tax', 'body' => "The Rent a Room scheme lets you earn up to £7,500 a year tax-free from letting furnished rooms in your own home, or £3,750 if you share the income with someone else. It can't be used for a home split into separate flats, and if you use it you can't claim expenses.\n\nThe council tax stays yours, but you can include part of it in the rent. If you lived on your own, tell the council: the single person discount usually ends when a lodger moves in.\n\nHaving more than one lodger at a time can mean Capital Gains Tax when you sell the home. Ask an accountant."],
                ['heading' => 'Safety', 'body' => "You're still responsible for keeping the home safe and in good repair. A lodger who pays rent makes you a landlord for gas safety, so you need a gas safety check every year by a Gas Safe registered engineer.\n\nThe rules on electrical reports every 5 years and on alarms don't cover a lodger who shares your home. Keep the electrics safe and fit smoke and carbon monoxide alarms anyway.\n\nWith 3 or more lodgers, your home may count as a shared house (an HMO) and need a licence. See Shared flats and licences in Wandsworth."],
            ],
            'actions' => [
                'Write a short lodger agreement: the rent, what it includes (such as bills), the deposit, the notice period and the house rules.',
                'Check the lodger\'s right to rent before they move in, just as you would for a tenant.',
                'Book the yearly gas safety check and keep the certificate.',
            ],
            'links' => [
                ['label' => 'Rent a room in your home (GOV.UK)', 'url' => 'https://www.gov.uk/rent-room-in-your-home'],
                ['label' => 'Renting a room in someone\'s home: lodgers (GOV.UK)', 'url' => 'https://www.gov.uk/renting-a-room-in-someones-home-lodgers'],
                ['label' => 'Rent a Room Scheme helpsheet HS223 (GOV.UK)', 'url' => 'https://www.gov.uk/government/publications/rent-a-room-for-traders-hs223-self-assessment-helpsheet'],
                ['label' => 'Gas safety for landlords, including lodgers (HSE)', 'url' => 'https://www.hse.gov.uk/gas/domestic/faqlandlord.htm'],
            ],
            'related' => ['renters-rights-act', 'deposits', 'right-to-rent', 'tax'],
        ],

        'rent-increases' => [
            'title' => 'Putting the rent up',
            'icon' => 'trending-up',
            'short' => 'Once a year, with Form 4A and at least 2 months\' notice. Tenants can ask a tribunal to check it.',
            'points' => [
                'Rent can go up no more than once every 12 months.',
                'Use Form 4A (a Section 13 notice) and give at least 2 months\' notice before the new rent starts.',
                'The new rent should match the market. A tenant who thinks it is too high can ask the First-tier Tribunal to decide.',
                'The tribunal cannot set a rent higher than the one you proposed.',
            ],
            'sections' => [
                ['heading' => 'How to do it', 'body' => "Fill in Form 4A from GOV.UK and give it to the tenant at least 2 months before the new rent starts. Keep a copy and write down the date you gave it.\n\nEach tenancy page in the admin shows the earliest date a new rent could start, based on when the tenancy began or the rent last went up."],
                ['heading' => 'Checking the market', 'body' => "Look at similar rooms nearby. SpareRoom's figures for July to September 2026 put the average room in SW11 at about £1,209 a month, with £1,113 in SW4 and £1,105 in SW18. Rooms let at around £800 are well below that.\n\nA big jump can make good tenants leave. A fair, regular rise is usually better than a large one every few years."],
            ],
            'actions' => [
                'Write down the date of the last rent rise on each tenancy.',
                'Compare each room with similar rooms on SpareRoom before setting a new rent.',
            ],
            'links' => [
                ['label' => "Renters' Rights Act: an overview for landlords (GOV.UK)", 'url' => 'https://www.gov.uk/guidance/renters-rights-act-an-overview-for-landlords'],
            ],
            'related' => ['renters-rights-act', 'fair-letting'],
        ],

        'ending-tenancies' => [
            'title' => 'When a tenancy ends',
            'icon' => 'door-open',
            'short' => 'Tenants can leave with 2 months\' notice. To end one yourself you need a legal ground and the right notice. Only a court can evict.',
            'points' => [
                'Tenants give at least 2 months\' notice.',
                'You can only end a tenancy with a Section 8 notice and a legal ground, such as selling the home, you or close family moving in, or serious rent arrears.',
                'Selling or moving in can\'t be used in the first 12 months of a tenancy, and needs 4 months\' notice.',
                'The rent arrears ground that a court must grant needs at least 3 months\' rent owed, with 4 weeks\' notice.',
                'Never change the locks, cut off services or remove belongings to make someone leave. That is illegal eviction.',
            ],
            'sections' => [
                ['heading' => 'When a tenant gives notice', 'body' => "Reply in writing to confirm the date they leave. Book a check-out visit, take meter readings, and compare the room with the inventory or photos from the start.\n\nAgree any deposit deductions, then return the deposit within 10 days of agreeing the amount. Mark the tenancy as \"notice given\" in the admin so the room shows as coming free on the website."],
                ['heading' => 'If you need the home back', 'body' => "Use a Section 8 notice with the right ground and notice period, then apply to court if the tenant doesn't leave. The rules are detailed and mistakes mean starting again, so talk to a solicitor or a landlord association before serving one."],
                ['heading' => 'Old Section 21 notices', 'body' => 'A Section 21 notice served before 1 May 2026 could only be used to start court action until 31 July 2026 at the latest. They cannot be used now.'],
            ],
            'actions' => [
                'When someone gives notice, record the date on their tenancy page.',
                'Book the check-out visit and get the room ready to advertise.',
            ],
            'links' => [
                ['label' => "Guide to the Renters' Rights Act (GOV.UK)", 'url' => 'https://www.gov.uk/government/publications/guide-to-the-renters-rights-act/guide-to-the-renters-rights-act'],
            ],
            'related' => ['deposits', 'renters-rights-act', 'lodgers'],
        ],

        'deposits' => [
            'title' => 'Deposits',
            'icon' => 'piggy-bank',
            'short' => 'Up to 5 weeks\' rent. Protect it in a government scheme within 30 days, and give the tenant the "prescribed information".',
            'points' => [
                'Most deposits can be no more than 5 weeks\' rent (6 weeks if the rent is £50,000 a year or more).',
                'A holding deposit can be no more than 1 week\'s rent.',
                'Protect the deposit with DPS, TDS or mydeposits within 30 days of receiving it.',
                'Give the tenant the "prescribed information" about where it is protected within the same 30 days.',
                'At the end, return it within 10 days of agreeing the amount. Disagreements go to the scheme\'s free dispute service.',
            ],
            'sections' => [
                ['heading' => 'If a deposit isn\'t protected', 'body' => 'The tenant can claim between 1 and 3 times the deposit, and it becomes much harder to get the home back. The admin reminds you if a deposit is not marked as protected within 30 days.'],
                ['heading' => 'Taking money off', 'body' => 'Only for damage beyond normal wear and tear, rent or bills that are owed, or missing items. Dated photos and an inventory at the start make any disagreement much easier to settle.'],
            ],
            'actions' => [
                'Record the deposit, the scheme and the date protected on each tenancy.',
            ],
            'links' => [
                ['label' => 'Deposit protection schemes and landlords (GOV.UK)', 'url' => 'https://www.gov.uk/deposit-protection-schemes-and-landlords'],
            ],
            'related' => ['ending-tenancies', 'fair-letting', 'lodgers'],
        ],

        'repairs-standards' => [
            'title' => 'Repairs, damp and mould',
            'icon' => 'wrench',
            'short' => 'Keep the home safe and in good repair. Act quickly on damp and mould, especially where there are children or someone vulnerable.',
            'points' => [
                'You are responsible for the structure, heating, hot water, water, drains, gas and electrics.',
                'Damp and mould can seriously harm health. Find and fix the cause, not just the marks.',
                'Awaab\'s Law sets strict deadlines for social landlords. For private landlords there is no start date yet: the consultation closes on 18 December 2026.',
                'The Decent Homes Standard will apply to private rented homes from 2035, enforced by councils.',
                'Give at least 24 hours\' written notice before visiting, except in an emergency.',
            ],
            'sections' => [
                ['heading' => 'How fast to respond', 'body' => "The admin works to these targets, which you can change in Settings:\n\nEmergency (danger, gas, flooding, no heating or hot water in cold weather): make safe within 24 hours.\nUrgent (affects daily life): within 3 days.\nRoutine: within 2 weeks.\nLow: within 4 weeks."],
                ['heading' => 'Damp and mould, step by step', 'body' => "1. Reply the same day and ask for photos.\n2. Visit, or send someone, within a few days.\n3. Find the cause: a leak, poor ventilation, a cold wall, or drying washing indoors.\n4. Fix the cause, then treat the mould.\n5. Check back a few weeks later.\n6. Keep notes and photos at every step. The repair page records it all."],
            ],
            'actions' => [
                'Answer every repair report within the target time, even if it is just to say when someone will come.',
                'Treat any mention of mould with children or someone unwell as urgent.',
            ],
            'links' => [
                ['label' => 'Clampdown on dangerous homes (GOV.UK)', 'url' => 'https://www.gov.uk/government/news/clampdown-on-dangerous-homes-to-protect-more-tenants-and-families'],
            ],
            'related' => ['safety-checks', 'renters-rights-act'],
        ],

        'safety-checks' => [
            'title' => 'Safety certificates and checks',
            'icon' => 'shield-check',
            'short' => 'Gas every year, electrics every 5 years, alarms on move-in day, and copies for the tenants.',
            'points' => [
                'Gas safety check every 12 months by a Gas Safe registered engineer. Give tenants a copy within 28 days, and new tenants a copy before they move in.',
                'Electrical safety report (EICR) at least every 5 years. Give tenants a copy within 28 days, and fix anything urgent within 28 days.',
                'A smoke alarm on every floor, and a carbon monoxide alarm in any room with a boiler, fire or stove. Test them on the first day of each tenancy.',
                'Whole-home lets need an energy certificate (EPC) rated E or better.',
                'The Certificates page keeps every date and reminds you before anything runs out.',
            ],
            'sections' => [
                ['heading' => 'Shared flats need a bit more', 'body' => 'Licensed shared houses usually also need a written fire risk assessment, fire doors and alarms that link together, and sometimes emergency lighting. The licence conditions will say exactly what.'],
            ],
            'actions' => [
                'Upload each certificate on the Certificates page so the expiry dates are tracked.',
            ],
            'links' => [
                ['label' => 'Gas Safe Register: check an engineer', 'url' => 'https://www.gassaferegister.co.uk'],
                ['label' => 'Renting out a property: your responsibilities (GOV.UK)', 'url' => 'https://www.gov.uk/renting-out-a-property'],
            ],
            'related' => ['hmo-licensing', 'energy'],
        ],

        'hmo-licensing' => [
            'title' => 'Shared flats and licences in Wandsworth',
            'icon' => 'key-round',
            'short' => 'In Wandsworth, a home shared by 3 or more people from 2 or more households has needed a licence since 1 July 2025.',
            'points' => [
                'An HMO is a home shared by 3 or more people who are not one family, sharing a kitchen or bathroom.',
                'Wandsworth brought in "additional licensing" across the whole borough on 1 July 2025, so 3- and 4-person shared homes now need a licence too.',
                'Some Wandsworth wards also need a "selective licence" for any rented home, even one let to a single family.',
                'Letting a home that needs a licence without one is a criminal offence, with large fines and possible rent repayment orders.',
                'For ex-council flats, check the lease: the freeholder may need to give written permission before rooms are let separately.',
            ],
            'sections' => [
                ['heading' => 'What it means for room lets', 'body' => "A 3-bedroom flat let room by room to 3 people needs an HMO licence. A 2-bedroom flat shared by 2 people is not an HMO.\n\nUse the licence checker below for each address: it covers HMO, additional and selective licensing."],
                ['heading' => 'What a licensed shared home needs', 'body' => 'Fire safety (alarms, fire doors and a fire risk assessment), enough kitchen and bathroom space, and bedrooms of at least 6.51 square metres for one adult. In a shared home let by the room, you pay the council tax.'],
            ],
            'actions' => [
                'Check every address on the licence checker.',
                'Record each licence on the Certificates page so the renewal date is tracked.',
            ],
            'links' => [
                ['label' => 'Check if you need a property licence (Regulatory Services Partnership)', 'url' => 'https://www.regulatoryservices.london/check-if-you-need-property-licence'],
                ['label' => 'House in multiple occupation licence (GOV.UK)', 'url' => 'https://www.gov.uk/house-in-multiple-occupation-licence'],
            ],
            'related' => ['safety-checks'],
        ],

        'short-lets' => [
            'title' => 'Short lets and Airbnb',
            'icon' => 'calendar-days',
            'short' => 'In London a whole home can be let for short stays for up to 90 nights a year without planning permission. There is no 90-night rule outside London.',
            'points' => [
                'London only: letting a whole home for short stays for more than 90 nights in a calendar year needs planning permission. Airbnb stops whole-home London listings at 90 nights.',
                'A home in Surrey isn\'t limited to 90 nights, but check the mortgage, the insurance and any lease.',
                'A national register of short-term lets in England is planned, expected around March 2027.',
                'Short-stay homes need a fire risk assessment, working alarms, and gas and electrical safety, like any let.',
                'The special tax rules for furnished holiday lets ended in April 2025. Short-let income is now taxed like other rent.',
            ],
            'sections' => [
                ['heading' => 'Keeping calendars in step', 'body' => "Paste each home's Airbnb calendar link into its settings so bookings appear here automatically. Then give Airbnb or Booking.com the availability link from the same page, so a direct booking blocks those dates there too.\n\nThe Bookings page counts nights let in each London home, and warns you as you get close to 90."],
            ],
            'actions' => [
                'Link each short-stay home\'s Airbnb calendar.',
                'Keep a written fire risk assessment for each short-stay home.',
            ],
            'links' => [
                ['label' => 'A registration scheme for short-term lets (GOV.UK)', 'url' => 'https://www.gov.uk/guidance/delivering-a-registration-scheme-for-short-term-lets'],
            ],
            'related' => ['safety-checks', 'tax'],
        ],

        'pets' => [
            'title' => 'Pets',
            'icon' => 'paw-print',
            'short' => 'Answer a tenant\'s written pet request within 28 days. You can only say no for a good reason, explained in writing.',
            'points' => [
                'Tenants can ask in writing to keep a pet.',
                'You must reply within 28 days.',
                'You cannot refuse unreasonably. A good reason could be that the lease of the building forbids pets, or that the home really isn\'t suitable.',
                'If you say no, explain why in writing.',
                'For ex-council flats, check the lease first: many forbid pets without the freeholder\'s permission.',
            ],
            'sections' => [
                ['heading' => 'In a shared flat', 'body' => 'Think about the other tenants too (allergies, noise, shared spaces), and agree some simple rules in writing if you say yes.'],
            ],
            'actions' => [
                'When a pet request comes in, add a job with a date 28 days ahead so it isn\'t missed.',
            ],
            'links' => [
                ['label' => "Renters' Rights Act: an overview for landlords (GOV.UK)", 'url' => 'https://www.gov.uk/guidance/renters-rights-act-an-overview-for-landlords'],
            ],
            'related' => ['renters-rights-act'],
        ],

        'fair-letting' => [
            'title' => 'Fair letting',
            'icon' => 'handshake',
            'short' => 'Advertise a clear rent, accept no offers above it, charge no fees, and don\'t turn people away for having children or receiving benefits.',
            'points' => [
                'Every advert must show the rent. You cannot ask for or accept offers above it.',
                'You cannot refuse someone because they have children or receive benefits. You can still check they can afford the rent.',
                'You cannot ask for large amounts of rent up front.',
                'A holding deposit can be no more than 1 week\'s rent. It goes towards the rent or deposit, or is paid back, unless the person pulls out or gave false information.',
                'No fees for viewings, references or contracts (Tenant Fees Act 2019).',
            ],
            'sections' => [],
            'actions' => [
                'Set each room\'s rent in the admin before advertising it: the website shows that price.',
            ],
            'links' => [
                ['label' => "Guide to the Renters' Rights Act (GOV.UK)", 'url' => 'https://www.gov.uk/government/publications/guide-to-the-renters-rights-act/guide-to-the-renters-rights-act'],
            ],
            'related' => ['rent-increases', 'right-to-rent'],
        ],

        'right-to-rent' => [
            'title' => 'Right to rent checks',
            'icon' => 'id-card',
            'short' => 'Check every adult\'s right to rent before the tenancy starts, and check again before time-limited permission runs out.',
            'points' => [
                'Check the documents (or the Home Office online share code) of every adult who will live there, before the tenancy starts.',
                'Keep a dated copy of what you checked.',
                'If someone has time-limited permission to be in the UK, check again before it ends. The admin reminds you 60 days before.',
                'Fines can reach £10,000 per person for a first breach.',
            ],
            'sections' => [],
            'actions' => [
                'Record the date checked, and any expiry date, on each tenant\'s page.',
            ],
            'links' => [
                ['label' => "Check a tenant's right to rent (GOV.UK)", 'url' => 'https://www.gov.uk/check-tenant-right-to-rent-documents'],
            ],
            'related' => ['fair-letting'],
        ],

        'tax' => [
            'title' => 'Tax and Making Tax Digital',
            'icon' => 'receipt-pound-sterling',
            'short' => 'Making Tax Digital started in April 2026 for landlords with income over £50,000: digital records, quarterly updates, then a final return by 31 January.',
            'points' => [
                'If your income from property (plus any self-employment) was over £50,000 in the 2024 to 2025 tax year, you must keep digital records and send quarterly updates from 6 April 2026.',
                'The limit drops to £30,000 from April 2027, and £20,000 from April 2028.',
                'The limit is your total income before costs, not your profit. Five rooms at £800 and a house at £2,750 add up to about £81,000 a year, so check if it applies. If the homes are owned jointly, each owner\'s share counts separately.',
                'Quarterly updates are due by 7 August, 7 November, 7 February and 7 May. The admin reminds you 3 weeks before each one.',
                'The yearly return is due by 31 January.',
            ],
            'sections' => [
                ['heading' => 'Records that make it easy', 'body' => "The Money page groups costs the way HMRC's property forms do (repairs, running costs, professional fees and so on) and exports a spreadsheet your accountant or software can use.\n\nMortgage interest only gets tax relief at the basic rate (20%). If you sell an inherited home, any capital gain is usually worked out from its value when it was inherited, so keep the probate valuation."],
            ],
            'actions' => [
                'Record costs as they happen, with a photo of the receipt.',
                'Ask an accountant whether Making Tax Digital applies to your share.',
            ],
            'links' => [
                ['label' => 'Making Tax Digital for Income Tax (GOV.UK)', 'url' => 'https://www.gov.uk/government/collections/making-tax-digital-for-income-tax'],
            ],
            'related' => ['short-lets', 'lodgers'],
        ],

        'energy' => [
            'title' => 'Energy certificates (EPC)',
            'icon' => 'leaf',
            'short' => 'Whole-home lets must be rated E or better now. The government plans C or better by 1 October 2030.',
            'points' => [
                'A home let as a whole needs a valid EPC rated E or better. Show the rating in adverts and give tenants a copy.',
                'The government plans to raise the minimum to C by 1 October 2030, with a limit on how much each landlord has to spend.',
                'Rooms let in a shared flat don\'t need their own EPC.',
                'Cheap wins: loft insulation, draught-proofing, heating controls and LED bulbs.',
            ],
            'sections' => [],
            'actions' => [
                'Check each whole-home let\'s rating on the energy certificate register.',
            ],
            'links' => [
                ['label' => 'Find an energy certificate (GOV.UK)', 'url' => 'https://www.gov.uk/find-energy-certificate'],
                ['label' => 'Improving the energy performance of privately rented homes: government response (GOV.UK)', 'url' => 'https://www.gov.uk/government/consultations/improving-the-energy-performance-of-privately-rented-homes-2025-update/outcome/improving-the-energy-performance-of-privately-rented-homes-government-response-html'],
            ],
            'related' => ['safety-checks'],
        ],

        'landlord-database' => [
            'title' => 'The landlord database',
            'icon' => 'database',
            'short' => 'A national register of landlords and their homes opens on 15 December 2026, region by region over about a year. An ombudsman follows around 2028.',
            'points' => [
                'The Private Rented Sector Database opens on 15 December 2026 in the West Midlands, then rolls out to the rest of England over about 12 months.',
                'Every private landlord in England will need to register, and register each home, for a yearly fee (proposed at £65 per property).',
                'Once registration is required in your area, you must not advertise or let a home that isn\'t registered.',
                'A landlord ombudsman, which tenants can complain to, is expected around 2028.',
            ],
            'sections' => [],
            'actions' => [
                'Watch for the London start date and register each home when it opens.',
            ],
            'links' => [
                ['label' => 'Stronger protections and greater confidence for renters (GOV.UK)', 'url' => 'https://www.gov.uk/government/news/stronger-protections-and-greater-confidence-for-renters'],
            ],
            'related' => ['renters-rights-act'],
        ],
    ];

    /** @return list<array{key: string, title: string, icon: string, short: string}> */
    public static function list(): array
    {
        return collect(self::TOPICS)->map(fn ($t, $key) => ['key' => $key, 'title' => $t['title'], 'icon' => $t['icon'], 'short' => $t['short']])->values()->all();
    }
}
