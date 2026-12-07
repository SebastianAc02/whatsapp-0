import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { AvatarContacto } from '@/components/w0/avatar-contacto';
import { telefonoLegible } from '@/lib/formato';
import { cn } from '@/lib/utils';
import { ArrowLeft, ClipboardPaste, Download, FileUp, LoaderCircle, Pencil, Plus, Users, X } from 'lucide-react';
import { type ComponentType, useState } from 'react';
import { parsePhoneNumber } from 'react-phone-number-input';
import banderas from 'react-phone-number-input/flags';
import { type Estado, type Fila, type Tipo } from './comun';

export type Fuente = 'texto' | 'csv' | 'contactos';

export interface ContactoElegible {
    id: number;
    nombre: string | null;
    empresa: string;
    telefono: string;
}

const tiles: { fuente: Fuente; titulo: string; linea: string; icono: ComponentType<{ className?: string }>; tono: number }[] = [
    { fuente: 'texto', titulo: 'Pegar números', linea: 'Copia y pega desde donde los tengas.', icono: ClipboardPaste, tono: 1 },
    { fuente: 'csv', titulo: 'Subir archivo', linea: 'CSV con nombre y teléfono. Descarga el ejemplo.', icono: FileUp, tono: 2 },
    { fuente: 'contactos', titulo: 'Elegir de tus contactos', linea: 'Los que ya agregaste antes.', icono: Users, tono: 4 },
];

export function Circulo({ icono: Icono, tono, className }: { icono: ComponentType<{ className?: string }>; tono: number; className?: string }) {
    return (
        <span
            className={cn('flex size-12 shrink-0 items-center justify-center rounded-full', className)}
            style={{ backgroundColor: `var(--avatar-${tono}-bg)`, color: `var(--avatar-${tono}-fg)` }}
        >
            <Icono className="size-5" />
        </span>
    );
}

export function Tiles({ compactos, alElegir }: { compactos?: boolean; alElegir: (f: Fuente) => void }) {
    return (
        <div className={cn('grid gap-3 sm:grid-cols-3', compactos ? 'sm:gap-3' : 'sm:gap-4')}>
            {tiles.map((t) => (
                <button
                    key={t.fuente}
                    type="button"
                    onClick={() => alElegir(t.fuente)}
                    className={cn(
                        'bg-muted/50 hover:bg-muted focus-visible:ring-ring flex rounded-xl text-left transition-colors focus-visible:ring-2 focus-visible:outline-none',
                        compactos ? 'items-center gap-3 p-4' : 'items-center gap-4 p-5 sm:flex-col sm:items-start sm:p-6',
                    )}
                >
                    <Circulo icono={t.icono} tono={t.tono} className={cn(!compactos && 'sm:size-14')} />
                    <span className="grid gap-1">
                        <span className={cn('font-semibold', !compactos && 'sm:text-lg')}>{t.titulo}</span>
                        {!compactos && <span className="text-muted-foreground text-sm">{t.linea}</span>}
                    </span>
                </button>
            ))}
        </div>
    );
}

function CabezaPanel({ titulo, alVolver, children }: { titulo: string; alVolver: () => void; children?: React.ReactNode }) {
    return (
        <div className="flex items-center justify-between gap-2">
            <div className="flex min-w-0 items-center gap-2">
                <Button variant="ghost" size="icon" className="size-9 shrink-0" onClick={alVolver} aria-label="Elegir otra forma">
                    <ArrowLeft className="size-4" />
                </Button>
                <h3 className="truncate font-semibold">{titulo}</h3>
            </div>
            <div className="shrink-0">{children}</div>
        </div>
    );
}

