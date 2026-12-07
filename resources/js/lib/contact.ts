/* Links for the contact details set in Settings. */

export function telUrl(phone: string | null | undefined): string | null {
    const digits = (phone ?? '').replace(/[^\d+]/g, '');

    return digits ? `tel:${digits}` : null;
}

export function whatsappUrl(value: string | null | undefined): string | null {
    const raw = (value ?? '').trim();

    if (!raw) {
        return null;
    }

    if (/^https?:\/\//i.test(raw)) {
        return raw;
    }

    let digits = raw.replace(/\D/g, '');

    if (digits.startsWith('00')) {
        digits = digits.slice(2);
    } else if (digits.startsWith('0')) {
        digits = `44${digits.slice(1)}`;
    }

    return digits ? `https://wa.me/${digits}` : null;
}

/** A text message to a number, with the words filled in (works on phones). */
export function smsUrl(
    phone: string | null | undefined,
    body = '',
): string | null {
    const digits = (phone ?? '').replace(/[^\d+]/g, '');

    return digits
        ? `sms:${digits}${body ? `?&body=${encodeURIComponent(body)}` : ''}`
        : null;
}

/** A WhatsApp chat with the words filled in. */
export function whatsappMessageUrl(
    phone: string | null | undefined,
    text = '',
): string | null {
    const base = whatsappUrl(phone);

    return base
        ? `${base}${text ? `?text=${encodeURIComponent(text)}` : ''}`
        : null;
}

export function mailUrl(
    email: string | null | undefined,
    subject = '',
    body = '',
): string | null {
    if (!email || !email.includes('@')) {
        return null;
    }

    const query = new URLSearchParams();

    if (subject) {
        query.set('subject', subject);
    }

    if (body) {
        query.set('body', body);
    }

    const search = query.toString().replace(/\+/g, '%20');

    return `mailto:${email}${search ? `?${search}` : ''}`;
}
