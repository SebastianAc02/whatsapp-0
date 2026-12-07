import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { AgregarNumero } from '@/components/w0/agregar-numero';
import { AvatarContacto } from '@/components/w0/avatar-contacto';
import { type Lista } from '@/components/w0/campana';
import { EstadoCuentaBadge } from '@/components/w0/estado-badge';
import { SubirLista } from '@/components/w0/subir-lista';
import { Vacio } from '@/components/w0/vacio';
import AppLayout from '@/layouts/app-layout';
import { cuando, estadosCuenta, fecha } from '@/lib/formato';
import { Head, Link, router } from '@inertiajs/react';
import { Clock, Search, Send, Users } from 'lucide-react';
import { useState } from 'react';

interface Fila {
    id: number;
    nombre: string | null;
    telefono: string;
    iniciales: string;
    cuenta: { id: number; nombre: string; ciudad: string | null; departamento: string | null; estado: string };
    ultimo: { texto: string | null; direccion: string; en: string } | null;
    pendientes: number;
    sin_responder: number;
}

interface Props {
    contactos: { data: Fila[]; total: number; links: { url: string | null; label: string; active: boolean }[] };
    filtros: { q: string; estado: string };
    enviadas: Lista[];
}

function UltimoMensaje({ c }: { c: Fila }) {
    if (!c.ultimo) return <span className="text-muted-foreground italic">Sin mensajes</span>;
    return (
        <>
            {c.ultimo.direccion === 'sale' && <span className="text-muted-foreground">Tú: </span>}
            {c.ultimo.texto ?? <span className="italic">Mensaje sin texto</span>}
        </>
    );
}

function SinResponder({ n }: { n: number }) {
    if (n === 0) return null;
    return (
        <Badge
            className="bg-primary text-primary-foreground h-5 min-w-5 justify-center rounded-full px-1.5 tabular-nums"
            title={`${n} sin responder`}
        >
            {n}
        </Badge>
    );
}

function Pendientes({ n }: { n: number }) {
    if (n === 0) return null;
    return (
        <span className="text-muted-foreground inline-flex items-center gap-1 text-xs tabular-nums" title={`${n} programados pendientes`}>
            <Clock className="size-3.5" />
            {n}
        </span>
    );
}

