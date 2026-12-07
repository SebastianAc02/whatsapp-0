import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { AvatarContacto } from '@/components/w0/avatar-contacto';
import { EstadoProgramadoBadge } from '@/components/w0/estado-badge';
import { AccionesProgramado } from '@/components/w0/programado';
import { Vacio } from '@/components/w0/vacio';
import AppLayout from '@/layouts/app-layout';
import { corta, fecha, hora, resultadosEvento, separadorDia } from '@/lib/formato';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { CalendarClock, Clock, FileText, History, Inbox, MessageCircle, Send, X, Zap } from 'lucide-react';
import { FormEvent, KeyboardEvent, useLayoutEffect, useRef, useState } from 'react';

interface Toque {
    id: number;
    direccion: 'entra' | 'sale';
    texto: string | null;
    origen: string | null;
    plantilla: string | null;
    editado: boolean;
    en: string;
}

interface Programado {
    id: number;
    texto: string | null;
    estado: string;
    sale_a: string;
    regla: string | null;
    plantilla: string | null;
    intentos: number;
}

interface Contacto {
    id: number;
    nombre: string | null;
    telefono: string;
    iniciales: string;
}

interface Plantilla {
    id: number;
    nombre: string;
    version: number;
    redactado: string | null;
    faltantes: string[];
}

interface CampanaDelContacto {
    id: number;
    campana_id: number;
    nombre: string;
    variante: string;
    estado: string;
    numero: string | null;
    dio_numero: boolean;
    manual: boolean;
}

