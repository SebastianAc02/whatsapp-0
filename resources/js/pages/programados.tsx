import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { AvatarContacto } from '@/components/w0/avatar-contacto';
import { EstadoProgramadoBadge } from '@/components/w0/estado-badge';
import { AccionesProgramado } from '@/components/w0/programado';
import { Vacio } from '@/components/w0/vacio';
import AppLayout from '@/layouts/app-layout';
import { corta, fecha, queLePaso } from '@/lib/formato';
import { Head, Link, router } from '@inertiajs/react';
import { Clock } from 'lucide-react';

interface Fila {
    id: number;
    texto: string | null;
    estado: string;
    motivo: string | null;
    sale_a: string;
    intentos: number;
    regla: string | null;
    plantilla: string | null;
    campana: string | null;
    contacto: { id: number; nombre: string | null; cuenta: string };
}

const filtros: [string, string][] = [
    ['', 'Pendientes'],
    ['enviado', 'Enviados'],
    ['frenado', 'Frenados'],
    ['cancelado', 'Cancelados'],
    ['fallido', 'Fallidos'],
    ['todos', 'Todos'],
];

const vacios: Record<string, string> = {
    '': 'Nada programado. Aquí sale lo que dejan las listas y los mensajes automáticos.',
    enviado: 'Todavía no sale ningún programado. Los pendientes salen solos dentro del horario.',
    frenado: 'Nada frenado. Un programado se frena desde el menú de tres puntos antes de que salga.',
    cancelado: 'Nada cancelado.',
    fallido: 'Ningún envío falló.',
    todos: 'Nada programado. Aquí sale lo que dejan las listas y los mensajes automáticos.',
};

function Mensaje({ p }: { p: Fila }) {
    if (!p.texto) {
        return <span className="text-warn">Falta un dato para redactarlo</span>;
    }

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <p className="line-clamp-2 cursor-default whitespace-pre-wrap">{p.texto}</p>
            </TooltipTrigger>
            <TooltipContent side="bottom" align="start" className="max-w-sm whitespace-pre-wrap">
                {p.texto}
            </TooltipContent>
        </Tooltip>
    );
}

export default function Programados({ programados, filtro }: { programados: Fila[]; filtro: string }) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Programados', href: '/programados' }]}>
            <Head title="Programados" />
            <Tabs
                value={filtro || 'pendientes'}
                onValueChange={(v) => router.get('/programados', v === 'pendientes' ? {} : { estado: v }, { preserveState: true })}
            >
                <div className="-mx-4 overflow-x-auto px-4 [scrollbar-width:none] sm:mx-0 sm:px-0">
                    <TabsList className="max-sm:h-12">
                        {filtros.map(([valor, etiqueta]) => (
                            <TabsTrigger key={etiqueta} value={valor || 'pendientes'} className="max-sm:h-10">
                                {etiqueta}
                            </TabsTrigger>
                        ))}
                    </TabsList>
                </div>
            </Tabs>
            <Card className="py-0">
                <CardContent className="px-0">
                    {programados.length === 0 ? (
                        <Vacio icono={Clock} titulo="Nada en esta lista" detalle={vacios[filtro] ?? vacios['']} />
                    ) : (
                        <TooltipProvider delayDuration={300}>
                            {/* Celular: una tarjeta por programado */}
                            <ul className="divide-y sm:hidden">
                                {programados.map((p) => (
                                    <li key={p.id} className="grid gap-2 p-4">
                                        <div className="flex items-center gap-3">
                                            <AvatarContacto nombre={p.contacto.nombre} respaldo={p.contacto.cuenta} className="size-8" />
                                            <div className="min-w-0 flex-1">
                                                <Link href={`/contactos/${p.contacto.id}`} className="block truncate text-sm font-medium">
                                                    {p.contacto.nombre ?? 'Sin nombre'}
                                                </Link>
                                                <div className="text-muted-foreground truncate text-xs">{p.contacto.cuenta}</div>
                                            </div>
                                            <span className="text-muted-foreground text-xs whitespace-nowrap tabular-nums" title={fecha(p.sale_a)}>
                                                {corta(p.sale_a)}
                                            </span>
                                        </div>
                                        <div className="text-sm">
                                            <Mensaje p={p} />
                                        </div>
                                        <div className="flex items-center justify-between gap-2">
                                            <EstadoProgramadoBadge estado={p.estado} />
                                            <AccionesProgramado p={p} />
                                        </div>
                                    </li>
                                ))}
                            </ul>

                            <Table className="hidden sm:table">
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="w-28">Sale</TableHead>
                                        <TableHead>Contacto</TableHead>
                                        <TableHead>Mensaje</TableHead>
                                        <TableHead className="hidden lg:table-cell">Origen</TableHead>
                                        <TableHead>Estado</TableHead>
                                        <TableHead className="w-40 text-right">
                                            <span className="sr-only">Acciones</span>
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {programados.map((p) => (
                                        <TableRow key={p.id}>
                                            <TableCell className="whitespace-nowrap tabular-nums" title={fecha(p.sale_a)}>
                                                {corta(p.sale_a)}
                                            </TableCell>
                                            <TableCell>
                                                <Link href={`/contactos/${p.contacto.id}`} className="font-medium hover:underline">
                                                    {p.contacto.nombre ?? 'Sin nombre'}
                                                </Link>
                                                <div className="text-muted-foreground text-xs">{p.contacto.cuenta}</div>
                                            </TableCell>
                                            <TableCell className="max-w-md min-w-48 whitespace-normal">
                                                <Mensaje p={p} />
                                            </TableCell>
                                            <TableCell className="hidden text-xs lg:table-cell">
                                                {p.campana ? `lista: ${p.campana}` : p.regla ? `automático: ${queLePaso(p.regla)}` : 'a mano'}
                                                {p.plantilla && <div className="text-muted-foreground">{p.plantilla}</div>}
                                            </TableCell>
                                            <TableCell>
                                                <EstadoProgramadoBadge estado={p.estado} />
                                                {p.motivo && <div className="text-muted-foreground mt-1 text-xs">{p.motivo}</div>}
                                                {p.intentos > 0 && (
                                                    <div className="text-muted-foreground text-xs tabular-nums">{p.intentos} intentos</div>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <AccionesProgramado p={p} />
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </TooltipProvider>
                    )}
                </CardContent>
            </Card>
        </AppLayout>
    );
}
