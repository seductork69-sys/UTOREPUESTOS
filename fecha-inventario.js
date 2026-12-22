const calendarioBogota = new Intl.DateTimeFormat("en", {
    timeZone: "America/Bogota",
    year: "numeric",
    month: "2-digit",
    day: "2-digit"
});

export function hoyEnBogota(ahora = new Date()) {
    const partes = Object.fromEntries(calendarioBogota.formatToParts(ahora)
        .map(parte => [parte.type, parte.value]));
    return partes.year + "-" + partes.month + "-" + partes.day;
}
