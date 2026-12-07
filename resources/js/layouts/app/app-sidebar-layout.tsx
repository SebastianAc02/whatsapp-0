import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { BarraInferior } from '@/components/w0/barra-inferior';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

interface Props {
    children: React.ReactNode;
    breadcrumbs?: BreadcrumbItem[];
    acciones?: React.ReactNode;
    /** Sin padding ni scroll de página: la vista maneja su propio alto (la ficha). */
    pantallaCompleta?: boolean;
}

export default function AppSidebarLayout({ children, breadcrumbs = [], acciones, pantallaCompleta = false }: Props) {
    const { flash } = usePage<SharedData>().props;
    const [avisoVisible, setAvisoVisible] = useState(true);

    // En la ficha el aviso flota sobre la conversación, así que se quita solo a los 4 segundos.
    useEffect(() => {
        setAvisoVisible(true);
        if (!pantallaCompleta) return;
        const t = window.setTimeout(() => setAvisoVisible(false), 4000);
        return () => window.clearTimeout(t);
    }, [flash, pantallaCompleta]);

    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent variant="sidebar" className="min-w-0">
                <AppSidebarHeader breadcrumbs={breadcrumbs} acciones={acciones} />
                <div className={cn('flex flex-1 flex-col gap-4 pb-20 sm:pb-0', pantallaCompleta ? 'min-h-0' : 'p-4 pb-20 sm:p-6')}>
                    {avisoVisible && (flash.ok || flash.error) && (
                        <div className={cn('grid gap-2', pantallaCompleta && 'absolute top-16 right-4 z-30 w-[min(24rem,calc(100%-2rem))]')}>
                            {flash.ok && (
                                <Alert className={cn(pantallaCompleta && 'shadow-sm')}>
                                    <AlertDescription>{flash.ok}</AlertDescription>
                                </Alert>
                            )}
                            {flash.error && (
                                <Alert variant="destructive" className={cn(pantallaCompleta && 'bg-background shadow-sm')}>
                                    <AlertDescription>{flash.error}</AlertDescription>
                                </Alert>
                            )}
                        </div>
                    )}
                    {children}
                </div>
            </AppContent>
            <BarraInferior />
        </AppShell>
    );
}
