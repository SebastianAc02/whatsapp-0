import { Alert, AlertDescription } from '@/components/ui/alert';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { EstadoCampanaBadge, motivoPausa } from '@/components/w0/campana';
import { EstadoProgramadoBadge, MuestraChica } from '@/components/w0/estado-badge';
import AppLayout from '@/layouts/app-layout';
import { corta, fecha, xDeN } from '@/lib/formato';
import { Head, Link, router } from '@inertiajs/react';
import { Check, Copy, Pause, Play, X } from 'lucide-react';
import { useState } from 'react';

interface Variante {
    variante: string;
    plantilla: string;
    total: number;
    enviados: number;
    respondieron: number;
    dieron_numero: number;
    pendientes: number;
    muestra_chica: boolean;
}

interface Fila {
    id: number;
    contacto_id: number;
    empresa: string;
    nombre: string | null;
    telefono: string;
    ciudad: string | null;
    variante: string;
    estado: string;
    motivo: string | null;
    sale_a: string | null;
    enviado_en: string | null;
    respondio: boolean;
    numero: string | null;
    dio_numero: boolean;
}

interface Props {
    campana: {
        id: number;
        nombre: string;
        estado: string;
        motivo_pausa: string | null;
        intervalo_min: number;
        intervalo_max: number;
        total: number;
        enviados: number;
        proximo: string | null;
        termina: string | null;
        rechazadas: { fila: number; telefono: string; motivo: string }[];
    };
    variantes: Variante[];
    ganadora: string | null;
    contactos: Fila[];
}

function Acciones({ campana }: { campana: Props['campana'] }) {
    const ir = (accion: string) => router.post(`/campanas/${campana.id}/${accion}`, {}, { preserveScroll: true });
    if (campana.estado === 'cancelada' || campana.estado === 'terminada') return null;

    return (
        <div className="flex flex-wrap gap-2">
            {campana.estado === 'activa' && (
                <Button variant="outline" onClick={() => ir('pausar')}>
                    <Pause /> Pausar
                </Button>
            )}
            {campana.estado === 'pausada' && (
                <Button onClick={() => ir('reanudar')}>
                    <Play /> Reanudar
                </Button>
            )}
            <AlertDialog>
                <AlertDialogTrigger asChild>
                    <Button variant="outline">
                        <X /> Cancelar campaña
                    </Button>
                </AlertDialogTrigger>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>¿Cancelar la campaña?</AlertDialogTitle>
                        <AlertDialogDescription>
                            Los mensajes que no han salido no van a salir. Lo enviado y las respuestas quedan guardados.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Volver</AlertDialogCancel>
                        <AlertDialogAction onClick={() => ir('cancelar')}>Sí, cancelar</AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </div>
    );
}

