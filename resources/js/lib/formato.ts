const zona = 'America/Bogota';

export function fecha(iso: string | null | undefined): string {
    if (!iso) return '';
    return new Intl.DateTimeFormat('es-CO', { timeZone: zona, day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }).format(
        new Date(iso),
    );
}

export function hora(iso: string): string {
    return new Intl.DateTimeFormat('es-CO', { timeZone: zona, hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(new Date(iso));
}

/** Fecha del calendario en Bogotá, como AAAA-MM-DD, para comparar días. */
function claveDia(d: Date): string {
    return new Intl.DateTimeFormat('sv-SE', { timeZone: zona, year: 'numeric', month: '2-digit', day: '2-digit' }).format(d);
}

function diasDesdeHoy(iso: string): number {
    const a = Date.parse(claveDia(new Date(iso)));
    const b = Date.parse(claveDia(new Date()));
    return Math.round((a - b) / 86_400_000);
}

/** "hoy 09:00", "mañana 10:47", "ayer 16:20" o "lun 8 dic". */
export function corta(iso: string | null | undefined): string {
    if (!iso) return '';
    const n = diasDesdeHoy(iso);
    if (n === 0) return `hoy ${hora(iso)}`;
    if (n === 1) return `mañana ${hora(iso)}`;
    if (n === -1) return `ayer ${hora(iso)}`;
    const d = new Date(iso);
    const semana = new Intl.DateTimeFormat('es-CO', { timeZone: zona, weekday: 'short' }).format(d).replace('.', '');
    const mes = new Intl.DateTimeFormat('es-CO', { timeZone: zona, month: 'short' }).format(d).replace('.', '');
    const num = new Intl.DateTimeFormat('es-CO', { timeZone: zona, day: 'numeric' }).format(d);
    return `${semana} ${num} ${mes}`;
}

/** Para la lista tipo chat: la hora si es de hoy, "ayer", o el día corto. */
export function cuando(iso: string | null | undefined): string {
    if (!iso) return '';
    const n = diasDesdeHoy(iso);
    if (n === 0) return hora(iso);
    if (n === -1) return 'ayer';
    return corta(iso);
}

/** Separador de día en la conversación: "Hoy", "Ayer" o "lunes 8 de diciembre". */
export function separadorDia(iso: string): string {
    const n = diasDesdeHoy(iso);
    if (n === 0) return 'Hoy';
    if (n === -1) return 'Ayer';
    if (n === 1) return 'Mañana';
    return dia(iso);
}

export function dia(iso: string): string {
    return new Intl.DateTimeFormat('es-CO', { timeZone: zona, weekday: 'long', day: 'numeric', month: 'long' }).format(new Date(iso));
}

/** Valor para un input datetime-local, en la hora de Bogotá. */
export function paraInput(iso: string): string {
    const partes = new Intl.DateTimeFormat('sv-SE', {
        timeZone: zona,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(iso));
    return partes.replace(' ', 'T');
}

export const estadosCuenta: Record<string, string> = {
    activa: 'Activa',
    on_hold: 'On hold',
    dijo_no: 'Dijo que no',
    fuera_icp: 'Fuera de ICP',
};

export const estadosProgramado: Record<string, string> = {
    programado: 'Programado',
    falta_dato: 'Falta un dato',
    enviado: 'Enviado',
    frenado: 'Frenado',
    cancelado: 'Cancelado',
    fallido: 'Fallido',
};

export const origenes: Record<string, string> = {
    manual: 'manual',
    celular: 'celular',
    regla: 'automático',
    campana: 'campaña',
};

/** Lo que le pasó a un contacto fuera del chat, dicho como lo dice el dueño. */
export const nombresEvento: Record<string, string> = {
    dos_llamadas_sin_respuesta: 'No contestó dos llamadas',
    paso_a_on_hold: 'Pasó a on hold',
};

export function queLePaso(evento: string): string {
    return nombresEvento[evento] ?? evento.replaceAll('_', ' ');
}

export const resultadosEvento: Record<string, string> = {
    programado: 'Programó un mensaje',
    sin_regla: 'Sin mensaje automático',
    sin_contacto: 'Fuera de la lista',
    frenado: 'Frenado',
    repetido: 'Repetido',
};

export function iniciales(nombre: string | null): string {
    return (nombre ?? '?')
        .split(/\s+/)
        .slice(0, 2)
        .map((p) => p.charAt(0).toUpperCase())
        .join('');
}

export function xDeN(x: number, n: number): string {
    return `${x} de ${n}`;
}

/** "310 555 9001" para un celular colombiano guardado como 573105559001; el resto con su +indicativo. */
export function telefonoLegible(t: string): string {
    return t.startsWith('57') && t.length === 12 ? `${t.slice(2, 5)} ${t.slice(5, 8)} ${t.slice(8)}` : `+${t}`;
}