export default function Contactos({ contactos, filtros, enviadas }: Props) {
    const [q, setQ] = useState(filtros.q);
    const filtrar = (cambios: Partial<Props['filtros']>) =>
        router.get('/contactos', { ...filtros, q, ...cambios }, { preserveState: true, replace: true });
    const filtrando = filtros.q !== '' || filtros.estado !== '';

    return (
        <AppLayout breadcrumbs={[{ title: 'Contactos', href: '/contactos' }]}>
            <Head title="Contactos" />
            <div className="flex flex-wrap items-center gap-2">
                <form
                    className="relative min-w-0 flex-1 basis-full sm:basis-auto"
                    onSubmit={(e) => {
                        e.preventDefault();
                        filtrar({ q });
                    }}
                >
                    <Search className="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2" />
                    <Input
                        placeholder="Buscar por nombre, empresa, ciudad o teléfono"
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        className="pl-9 sm:max-w-md"
                    />
                </form>
                <Select value={filtros.estado || 'todos'} onValueChange={(v) => filtrar({ estado: v === 'todos' ? '' : v })}>
                    <SelectTrigger className="flex-1 sm:w-44 sm:flex-none">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="todos">Todos los estados</SelectItem>
                        {Object.entries(estadosCuenta).map(([valor, etiqueta]) => (
                            <SelectItem key={valor} value={valor}>
                                {etiqueta}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <SubirLista />
                <AgregarNumero />
                <Button asChild>
                    <Link href="/listas/nueva">
                        <Send /> Escribirle a una lista
                    </Link>
                </Button>
            </div>

            <Card className="py-0">
                <CardContent className="px-0">
                    {contactos.data.length === 0 ? (
                        filtrando ? (
                            <Vacio
                                icono={Search}
                                titulo="Nadie coincide con el filtro"
                                detalle="Cambia la búsqueda o el estado, o quita el filtro para ver toda la lista."
                            />
                        ) : (
                            <Vacio
                                icono={Users}
                                titulo="Sin contactos"
                                detalle="Sube tu lista en CSV o agrega un número. Solo de esos números se guarda algo."
                            />
                        )
                    ) : (
                        <>
                            {/* Celular: lista tipo chat */}
                            <ul className="divide-y sm:hidden">
                                {contactos.data.map((c) => (
                                    <li key={c.id}>
                                        <Link href={`/contactos/${c.id}`} className="active:bg-muted flex items-center gap-3 px-4 py-3">
                                            <AvatarContacto nombre={c.nombre} respaldo={c.telefono} iniciales={c.iniciales} className="size-11" />
                                            <div className="min-w-0 flex-1">
                                                <div className="flex items-baseline gap-2">
                                                    <span className="truncate font-medium">{c.nombre ?? `+${c.telefono}`}</span>
                                                    <span
                                                        className={`ml-auto shrink-0 text-xs tabular-nums ${c.sin_responder > 0 ? 'text-primary font-medium' : 'text-muted-foreground'}`}
                                                    >
                                                        {cuando(c.ultimo?.en)}
                                                    </span>
                                                </div>
                                                <div className="text-muted-foreground truncate text-xs">{c.cuenta.nombre}</div>
                                                <div className="mt-0.5 flex items-center gap-2">
                                                    <span className="text-muted-foreground min-w-0 flex-1 truncate text-sm">
                                                        <UltimoMensaje c={c} />
                                                    </span>
                                                    <Pendientes n={c.pendientes} />
                                                    <SinResponder n={c.sin_responder} />
                                                </div>
                                            </div>
                                        </Link>
                                    </li>
                                ))}
                            </ul>

                            <Table className="hidden table-fixed sm:table">
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="w-[30%]">Contacto</TableHead>
                                        <TableHead className="hidden w-[22%] lg:table-cell">Cuenta</TableHead>
                                        <TableHead className="hidden w-32 md:table-cell">Estado</TableHead>
                                        <TableHead>Último mensaje</TableHead>
                                        <TableHead className="w-24 text-right">Hora</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {contactos.data.map((c) => (
                                        <TableRow key={c.id} className="cursor-pointer" onClick={() => router.visit(`/contactos/${c.id}`)}>
                                            <TableCell>
                                                <div className="flex items-center gap-3">
                                                    <AvatarContacto nombre={c.nombre} respaldo={c.telefono} iniciales={c.iniciales} />
                                                    <div className="min-w-0">
                                                        <Link href={`/contactos/${c.id}`} className="block truncate font-medium">
                                                            {c.nombre ?? `+${c.telefono}`}
                                                        </Link>
                                                        <div className="text-muted-foreground truncate text-xs tabular-nums lg:hidden">
                                                            {c.cuenta.nombre}
                                                        </div>
                                                        <div className="text-muted-foreground hidden text-xs tabular-nums lg:block">
                                                            +{c.telefono}
                                                        </div>
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell className="hidden lg:table-cell">
                                                <div className="truncate">{c.cuenta.nombre}</div>
                                                <div className="text-muted-foreground truncate text-xs">
                                                    {[c.cuenta.ciudad, c.cuenta.departamento].filter(Boolean).join(', ')}
                                                </div>
                                            </TableCell>
                                            <TableCell className="hidden md:table-cell">
                                                <EstadoCuentaBadge estado={c.cuenta.estado} />
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex items-center gap-2">
                                                    <span className="text-muted-foreground min-w-0 flex-1 truncate">
                                                        <UltimoMensaje c={c} />
                                                    </span>
                                                    <Pendientes n={c.pendientes} />
                                                    <SinResponder n={c.sin_responder} />
                                                </div>
                                            </TableCell>
                                            <TableCell
                                                className="text-muted-foreground text-right text-xs whitespace-nowrap tabular-nums"
                                                title={fecha(c.ultimo?.en)}
                                            >
                                                {cuando(c.ultimo?.en)}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </>
                    )}
                </CardContent>
            </Card>

            {contactos.links.length > 3 && (
                <div className="flex flex-wrap gap-1">
                    {contactos.links.map((l, i) => (
                        <Button
                            key={i}
                            size="sm"
                            variant={l.active ? 'default' : 'outline'}
                            disabled={!l.url}
                            onClick={() => l.url && router.visit(l.url)}
                        >
                            {l.label.includes('Previous') ? 'Anterior' : l.label.includes('Next') ? 'Siguiente' : l.label}
                        </Button>
                    ))}
                </div>
            )}
            {enviadas.length > 0 && (
                <section className="grid gap-2">
                    <h2 className="text-sm font-medium">Listas enviadas</h2>
                    <ul className="grid gap-2">
                        {enviadas.map((l) => (
                            <li key={l.id} className="rounded-md border p-3 text-sm">
                                <span className="font-medium">{l.nombre}</span>
                                {l.estado === 'cancelada' && <span className="text-muted-foreground"> (cancelada)</span>}: {l.resultado}
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </AppLayout>
    );
}