export function PanelPegar({
    numeros,
    alCambiar,
    revisando,
    error,
    alVolver,
    alTerminar,
    hayLote,
}: {
    numeros: string;
    alCambiar: (s: string) => void;
    revisando: boolean;
    error: string | null;
    alVolver: () => void;
    alTerminar: () => void;
    hayLote: boolean;
}) {
    return (
        <section className="bg-muted/50 grid grid-cols-1 gap-3 rounded-xl p-4 sm:p-5">
            <CabezaPanel titulo="Pegar números" alVolver={alVolver}>
                {hayLote && (
                    <Button variant="outline" size="sm" onClick={alTerminar}>
                        Listo
                    </Button>
                )}
            </CabezaPanel>
            <textarea
                autoFocus
                aria-label="Números"
                rows={7}
                value={numeros}
                onChange={(e) => alCambiar(e.target.value)}
                placeholder={'Duber Pérez, 310 123 4567\nRosa Gómez, 315 987 6543\n300 555 1234'}
                className="bg-background border-input focus-visible:ring-ring min-h-40 w-full resize-y rounded-xl border px-3 py-2.5 font-mono text-sm leading-6 focus-visible:ring-2 focus-visible:outline-none"
            />
            <p className={cn('text-xs', error ? 'text-destructive' : 'text-muted-foreground')}>
                {error ??
                    (revisando ? (
                        <span className="inline-flex items-center gap-1.5">
                            <LoaderCircle className="size-3 animate-spin" /> Revisando números
                        </span>
                    ) : (
                        'Un número por línea. Si quieres, el nombre antes, separado por coma.'
                    ))}
            </p>
        </section>
    );
}

export function PanelCsv({
    tipo,
    alElegir,
    revisando,
    error,
    alVolver,
}: {
    tipo: Tipo;
    alElegir: (f: File) => void;
    revisando: boolean;
    error: string | null;
    alVolver: () => void;
}) {
    return (
        <section className="bg-muted/50 grid grid-cols-1 gap-4 rounded-xl p-4 sm:p-5">
            <CabezaPanel titulo="Subir archivo" alVolver={alVolver} />
            <label className="border-input hover:bg-background/60 flex cursor-pointer flex-col items-center gap-2 rounded-xl border border-dashed px-4 py-10 text-center transition-colors">
                {revisando ? (
                    <LoaderCircle className="text-muted-foreground size-6 animate-spin" />
                ) : (
                    <FileUp className="text-muted-foreground size-6" />
                )}
                <span className="font-medium">{revisando ? 'Leyendo el archivo' : 'Elige el CSV'}</span>
                <span className="text-muted-foreground text-sm">
                    Columnas: empresa, nombre, telefono, ciudad, departamento. Solo el teléfono es obligatorio
                    {tipo === 'pbx' ? ', y la empresa porque los textos de PBX la usan' : ''}.
                </span>
                <input
                    type="file"
                    accept=".csv,.txt"
                    aria-label="Archivo"
                    className="sr-only"
                    onChange={(e) => {
                        const f = e.target.files?.[0];
                        if (f) alElegir(f);
                        e.target.value = '';
                    }}
                />
            </label>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <a href="/listas/ejemplo.csv" className="text-primary inline-flex items-center gap-1.5 text-sm font-medium">
                    <Download className="size-4" /> Descargar ejemplo
                </a>
                {error && <p className="text-destructive text-sm">{error}</p>}
            </div>
        </section>
    );
}

