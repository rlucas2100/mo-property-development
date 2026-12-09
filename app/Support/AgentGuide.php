<?php

namespace App\Support;

/**
 * The agent guide in the admin: what it takes to let and look after other
 * people's homes for a fee (a letting and managing agency) in England, and to
 * sell homes. The same shape as the landlord guide (Guide). Checked against
 * GOV.UK, legislation.gov.uk, Trading Standards and trade bodies on
 * 9 December 2026. A guide, not legal advice: ask a solicitor, an accountant
 * or a trade body before taking on the first client.
 */
final class AgentGuide
{
    public const CHECKED = '9 December 2026';

    public const TOPICS = [
        'before-you-start' => [
            'title' => 'Before you take on a home',
            'icon' => 'list-checks',
            'short' => 'What the law asks before you let or manage anyone else\'s home for a fee: a redress scheme, protected client money, published fees and a few registrations.',
            'points' => [
                'Join a government-approved redress scheme before you do any work for other landlords. Councils can fine up to £5,000 if you don\'t.',
                'If you will hold any of their money, such as rent or a deposit, join a client money protection scheme and keep the money in a separate client account. The fine for not joining is up to £30,000.',
                'Publish every fee, including VAT, on the website and in the office, with the name of your redress scheme and your client money protection scheme.',
                'Get professional indemnity insurance. It pays out if a mistake costs a client money, and client money protection schemes ask for it.',
                'Write terms of business for landlords: what you do, what it costs, how either side can end it, and their right to cancel.',
                'Register with HMRC for money laundering checks if you sell homes, or let any home for 10,000 euros a month or more.',
            ],
            'sections' => [
                ['heading' => 'Letting agent, managing agent or estate agent?', 'body' => "A letting agent finds tenants: adverts, viewings, references and the tenancy agreement. A managing agent looks after the home once it's let: the rent, repairs, safety checks and inspections. Most do both.\n\nAn estate agent sells homes. It's a different job with its own rules (see Selling homes)."],
                ['heading' => 'Your own homes don\'t count', 'body' => "Letting and looking after the business's own homes isn't agency work. These rules start when you let or manage someone else's home, for a fee.\n\nThe admin is built for your own homes. Before you take on other landlords' homes, talk to Ryan about adding owners, statements and client money to it, so their money is never mixed up with yours."],
                ['heading' => 'Turning the Landlords page on', 'body' => 'The website already has a page for landlords. Until you fill in your fees and your redress scheme (Settings, Letting and managing for other landlords), it only asks landlords to register their interest. Once both are filled in, it shows them and asks landlords to get in touch.'],
            ],
            'actions' => [
                'Choose a redress scheme and join it.',
                'Decide if you will hold clients\' money. If you will, open a client bank account and join a client money protection scheme.',
                'Get quotes for professional indemnity insurance.',
                'Write your fees and terms, then add them in Settings.',
            ],
            'links' => [
                ['label' => 'Registering with a redress scheme as a property agent (GOV.UK)', 'url' => 'https://www.gov.uk/redress-scheme-estate-agencies'],
                ['label' => 'Protecting clients\' money if you\'re a property agent (GOV.UK)', 'url' => 'https://www.gov.uk/client-money-protection-scheme-property-agents'],
                ['label' => 'Consumer protection law for lettings professionals (CMA)', 'url' => 'https://www.gov.uk/government/publications/consumer-protection-law-for-lettings-professionals'],
            ],
            'related' => ['redress', 'client-money', 'fees', 'terms-of-business'],
        ],

        'redress' => [
            'title' => 'Redress schemes',
            'icon' => 'messages-square',
            'short' => 'Every letting and managing agent in England must belong to an approved redress scheme, so landlords and tenants can complain to someone independent.',
            'points' => [
                'Two schemes are approved: The Property Ombudsman and the Property Redress Scheme. Both also cover selling homes.',
                'Join before you take on any work. Councils can fine up to £5,000 if you don\'t belong to one.',
                'Show the scheme\'s name with your fees, on the website and in the office.',
                'Have a written complaints procedure. People usually complain to you first. If you can\'t sort it out, they can go to the scheme free of charge.',
                'The scheme\'s decision can include putting things right and paying compensation.',
                'This is separate from the new ombudsman for landlords, which is expected around 2028.',
            ],
            'sections' => [],
            'actions' => [
                'Compare the two schemes\' fees and rules, then join one.',
                'Write a short complaints procedure: who to contact, how quickly you reply, and how to go to the scheme.',
                'Add the scheme\'s name and your membership number in Settings.',
            ],
            'links' => [
                ['label' => 'Registering with a redress scheme as a property agent (GOV.UK)', 'url' => 'https://www.gov.uk/redress-scheme-estate-agencies'],
                ['label' => 'The Property Ombudsman', 'url' => 'https://www.tpos.co.uk/'],
                ['label' => 'Property Redress Scheme', 'url' => 'https://www.propertyredress.co.uk/'],
            ],
            'related' => ['before-you-start', 'fees', 'client-money'],
        ],

        'client-money' => [
            'title' => 'Client money',
            'icon' => 'vault',
            'short' => 'Money you hold for landlords or tenants must sit in a separate client account and be covered by a client money protection scheme.',
            'points' => [
                'Client money is rent, deposits or any other money you hold for someone else. A deposit counts until it\'s protected in a deposit scheme.',
                'If you hold client money, you must join an approved client money protection scheme. The fine for not joining is up to £30,000.',
                'The approved schemes are Client Money Protect, Money Shield, Propertymark, RICS, Safeagent and UKALA.',
                'Keep client money with a bank or building society authorised by the Financial Conduct Authority, in an account of its own, never in the business account.',
                'Show the scheme\'s certificate in the office and on the website, and give a copy free to anyone who asks. The fine for not doing so is up to £5,000.',
                'If you leave a scheme or move to another, tell your clients in writing within 14 days.',
            ],
            'sections' => [
                ['heading' => 'If you never hold money', 'body' => "If tenants pay the rent straight to the landlord and you never take a deposit or any other money, you don't have to join a scheme. You may want to anyway: landlords often look for it."],
            ],
            'actions' => [
                'Open a client account with your bank.',
                'Ask a scheme what it needs from you, such as insurance and a yearly accountant\'s report.',
                'Add the scheme\'s name and a link to your certificate in Settings.',
            ],
            'links' => [
                ['label' => 'Protecting clients\' money if you\'re a property agent (GOV.UK)', 'url' => 'https://www.gov.uk/client-money-protection-scheme-property-agents'],
                ['label' => 'Client money protection: guidance for councils (GOV.UK)', 'url' => 'https://www.gov.uk/government/publications/mandatory-client-money-protection/mandatory-client-money-protection-enforcement-guidance-for-local-authorities'],
            ],
            'related' => ['before-you-start', 'redress', 'looking-after-homes'],
        ],

        'fees' => [
            'title' => 'Publishing your fees',
            'icon' => 'receipt-pound-sterling',
            'short' => 'List every fee a landlord could pay, including VAT, on the website, in the office and on property websites, with your redress and client money schemes.',
            'points' => [
                'List every fee, for example for finding a tenant, managing the home each month, inventories, and ending a tenancy.',
                'Describe each one clearly enough to understand what it\'s for.',
                'Show amounts including VAT. If a fee can\'t be worked out in advance, such as a percentage of the rent, explain how it\'s worked out.',
                'Display the list in the office where people will see it, and on the website.',
                'Property websites such as Rightmove that show your adverts must show the list too, or link to it on your website.',
                'Show the name of your redress scheme with the list, and of your client money protection scheme if you hold client money. Councils can fine up to £5,000 for each failure.',
                'No hidden extras: fees people have to pay must be in the price you first show them.',
            ],
            'sections' => [
                ['heading' => 'Tenants pay no fees', 'body' => "Since June 2019, the only payments you can take from tenants are the rent, a deposit (no more than 5 weeks' rent, or 6 weeks if the rent is £50,000 a year or more), a holding deposit (no more than 1 week's rent), and a few others, such as for a lost key or rent more than 14 days late.\n\nSince 1 May 2026 you can't take any rent before the tenancy agreement is signed, and no more than one month's rent between signing and the start."],
            ],
            'actions' => [
                'Write your list of fees, including VAT.',
                'Add it in Settings, one fee a line, like this: Finding a tenant: one month\'s rent, including VAT.',
            ],
            'links' => [
                ['label' => 'Consumer Rights Act 2015, section 83: publishing fees (legislation.gov.uk)', 'url' => 'https://www.legislation.gov.uk/ukpga/2015/15/section/83'],
                ['label' => 'Tenant Fees Act: guidance for landlords and agents (GOV.UK)', 'url' => 'https://www.gov.uk/government/collections/tenant-fees-act'],
            ],
            'related' => ['what-to-charge', 'redress', 'client-money'],
        ],

        'what-to-charge' => [
            'title' => 'What other agents charge',
            'icon' => 'chart-column',
            'short' => 'London agents usually charge a month\'s rent or so to find a tenant, and around 10% to 20% of the rent, including VAT, to manage a home.',
            'points' => [
                'Finding a tenant: often 75% to 100% of one month\'s rent, charged once, or a fixed fee. Check whether VAT is included.',
                'Full management: usually around 10% to 20% of the rent each month, including VAT. Large London agents charge up to about 20%.',
                'Check whether prices you compare include VAT: 12% plus VAT is 14.4%.',
                'With a percentage, your income rises with the rent: 15% of £2,000 a month is £300 a month, or £3,600 a year.',
                'Since every tenancy now rolls on with no end date, fees for "renewing" a tenancy no longer fit. Think about a set-up fee and a monthly fee instead.',
            ],
            'sections' => [
                ['heading' => 'Where these figures come from', 'body' => "Agents' own price lists and guides, checked in December 2026. They vary a lot with the rent and what's included, so treat them as a rough guide and check a few local agents near your office."],
            ],
            'actions' => [
                'Look at the published fees of 3 or 4 agents near your office.',
                'Decide on your prices, then publish them (see Publishing your fees).',
            ],
            'links' => [
                ['label' => 'Consumer protection law for lettings professionals (CMA)', 'url' => 'https://www.gov.uk/government/publications/consumer-protection-law-for-lettings-professionals'],
            ],
            'related' => ['fees', 'terms-of-business'],
        ],

        'terms-of-business' => [
            'title' => 'Terms of business with landlords',
            'icon' => 'file-pen-line',
            'short' => 'Give every landlord clear written terms before they sign: what you do, every fee with VAT, how the agreement ends, and their right to cancel.',
            'points' => [
                'Most landlords with one or two homes count as consumers, so consumer law protects them. A landlord that is a company doesn\'t.',
                'If they agree at their home, by phone, by email or online, they can cancel within 14 days. Tell them in writing and give them a cancellation form.',
                'If you don\'t tell them, they can cancel for up to 12 months after the 14 days would have ended.',
                'If they want you to start within the 14 days, get their request in writing.',
                'Unfair terms don\'t count against a consumer. Put anything unusual, such as a fee for ending the agreement early, where they can\'t miss it.',
                'Agree who does what: keys, how much you can spend on a repair without asking, who protects the deposit, and who keeps the safety certificates up to date.',
            ],
            'sections' => [],
            'actions' => [
                'Have a solicitor or your trade body check your terms before your first client signs.',
                'Keep a signed copy with each landlord\'s records.',
            ],
            'links' => [
                ['label' => 'Consumer protection law for lettings professionals (CMA)', 'url' => 'https://www.gov.uk/government/publications/consumer-protection-law-for-lettings-professionals'],
                ['label' => 'The Consumer Contracts Regulations 2013 (legislation.gov.uk)', 'url' => 'https://www.legislation.gov.uk/uksi/2013/3134/contents'],
            ],
            'related' => ['fees', 'looking-after-homes'],
        ],

        'renters-rights-agents' => [
            'title' => "The Renters' Rights Act for agents",
            'icon' => 'scale',
            'short' => 'Agents letting a home have the same duties as landlords, and councils can fine agents directly: up to £7,000, and up to £40,000 for serious or repeated breaches.',
            'points' => [
                'Councils can fine letting agents and anyone acting for a landlord, not only the landlord.',
                'Every advert must show a fixed rent. You can\'t ask for, encourage or accept offers above it.',
                'No rent before the tenancy is signed, and no more than one month\'s rent between signing and moving in.',
                'You can\'t turn people away because they have children or receive benefits.',
                'Every tenancy is periodic: never write an end date into a new agreement. That alone can mean a £7,000 fine.',
                'If a landlord takes a home back to sell it or move in (grounds 1 or 1A), you can\'t advertise or let it for 12 months, with a few exceptions.',
                'The landlord database opens region by region from 15 December 2026. Landlords register their homes. You can help them.',
            ],
            'sections' => [
                ['heading' => 'Notices are where agents slip up', 'body' => "A text or WhatsApp message telling a tenant to leave by a date can count as an invalid notice, and so can a section 8 notice using a ground the landlord can't prove. Both can mean fines. Use the official forms, and let a solicitor check anything unusual.\n\nThe landlord guide explains the rest of the Act: see The Renters' Rights Act there."],
            ],
            'actions' => [
                'Put the asking rent on every advert, and turn down offers above it.',
                'Check your tenancy agreement has no end date.',
                'Ask each landlord if they have registered on the landlord database.',
            ],
            'links' => [
                ['label' => "Renters' Rights Act: an overview for landlords (GOV.UK)", 'url' => 'https://www.gov.uk/guidance/renters-rights-act-an-overview-for-landlords'],
                ['label' => 'Enforcement measures for landlords and agents (GOV.UK)', 'url' => 'https://www.gov.uk/guidance/enforcement-measures-for-landlords-renters-rights-act-2025'],
            ],
            'related' => ['adverts', 'fees', 'looking-after-homes'],
        ],

        'adverts' => [
            'title' => 'Adverts and material information',
            'icon' => 'megaphone',
            'short' => 'An advert must not leave out anything a renter needs to decide, such as the rent, deposit and council tax band. Hidden fees are against the law.',
            'points' => [
                'Show the rent, what bills it includes, the deposit and the council tax band in every advert, or no more than one click away online.',
                'Say anything else that matters, such as broadband, mobile signal and parking, and problems like flood risk or building safety work.',
                'This covers every kind of advert: property websites, social media, cards in the shop window and your own website.',
                'The Trading Standards guidance on material information was withdrawn in May 2025, when a new consumer law took over. Leaving information out is still against the law, so agents still use that guidance as a checklist.',
                'The Competition and Markets Authority (CMA) can now fine businesses itself: up to 10% of turnover, or £300,000 if that\'s more.',
                'Use honest photos and descriptions.',
            ],
            'sections' => [],
            'actions' => [
                'Make a checklist for every advert: rent, bills, deposit, council tax band, broadband, parking and anything unusual.',
            ],
            'links' => [
                ['label' => 'Material information (National Trading Standards)', 'url' => 'https://www.nationaltradingstandards.uk/work-areas/estate-agency-team/material-information/'],
                ['label' => 'Unfair commercial practices (NRLA)', 'url' => 'https://www.nrla.org.uk/resources/pre-tenancy/unfair-commercial-practices'],
                ['label' => 'Consumer protection law for lettings professionals (CMA)', 'url' => 'https://www.gov.uk/government/publications/consumer-protection-law-for-lettings-professionals'],
            ],
            'related' => ['renters-rights-agents', 'selling-homes'],
        ],

        'looking-after-homes' => [
            'title' => 'Looking after a client\'s home',
            'icon' => 'clipboard-list',
            'short' => 'What full management involves, and the legal duties you take on from the landlord when you agree to them in writing.',
            'points' => [
                'Right to rent: if your agreement says you do the checks, the fines fall on you instead of the landlord. They can reach £10,000 per person for a first breach.',
                'Gas safety, electrical reports and alarms stay the landlord\'s duty, but your agreement can make you responsible for arranging them. Give tenants their copies on time.',
                'Agree in writing who protects the deposit. It must be protected within 30 days, with the official information given to the tenant.',
                'Pay landlords on a set day each month, with a statement of what came in and what went out.',
                'Agree a spending limit for repairs without asking first, and deal with emergencies straight away.',
                'Keep landlords up to date with new rules, such as registering on the landlord database.',
            ],
            'sections' => [
                ['heading' => 'What the admin already does', 'body' => "Reminders before safety certificates run out, repairs reported online with photos, tenancies, documents and messages. All of it is built for the business's own homes. Talk to Ryan before adding a client's home, so their rent stays out of your own figures."],
            ],
            'actions' => [
                'Write a checklist for taking on a new home: certificates, inventory, keys, meter readings, deposit and right to rent.',
            ],
            'links' => [
                ['label' => "Check a tenant's right to rent (GOV.UK)", 'url' => 'https://www.gov.uk/check-tenant-right-to-rent-documents'],
                ['label' => 'Deposit protection schemes and landlords (GOV.UK)', 'url' => 'https://www.gov.uk/deposit-protection-schemes-and-landlords'],
                ['label' => 'Gas safety: landlords and letting agents (HSE)', 'url' => 'https://www.hse.gov.uk/gas/landlords/index.htm'],
            ],
            'related' => ['client-money', 'terms-of-business', 'renters-rights-agents'],
        ],

        'the-shop' => [
            'title' => 'Opening a shop as an office',
            'icon' => 'store',
            'short' => 'A shop can usually become an agent\'s office without planning permission. A new shopfront or a lit sign may need permission, and the lease needs a careful read.',
            'points' => [
                'Shops and estate agents are both in Use Class E, so changing a shop into an agent\'s office usually needs no planning permission.',
                'A new shopfront, other outside building work, or a lit sign may need planning permission or advertisement consent. Ask the council before you start.',
                'Have a solicitor read the lease before you sign it: what the shop can be used for, repairs, rent reviews and when you can leave.',
                'Business rates: if the shop\'s rateable value is £12,000 or less and it\'s your only business property, you may pay nothing. Between £12,000 and £15,000 you get some relief.',
                'Ask the council if an agent\'s office counts as retail for the lower business rates. Under past retail relief rules, estate and letting agents didn\'t.',
                'You must do a fire risk assessment for the office and write it down.',
                'As soon as you employ anyone, you will usually need employers\' liability insurance.',
                'Display your fees, your redress scheme and your client money protection certificate where visitors can see them.',
            ],
            'sections' => [],
            'actions' => [
                'Before signing a lease, ask the council about the shopfront, the sign and the business rates.',
                'Book a fire risk assessment before you open.',
            ],
            'links' => [
                ['label' => 'Shops: planning permission (Planning Portal)', 'url' => 'https://www.planningportal.co.uk/permission/common-projects/shops/'],
                ['label' => 'Change of use (Planning Portal)', 'url' => 'https://www.planningportal.co.uk/permission/common-projects/change-of-use/planning-permission/'],
                ['label' => 'Small business rate relief (GOV.UK)', 'url' => 'https://www.gov.uk/business-rates-relief/small-business-rate-relief'],
                ['label' => 'Fire safety in the workplace (GOV.UK)', 'url' => 'https://www.gov.uk/workplace-fire-safety-your-responsibilities'],
                ['label' => "Employers' liability insurance (GOV.UK)", 'url' => 'https://www.gov.uk/employers-liability-insurance'],
            ],
            'related' => ['setting-up', 'fees'],
        ],

        'setting-up' => [
            'title' => 'Setting up the business',
            'icon' => 'building-complex',
            'short' => 'Decide how to run the agency, then register it: Companies House for a company, HMRC for tax and VAT, and the ICO for data protection.',
            'points' => [
                'Sole trader or limited company: a company keeps business debts apart from your own money, but means more paperwork. Ask an accountant which suits you.',
                'Every company director must verify their identity with Companies House, using GOV.UK One Login. A new company can\'t be set up until they have.',
                'Register for VAT once your fees go over £90,000 in any 12 months, or if you expect them to in the next 30 days alone. Your published fees must then include it.',
                'Rent from your own homes doesn\'t count towards the VAT limit: letting homes to live in is exempt from VAT. Agency fees do count.',
                'Pay the data protection fee to the ICO unless you already do, and keep landlords\' and tenants\' ID, bank details and references safe.',
                'As a sole trader, agency income counts towards the Making Tax Digital limit, together with your rent.',
                'Keep the agency\'s bank account apart from the money for your own homes.',
            ],
            'sections' => [],
            'actions' => [
                'Talk to an accountant about a company or sole trader, VAT and Making Tax Digital.',
                'If you set up a company, it needs its own data protection fee.',
            ],
            'links' => [
                ['label' => 'Set up a limited company (GOV.UK)', 'url' => 'https://www.gov.uk/set-up-limited-company'],
                ['label' => 'Set up as a sole trader (GOV.UK)', 'url' => 'https://www.gov.uk/become-sole-trader'],
                ['label' => 'Verifying your identity for Companies House (GOV.UK)', 'url' => 'https://www.gov.uk/guidance/verifying-your-identity-for-companies-house'],
                ['label' => 'Register for VAT (GOV.UK)', 'url' => 'https://www.gov.uk/register-for-vat'],
                ['label' => 'Data protection fee (ICO)', 'url' => 'https://ico.org.uk/for-organisations/data-protection-fee/'],
                ['label' => 'Making Tax Digital for Income Tax (GOV.UK)', 'url' => 'https://www.gov.uk/guidance/use-making-tax-digital-for-income-tax'],
            ],
            'related' => ['the-shop', 'money-laundering'],
        ],

        'money-laundering' => [
            'title' => 'Money laundering checks',
            'icon' => 'shield-exclamation-point',
            'short' => 'Estate agents who sell homes must register with HMRC for money laundering supervision. Letting agents must too, but only for homes let for 10,000 euros a month or more.',
            'points' => [
                'If you sell homes, register with HMRC before you start. Trading without registering is a criminal offence.',
                'If you only let homes, register only if you let a home for 10,000 euros a month or more, for a month or longer.',
                'Once registered, check the identity of your clients (when selling, of buyers too), assess the risks, train staff and keep records for 5 years.',
                'Report anything suspicious to the National Crime Agency.',
                'HMRC charges a yearly fee for each office, and checks the people who run the business.',
            ],
            'sections' => [],
            'actions' => [
                'If you plan to sell homes, register with HMRC before taking on your first seller.',
            ],
            'links' => [
                ['label' => 'Money laundering supervision for letting agency businesses (GOV.UK)', 'url' => 'https://www.gov.uk/guidance/money-laundering-supervision-for-letting-agency-businesses'],
                ['label' => 'Registration guide for estate agency businesses (GOV.UK)', 'url' => 'https://www.gov.uk/guidance/registration-guide-for-estate-agency-businesses'],
                ['label' => 'Register or renew money laundering supervision with HMRC (GOV.UK)', 'url' => 'https://www.gov.uk/guidance/register-or-renew-your-money-laundering-supervision-with-hmrc'],
            ],
            'related' => ['selling-homes', 'setting-up'],
        ],

        'selling-homes' => [
            'title' => 'Selling homes',
            'icon' => 'signpost',
            'short' => 'Selling homes is estate agency work, with its own rules: redress, money laundering registration, written terms and full information for buyers.',
            'points' => [
                'Belong to a redress scheme for sales. The Property Ombudsman and the Property Redress Scheme both cover it.',
                'Register with HMRC for money laundering supervision before your first sale, and check the identity of both the seller and the buyer.',
                'Give the seller written terms before you start, with your fees and when they\'re due (the Estate Agents Act 1979).',
                'Tell the seller about any personal interest, for example if you or a relative want to buy.',
                'Pass every offer on to the seller promptly, in writing.',
                'Listings need full material information, such as the price, tenure and council tax band.',
                'Selling isn\'t offered on the Landlords page. Think about it once letting is running smoothly.',
            ],
            'sections' => [],
            'actions' => [
                'Read the National Trading Standards guidance for estate agents before taking on a sale.',
            ],
            'links' => [
                ['label' => 'Estate and letting agency team (National Trading Standards)', 'url' => 'https://www.nationaltradingstandards.uk/work-areas/estate-agency-team/'],
                ['label' => 'Estate Agents Act 1979 (legislation.gov.uk)', 'url' => 'https://www.legislation.gov.uk/ukpga/1979/38/contents'],
                ['label' => 'Registration guide for estate agency businesses (GOV.UK)', 'url' => 'https://www.gov.uk/guidance/registration-guide-for-estate-agency-businesses'],
            ],
            'related' => ['money-laundering', 'adverts', 'redress'],
        ],

        'qualifications' => [
            'title' => 'Qualifications and regulation',
            'icon' => 'graduation-cap',
            'short' => 'Agents in England don\'t need a licence or a qualification yet, but the government plans to bring them in. A qualification now helps landlords trust you.',
            'points' => [
                'Right now, anyone can open a letting or estate agency in England without a licence or a qualification.',
                'The government has said agents will be regulated, with licences and qualifications. It plans to consult on compulsory qualifications in 2027 to 2028.',
                'A code of practice for agents is also planned.',
                'Recognised courses include the Level 3 qualification in residential letting and property management, and Level 4 for managers.',
                'Professional bodies such as Propertymark, safeagent and RICS offer training, client money protection and a logo landlords recognise.',
                'Only show a body\'s logo, or say you belong to it, once you\'re a member.',
                'Scotland and Wales already license letting agents. You would need to register there before taking on a home in either.',
            ],
            'sections' => [],
            'actions' => [
                'Look at the Level 3 letting and property management qualification.',
            ],
            'links' => [
                ['label' => 'Regulation of property agents (Propertymark)', 'url' => 'https://www.propertymark.co.uk/professional-standards/uk-regulation/ropa.html'],
                ['label' => 'Qualifications (Propertymark)', 'url' => 'https://www.propertymark.co.uk/careers-learning/qualifications.html'],
            ],
            'related' => ['before-you-start', 'selling-homes'],
        ],
    ];
}
