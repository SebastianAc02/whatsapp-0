import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { type Lista } from '@/components/w0/campana';
import { ProbarConexion } from '@/components/w0/probar-conexion';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { Head, Link } from '@inertiajs/react';
import { Check, ChevronRight, Hash, PauseCircle, PhoneMissed, QrCode, type LucideIcon } from 'lucide-react';
import { ReactNode } from 'react';

interface Guia {
    conectado: boolean;
    prueba: boolean;
    numero: string;
}

const opciones: { tipo: Lista['tipo']; icono: LucideIcon; titulo: string; para: string; boton: string }[] = [
    {
        tipo: 'llamar',
        icono: PhoneMissed,
        titulo: 'Gente que voy a llamar hoy',
        para: 'El mensaje sale cuando marcas que no contestó.',
        boton: 'Armar lista',
    },
    {
        tipo: 'on_hold',
        icono: PauseCircle,
        titulo: 'Gente que paso a on hold hoy',
        para: 'El mensaje sale cuando la marcas como on hold.',
        boton: 'Armar lista',
    },
    {
        tipo: 'pbx',
        icono: Hash,
        titulo: 'Lista para conseguir números (PBX)',
        para: 'Pide el número del gerente, con pausas al azar y dos textos.',
        boton: 'Armar lista',
    },
];

function Paso({
    n,
    titulo,
    para,
    hecho,
    habilitado,
    children,
}: {
    n: number;
    titulo: string;
    para: string;
    hecho: boolean;
    habilitado: boolean;
    children: ReactNode;
}) {
    return (
        <Card className={cn('gap-3', !hecho && !habilitado && 'opacity-60')}>
            <CardHeader className="flex flex-row items-start gap-3">
                <span
                    className={cn(
                        'flex size-7 shrink-0 items-center justify-center rounded-full text-sm font-medium',
                        hecho ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground',
                    )}
                    aria-label={hecho ? 'Hecho' : `Paso ${n}`}
                >
                    {hecho ? <Check className="size-4" /> : n}
                </span>
                <div className="grid min-w-0 gap-1">
                    <CardTitle className="text-base">{titulo}</CardTitle>
                    <CardDescription>{para}</CardDescription>
                </div>
            </CardHeader>
            {!hecho && habilitado && <CardContent className="grid gap-3">{children}</CardContent>}
        </Card>
    );
}

function Avance({ l }: { l: Lista }) {
    const texto =
        l.tipo === 'pbx'
            ? `${l.estado === 'pausada' ? 'En pausa. ' : ''}${l.enviados} de ${l.total} enviados.`
            : `${l.enviados} de ${l.total} con mensaje.`;

    return (
        <Link href={`/listas/${l.id}`} className="hover:bg-muted/50 flex min-h-14 items-center gap-3 px-4 py-3">
            <div className="grid min-w-0 flex-1 gap-0.5">
                <span className="truncate text-sm font-medium">{l.nombre}</span>
                <span className="text-muted-foreground text-sm tabular-nums">{texto}</span>
            </div>
            <ChevronRight className="text-muted-foreground size-4 shrink-0" />
        </Link>
    );
}

export default function Inicio({ guia, listas }: { guia: Guia | null; listas: Lista[] }) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Inicio', href: '/' }]}>
            <Head title="Inicio" />
            <div className="grid max-w-4xl gap-6">
                {guia && (
                    <div className="grid gap-3">
                        <p className="text-muted-foreground text-sm">Antes de escribirle a alguien: conecta tu WhatsApp y prueba que sale.</p>
                        <Paso n={1} titulo="Conecta tu WhatsApp" para="Sin esto no sale ningún mensaje." hecho={guia.conectado} habilitado>
                            <div>
                                <Button asChild>
                                    <Link href="/conexion">
                                        <QrCode /> Ver QR
                                    </Link>
                                </Button>
                            </div>
                        </Paso>
                        <Paso
                            n={2}
                            titulo="Prueba que funciona"
                            para="Te mandas un mensaje a ti mismo y confirmas que sale."
                            hecho={guia.prueba}
                            habilitado={guia.conectado}
                        >
                            <ProbarConexion numero={guia.numero} />
                        </Paso>
                    </div>
                )}

                <section className="grid gap-3">
                    <h2 className="text-lg font-semibold">¿A quién le vas a escribir hoy?</h2>
                    <div className="grid gap-3 md:auto-rows-fr md:grid-cols-3">
                        {opciones.map((o) => (
                            <Card key={o.tipo} className="flex flex-col gap-3 p-4">
                                <o.icono className="text-muted-foreground size-5" aria-hidden />
                                <div className="grid gap-1">
                                    <span className="font-medium">{o.titulo}</span>
                                    <span className="text-muted-foreground text-sm">{o.para}</span>
                                </div>
                                <div className="mt-auto">
                                    <Button asChild variant="outline" className="min-h-10 w-full">
                                        <Link href={`/listas/nueva?tipo=${o.tipo}`}>{o.boton}</Link>
                                    </Button>
                                </div>
                            </Card>
                        ))}
                    </div>
                </section>

                {listas.length > 0 && (
                    <section className="grid gap-3">
                        <h2 className="text-base font-semibold">Listas en curso</h2>
                        <div className="divide-y rounded-xl border">
                            {listas.map((l) => (
                                <Avance key={l.id} l={l} />
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}
