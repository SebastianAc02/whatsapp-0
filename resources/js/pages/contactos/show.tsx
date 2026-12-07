import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { AvatarContacto } from '@/components/w0/avatar-contacto';
import { Vacio } from '@/components/w0/vacio';
import AppLayout from '@/layouts/app-layout';
import { corta, queLePaso, resultadosEvento, telefonoLegible } from '@/lib/formato';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { History, Inbox, Pencil } from 'lucide-react';
import { useState } from 'react';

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
}

interface Contacto {
    id: number;
    nombre: string | null;
    saludo: string | null;
    telefono: string;
    iniciales: string;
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
    listas: { id: number; nombre: string; numero: string | null }[];
    estados: { valor: string; etiqueta: string }[];
}

/** Una cuenta creada sin empresa queda con el teléfono de nombre: no se muestra como empresa. */
const sinEmpresa = (nombre: string) => /^\+?\d+$/.test(nombre);

type Entrada = { clave: string; en: string; titulo: string; texto: string | null };

/** Todo lo que le ha pasado, del más reciente al más viejo, en una lista simple. */
function historial({ toques, programados, eventos }: Props): Entrada[] {
    return [
        ...toques.map((t) => ({
            clave: `t${t.id}`,
            en: t.en,
            titulo: t.direccion === 'entra' ? 'Respondió' : `Le salió${t.plantilla ? ` "${t.plantilla}"` : ''}`,
            texto: t.texto,
        })),
        ...programados.map((p) => ({
            clave: `p${p.id}`,
            en: p.sale_a,
            titulo: p.estado === 'falta_dato' ? 'No sale: al texto le falta un dato' : `Programado, sale ${corta(p.sale_a)}`,
            texto: p.texto,
        })),
        ...eventos
            .filter((e) => e.en !== null)
            .map((e) => ({
                clave: `e${e.id}`,
                en: e.en as string,
                titulo: `${queLePaso(e.evento)}: ${(resultadosEvento[e.resultado] ?? e.resultado).toLowerCase()}`,
                texto: null,
            })),
    ].sort((a, b) => Date.parse(b.en) - Date.parse(a.en));
}

function Saludo({ contacto }: { contacto: Contacto }) {
    const [editando, setEditando] = useState(false);
    const form = useForm({ saludo: contacto.saludo ?? '' });

    if (!editando)
        return (
            <button type="button" className="inline-flex min-h-10 items-center gap-1.5 text-left" onClick={() => setEditando(true)}>
                {contacto.saludo ?? <span className="text-muted-foreground">Sin saludo</span>}
                <Pencil className="text-muted-foreground size-3.5" />
            </button>
        );

    return (
        <form
            className="grid gap-2"
            onSubmit={(e) => {
                e.preventDefault();
                form.post(`/contactos/${contacto.id}/saludo`, { preserveScroll: true, onSuccess: () => setEditando(false) });
            }}
        >
            <div className="flex gap-2">
                <Input autoFocus aria-label="Saludo" value={form.data.saludo} onChange={(e) => form.setData('saludo', e.target.value)} />
                <Button type="submit" disabled={form.processing}>
                    Guardar
                </Button>
            </div>
            <InputError message={form.errors.saludo} />
        </form>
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

function PanelCuenta({ cuenta, estados }: { cuenta: Props['cuenta']; estados: Props['estados'] }) {
    return (
        <Card className="gap-4">
            <CardHeader>
                <CardDescription>Cuenta</CardDescription>
                <CardTitle className="text-base">{sinEmpresa(cuenta.nombre) ? 'Sin empresa' : cuenta.nombre}</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-4 text-sm">
                <div className="grid gap-1.5">
                    <Label className="text-muted-foreground text-xs font-normal">Estado</Label>
                    <Select
                        value={cuenta.estado}
                        onValueChange={(v) => router.post(`/cuentas/${cuenta.id}/estado`, { estado: v }, { preserveScroll: true })}
                    >
                        <SelectTrigger className="h-10 sm:h-9">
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
                        <dt className="text-muted-foreground text-xs">Veces en on hold</dt>
                        <dd className="tabular-nums">{cuenta.ciclo - 1}</dd>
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
    const { contacto, cuenta, estados, listas } = props;
    const titulo = contacto.nombre ?? telefonoLegible(contacto.telefono);
    const entradas = historial(props);

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Contactos', href: '/contactos' },
                { title: titulo, href: `/contactos/${contacto.id}` },
            ]}
        >
            <Head title={titulo} />
            <div className="grid max-w-5xl gap-4 lg:grid-cols-[1fr_20rem]">
                <div className="grid content-start gap-4">
                    <div className="flex items-center gap-3">
                        <AvatarContacto nombre={contacto.nombre} respaldo={contacto.telefono} iniciales={contacto.iniciales} className="size-11" />
                        <div className="min-w-0 flex-1">
                            <h1 className="truncate text-lg font-semibold">{titulo}</h1>
                            <div className="text-muted-foreground truncate text-sm">
                                <span className="tabular-nums">{telefonoLegible(contacto.telefono)}</span>
                                {!sinEmpresa(cuenta.nombre) && ` · ${cuenta.nombre}`}
                            </div>
                        </div>
                    </div>

                    <Card className="gap-3">
                        <CardHeader>
                            <CardDescription>Cómo se le saluda</CardDescription>
                            <div className="text-sm">
                                <Saludo contacto={contacto} />
                            </div>
                        </CardHeader>
                    </Card>

                    <Card className="gap-3">
                        <CardHeader className="flex flex-row items-center justify-between gap-2">
                            <CardTitle className="text-base">Historial</CardTitle>
                            <TraerHistorial contacto={contacto} />
                        </CardHeader>
                        <CardContent>
                            {entradas.length === 0 ? (
                                <Vacio
                                    icono={Inbox}
                                    titulo="Todavía no le ha pasado nada"
                                    detalle="Aquí aparece lo que le sale y lo que responde."
                                    className="py-4"
                                />
                            ) : (
                                <ol className="divide-y">
                                    {entradas.map((e) => (
                                        <li key={e.clave} className="grid gap-0.5 py-3 first:pt-0 last:pb-0">
                                            <div className="flex items-baseline justify-between gap-3 text-sm">
                                                <span className="font-medium">{e.titulo}</span>
                                                <span className="text-muted-foreground shrink-0 text-xs tabular-nums">{corta(e.en)}</span>
                                            </div>
                                            {e.texto && <p className="text-muted-foreground text-sm break-words whitespace-pre-wrap">{e.texto}</p>}
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </CardContent>
                    </Card>
                </div>

                <aside className="grid content-start gap-4">
                    <PanelCuenta cuenta={cuenta} estados={estados} />
                    {listas.length > 0 && (
                        <Card className="gap-3">
                            <CardHeader>
                                <CardTitle className="text-base">Listas</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-1 text-sm">
                                {listas.map((l) => (
                                    <Link
                                        key={l.id}
                                        href={`/listas/${l.id}`}
                                        className="hover:bg-muted -mx-2 flex min-h-10 items-center justify-between gap-2 rounded-md px-2"
                                    >
                                        <span className="truncate">{l.nombre}</span>
                                        {l.numero && <span className="text-muted-foreground tabular-nums">dio {l.numero}</span>}
                                    </Link>
                                ))}
                            </CardContent>
                        </Card>
                    )}
                </aside>
            </div>
        </AppLayout>
    );
}
