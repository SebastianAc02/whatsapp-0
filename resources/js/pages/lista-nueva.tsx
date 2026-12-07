import { Button } from '@/components/ui/button';
import { TooltipProvider } from '@/components/ui/tooltip';
import {
    aFilas,
    estados as calcularEstados,
    type Estado,
    type Fila,
    paraEnviar,
    type Plantilla,
    type Revision,
    ritmos,
    type Tipo,
} from '@/components/w0/asistente/comun';
import { Editor, VistaCelular } from '@/components/w0/asistente/mensaje';
import {
    Circulo,
    type ContactoElegible,
    type Fuente,
    PanelContactos,
    PanelCsv,
    PanelPegar,
    TablaPersonas,
    Tiles,
} from '@/components/w0/asistente/personas';
import AppLayout from '@/layouts/app-layout';
import { desconocidas } from '@/lib/redactar';
import { cn } from '@/lib/utils';
import { Head, router } from '@inertiajs/react';
import { CalendarClock, Check, Gauge, LoaderCircle, MessageSquareText, Pencil, Rabbit, Turtle, Users } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';

interface Props {
    tipo: Tipo;
    titulo: string;
    nombre: string;
    revision: Revision | null;
    plantillas: Plantilla[];
    sugerida: number | null;
    sugerida_b: number | null;
    contactos?: ContactoElegible[];
}

const pasos = ['Personas', 'Mensaje', 'Envío'];

function primerError(e: Record<string, string>): string {
    return Object.values(e)[0] ?? 'No se pudo revisar.';
}

