/** Escala de esfuerzo percibido, del 1 al 10. */
export function effortLabel(effort) {
    if (!effort) return '';
    if (effort <= 2) return 'Muy suave';
    if (effort <= 4) return 'Suave';
    if (effort <= 6) return 'Moderado';
    if (effort <= 8) return 'Duro';
    return effort === 9 ? 'Muy duro' : 'Máximo';
}
