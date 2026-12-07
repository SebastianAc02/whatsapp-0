import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { type Appearance, useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';
import { Monitor, Moon, Sun } from 'lucide-react';
import { useState } from 'react';

const opcionesTema: { valor: Appearance; etiqueta: string; icono: typeof Sun }[] = [
    { valor: 'light', etiqueta: 'Claro', icono: Sun },
    { valor: 'dark', etiqueta: 'Oscuro', icono: Moon },
    { valor: 'system', etiqueta: 'Automático (igual que tu computador)', icono: Monitor },
];

/** Los tres íconos en fila; el activo va resaltado. */
function IconosTema({ alElegir, conTooltip = true }: { alElegir?: () => void; conTooltip?: boolean }) {
    const { appearance, updateAppearance } = useAppearance();

    return (
        <div role="radiogroup" aria-label="Tema" className="flex gap-1.5">
            {opcionesTema.map(({ valor, etiqueta, icono: Icono }) => {
                const boton = (
                    <button
                        key={valor}
                        type="button"
                        role="radio"
                        aria-checked={appearance === valor}
                        aria-label={etiqueta}
                        onClick={() => {
                            updateAppearance(valor);
                            alElegir?.();
                        }}
                        className={cn(
                            'flex size-10 items-center justify-center rounded-md transition-colors sm:size-9',
                            appearance === valor ? 'bg-accent text-accent-foreground' : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                        )}
                    >
                        <Icono className="size-4" />
                    </button>
                );

                return conTooltip ? (
                    <Tooltip key={valor}>
                        <TooltipTrigger asChild>{boton}</TooltipTrigger>
                        <TooltipContent>{etiqueta}</TooltipContent>
                    </Tooltip>
                ) : (
                    boton
                );
            })}
        </div>
    );
}

/** Pie de la barra lateral: el ícono del tema actual abre la cajita de íconos hacia la derecha. */
export function MenuTema() {
    const { appearance } = useAppearance();
    const [abierto, setAbierto] = useState(false);
    const Actual = (opcionesTema.find((o) => o.valor === appearance) ?? opcionesTema[2]).icono;

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <Popover open={abierto} onOpenChange={setAbierto}>
                    <PopoverTrigger asChild>
                        <SidebarMenuButton tooltip={{ children: 'Tema' }}>
                            <Actual />
                            <span>Tema</span>
                        </SidebarMenuButton>
                    </PopoverTrigger>
                    <PopoverContent side="right" sideOffset={8} className="w-auto p-1.5" onOpenAutoFocus={(e) => e.preventDefault()}>
                        <IconosTema alElegir={() => setAbierto(false)} />
                    </PopoverContent>
                </Popover>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}

/** En "Más" del celular: los mismos tres íconos en fila. Sin tooltip: en el celular no hay mouse. */
export function ListaTema() {
    return <IconosTema conTooltip={false} />;
}