export default function ListaNueva({ tipo, titulo, nombre: nombreInicial, plantillas, sugerida, sugerida_b, contactos }: Props) {
    const pbx = tipo === 'pbx';
    const textoDe = (id: number | null) => plantillas.find((p) => p.id === id)?.texto ?? '';

    const [paso, setPaso] = useState(0);
    const [nombre, setNombre] = useState(nombreInicial);
    const [nombreTocado, setNombreTocado] = useState(false);
    const [editandoNombre, setEditandoNombre] = useState(false);

    // Personas: las ya agregadas y el lote que se está pegando, que se asienta al salir del panel.
    const [filas, setFilas] = useState<Fila[]>([]);
    const [lote, setLote] = useState<Fila[]>([]);
    const [fuente, setFuente] = useState<Fuente | null>(null);
    const [agregando, setAgregando] = useState(false);
    const [numeros, setNumeros] = useState('');
    const [revisando, setRevisando] = useState(false);
    const [errorFuente, setErrorFuente] = useState<string | null>(null);
    const [saludos, setSaludos] = useState<Record<string, string>>({});
    const contador = useRef(0);

    // Mensaje y envío.
    const [textoA, setTextoA] = useState(textoDe(sugerida));
    const [textoB, setTextoB] = useState(pbx ? textoDe(sugerida_b) : '');
    const [pestana, setPestana] = useState<'a' | 'b'>('a');
    const [verComo, setVerComo] = useState(0);
    const [ritmo, setRitmo] = useState('normal');
    const [termina, setTermina] = useState<Record<string, string | null> | null>(null);
    const [creando, setCreando] = useState(false);
    const [errorFinal, setErrorFinal] = useState<string | null>(null);

    const todas = useMemo(() => [...filas, ...lote], [filas, lote]);
    const saludoDe = (f: Fila) => saludos[f.telefono] ?? f.saludo ?? '';
    const estados = useMemo(() => calcularEstados(todas, textoA, (f) => saludos[f.telefono] ?? f.saludo ?? ''), [todas, textoA, saludos]);
    const tipoDe = (f: Fila): Estado['tipo'] => estados.get(f.clave)?.tipo ?? 'listo';
    const entran = todas.filter((f) => f.descarte === null && tipoDe(f) !== 'repetido');
    const listas = entran.filter((f) => tipoDe(f) === 'listo');
    const yaEstan = useMemo(() => new Set(todas.map((f) => f.telefono)), [todas]);

    const revisar = (datos: Record<string, unknown>, alListo: (r: Revision) => void, archivo = false) => {
        const n = ++contador.current;
        setRevisando(true);
        setErrorFuente(null);
        router.post('/listas/revisar', { tipo, ...datos } as never, {
            only: ['revision'],
            forceFormData: archivo,
            preserveState: true,
            preserveScroll: true,
            preserveUrl: true,
            onSuccess: (page) => {
                if (n === contador.current) alListo(page.props.revision as Revision);
            },
            onError: (e) => {
                if (n === contador.current) setErrorFuente(primerError(e));
            },
            onFinish: () => {
                if (n === contador.current) setRevisando(false);
            },
        });
    };

    // Lo pegado se revisa solo, medio segundo después de la última tecla.
    useEffect(() => {
        if (fuente !== 'texto') return;
        if (numeros.trim() === '') {
            setLote([]);
            return;
        }
        const t = window.setTimeout(() => revisar({ fuente: 'texto', numeros }, (r) => setLote(aFilas(r, `p${contador.current}`))), 500);
        return () => window.clearTimeout(t);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [numeros, fuente]);

    const asentarLote = () => {
        if (lote.length > 0) setFilas((f) => [...f, ...lote]);
        setLote([]);
        setNumeros('');
    };

    const elegirFuente = (f: Fuente | null) => {
        asentarLote();
        setErrorFuente(null);
        setFuente(f);
        setAgregando(false);
        if (f === 'contactos' && contactos === undefined) router.reload({ only: ['contactos'] });
    };

    const subirArchivo = (archivo: File) =>
        revisar(
            { fuente: 'csv', archivo },
            (r) => {
                setFilas((f) => [...f, ...aFilas(r, `c${contador.current}`)]);
                setFuente(null);
                if (!nombreTocado) {
                    const base = archivo.name
                        .replace(/\.[^.]+$/, '')
                        .replace(/[-_]+/g, ' ')
                        .trim();
                    if (base) setNombre(base.slice(0, 120));
                }
            },
            true,
        );

    const agregarContactos = (ids: number[]) =>
        revisar({ fuente: 'contactos', contactos: ids }, (r) => {
            setFilas((f) => [...f, ...aFilas(r, `k${contador.current}`)]);
            setFuente(null);
        });

    const quitar = (f: Fila) => {
        setFilas((x) => x.filter((y) => y.clave !== f.clave));
        setLote((x) => x.filter((y) => y.clave !== f.clave));
    };
    const quitarProblemas = () => {
        const buenas = (x: Fila[]) => x.filter((y) => tipoDe(y) === 'listo');
        setFilas(buenas);
        setLote(buenas);
    };

    // En PBX, al llegar al envío, se calcula cuándo termina cada ritmo con la lista completa.
    useEffect(() => {
        if (!pbx || paso !== 2) return;
        setTermina(null);
        revisar({ fuente: 'filas', filas: paraEnviar(entran) }, (r) => setTermina(r.termina));
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [paso]);

    const textoActivo = pbx && pestana === 'b' ? textoB : textoA;
    const faltanDato = entran.length - listas.length;

    const razon = (): string | null => {
        if (paso === 0) {
            if (revisando) return 'Revisando números';
            if (entran.length === 0) return 'Agrega al menos un número';
            return null;
        }
        if (paso === 1) {
            if (textoA.trim() === '') return pbx ? 'Escribe el texto A' : 'Escribe el mensaje';
            if ([textoA, textoB].some((t) => desconocidas(t).length > 0)) return 'Corrige la variable que no existe';
            if (listas.length === 0) return 'A nadie le sale este mensaje: le falta un dato';
        }
        return null;
    };

    const continuar = () => {
        if (paso === 0) asentarLote();
        if (paso < 2) {
            setPaso(paso + 1);
            setVerComo(0);
            window.scrollTo({ top: 0 });
            return;
        }
        setCreando(true);
        setErrorFinal(null);
        router.post(
            '/listas',
            {
                tipo,
                fuente: 'filas',
                nombre,
                filas: paraEnviar(entran),
                plantilla_a: textoA,
                plantilla_b: pbx ? textoB : '',
                ritmo: pbx ? ritmo : '',
                saludos,
            } as never,
            {
                onError: (e) => setErrorFinal(primerError(e)),
                onFinish: () => setCreando(false),
            },
        );
    };

    const bloqueo = razon();
    const plantillaNombre = (t: string) => plantillas.find((p) => p.texto === t)?.nombre ?? 'Texto propio';

    return (
        <AppLayout breadcrumbs={[{ title: titulo, href: `/listas/nueva?tipo=${tipo}` }]}>
            <Head title={titulo} />
            <TooltipProvider delayDuration={150}>
                <div className="flex flex-1 flex-col">
                    <div className="mx-auto grid w-full max-w-[1100px] flex-1 grid-cols-1 content-start gap-8 pb-8">
                        <header className="grid gap-6">
                            <div className="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                                <h1 className="text-2xl font-semibold tracking-tight">{titulo}</h1>
                                {editandoNombre ? (
                                    <input
                                        autoFocus
                                        aria-label="Nombre de la lista"
                                        maxLength={120}
                                        defaultValue={nombre}
                                        onFocus={(e) => e.currentTarget.select()}
                                        className="bg-muted/60 focus-visible:ring-ring h-8 min-w-0 rounded-lg px-2 text-base focus-visible:ring-2 focus-visible:outline-none"
                                        onBlur={(e) => {
                                            const v = e.target.value.trim();
                                            if (v) {
                                                setNombre(v);
                                                setNombreTocado(true);
                                            }
                                            setEditandoNombre(false);
                                        }}
                                        onKeyDown={(e) => e.key === 'Enter' && e.currentTarget.blur()}
                                    />
                                ) : (
                                    <button
                                        type="button"
                                        onClick={() => setEditandoNombre(true)}
                                        className="text-muted-foreground hover:text-foreground group inline-flex min-w-0 items-center gap-1.5 text-base"
                                        aria-label={`Nombre de la lista: ${nombre}. Cambiar`}
                                    >
                                        <span className="truncate">{nombre}</span>
                                        <Pencil className="size-3.5 opacity-60 group-hover:opacity-100" />
                                    </button>
                                )}
                            </div>
                            <ol className="flex items-center gap-2 sm:gap-3">
                                {pasos.map((t, i) => {
                                    const hecho = i < paso;
                                    const actual = i === paso;
                                    return (
                                        <li key={t} className={cn('flex items-center gap-2 sm:gap-3', i < pasos.length - 1 && 'flex-1')}>
                                            <button
                                                type="button"
                                                disabled={!hecho}
                                                onClick={() => setPaso(i)}
                                                aria-current={actual ? 'step' : undefined}
                                                className="flex items-center gap-2 disabled:cursor-default"
                                            >
                                                <span
                                                    className={cn(
                                                        'flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold transition-colors',
                                                        actual && 'bg-primary text-primary-foreground',
                                                        hecho && 'bg-primary/15 text-primary',
                                                        !actual && !hecho && 'bg-muted text-muted-foreground',
                                                    )}
                                                >
                                                    {hecho ? <Check className="size-4" /> : i + 1}
                                                </span>
                                                <span className={cn('text-sm', actual ? 'font-semibold' : 'text-muted-foreground max-sm:sr-only')}>
                                                    {t}
                                                </span>
                                            </button>
                                            {i < pasos.length - 1 && <span className={cn('h-px flex-1', hecho ? 'bg-primary/40' : 'bg-border')} />}
                                        </li>
                                    );
                                })}
                            </ol>
                        </header>

                        {paso === 0 && (
                            <section className="grid grid-cols-1 gap-6">
                                <div className="grid gap-1">
                                    <h2 className="text-xl font-semibold">¿A quién le escribes?</h2>
                                    <p className="text-muted-foreground text-sm">
                                        {pbx
                                            ? 'Le escribe a cada número para pedir el del gerente, uno por uno y con pausas al azar.'
                                            : tipo === 'llamar'
                                              ? 'La gente que vas a llamar hoy. Cuando marques que no contestó, le sale el mensaje.'
                                              : 'La gente que pasas a on hold hoy. Cuando la marques, le sale el mensaje.'}
                                    </p>
                                </div>
                                {fuente === null && (todas.length === 0 || agregando) && (
                                    <Tiles compactos={todas.length > 0} alElegir={elegirFuente} />
                                )}
                                {fuente === 'texto' && (
                                    <PanelPegar
                                        numeros={numeros}
                                        alCambiar={setNumeros}
                                        revisando={revisando}
                                        error={errorFuente}
                                        hayLote={lote.length > 0}
                                        alVolver={() => {
                                            setLote([]);
                                            setNumeros('');
                                            setFuente(null);
                                        }}
                                        alTerminar={() => elegirFuente(null)}
                                    />
                                )}
                                {fuente === 'csv' && (
                                    <PanelCsv
                                        tipo={tipo}
                                        alElegir={subirArchivo}
                                        revisando={revisando}
                                        error={errorFuente}
                                        alVolver={() => elegirFuente(null)}
                                    />
                                )}
                                {fuente === 'contactos' && (
                                    <PanelContactos
                                        contactos={contactos}
                                        yaEstan={yaEstan}
                                        alAgregar={agregarContactos}
                                        revisando={revisando}
                                        error={errorFuente}
                                        alVolver={() => elegirFuente(null)}
                                    />
                                )}
                                {todas.length > 0 && (
                                    <TablaPersonas
                                        filas={todas}
                                        estados={estados}
                                        saludoDe={saludoDe}
                                        alCambiarSaludo={(f, s) => setSaludos({ ...saludos, [f.telefono]: s })}
                                        alQuitar={quitar}
                                        alQuitarProblemas={quitarProblemas}
                                        alAgregar={fuente === null && !agregando ? () => setAgregando(true) : undefined}
                                    />
                                )}
                            </section>
                        )}

                        {paso === 1 && (
                            <section className="grid grid-cols-1 gap-6">
                                <div className="grid gap-1">
                                    <h2 className="text-xl font-semibold">¿Qué les mandas?</h2>
                                    <p className="text-muted-foreground text-sm">
                                        {pbx
                                            ? 'Con dos textos se reparten mitad y mitad para ver cuál consigue más números.'
                                            : 'Elige una plantilla o escribe el tuyo. En la vista previa ves cómo le llega a cada persona.'}
                                    </p>
                                </div>
                                <div className="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,24rem)] lg:gap-12">
                                    <div className="grid content-start gap-4">
                                        {pbx && (
                                            <div role="tablist" className="bg-muted/60 inline-flex w-fit gap-1 rounded-xl p-1">
                                                {(['a', 'b'] as const).map((x) => (
                                                    <button
                                                        key={x}
                                                        role="tab"
                                                        type="button"
                                                        aria-selected={pestana === x}
                                                        onClick={() => setPestana(x)}
                                                        className={cn(
                                                            'h-8 rounded-lg px-4 text-sm font-medium transition-colors',
                                                            pestana === x ? 'bg-background shadow-xs' : 'text-muted-foreground hover:text-foreground',
                                                        )}
                                                    >
                                                        Texto {x.toUpperCase()}
                                                    </button>
                                                ))}
                                            </div>
                                        )}
                                        <Editor
                                            key={pestana}
                                            plantillas={plantillas}
                                            texto={textoActivo}
                                            alCambiar={pbx && pestana === 'b' ? setTextoB : setTextoA}
                                            etiqueta={pbx ? `Texto ${pestana.toUpperCase()}${pestana === 'b' ? ' (opcional)' : ''}` : 'Mensaje'}
                                        />
                                        {faltanDato > 0 && textoA.trim() !== '' && (
                                            <p className={cn('text-sm', listas.length === 0 ? 'text-destructive' : 'text-warn')}>
                                                A {faltanDato} de {entran.length} no les sale porque les falta un dato. Escribe un texto sin ese dato
                                                o súbelos en un archivo que lo traiga.
                                            </p>
                                        )}
                                    </div>
                                    <div className="lg:sticky lg:top-6 lg:self-start">
                                        <VistaCelular
                                            texto={textoActivo}
                                            personas={entran}
                                            indice={Math.min(verComo, Math.max(entran.length - 1, 0))}
                                            alMover={setVerComo}
                                            saludoDe={saludoDe}
                                        />
                                    </div>
                                </div>
                            </section>
                        )}

                        {paso === 2 && (
                            <section className="grid grid-cols-1 gap-6">
                                <div className="grid gap-1">
                                    <h2 className="text-xl font-semibold">{pbx ? '¿A qué ritmo sale?' : 'Todo listo'}</h2>
                                    <p className="text-muted-foreground text-sm">Revisa el resumen antes de {pbx ? 'empezar' : 'crear la lista'}.</p>
                                </div>
                                <div className="grid gap-3 md:grid-cols-3">
                                    <Resumen icono={Users} tono={1} titulo="Personas">
                                        <p className="text-2xl font-semibold tabular-nums">{entran.length}</p>
                                        <p className="text-muted-foreground text-sm">
                                            {faltanDato === 0 ? 'A todas les sale el mensaje.' : `A ${faltanDato} les falta un dato y no les sale.`}
                                            {todas.length > entran.length && ` ${todas.length - entran.length} no entran por un problema.`}
                                        </p>
                                    </Resumen>
                                    <Resumen icono={MessageSquareText} tono={2} titulo={pbx ? 'Textos' : 'Mensaje'}>
                                        <p className="font-semibold">
                                            {plantillaNombre(textoA)}
                                            {pbx && textoB.trim() !== '' && ` y ${plantillaNombre(textoB)}`}
                                        </p>
                                        <p className="text-muted-foreground line-clamp-3 text-sm whitespace-pre-line">{textoA}</p>
                                    </Resumen>
                                    <Resumen icono={CalendarClock} tono={4} titulo="Cuándo sale">
                                        {pbx ? (
                                            <>
                                                <p className="font-semibold">Uno a la vez, con pausas</p>
                                                <p className="text-muted-foreground text-sm">Solo de lunes a viernes, de 8:00 a 18:00.</p>
                                            </>
                                        ) : (
                                            <>
                                                <p className="font-semibold">Uno por uno</p>
                                                <p className="text-muted-foreground text-sm">
                                                    Sale cuando toques {tipo === 'llamar' ? 'No contestó' : 'Lo pasé a on hold'} en cada persona.
                                                </p>
                                            </>
                                        )}
                                    </Resumen>
                                </div>
                                {pbx && (
                                    <div role="radiogroup" aria-label="Ritmo" className="grid gap-3 md:grid-cols-3">
                                        {ritmos.map((r, i) => {
                                            const on = ritmo === r.valor;
                                            const Icono = [Rabbit, Gauge, Turtle][i];
                                            return (
                                                <button
                                                    key={r.valor}
                                                    type="button"
                                                    role="radio"
                                                    aria-checked={on}
                                                    onClick={() => setRitmo(r.valor)}
                                                    className={cn(
                                                        'flex items-center gap-4 rounded-xl p-5 text-left transition-colors',
                                                        on ? 'bg-primary/10 ring-primary ring-1' : 'bg-muted/50 hover:bg-muted',
                                                    )}
                                                >
                                                    <Circulo icono={Icono} tono={on ? 1 : 8} />
                                                    <span className="grid gap-0.5">
                                                        <span className="font-semibold">
                                                            {r.titulo}
                                                            {r.valor === 'normal' && (
                                                                <span className="text-muted-foreground text-xs font-normal"> recomendado</span>
                                                            )}
                                                        </span>
                                                        <span className="text-muted-foreground text-sm">{r.cada}</span>
                                                        <span className="text-sm">
                                                            {termina === null ? (
                                                                <span className="text-muted-foreground inline-flex items-center gap-1">
                                                                    <LoaderCircle className="size-3 animate-spin" /> Calculando
                                                                </span>
                                                            ) : termina[r.valor] ? (
                                                                `Termina ${termina[r.valor]}`
                                                            ) : null}
                                                        </span>
                                                    </span>
                                                </button>
                                            );
                                        })}
                                    </div>
                                )}
                            </section>
                        )}
                    </div>

                    <div className="bg-background/95 supports-[backdrop-filter]:bg-background/80 sticky bottom-[calc(3.5rem+env(safe-area-inset-bottom))] z-30 -mx-4 mt-auto -mb-6 border-t backdrop-blur sm:bottom-0 sm:-mx-6">
                        <div className="mx-auto flex max-w-[1100px] items-center gap-3 px-4 py-3 sm:px-6">
                            <Button variant="ghost" onClick={() => setPaso(paso - 1)} className={cn(paso === 0 && 'invisible')}>
                                Atrás
                            </Button>
                            <p className={cn('ml-auto min-w-0 text-right text-xs', errorFinal ? 'text-destructive' : 'text-muted-foreground')}>
                                {errorFinal ?? bloqueo ?? (paso === 0 ? `${entran.length} ${entran.length === 1 ? 'persona' : 'personas'}` : '')}
                            </p>
                            <Button
                                size={paso === 2 ? 'lg' : 'default'}
                                disabled={bloqueo !== null || creando}
                                onClick={continuar}
                                className={cn('shrink-0', paso === 2 && 'px-6 text-base')}
                            >
                                {creando && <LoaderCircle className="size-4 animate-spin" />}
                                {paso < 2 ? 'Continuar' : pbx ? 'Empezar envíos' : 'Crear lista'}
                            </Button>
                        </div>
                    </div>
                </div>
            </TooltipProvider>
        </AppLayout>
    );
}

function Resumen({ icono, tono, titulo, children }: { icono: typeof Users; tono: number; titulo: string; children: React.ReactNode }) {
    return (
        <div className="bg-muted/50 grid content-start gap-3 rounded-xl p-5">
            <div className="flex items-center gap-3">
                <Circulo icono={icono} tono={tono} className="size-10" />
                <span className="text-muted-foreground text-sm font-medium">{titulo}</span>
            </div>
            <div className="grid gap-1">{children}</div>
        </div>
    );
}
