import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { activo, navCelular, navMasCelular } from '@/components/w0/navegacion';
import { ListaTema } from '@/components/w0/tema';
import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import { LogOut, MoreHorizontal } from 'lucide-react';
import { useState } from 'react';

/** Navegación fija abajo, solo por debajo de 640 px. */
export function BarraInferior() {
    const page = usePage<SharedData>();
    const { espacio, gateway, inteligencia } = page.props;
    const principales = navCelular(inteligencia);
    const mas = navMasCelular(inteligencia);
    const [abierto, setAbierto] = useState(false);
    const enMas = mas.some((i) => activo(i, page.url));

    const claseItem = (on: boolean) =>
        cn(
            'flex flex-1 flex-col items-center justify-center gap-0.5 py-1.5 text-[11px] leading-none',
            on ? 'text-primary font-medium' : 'text-muted-foreground',
        );

    return (
        <nav
            className="bg-background fixed inset-x-0 bottom-0 z-40 border-t pb-[env(safe-area-inset-bottom)] sm:hidden"
            aria-label="Navegación principal"
        >
            <div className="flex h-14 items-stretch">
                {principales.map((item) => {
                    const on = activo(item, page.url);
                    return (
                        <Link key={item.url} href={item.url} prefetch className={claseItem(on)} aria-current={on ? 'page' : undefined}>
                            {item.icon && <item.icon className="size-5" />}
                            <span>{item.title}</span>
                        </Link>
                    );
                })}
                <Sheet open={abierto} onOpenChange={setAbierto}>
                    <SheetTrigger className={claseItem(enMas)}>
                        <MoreHorizontal className="size-5" />
                        <span>Más</span>
                    </SheetTrigger>
                    <SheetContent side="bottom" className="gap-0 rounded-t-xl pb-[calc(env(safe-area-inset-bottom)+1rem)]">
                        <SheetHeader className="text-left">
                            <SheetTitle>Más</SheetTitle>
                            <SheetDescription>
                                Número conectado +{espacio?.numero}
                                {gateway === 'fake' ? ' (simulado)' : ''}
                            </SheetDescription>
                        </SheetHeader>
                        <div className="grid gap-1 px-4">
                            {mas.map((item) => (
                                <Link
                                    key={item.url}
                                    href={item.url}
                                    onClick={() => setAbierto(false)}
                                    className={cn(
                                        'flex items-center gap-3 rounded-md px-3 py-2.5 text-sm',
                                        activo(item, page.url) ? 'bg-primary/10 text-primary font-medium' : 'hover:bg-muted',
                                    )}
                                >
                                    {item.icon && <item.icon className="size-4" />}
                                    {item.title}
                                </Link>
                            ))}
                            <div className="mt-3 grid gap-1 border-t pt-3">
                                <span className="text-muted-foreground px-3 text-xs">Tema</span>
                                <div className="px-2">
                                    <ListaTema />
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => router.post('/salir')}
                                className="text-muted-foreground hover:bg-muted mt-2 flex items-center gap-3 rounded-md px-3 py-2.5 text-sm"
                            >
                                <LogOut className="size-4" /> Salir
                            </button>
                        </div>
                    </SheetContent>
                </Sheet>
            </div>
        </nav>
    );
}
