import { Badge } from '@/components/ui/badge';
import { estadosCuenta, estadosProgramado } from '@/lib/formato';
import { cn } from '@/lib/utils';

const coloresProgramado: Record<string, string> = {
    programado: 'border-transparent bg-muted text-muted-foreground',
    falta_dato: 'border-transparent bg-warn-soft text-warn',
    enviado: 'border-transparent bg-ok-soft text-ok',
    frenado: 'border-transparent bg-bad-soft text-bad',
    fallido: 'border-transparent bg-bad-soft text-bad',
    cancelado: 'border-transparent bg-muted text-muted-foreground',
};

export function EstadoProgramadoBadge({ estado }: { estado: string }) {
    return <Badge className={cn('font-medium whitespace-nowrap', coloresProgramado[estado])}>{estadosProgramado[estado] ?? estado}</Badge>;
}

const coloresCuenta: Record<string, string> = {
    activa: 'border-transparent bg-ok-soft text-ok',
    on_hold: 'border-transparent bg-warn-soft text-warn',
    dijo_no: 'border-transparent bg-bad-soft text-bad',
    fuera_icp: 'border-transparent bg-muted text-muted-foreground',
};

export function EstadoCuentaBadge({ estado }: { estado: string }) {
    return <Badge className={cn('font-medium whitespace-nowrap', coloresCuenta[estado])}>{estadosCuenta[estado] ?? estado}</Badge>;
}

/** Aviso informativo, no alerta: por eso va en gris neutro. */
export function MuestraChica() {
    return (
        <Badge variant="secondary" className="text-muted-foreground shrink-0 font-normal whitespace-nowrap">
            Muestra chica
        </Badge>
    );
}