/** En qué campaña está y si dio el número del gerente. La corrección del dueño manda sobre la detección. */
function PanelCampana({ cc }: { cc: CampanaDelContacto }) {
    const [numero, setNumero] = useState(cc.numero ?? '');
    const marcar = (dio: boolean) =>
        router.post(`/campanas/contactos/${cc.id}/numero`, { dio, numero: dio ? numero : null }, { preserveScroll: true });

    return (
        <Card className="gap-4">
            <CardHeader>
                <CardDescription>Campaña</CardDescription>
                <CardTitle className="text-base">
                    <Link href={`/campanas/${cc.campana_id}`} className="hover:underline">
                        {cc.nombre}
                    </Link>
                </CardTitle>
            </CardHeader>
            <CardContent className="grid gap-3 text-sm">
                <div className="text-muted-foreground">
                    Plantilla {cc.variante} · {cc.dio_numero ? `dio número${cc.manual ? ' (marcado a mano)' : ''}` : 'sin número'}
                </div>
                <Input placeholder="Número del gerente" value={numero} onChange={(e) => setNumero(e.target.value)} className="tabular-nums" />
                <div className="flex gap-2">
                    <Button size="sm" variant={cc.dio_numero ? 'default' : 'outline'} onClick={() => marcar(true)}>
                        Dio número
                    </Button>
                    <Button size="sm" variant={!cc.dio_numero ? 'default' : 'outline'} onClick={() => marcar(false)}>
                        No dio número
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}

interface Props {
    contacto: Contacto;
    cuenta: {
        id: number;
        nombre: string;
        ciudad: string | null;
        departamento: string | null;
        estado: string;
        ciclo: number;
        contactos: { id: number; nombre: string | null; telefono: string }[];
    };
    toques: Toque[];
    programados: Programado[];
    eventos: { id: number; evento: string; fuente: string; resultado: string; en: string | null }[];
    plantillas: Plantilla[];
    campanas: CampanaDelContacto[];
    estados: { valor: string; etiqueta: string }[];
}

/** Caja de escribir fija abajo de la conversación, con selector de plantilla al lado. */
function CajaMensaje({ contacto, plantillas }: { contacto: Contacto; plantillas: Plantilla[] }) {
    const [programar, setProgramar] = useState(false);
    const form = useForm<{ texto: string; plantilla_id: number | null; sale_a: string }>({ texto: '', plantilla_id: null, sale_a: '' });
    const elegida = plantillas.find((p) => p.id === form.data.plantilla_id);

    const elegir = (valor: string) => {
        const p = plantillas.find((x) => String(x.id) === valor);
        form.setData({ ...form.data, plantilla_id: p?.id ?? null, texto: p?.redactado ?? form.data.texto });
    };

    const listo = form.data.texto.trim() !== '' && !form.processing && (!programar || form.data.sale_a !== '');

    const enviar = (e?: FormEvent) => {
        e?.preventDefault();
        if (!listo) return;
        form.transform((d) => ({ ...d, sale_a: programar && d.sale_a ? d.sale_a : null }));
        form.post(`/contactos/${contacto.id}/mensajes`, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setProgramar(false);
            },
        });
    };

    const teclas = (e: KeyboardEvent<HTMLTextAreaElement>) => {
        if (e.key === 'Enter' && !e.shiftKey && !e.nativeEvent.isComposing) {
            e.preventDefault();
            enviar();
        }
    };

    return (
        <form onSubmit={enviar} className="bg-background grid gap-2 border-t px-3 py-3 sm:px-4">
            {elegida && elegida.faltantes.length > 0 && (
                <p className="text-warn text-xs">A este contacto le falta: {elegida.faltantes.join(', ')}. Escribe el texto a mano.</p>
            )}
            {programar && (
                <div className="flex flex-wrap items-center gap-2 text-sm">
                    <CalendarClock className="text-muted-foreground size-4" />
                    <Label htmlFor="sale_a" className="text-muted-foreground font-normal">
                        Sale el
                    </Label>
                    <Input
                        id="sale_a"
                        type="datetime-local"
                        value={form.data.sale_a}
                        onChange={(e) => form.setData('sale_a', e.target.value)}
                        className="h-8 w-auto tabular-nums"
                    />
                    <span className="text-muted-foreground text-xs">hora de Bogotá</span>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="ml-auto size-7"
                        onClick={() => setProgramar(false)}
                        aria-label="Quitar programación"
                    >
                        <X />
                    </Button>
                </div>
            )}
            <InputError message={form.errors.texto ?? form.errors.sale_a} />
            <div className="flex items-end gap-2">
                <Select value={form.data.plantilla_id ? String(form.data.plantilla_id) : 'ninguna'} onValueChange={elegir}>
                    <SelectTrigger
                        className="h-10 w-10 shrink-0 justify-center px-0 sm:w-44 sm:justify-between sm:px-3 [&>svg:last-child]:hidden sm:[&>svg:last-child]:block"
                        aria-label="Plantilla"
                    >
                        <FileText className="text-muted-foreground size-4 sm:hidden" />
                        <span className="min-w-0 truncate max-sm:sr-only">
                            <SelectValue />
                        </span>
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="ninguna">Sin plantilla</SelectItem>
                        {plantillas.map((p) => (
                            <SelectItem key={p.id} value={String(p.id)}>
                                {p.nombre} v{p.version}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <Textarea
                    rows={1}
                    placeholder="Escribe un mensaje"
                    value={form.data.texto}
                    onKeyDown={teclas}
                    onChange={(e) => form.setData('texto', e.target.value)}
                    className="[field-sizing:content] max-h-40 min-h-10 resize-none py-2"
                    aria-label="Mensaje"
                />
                <Button
                    type="button"
                    variant={programar ? 'secondary' : 'ghost'}
                    size="icon"
                    className="size-10 shrink-0"
                    onClick={() => setProgramar((v) => !v)}
                    aria-label="Programar"
                    title="Programar para después"
                >
                    <Clock />
                </Button>
                <Button
                    type="submit"
                    size="icon"
                    className="size-10 shrink-0"
                    disabled={!listo}
                    aria-label={programar ? 'Programar' : 'Enviar ahora'}
                    title={programar ? 'Programar' : 'Enviar ahora'}
                >
                    {programar ? <CalendarClock /> : <Send />}
                </Button>
            </div>
        </form>
    );
}

/** Lo que le pasó fuera del chat, dicho como lo dice el dueño. Si hay un mensaje automático prendido para eso, queda programado. */
const queLePaso: [string, string][] = [
    ['dos_llamadas_sin_respuesta', 'No contestó dos llamadas'],
    ['paso_a_on_hold', 'Lo pasé a on hold'],
];

function DispararEvento({ contacto }: { contacto: Contacto }) {
    const [abierto, setAbierto] = useState(false);
    const form = useForm({ evento: queLePaso[0][0] });

    return (
        <Dialog open={abierto} onOpenChange={setAbierto}>
            <DialogTrigger asChild>
                <Button variant="outline" size="sm">
                    <Zap /> Anotar
                </Button>
            </DialogTrigger>
            <DialogContent>
                <form
                    className="grid gap-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post(`/contactos/${contacto.id}/eventos`, { preserveScroll: true, onSuccess: () => setAbierto(false) });
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>¿Qué pasó con este contacto?</DialogTitle>
                        <DialogDescription>Si tienes prendido el mensaje automático para esto, queda programado.</DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label>Qué pasó</Label>
                        <Select value={form.data.evento} onValueChange={(v) => form.setData('evento', v)}>
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {queLePaso.map(([valor, etiqueta]) => (
                                    <SelectItem key={valor} value={valor}>
                                        {etiqueta}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={form.errors.evento} />
                    </div>
                    <DialogFooter>
                        <Button type="submit" disabled={form.processing}>
                            Anotar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function TraerHistorial({ contacto }: { contacto: Contacto }) {
    const [abierto, setAbierto] = useState(false);
    const form = useForm<{ archivo: File | null; autor: string }>({ archivo: null, autor: contacto.nombre?.split(' ')[0] ?? '' });

    return (
        <Dialog open={abierto} onOpenChange={setAbierto}>
            <DialogTrigger asChild>
                <Button variant="ghost" size="sm" className="text-muted-foreground">
                    <History /> <span className="hidden sm:inline">Traer historial</span>
                </Button>
            </DialogTrigger>
            <DialogContent>
                <form
                    className="grid gap-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post(`/contactos/${contacto.id}/historial`, {
                            forceFormData: true,
                            preserveScroll: true,
                            onSuccess: () => setAbierto(false),
                        });
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>Historial de este chat</DialogTitle>
                        <DialogDescription>
                            En el celular abre el chat, toca Más y Exportar chat, sin archivos. Sube aquí el .txt. Solo se lee este chat.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="txt">Archivo .txt</Label>
                        <Input id="txt" type="file" accept=".txt" onChange={(e) => form.setData('archivo', e.target.files?.[0] ?? null)} />
                        <InputError message={form.errors.archivo} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="autor">Cómo aparece el contacto en el chat</Label>
                        <Input id="autor" value={form.data.autor} onChange={(e) => form.setData('autor', e.target.value)} />
                        <InputError message={form.errors.autor} />
                    </div>
                    <DialogFooter>
                        <Button type="submit" disabled={form.processing || !form.data.archivo}>
                            Subir
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function SimularRespuesta({ contacto }: { contacto: Contacto }) {
    const form = useForm({ texto: 'Hola, sí, llámame.' });

    return (
        <Card className="gap-3">
            <CardHeader>
                <CardTitle className="text-sm">Simular respuesta</CardTitle>
                <CardDescription>Solo con el envío simulado. Entra como si el contacto escribiera.</CardDescription>
            </CardHeader>
            <CardContent>
                <form
                    className="flex gap-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post(`/contactos/${contacto.id}/simular`, { preserveScroll: true });
                    }}
                >
                    <Input value={form.data.texto} onChange={(e) => form.setData('texto', e.target.value)} />
                    <Button type="submit" variant="secondary" disabled={form.processing}>
                        Simular
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

function Separador({ children }: { children: React.ReactNode }) {
    return (
        <div className="my-3 flex justify-center first:mt-0">
            <span className="bg-background text-muted-foreground rounded-md border px-2.5 py-0.5 text-[11px] font-medium">{children}</span>
        </div>
    );
}

function Burbuja({ t, cola }: { t: Toque; cola: boolean }) {
    const sale = t.direccion === 'sale';
    const meta = [sale ? t.origen : null, sale ? t.plantilla : null, t.editado ? 'editado' : null].filter(Boolean).join(' · ');

    return (
        <div
            className={cn(
                'max-w-[85%] rounded-lg px-3 pt-1.5 pb-1 text-sm sm:max-w-[70%]',
                sale ? 'bg-bubble-out self-end' : 'bg-bubble-in ring-border/60 self-start ring-1',
                cola && (sale ? 'rounded-tr-none' : 'rounded-tl-none'),
                cola ? 'mt-2' : 'mt-0.5',
            )}
        >
            <div className="break-words whitespace-pre-wrap">
                {t.texto ?? <span className="text-muted-foreground italic">Mensaje sin texto</span>}
            </div>
            <div className="text-muted-foreground mt-0.5 flex justify-end gap-1.5 text-[11px] leading-4">
                {meta && <span>{meta}</span>}
                <span className="tabular-nums">{hora(t.en)}</span>
            </div>
        </div>
    );
}

function BurbujaProgramada({ p }: { p: Programado }) {
    return (
        <div className="border-primary/50 bg-background/60 mt-2 grid max-w-[85%] gap-1.5 self-end rounded-lg rounded-tr-none border border-dashed px-3 py-2 text-sm sm:max-w-[70%]">
            <div className="text-muted-foreground flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px]">
                <Clock className="size-3.5" />
                <span className="text-foreground font-medium tabular-nums" title={fecha(p.sale_a)}>
                    Sale {corta(p.sale_a)}
                </span>
                {p.regla && <span>regla {p.regla}</span>}
                {p.plantilla && <span>· {p.plantilla}</span>}
                {p.estado !== 'programado' && <EstadoProgramadoBadge estado={p.estado} />}
            </div>
            <div className="break-words whitespace-pre-wrap">
                {p.texto ?? <span className="text-warn">La plantilla necesita un dato que esta cuenta no tiene.</span>}
            </div>
            <AccionesProgramado p={p} className="-mr-1" />
        </div>
    );
}

function Conversacion({ toques, programados }: { toques: Toque[]; programados: Programado[] }) {
    const scroller = useRef<HTMLDivElement>(null);

    useLayoutEffect(() => {
        const el = scroller.current;
        if (el) el.scrollTop = el.scrollHeight;
    }, [toques.length, programados.length]);

    let diaAnterior = '';
    let direccionAnterior = '';

    return (
        <div ref={scroller} className="bg-chat min-h-0 flex-1 overflow-y-auto overscroll-contain px-3 py-4 sm:px-6">
            {toques.length === 0 && programados.length === 0 ? (
                <Vacio
                    icono={MessageCircle}
                    titulo="Todavía no hay mensajes"
                    detalle="Escribe abajo para mandar o programar el primero, o trae el historial exportado del chat."
                    className="h-full justify-center"
                />
            ) : (
                <div className="mx-auto flex min-h-full max-w-3xl flex-col justify-end">
                    {toques.map((t) => {
                        const d = separadorDia(t.en);
                        const nuevoDia = d !== diaAnterior;
                        const cola = nuevoDia || t.direccion !== direccionAnterior;
                        diaAnterior = d;
                        direccionAnterior = t.direccion;
                        return (
                            <div key={t.id} className="flex flex-col">
                                {nuevoDia && <Separador>{d}</Separador>}
                                <Burbuja t={t} cola={cola} />
                            </div>
                        );
                    })}
                    {programados.length > 0 && (
                        <>
                            <Separador>Programados</Separador>
                            {programados.map((p) => (
                                <BurbujaProgramada key={p.id} p={p} />
                            ))}
                        </>
                    )}
                </div>
            )}
        </div>
    );
}

function PanelCuenta({ cuenta, estados }: { cuenta: Props['cuenta']; estados: Props['estados'] }) {
    return (
        <Card className="gap-4">
            <CardHeader>
                <CardDescription>Cuenta</CardDescription>
                <CardTitle className="text-base">{cuenta.nombre}</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-4 text-sm">
                <div className="grid gap-1.5">
                    <Label className="text-muted-foreground text-xs font-normal">Estado</Label>
                    <Select
                        value={cuenta.estado}
                        onValueChange={(v) => router.post(`/cuentas/${cuenta.id}/estado`, { estado: v }, { preserveScroll: true })}
                    >
                        <SelectTrigger className="h-9">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {estados.map((e) => (
                                <SelectItem key={e.valor} value={e.valor}>
                                    {e.etiqueta}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
                <dl className="grid grid-cols-2 gap-x-4 gap-y-3">
                    <div>
                        <dt className="text-muted-foreground text-xs">Ciudad</dt>
                        <dd>{cuenta.ciudad ?? <span className="text-muted-foreground">Sin ciudad</span>}</dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground text-xs">Departamento</dt>
                        <dd>{cuenta.departamento ?? <span className="text-muted-foreground">Sin dato</span>}</dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground text-xs">Ciclo</dt>
                        <dd className="tabular-nums">{cuenta.ciclo}</dd>
                    </div>
                </dl>
                {cuenta.contactos.length > 0 && (
                    <div className="grid gap-2">
                        <span className="text-muted-foreground text-xs">Otros contactos de la cuenta</span>
                        {cuenta.contactos.map((c) => (
                            <Link
                                key={c.id}
                                href={`/contactos/${c.id}`}
                                className="hover:bg-muted -mx-2 flex items-center gap-2 rounded-md px-2 py-1"
                            >
                                <AvatarContacto nombre={c.nombre} respaldo={c.telefono} className="size-7" />
                                <span className="truncate">{c.nombre ?? `+${c.telefono}`}</span>
                            </Link>
                        ))}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

export default function Ficha(props: Props) {
    const { contacto, cuenta, eventos, estados } = props;
    const { gateway } = usePage<SharedData>().props;
    const titulo = contacto.nombre ?? `+${contacto.telefono}`;

    return (
        <AppLayout
            pantallaCompleta
            breadcrumbs={[
                { title: 'Contactos', href: '/contactos' },
                { title: titulo, href: `/contactos/${contacto.id}` },
            ]}
        >
            <Head title={titulo} />
            <div className="flex flex-col lg:h-[calc(100svh-4.5rem)] lg:flex-row lg:overflow-hidden">
                <section className="flex h-[calc(100svh-7rem)] min-h-0 flex-col sm:h-[calc(100svh-4.5rem)] lg:h-auto lg:flex-1 lg:border-r">
                    <div className="flex items-center gap-3 border-b px-3 py-2.5 sm:px-4">
                        <AvatarContacto nombre={contacto.nombre} respaldo={contacto.telefono} iniciales={contacto.iniciales} className="size-10" />
                        <div className="min-w-0 flex-1">
                            <div className="truncate font-medium">{titulo}</div>
                            <div className="text-muted-foreground truncate text-xs">
                                <span className="tabular-nums">+{contacto.telefono}</span> · {cuenta.nombre}
                            </div>
                        </div>
                        <TraerHistorial contacto={contacto} />
                    </div>
                    <Conversacion toques={props.toques} programados={props.programados} />
                    <CajaMensaje contacto={contacto} plantillas={props.plantillas} />
                </section>

                <aside className="grid content-start gap-4 p-4 sm:p-6 lg:w-80 lg:overflow-y-auto lg:p-4 lg:pb-4 xl:w-96">
                    <PanelCuenta cuenta={cuenta} estados={estados} />
                    {props.campanas.map((cc) => (
                        <PanelCampana key={cc.id} cc={cc} />
                    ))}
                    <Card className="gap-4">
                        <CardHeader className="flex flex-row items-start justify-between gap-2">
                            <div className="grid gap-1.5">
                                <CardTitle className="text-base">Eventos</CardTitle>
                                <CardDescription>Lo que le pasó fuera del chat.</CardDescription>
                            </div>
                            <DispararEvento contacto={contacto} />
                        </CardHeader>
                        <CardContent className="grid gap-3 text-sm">
                            {eventos.length === 0 && (
                                <Vacio
                                    icono={Inbox}
                                    titulo="Sin eventos"
                                    detalle="Llegan por la API o con Disparar. Si hay una regla activa, programan un mensaje."
                                    className="py-4"
                                />
                            )}
                            {eventos.map((e) => (
                                <div key={e.id} className="border-b pb-2 last:border-0 last:pb-0">
                                    <div className="font-medium break-all">{e.evento}</div>
                                    <div className="text-muted-foreground text-xs">
                                        {resultadosEvento[e.resultado] ?? e.resultado} · {e.fuente} ·{' '}
                                        <span className="tabular-nums">{corta(e.en)}</span>
                                    </div>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                    {gateway === 'fake' && <SimularRespuesta contacto={contacto} />}
                </aside>
            </div>
        </AppLayout>
    );
}
