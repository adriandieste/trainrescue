// Tiempos en formato cronómetro MM:SS.mm

export const TIME_PATTERN = /^\d{1,2}:\d{2}\.\d{2}$/;

/** Da formato mientras se escribe: los dos últimos dígitos son siempre centésimas. */
export function normalizeChronoInput(value) {
    const digits = String(value ?? '').replace(/\D/g, '').slice(0, 6);

    if (digits.length <= 2) return digits;
    if (digits.length <= 4) return `${digits.slice(0, -2)}.${digits.slice(-2)}`;
    return `${digits.slice(0, -4)}:${digits.slice(-4, -2)}.${digits.slice(-2)}`;
}

/** Completa con ceros un tiempo a medio escribir: "28.45" pasa a "00:28.45". */
export function completeChrono(value) {
    const digits = String(value ?? '').replace(/\D/g, '').slice(0, 6);
    if (!digits) return '';

    const full = digits.padStart(6, '0');
    return `${full.slice(0, 2)}:${full.slice(2, 4)}.${full.slice(4)}`;
}

export function isValidChrono(value) {
    return TIME_PATTERN.test(value) && Number(value.split(':')[1].slice(0, 2)) < 60;
}

/** Centésimas a texto corto: 2845 → "28.45", 8345 → "1:23.45". */
export function formatCentiseconds(value) {
    const minutes = Math.floor(value / 6000);
    const seconds = Math.floor((value % 6000) / 100);
    const cents = String(value % 100).padStart(2, '0');
    return minutes > 0 ? `${minutes}:${String(seconds).padStart(2, '0')}.${cents}` : `${seconds}.${cents}`;
}
