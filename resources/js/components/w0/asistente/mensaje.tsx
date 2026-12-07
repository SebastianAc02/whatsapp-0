import { Button } from '@/components/ui/button';
import { AvatarContacto } from '@/components/w0/avatar-contacto';
import { telefonoLegible } from '@/lib/formato';
import { desconocidas, partes, redactar } from '@/lib/redactar';
import { cn } from '@/lib/utils';
import { ChevronLeft, ChevronRight, PenLine, TriangleAlert } from 'lucide-react';
import { useRef } from 'react';
import { datosDe, type Fila, type Plantilla } from './comun';

const variables = ['nombre', 'empresa', 'ciudad', 'departamento'];

/** Tarjetas de plantilla, el editor y los chips de variables. */
export function Editor({
    plantillas,
    texto,
    alCambiar,
    etiqueta,
}: {
    plantillas: Plantilla[];
    texto: string;
    alCambiar: (t: string) => void;
    etiqueta: string;
}) {
    const ref = useRef<HTMLTextAreaElement>(null);
    const elegida = plantillas.find((p) => p.texto === texto)?.id ?? null;
    const malas = desconocidas(texto);

    const insertar = (v: string) => {
        const el = ref.current;
        const marca = `{${v}}`;
        if (!el) return alCambiar(texto + marca);
        const [a, b] = [el.selectionStart, el.selectionEnd];
        alCambiar(texto.slice(0, a) + marca + texto.slice(b));
        requestAnimationFrame(() => {
            el.focus();
            el.setSelectionRange(a + marca.length, a + marca.length);
        });
    };

    return (
        <div className="grid gap-5">
            <div className="grid gap-2">
                <span className="text-muted-foreground text-xs font-medium tracking-wide uppercase">Plantilla</span>
                <div className="grid grid-cols-2 gap-2">
                    {plantillas.map((p) => (
                        <button
                            key={p.id}
                            type="button"
                            onClick={() => alCambiar(p.texto)}
                            className={cn(
                                'grid gap-1 rounded-xl p-3 text-left transition-colors',
                                elegida === p.id ? 'bg-primary/10 ring-primary ring-1' : 'bg-muted/50 hover:bg-muted',
                            )}
                        >
                            <span className="truncate text-sm font-medium">{p.nombre}</span>
                            <span className="text-muted-foreground line-clamp-2 text-xs">{p.texto}</span>
                        </button>
                    ))}
                    <button
                        type="button"
                        onClick={() => {
                            alCambiar('');
                            ref.current?.focus();
                        }}
                        className={cn(
                            'flex items-center gap-2 rounded-xl p-3 text-left text-sm font-medium transition-colors',
                            elegida === null ? 'bg-primary/10 ring-primary ring-1' : 'bg-muted/50 hover:bg-muted',
                        )}
                    >
                        <PenLine className="text-muted-foreground size-4" /> Escribir uno
                    </button>
                </div>
            </div>

            <div className="grid gap-2">
                <label htmlFor="mensaje" className="text-muted-foreground text-xs font-medium tracking-wide uppercase">
                    {etiqueta}
                </label>
                <textarea
                    id="mensaje"
                    ref={ref}
                    rows={6}
                    value={texto}
                    onChange={(e) => alCambiar(e.target.value)}
                    placeholder="Escribe el mensaje. Usa las variables de abajo para personalizarlo."
                    className="bg-background border-input focus-visible:ring-ring w-full resize-y rounded-xl border px-3 py-2.5 text-sm leading-6 focus-visible:ring-2 focus-visible:outline-none"
                />
                <div className="flex flex-wrap items-center gap-2">
                    <span className="text-muted-foreground text-xs">Insertar:</span>
                    {variables.map((v) => (
                        <button
                            key={v}
                            type="button"
                            onClick={() => insertar(v)}
                            className="bg-primary/10 text-primary hover:bg-primary/15 h-7 rounded-full px-2.5 font-mono text-xs font-medium"
                        >
                            {`{${v}}`}
                        </button>
                    ))}
                </div>
                {malas.length > 0 && (
                    <p className="text-destructive text-sm">
                        {malas.map((m) => `{${m}}`).join(', ')} no existe. Puedes usar {variables.map((v) => `{${v}}`).join(', ')}.
                    </p>
                )}
            </div>
        </div>
    );
}

