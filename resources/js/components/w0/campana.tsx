import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { hora } from '@/lib/formato';
import { router } from '@inertiajs/react';
import { Check, Copy, Pause, Play, X } from 'lucide-react';
import { useState } from 'react';

/** Una lista a la que se le está escribiendo (en el código, una Campana). */
export interface Lista {
    id: number;
    nombre: string;
    tipo: 'llamar' | 'on_hold' | 'pbx';
    estado: string;
    pausa_sola: boolean;
    total: number;
    enviados: number;
    proximo: string | null;
    resultado: string;
    numeros: { empresa: string; numero: string; contacto_id: number }[];
}

function Copiar({ numeros }: { numeros: Lista['numeros'] }) {
    const [copiado, setCopiado] = useState(false);
    const copiar = () =>
        void navigator.clipboard.writeText(numeros.map((n) => `${n.empresa}\t${n.numero}`).join('\n')).then(() => {
            setCopiado(true);
            setTimeout(() => setCopiado(false), 2000);
        });

    return (
        <Button variant="outline" size="sm" onClick={copiar}>
            {copiado ? <Check /> : <Copy />} {copiado ? 'Copiados' : 'Copiar'}
        </Button>
    );
}

/** El bloque de Inicio: avance, pausar o cancelar, el resultado en una frase y los números conseguidos. */
export function ListaEnCurso({ lista }: { lista: Lista }) {
    const ir = (accion: string) => router.post(`/listas/${lista.id}/${accion}`, {}, { preserveScroll: true });
    const pausada = lista.estado === 'pausada';

    return (
        <Card className="gap-3 py-4">
            <CardContent className="grid gap-3 px-4">
                <p className="text-sm">
                    <span className="font-medium">
                        {pausada ? 'En pausa' : 'Escribiéndole'} a la lista {lista.nombre}:
                    </span>{' '}
                    <span className="tabular-nums">
                        {lista.enviados} de {lista.total} enviados.
                    </span>
                    {lista.proximo && !pausada && <span className="tabular-nums"> Próximo a las {hora(lista.proximo)}.</span>}
                </p>
                {lista.pausa_sola && pausada && (
                    <p className="text-warn text-sm">
                        Se pausó sola porque fallaron 5 envíos seguidos. Puede ser un bloqueo o que WhatsApp se desconectó: revisa Conexión y luego
                        reanuda.
                    </p>
                )}
                <div className="flex flex-wrap gap-2">
                    {pausada ? (
                        <Button size="sm" onClick={() => ir('reanudar')}>
                            <Play /> Reanudar
                        </Button>
                    ) : (
                        <Button size="sm" variant="outline" onClick={() => ir('pausar')}>
                            <Pause /> Pausar
                        </Button>
                    )}
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => confirm('¿Cancelar? Los mensajes que faltan no van a salir.') && ir('cancelar')}
                    >
                        <X /> Cancelar
                    </Button>
                </div>
                <p className="text-sm">{lista.resultado}</p>
                {lista.numeros.length > 0 && (
                    <div className="grid gap-2 border-t pt-3">
                        <div className="flex items-center justify-between gap-2">
                            <span className="text-sm font-medium">Números conseguidos</span>
                            <Copiar numeros={lista.numeros} />
                        </div>
                        <ul className="grid gap-1 text-sm">
                            {lista.numeros.map((n) => (
                                <li key={n.contacto_id} className="flex justify-between gap-3">
                                    <span className="truncate">{n.empresa}</span>
                                    <span className="tabular-nums">{n.numero}</span>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
