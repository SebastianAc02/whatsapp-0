import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { iniciales as sacarIniciales } from '@/lib/formato';
import { cn } from '@/lib/utils';

/** Tono estable (1 a 8) derivado del nombre: el mismo contacto siempre sale del mismo color. */
function tono(semilla: string): number {
    let h = 0;
    for (let i = 0; i < semilla.length; i++) {
        h = (h * 31 + semilla.charCodeAt(i)) | 0;
    }
    return (Math.abs(h) % 8) + 1;
}

export function AvatarContacto({
    nombre,
    respaldo,
    iniciales,
    className,
}: {
    nombre: string | null;
    respaldo?: string;
    iniciales?: string;
    className?: string;
}) {
    const semilla = nombre ?? respaldo ?? '?';
    const n = tono(semilla);
    const texto = iniciales || (nombre ? sacarIniciales(nombre) : '#');

    return (
        <Avatar className={cn('size-9', className)}>
            <AvatarFallback className="text-xs font-semibold" style={{ backgroundColor: `var(--avatar-${n}-bg)`, color: `var(--avatar-${n}-fg)` }}>
                {texto}
            </AvatarFallback>
        </Avatar>
    );
}
