import { cn } from '@/lib/utils';
import { type LucideIcon } from 'lucide-react';

/** Estado vacío: qué falta y una línea de qué hacer. */
export function Vacio({ icono: Icono, titulo, detalle, className }: { icono?: LucideIcon; titulo: string; detalle: string; className?: string }) {
    return (
        <div className={cn('flex flex-col items-center gap-2 px-6 py-10 text-center', className)}>
            {Icono && (
                <div className="bg-muted text-muted-foreground flex size-10 items-center justify-center rounded-full">
                    <Icono className="size-5" />
                </div>
            )}
            <p className="text-sm font-medium">{titulo}</p>
            <p className="text-muted-foreground max-w-sm text-sm">{detalle}</p>
        </div>
    );
}