export function PanelContactos({
    contactos,
    yaEstan,
    alAgregar,
    revisando,
    error,
    alVolver,
}: {
    contactos: ContactoElegible[] | undefined;
    yaEstan: Set<string>;
    alAgregar: (ids: number[]) => void;
    revisando: boolean;
    error: string | null;
    alVolver: () => void;
}) {
    const [buscar, setBuscar] = useState('');
    const [elegidos, setElegidos] = useState<number[]>([]);
    const visibles = (contactos ?? []).filter((c) => `${c.nombre ?? ''} ${c.empresa} ${c.telefono}`.toLowerCase().includes(buscar.toLowerCase()));

    return (
        <section className="bg-muted/50 grid grid-cols-1 gap-3 rounded-xl p-4 sm:p-5">
            <CabezaPanel titulo="Elegir de tus contactos" alVolver={alVolver}>
                <Button size="sm" disabled={elegidos.length === 0 || revisando} onClick={() => alAgregar(elegidos)}>
                    {revisando && <LoaderCircle className="size-4 animate-spin" />}
                    Agregar {elegidos.length > 0 ? elegidos.length : ''}
                </Button>
            </CabezaPanel>
            <Input
                placeholder="Buscar por nombre, empresa o número"
                value={buscar}
                onChange={(e) => setBuscar(e.target.value)}
                className="bg-background"
            />
            {contactos === undefined ? (
                <p className="text-muted-foreground flex items-center gap-2 py-6 text-sm">
                    <LoaderCircle className="size-4 animate-spin" /> Cargando contactos
                </p>
            ) : contactos.length === 0 ? (
                <p className="text-muted-foreground py-6 text-sm">Todavía no tienes contactos. Pega los números o sube un archivo.</p>
            ) : (
                <ul className="bg-background grid max-h-80 grid-cols-1 overflow-y-auto rounded-xl p-1">
                    {visibles.map((c) => {
                        const esta = yaEstan.has(c.telefono);
                        return (
                            <li key={c.id}>
                                <label
                                    className={cn(
                                        'hover:bg-muted flex min-h-12 cursor-pointer items-center gap-3 rounded-lg px-2 text-sm',
                                        esta && 'cursor-default opacity-50',
                                    )}
                                >
                                    <input
                                        type="checkbox"
                                        className="accent-primary size-4"
                                        disabled={esta}
                                        checked={esta || elegidos.includes(c.id)}
                                        onChange={(e) => setElegidos(e.target.checked ? [...elegidos, c.id] : elegidos.filter((x) => x !== c.id))}
                                    />
                                    <AvatarContacto nombre={c.nombre} respaldo={c.telefono} className="size-8" />
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate font-medium">{c.nombre ?? telefonoLegible(c.telefono)}</span>
                                        <span className="text-muted-foreground block truncate text-xs">
                                            {[c.empresa, telefonoLegible(c.telefono)].filter(Boolean).join(' · ')}
                                            {esta && ' · ya está en la lista'}
                                        </span>
                                    </span>
                                </label>
                            </li>
                        );
                    })}
                </ul>
            )}
            {error && <p className="text-destructive text-sm">{error}</p>}
        </section>
    );
}

function Bandera({ telefono }: { telefono: string }) {
    let pais: string | undefined;
    try {
        pais = parsePhoneNumber(`+${telefono}`)?.country;
    } catch {
        pais = undefined;
    }
    const B = pais ? banderas[pais as keyof typeof banderas] : undefined;
    return B ? (
        <span className="inline-block w-5 shrink-0 overflow-hidden rounded-[3px]">
            <B title={pais ?? ''} />
        </span>
    ) : null;
}

const chips: Record<Estado['tipo'], [string, string]> = {
    listo: ['Listo', 'bg-ok-soft text-ok'],
    falta: ['Falta dato', 'bg-warn-soft text-warn'],
    repetido: ['Repetido', 'bg-muted text-muted-foreground'],
    invalido: ['No válido', 'bg-bad-soft text-bad'],
};

function Chip({ estado }: { estado: Estado }) {
    const [texto, clase] = chips[estado.tipo];
    const chip = <span className={cn('inline-flex h-6 items-center rounded-full px-2.5 text-xs font-medium whitespace-nowrap', clase)}>{texto}</span>;
    if (!estado.motivo) return chip;
    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <button type="button" className="rounded-full">
                    {chip}
                </button>
            </TooltipTrigger>
            <TooltipContent className="max-w-64">{estado.motivo}</TooltipContent>
        </Tooltip>
    );
}

function Saludo({ valor, alCambiar }: { valor: string; alCambiar: (s: string) => void }) {
    const [editando, setEditando] = useState(false);
    if (editando) {
        return (
            <Input
                autoFocus
                aria-label="Saludo"
                className="h-8 w-36"
                defaultValue={valor}
                onBlur={(e) => {
                    alCambiar(e.target.value.trim());
                    setEditando(false);
                }}
                onKeyDown={(e) => e.key === 'Enter' && e.currentTarget.blur()}
            />
        );
    }
    return (
        <button type="button" onClick={() => setEditando(true)} className="group inline-flex max-w-full items-center gap-1.5 text-left font-medium">
            <span className={cn('truncate', !valor && 'text-muted-foreground font-normal')}>{valor || 'Sin nombre'}</span>
            <Pencil className="text-muted-foreground size-3 shrink-0 opacity-60 group-hover:opacity-100" />
        </button>
    );
}

