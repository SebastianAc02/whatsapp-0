/** Datos con los que se llena una plantilla. nombre es el saludo (nombre de pila). */
export type DatosPlantilla = { nombre: string | null; empresa: string | null; ciudad: string | null; departamento: string | null };

const VARIABLES = ['nombre', 'empresa', 'ciudad', 'departamento'] as const;

/**
 * La misma regla que App\Dominio\PlantillaRedactor, para la vista previa en pantalla.
 * Sin nombre, una plantilla que arranca con "{nombre}, " o "Hola {nombre}, " sale sin ese comienzo.
 */
export function redactar(texto: string, datos: DatosPlantilla): { texto: string | null; faltantes: string[] } {
    const base = sinSaludoVacio(texto, datos);
    const usados = [...new Set([...base.matchAll(/\{(nombre|empresa|ciudad|departamento)\}/gi)].map((m) => m[1].toLowerCase()))];
    const faltantes = usados.filter((v) => !datos[v as keyof DatosPlantilla]?.trim());
    if (faltantes.length > 0) {
        return { texto: null, faltantes };
    }

    return {
        texto: base.replace(/\{(nombre|empresa|ciudad|departamento)\}/gi, (_, v: string) =>
            (datos[v.toLowerCase() as keyof DatosPlantilla] ?? '').trim(),
        ),
        faltantes: [],
    };
}

/** Variables entre llaves que no existen, por ejemplo {telefono}. */
export function desconocidas(texto: string): string[] {
    return [...new Set([...texto.matchAll(/\{([^{}\s]{1,30})\}/g)].map((m) => m[1]))].filter(
        (v) => !(VARIABLES as readonly string[]).includes(v.toLowerCase()),
    );
}

/** Sin nombre, quita el comienzo "{nombre}, " o "Hola {nombre}, " y sube la mayúscula. */
function sinSaludoVacio(texto: string, datos: DatosPlantilla): string {
    if (datos.nombre?.trim()) return texto;
    const comienzo = texto.match(/^\s*(?:hola\s+)?\{nombre\}\s*,\s*/i);
    if (!comienzo) return texto;
    const resto = texto.slice(comienzo[0].length);
    return resto.charAt(0).toUpperCase() + resto.slice(1);
}

/** El mensaje final en pedazos, marcando cuáles salieron de una variable, para resaltarlos en la vista previa. */
export function partes(texto: string, datos: DatosPlantilla): { texto: string; variable: boolean }[] {
    return sinSaludoVacio(texto, datos)
        .split(/(\{(?:nombre|empresa|ciudad|departamento)\})/i)
        .filter((p) => p !== '')
        .map((p) => {
            const v = p.match(/^\{(\w+)\}$/)?.[1]?.toLowerCase() as keyof DatosPlantilla | undefined;
            return v && (VARIABLES as readonly string[]).includes(v)
                ? { texto: (datos[v] ?? '').trim(), variable: true }
                : { texto: p, variable: false };
        });
}
