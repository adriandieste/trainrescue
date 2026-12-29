/** Fecha local del dispositivo en formato AAAA-MM-DD. */
export function todayKey() {
    const now = new Date();
    return [now.getFullYear(), String(now.getMonth() + 1).padStart(2, '0'), String(now.getDate()).padStart(2, '0')].join('-');
}

/** AAAA-MM-DD a DD/MM/AAAA. */
export function formatDate(dateKey) {
    if (!dateKey) return '';
    const [y, m, d] = String(dateKey).slice(0, 10).split('-');
    return `${d}/${m}/${y}`;
}