/** Celular con el mensaje final de una persona; con flechas se pasa de persona en persona. */
export function VistaCelular({
    texto,
    personas,
    indice,
    alMover,
    saludoDe,
}: {
    texto: string;
    personas: Fila[];
    indice: number;
    alMover: (i: number) => void;
    saludoDe: (f: Fila) => string;
}) {
    const p = personas[indice];
    const nombre = p ? p.nombre || telefonoLegible(p.telefono) : '';
    const datos = p ? datosDe(p, saludoDe(p)) : null;
    const r = datos ? redactar(texto, datos) : null;
    const malas = desconocidas(texto).length > 0;

    return (
        <div className="grid gap-3">
            <div className="flex items-center justify-between gap-2">
                <span className="text-muted-foreground min-w-0 truncate text-sm">
                    Ver como: <span className="text-foreground font-medium">{nombre || 'nadie todavía'}</span>
                </span>
                <div className="flex shrink-0 items-center gap-1">
                    <span className="text-muted-foreground mr-1 text-xs tabular-nums">
                        {personas.length > 0 ? `${indice + 1} de ${personas.length}` : ''}
                    </span>
                    <Button
                        variant="ghost"
                        size="icon"
                        className="size-8"
                        aria-label="Anterior"
                        disabled={indice <= 0}
                        onClick={() => alMover(indice - 1)}
                    >
                        <ChevronLeft className="size-4" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        className="size-8"
                        aria-label="Siguiente"
                        disabled={indice >= personas.length - 1}
                        onClick={() => alMover(indice + 1)}
                    >
                        <ChevronRight className="size-4" />
                    </Button>
                </div>
            </div>

            <div className="bg-muted/50 mx-auto w-full max-w-sm rounded-[2rem] p-2.5">
                <div className="bg-background overflow-hidden rounded-[1.6rem]">
                    <div className="flex items-center gap-3 px-4 py-3">
                        <AvatarContacto nombre={p?.nombre || null} respaldo={p?.telefono} className="size-8" />
                        <div className="min-w-0">
                            <p className="truncate text-sm font-semibold">{nombre || 'Contacto'}</p>
                            <p className="text-muted-foreground truncate text-xs">{p ? telefonoLegible(p.telefono) : ''}</p>
                        </div>
                    </div>
                    <div className="bg-chat flex min-h-72 flex-col justify-end gap-2 px-3 py-4">
                        {!p || texto.trim() === '' ? (
                            <p className="text-muted-foreground self-center text-center text-sm">
                                {!p ? 'Agrega personas para ver su mensaje.' : 'Escribe el mensaje para verlo aquí.'}
                            </p>
                        ) : malas ? (
                            <Aviso>Corrige el texto: tiene una variable que no existe.</Aviso>
                        ) : r?.texto === null ? (
                            <Aviso>
                                A {saludoDe(p) || nombre} le falta {r.faltantes.join(' y ')}: no le sale este mensaje.
                            </Aviso>
                        ) : (
                            <div className="bg-bubble-out max-w-[85%] self-end rounded-2xl rounded-br-md px-3 py-2 text-sm leading-6 whitespace-pre-wrap shadow-xs">
                                {datos &&
                                    partes(texto, datos).map((x, i) =>
                                        x.variable ? (
                                            <mark key={i} className="bg-primary/15 text-foreground rounded px-0.5">
                                                {x.texto}
                                            </mark>
                                        ) : (
                                            <span key={i}>{x.texto}</span>
                                        ),
                                    )}
                                <span className="text-muted-foreground float-right mt-2 ml-3 text-[10px]">ahora</span>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}

function Aviso({ children }: { children: React.ReactNode }) {
    return (
        <div className="bg-warn-soft text-warn flex items-start gap-2 self-stretch rounded-xl px-3 py-2.5 text-sm">
            <TriangleAlert className="mt-0.5 size-4 shrink-0" />
            <span>{children}</span>
        </div>
    );
}
