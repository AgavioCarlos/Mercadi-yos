export function whatsappUrl(phone: string, message: string): string {
    const digits = phone.replace(/\D/g, '');
    const withCountryCode = digits.length === 10 ? `52${digits}` : digits;

    return `https://wa.me/${withCountryCode}?text=${encodeURIComponent(message)}`;
}
