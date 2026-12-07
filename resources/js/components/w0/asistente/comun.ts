import { type DatosPlantilla, redactar } from '@/lib/redactar';

export type Tipo = 'llamar' | 'on_hold' | 'pbx';

export interface Persona {
    fila: number;
    empresa: string;
    nombre: string;
    saludo: string | null;
    telefono: string;
    ciudad: string;
    departamento: string;
}

export interface Revision {
    listos: Persona[];
    descartados: { fila: number; telefono: string; motivo: string }[];
    termina: Record<string, string | null>;
}

export interface Plantilla {
    id: number;
    nombre: string;
    texto: string;
}

/** Una fila del asistente. Las que el servidor descartó llevan el motivo y el teléfono tal como llegó. */
export interface Fila extends Persona {
    clave: string;
    descarte: string | null;
}

export type Estado = { tipo: 'listo' | 'falta' | 'repetido' | 'invalido'; motivo: string | null };

/** Convierte una revisión del servidor en filas, en el orden en que venían. */
export function aFilas(r: Revision, lote: string): Fila[] {
    const listos: Fila[] = r.listos.map((p) => ({ ...p, clave: `${lote}-${p.fila}`, descarte: null }));
    const malos: Fila[] = r.descartados.map((d) => ({
        fila: d.fila,
        telefono: d.telefono,
        empresa: '',
        nombre: '',
        saludo: null,
        ciudad: '',
        departamento: '',
        clave: `${lote}-${d.fila}`,
        descarte: d.motivo,
    }));
    return [...listos, ...malos].sort((a, b) => a.fila - b.fila);
}

export function datosDe(f: Fila, saludo: string): DatosPlantilla {
    return { nombre: saludo, empresa: f.empresa, ciudad: f.ciudad, departamento: f.departamento };
}

/**
 * Estado de cada fila contra el texto elegido: lista, le falta un dato, repetida o no válida.
 * Un número que ya salió más arriba (de otra fuente) cuenta como repetido aunque el servidor no lo viera.
 */
export function estados(filas: Fila[], texto: string, saludoDe: (f: Fila) => string): Map<string, Estado> {
    const vistos = new Set<string>();
    const out = new Map<string, Estado>();
    for (const f of filas) {
        if (f.descarte !== null) {
            const tipo = /^(Número repetido|Ya está en otra lista)/.test(f.descarte)
                ? 'repetido'
                : /^Falta la empresa/.test(f.descarte)
                  ? 'falta'
                  : 'invalido';
            out.set(f.clave, { tipo, motivo: f.descarte });
            continue;
        }
        if (vistos.has(f.telefono)) {
            out.set(f.clave, { tipo: 'repetido', motivo: 'Este número ya está más arriba en la lista.' });
            continue;
        }
        vistos.add(f.telefono);
        const r = texto.trim() ? redactar(texto, datosDe(f, saludoDe(f))) : { texto: '', faltantes: [] };
        out.set(
            f.clave,
            r.texto === null ? { tipo: 'falta', motivo: `Para el mensaje le falta ${r.faltantes.join(' y ')}.` } : { tipo: 'listo', motivo: null },
        );
    }
    return out;
}

/** Lo que se manda al crear la lista: los listos con su número completo y los descartados como llegaron. */
export function paraEnviar(filas: Fila[]) {
    return filas.map((f) =>
        f.descarte === null
            ? { telefono: `+${f.telefono}`, nombre: f.nombre, empresa: f.empresa, ciudad: f.ciudad, departamento: f.departamento }
            : { telefono: f.telefono },
    );
}

export const ritmos: { valor: string; titulo: string; cada: string }[] = [
    { valor: 'rapido', titulo: 'Rápido', cada: 'Cada 5 a 10 min' },
    { valor: 'normal', titulo: 'Normal', cada: 'Cada 10 a 20 min' },
    { valor: 'lento', titulo: 'Lento', cada: 'Cada 20 a 40 min' },
];
