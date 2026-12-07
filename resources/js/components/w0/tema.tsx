import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuRadioGroup, DropdownMenuRadioItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { type Appearance, useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';
import { Monitor, Moon, Sun } from 'lucide-react';

export const opcionesTema: { valor: Appearance; etiqueta: string; icono: typeof Sun }[] = [
    { valor: 'light', etiqueta: 'Claro', icono: Sun },
    { valor: 'dark', etiqueta: 'Oscuro', icono: Moon },
    { valor: 'system', etiqueta: 'Sistema', icono: Monitor },
];

/** Selector de tema segmentado: claro, oscuro y sistema. */
export function SelectorTema({ className }: { className?: string }) {
    const { appearance, updateAppearance } = useAppearance();

    return (
        <div role="radiogroup" aria-label="Tema" className={cn('bg-muted inline-flex w-full gap-1 rounded-md p-1', className)}>
            {opcionesTema.map(({ valor, etiqueta, icono: Icono }) => (
                <button
                    key={valor}
                    type="button"
                    role="radio"
                    aria-checked={appearance === valor}
                    onClick={() => updateAppearance(valor)}
                    className={cn(
                        'text-muted-foreground flex flex-1 items-center justify-center gap-1.5 rounded px-2 py-1 text-xs transition-colors',
                        appearance === valor ? 'bg-background text-foreground font-medium' : 'hover:text-foreground',
                    )}
                >
                    <Icono className="size-3.5" />
                    {etiqueta}
                </button>
            ))}
        </div>
    );
}

/** El mismo selector en un botón de ícono, para la barra colapsada. */
export function MenuTema() {
    const { appearance, updateAppearance } = useAppearance();
    const actual = opcionesTema.find((o) => o.valor === appearance) ?? opcionesTema[0];

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="icon" className="size-8" aria-label="Tema">
                    <actual.icono className="size-4" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent side="right" align="end">
                <DropdownMenuRadioGroup value={appearance} onValueChange={(v) => updateAppearance(v as Appearance)}>
                    {opcionesTema.map(({ valor, etiqueta, icono: Icono }) => (
                        <DropdownMenuRadioItem key={valor} value={valor}>
                            <Icono className="size-4" /> {etiqueta}
                        </DropdownMenuRadioItem>
                    ))}
                </DropdownMenuRadioGroup>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
