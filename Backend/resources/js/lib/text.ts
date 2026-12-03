/** Minúsculas sin acentos, para comparar búsquedas. */
export function fold(text: string | null | undefined): string {
    return (text ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '');
}

export function money(value: number | string): string {
    return `$${Number(value).toFixed(2)}`;
}
