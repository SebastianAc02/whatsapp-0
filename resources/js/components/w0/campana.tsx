import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

export const estadosCampana: Record<string, string> = {
    activa: 'Enviando',
    pausada: 'Pausada',
    cancelada: 'Cancelada',
    terminada: 'Terminada',
};

const colores: Record<string, string> = {
    activa: 'border-transparent bg-ok-soft text-ok',
    pausada: 'border-transparent bg-warn-soft text-warn',
    cancelada: 'border-transparent bg-muted text-muted-foreground',
    terminada: 'border-transparent bg-muted text-muted-foreground',
};

export function EstadoCampanaBadge({ estado }: { estado: string }) {
    return <Badge className={cn('font-medium whitespace-nowrap', colores[estado])}>{estadosCampana[estado] ?? estado}</Badge>;
}

/** Por qué está pausada, en palabras del dueño. */
export function motivoPausa(motivo: string | null): string | null {
    if (motivo === 'fallas')
        return 'Se pausó sola porque fallaron 5 envíos seguidos. Puede ser un bloqueo o que WhatsApp se desconectó: revisa Conectar y luego reanuda.';
    return null;
}
