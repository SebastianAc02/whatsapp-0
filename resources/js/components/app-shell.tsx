import { SidebarProvider } from '@/components/ui/sidebar';
import { useIsWide } from '@/hooks/use-mobile';
import { useState } from 'react';

interface AppShellProps {
    children: React.ReactNode;
    variant?: 'header' | 'sidebar';
}

/**
 * Desde 1024 px la barra lateral respeta lo que eligió el usuario; entre 640 y 1023 px queda
 * siempre colapsada a íconos con tooltip; por debajo de 640 px la reemplaza la barra inferior.
 */
export function AppShell({ children, variant = 'header' }: AppShellProps) {
    const isWide = useIsWide();
    const [isOpen, setIsOpen] = useState(() => (typeof window !== 'undefined' ? localStorage.getItem('sidebar') !== 'false' : true));

    const handleSidebarChange = (open: boolean) => {
        if (!isWide) return;
        setIsOpen(open);

        if (typeof window !== 'undefined') {
            localStorage.setItem('sidebar', String(open));
        }
    };

    if (variant === 'header') {
        return <div className="flex min-h-screen w-full flex-col">{children}</div>;
    }

    return (
        <SidebarProvider defaultOpen={isOpen} open={isWide ? isOpen : false} onOpenChange={handleSidebarChange}>
            {children}
        </SidebarProvider>
    );
}
