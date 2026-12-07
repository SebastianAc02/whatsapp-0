import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { type Lista as ListaResumen, ListaEnCurso } from '@/components/w0/campana';
import AppLayout from '@/layouts/app-layout';
import { corta, hora, telefonoLegible } from '@/lib/formato';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Head, Link, router, usePage, usePoll } from '@inertiajs/react';
import { useEffect, useState } from 'react';

interface Fila {
    id: number;
    contacto_id: number;
    nombre: string | null;
    saludo: string | null;
    empresa: string;
    telefono: string;
    estado: 'pendiente' | 'sale' | 'enviado' | 'respondio' | 'falta_dato' | 'fallido' | 'cancelado';
    sale_a: string | null;
    enviado_en: string | null;
    motivo: string | null;
    numero: string | null;
}

interface Props {
    lista: ListaResumen;
    boton: { evento: string } | null;
    filas: Fila[];
}

const DESHACER_MS = 10_000;

/** Lo que dice la fila según lo que le pasó a esa persona. */
function Estado({ f }: { f: Fila }) {
    const texto = {
        pendiente: null,
        sale:
            f.sale_a && Date.parse(f.sale_a) - Date.now() > 120_000
                ? `Sale ${corta(f.sale_a)} (fuera del horario de envío)`
                : 'Sale en el siguiente minuto',
        enviado: f.enviado_en ? `Mensaje enviado ${hora(f.enviado_en)}` : 'Mensaje enviado',
        respondio: 'Respondió',
        falta_dato: `No sale: ${f.motivo ?? 'falta un dato'}`,
        fallido: 'No salió. Revisa la conexión.',
        cancelado: 'No sale',
    }[f.estado];

    return texto ? (
        <span className={cn('text-sm', f.estado === 'respondio' ? 'text-ok font-medium' : f.estado === 'enviado' ? '' : 'text-muted-foreground')}>
            {texto}
        </span>
    ) : null;
}

function DioNumero({ f }: { f: Fila }) {
    const [abierto, setAbierto] = useState(false);
    const [numero, setNumero] = useState('');
    const marcar = (dio: boolean) =>
        router.post(
            `/listas/contactos/${f.id}/numero`,
            { dio, numero: dio ? numero : null },
            { preserveScroll: true, onSuccess: () => setAbierto(false) },
        );

    if (f.numero) return <span className="text-sm tabular-nums">Número: {f.numero}</span>;
    if (!abierto)
        return (
            <Button size="sm" variant="outline" className="min-h-10" onClick={() => setAbierto(true)}>
                Dio número
            </Button>
        );

    return (
        <div className="flex flex-wrap items-center gap-2">
            <Input aria-label="Número que dio" className="h-10 w-40" value={numero} onChange={(e) => setNumero(e.target.value)} />
            <Button size="sm" className="min-h-10" disabled={numero.trim() === ''} onClick={() => marcar(true)}>
                Guardar
            </Button>
            <Button size="sm" variant="ghost" className="min-h-10" onClick={() => marcar(false)}>
                No dio
            </Button>
        </div>
    );
}

export default function Lista({ lista, boton, filas }: Props) {
    const { gateway } = usePage<SharedData>().props;
    const [marcadas, setMarcadas] = useState<Record<number, number>>({});
    const [ahora, setAhora] = useState(() => Date.now());
    const hayEnCamino = filas.some((f) => f.estado === 'sale');
    const etiqueta = lista.tipo === 'llamar' ? 'No contestó' : 'Lo pasé a on hold';

    usePoll(15_000, {}, { autoStart: true });
    useEffect(() => {
        if (Object.keys(marcadas).length === 0) return;
        const t = setInterval(() => setAhora(Date.now()), 1000);
        return () => clearInterval(t);
    }, [marcadas]);

    const marcar = (f: Fila) =>
        router.post(
            `/listas/contactos/${f.id}/marcar`,
            {},
            { preserveScroll: true, onSuccess: () => setMarcadas((m) => ({ ...m, [f.id]: Date.now() })) },
        );
    const deshacer = (f: Fila) =>
        router.post(
            `/listas/contactos/${f.id}/deshacer`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => setMarcadas((m) => Object.fromEntries(Object.entries(m).filter(([id]) => Number(id) !== f.id))),
            },
        );
    const simular = (f: Fila) => router.post(`/contactos/${f.contacto_id}/simular`, { texto: 'Hola, ¿quién habla?' }, { preserveScroll: true });

    const conMensaje = filas.filter((f) => ['enviado', 'respondio'].includes(f.estado)).length;
    const respondieron = filas.filter((f) => f.estado === 'respondio').length;

    return (
        <AppLayout breadcrumbs={[{ title: lista.nombre, href: `/listas/${lista.id}` }]}>
            <Head title={lista.nombre} />
            <div className="grid max-w-3xl gap-4">
                {lista.tipo === 'pbx' ? (
                    lista.estado !== 'terminada' && lista.estado !== 'cancelada' ? (
                        <ListaEnCurso lista={lista} />
                    ) : (
                        <p className="text-sm">{lista.resultado}</p>
                    )
                ) : (
                    <p className="text-muted-foreground text-sm">
                        Toca "{etiqueta}" y el mensaje sale en el siguiente minuto. {conMensaje} de {filas.length} con mensaje
                        {respondieron > 0 ? `, ${respondieron} ${respondieron === 1 ? 'respondió' : 'respondieron'}` : ''}.
                        {hayEnCamino ? ' Esta pantalla se actualiza sola.' : ''}
                    </p>
                )}

                <ul className="divide-y rounded-md border">
                    {filas.map((f) => {
                        const recien = marcadas[f.id] !== undefined && ahora - marcadas[f.id] < DESHACER_MS && f.estado === 'sale';
                        return (
                            <li key={f.id} className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                                <Link href={`/contactos/${f.contacto_id}`} className="grid min-w-0 gap-0.5">
                                    <span className="truncate text-base font-medium">{f.nombre || f.empresa || telefonoLegible(f.telefono)}</span>
                                    <span className="text-muted-foreground truncate text-sm">
                                        {[f.nombre ? f.empresa : '', f.nombre || f.empresa ? telefonoLegible(f.telefono) : '']
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </Link>
                                <div className="flex flex-wrap items-center gap-2 sm:justify-end">
                                    {f.estado === 'pendiente' && boton && (
                                        <Button className="min-h-11 w-full sm:w-auto" onClick={() => marcar(f)}>
                                            {etiqueta}
                                        </Button>
                                    )}
                                    {f.estado === 'sale' && recien ? (
                                        <>
                                            <Estado f={f} />
                                            <Button variant="outline" className="min-h-10" onClick={() => deshacer(f)}>
                                                Deshacer ({Math.ceil((DESHACER_MS - (ahora - marcadas[f.id])) / 1000)})
                                            </Button>
                                        </>
                                    ) : (
                                        <Estado f={f} />
                                    )}
                                    {lista.tipo === 'pbx' && ['enviado', 'respondio'].includes(f.estado) && <DioNumero f={f} />}
                                    {gateway === 'fake' && ['enviado', 'pendiente'].includes(f.estado) && (
                                        <Button size="sm" variant="ghost" className="text-muted-foreground min-h-10" onClick={() => simular(f)}>
                                            Simular que respondió
                                        </Button>
                                    )}
                                </div>
                            </li>
                        );
                    })}
                </ul>
            </div>
        </AppLayout>
    );
}