function TablaAB({ variantes, ganadora }: { variantes: Variante[]; ganadora: string | null }) {
    const filas: [string, (v: Variante) => string][] = [
        ['Respondieron en 48 horas', (v) => xDeN(v.respondieron, v.enviados)],
        ['Dieron número', (v) => xDeN(v.dieron_numero, v.enviados)],
        ['Pendientes', (v) => xDeN(v.pendientes, v.total)],
    ];

    return (
        <Card className="gap-4">
            <CardHeader>
                <CardTitle className="text-base">A contra B</CardTitle>
                <CardDescription>Gana la que consiga más números de gerente.</CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead />
                            {variantes.map((v) => (
                                <TableHead key={v.variante}>
                                    Plantilla {v.variante} {v.muestra_chica && <MuestraChica />}
                                </TableHead>
                            ))}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow>
                            <TableCell className="text-muted-foreground">Texto</TableCell>
                            {variantes.map((v) => (
                                <TableCell key={v.variante} className="max-w-xs text-xs whitespace-pre-wrap">
                                    {v.plantilla}
                                </TableCell>
                            ))}
                        </TableRow>
                        {filas.map(([titulo, valor]) => (
                            <TableRow key={titulo}>
                                <TableCell className="text-muted-foreground">{titulo}</TableCell>
                                {variantes.map((v) => (
                                    <TableCell key={v.variante} className="font-medium tabular-nums">
                                        {valor(v)}
                                    </TableCell>
                                ))}
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
                {ganadora && <p className="text-sm font-medium">{ganadora}</p>}
                <p className="text-muted-foreground text-xs">
                    Es una comparación de porcentajes, no un test estadístico. Con menos de 10 enviados por plantilla no se declara ganadora.
                </p>
            </CardContent>
        </Card>
    );
}

function CopiarNumeros({ contactos }: { contactos: Fila[] }) {
    const [copiado, setCopiado] = useState(false);
    const numeros = contactos.filter((c) => c.dio_numero && c.numero);
    const copiar = () => {
        const texto = numeros.map((c) => `${c.empresa}\t${c.numero}`).join('\n');
        void navigator.clipboard.writeText(texto).then(() => {
            setCopiado(true);
            setTimeout(() => setCopiado(false), 2000);
        });
    };

    return (
        <Button variant="outline" size="sm" disabled={numeros.length === 0} onClick={copiar}>
            {copiado ? <Check /> : <Copy />} {copiado ? 'Copiados' : `Copiar números conseguidos (${numeros.length})`}
        </Button>
    );
}

function Estado({ c }: { c: Fila }) {
    if (c.estado === 'enviado') {
        return <span className="text-sm">{c.respondio ? 'Respondió' : 'Enviado'}</span>;
    }
    if (c.estado === 'cancelado' && c.motivo === 'respondio') return <span className="text-sm">Escribió antes de su turno</span>;
    return <EstadoProgramadoBadge estado={c.estado} />;
}

export default function Campana({ campana, variantes, ganadora, contactos }: Props) {
    const aviso = motivoPausa(campana.motivo_pausa);

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Campañas', href: '/campanas' },
                { title: campana.nombre, href: `/campanas/${campana.id}` },
            ]}
        >
            <Head title={campana.nombre} />
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div className="grid gap-1">
                    <div className="flex items-center gap-2">
                        <h1 className="text-lg font-semibold">{campana.nombre}</h1>
                        <EstadoCampanaBadge estado={campana.estado} />
                    </div>
                    <p className="text-muted-foreground text-sm tabular-nums">
                        {campana.enviados} de {campana.total} enviados · una pausa al azar de {campana.intervalo_min} a {campana.intervalo_max}{' '}
                        minutos entre mensajes
                    </p>
                    {campana.proximo && (
                        <p className="text-sm">
                            Próximo envío: <span className="font-medium tabular-nums">{fecha(campana.proximo)}</span>
                            {campana.termina && <span className="text-muted-foreground"> · termina aprox. {campana.termina}</span>}
                        </p>
                    )}
                </div>
                <Acciones campana={campana} />
            </div>
            {aviso && (
                <Alert>
                    <AlertDescription>{aviso}</AlertDescription>
                </Alert>
            )}

            <TablaAB variantes={variantes} ganadora={ganadora} />

            <Card className="gap-4">
                <CardHeader className="flex flex-row items-start justify-between gap-2">
                    <div className="grid gap-1.5">
                        <CardTitle className="text-base">Contactos</CardTitle>
                        <CardDescription>
                            Si la detección se equivocó, corrígelo en la conversación con "Dio número" o "No dio número".
                        </CardDescription>
                    </div>
                    <CopiarNumeros contactos={contactos} />
                </CardHeader>
                <CardContent className="px-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="pl-6">Empresa</TableHead>
                                <TableHead>Plantilla</TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead className="hidden md:table-cell">Sale o salió</TableHead>
                                <TableHead>Número conseguido</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {contactos.map((c) => (
                                <TableRow key={c.id}>
                                    <TableCell className="pl-6">
                                        <Link href={`/contactos/${c.contacto_id}`} className="font-medium hover:underline">
                                            {c.empresa}
                                        </Link>
                                        <div className="text-muted-foreground text-xs tabular-nums">
                                            +{c.telefono}
                                            {c.ciudad && ` · ${c.ciudad}`}
                                        </div>
                                    </TableCell>
                                    <TableCell>{c.variante}</TableCell>
                                    <TableCell>
                                        <Estado c={c} />
                                    </TableCell>
                                    <TableCell className="text-muted-foreground hidden tabular-nums md:table-cell">
                                        {corta(c.enviado_en ?? (c.estado === 'programado' ? c.sale_a : null))}
                                    </TableCell>
                                    <TableCell className="tabular-nums">{c.dio_numero ? (c.numero ?? 'Sí, sin anotar') : ''}</TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            {campana.rechazadas.length > 0 && (
                <Card className="gap-4">
                    <CardHeader>
                        <CardTitle className="text-base">Filas que no entraron ({campana.rechazadas.length})</CardTitle>
                    </CardHeader>
                    <CardContent className="px-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="pl-6">Fila</TableHead>
                                    <TableHead>Teléfono</TableHead>
                                    <TableHead>Motivo</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {campana.rechazadas.map((r) => (
                                    <TableRow key={r.fila}>
                                        <TableCell className="pl-6 tabular-nums">{r.fila}</TableCell>
                                        <TableCell className="tabular-nums">{r.telefono}</TableCell>
                                        <TableCell>{r.motivo}</TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            )}
        </AppLayout>
    );
}