export function TablaPersonas({
    filas,
    estados,
    saludoDe,
    alCambiarSaludo,
    alQuitar,
    alQuitarProblemas,
    alAgregar,
}: {
    filas: Fila[];
    estados: Map<string, Estado>;
    saludoDe: (f: Fila) => string;
    alCambiarSaludo: (f: Fila, s: string) => void;
    alQuitar: (f: Fila) => void;
    alQuitarProblemas: () => void;
    alAgregar?: () => void;
}) {
    const listas = filas.filter((f) => estados.get(f.clave)?.tipo === 'listo').length;
    const problemas = filas.length - listas;

    return (
        <section className="grid grid-cols-1 gap-3">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm">
                    <span className="text-base font-semibold">{listas}</span> {listas === 1 ? 'lista' : 'listas'}
                    {problemas > 0 && (
                        <>
                            <span className="text-muted-foreground"> · </span>
                            <span className="text-warn font-medium">{problemas} con problema</span>
                            <button
                                type="button"
                                onClick={alQuitarProblemas}
                                className="text-muted-foreground hover:text-foreground ml-2 text-xs underline"
                            >
                                Quitarlos
                            </button>
                        </>
                    )}
                </p>
                {alAgregar && (
                    <Button variant="outline" size="sm" onClick={alAgregar}>
                        <Plus className="size-4" /> Agregar más
                    </Button>
                )}
            </div>
            <div className="bg-muted/50 overflow-hidden rounded-xl">
                <div className="text-muted-foreground hidden grid-cols-[minmax(0,2fr)_minmax(0,1.4fr)_7rem_2.5rem] gap-4 px-4 py-2.5 text-xs font-medium md:grid">
                    <span>Persona</span>
                    <span>Teléfono</span>
                    <span>Estado</span>
                    <span />
                </div>
                <ul className="divide-border/60 divide-y">
                    {filas.map((f) => {
                        const estado = estados.get(f.clave) ?? { tipo: 'listo', motivo: null };
                        const guardado = [f.nombre, f.empresa].filter(Boolean).join(' · ');
                        const numero = /^57\d{10}$/.test(f.telefono) ? telefonoLegible(f.telefono) : f.telefono || 'Sin teléfono';
                        return (
                            <li
                                key={f.clave}
                                className="grid grid-cols-[auto_minmax(0,1fr)_auto_auto] items-center gap-x-3 gap-y-1 px-4 py-3 md:grid-cols-[minmax(0,2fr)_minmax(0,1.4fr)_7rem_2.5rem] md:gap-4"
                            >
                                <div className="contents md:flex md:min-w-0 md:items-center md:gap-3">
                                    <AvatarContacto
                                        nombre={(f.descarte === null && saludoDe(f)) || f.nombre || null}
                                        respaldo={f.telefono}
                                        className="size-9"
                                    />
                                    <div className="min-w-0">
                                        {f.descarte === null ? (
                                            <Saludo valor={saludoDe(f)} alCambiar={(s) => alCambiarSaludo(f, s)} />
                                        ) : (
                                            <span className="text-muted-foreground block truncate font-medium">{numero}</span>
                                        )}
                                        <span className="text-muted-foreground hidden truncate text-xs md:block">
                                            {f.descarte === null ? guardado || 'Sin nombre guardado' : `Fila ${f.fila}`}
                                        </span>
                                        <span className="text-muted-foreground block truncate text-xs md:hidden">
                                            {estado.tipo !== 'listo' && estado.motivo
                                                ? estado.motivo
                                                : [guardado, numero].filter(Boolean).join(' · ')}
                                        </span>
                                    </div>
                                </div>
                                <span className="hidden min-w-0 items-center gap-2 text-sm tabular-nums md:flex">
                                    {f.descarte === null ? (
                                        <>
                                            <Bandera telefono={f.telefono} />
                                            <span className="truncate">{telefonoLegible(f.telefono)}</span>
                                        </>
                                    ) : (
                                        <span className="text-muted-foreground truncate">{numero}</span>
                                    )}
                                </span>
                                <span>
                                    <Chip estado={estado} />
                                </span>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="text-muted-foreground size-9"
                                    aria-label="Quitar"
                                    onClick={() => alQuitar(f)}
                                >
                                    <X className="size-4" />
                                </Button>
                            </li>
                        );
                    })}
                </ul>
            </div>
        </section>
    );
}
