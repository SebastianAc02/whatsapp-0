import { NavMain } from '@/components/nav-main';
import { Badge } from '@/components/ui/badge';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { navMas, navPrincipal } from '@/components/w0/navegacion';
import { MenuTema, SelectorTema } from '@/components/w0/tema';
import { type SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import { LogOut } from 'lucide-react';
import AppLogo from './app-logo';

export function AppSidebar() {
    const { espacio, gateway } = usePage<SharedData>().props;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/contactos" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={navPrincipal} />
                <SidebarGroup className="px-2 py-0">
                    <SidebarGroupLabel>Configuración</SidebarGroupLabel>
                </SidebarGroup>
                <NavMain items={navMas} />
            </SidebarContent>

            <SidebarFooter>
                <div className="flex flex-col gap-1 px-2 text-xs group-data-[collapsible=icon]:hidden">
                    <span className="text-muted-foreground">Número conectado</span>
                    <span className="font-medium tabular-nums">+{espacio?.numero}</span>
                    {gateway === 'fake' && (
                        <Badge variant="outline" className="text-muted-foreground w-fit font-normal">
                            Envío simulado
                        </Badge>
                    )}
                </div>
                <div className="px-1 group-data-[collapsible=icon]:hidden">
                    <SelectorTema />
                </div>
                <div className="hidden justify-center group-data-[collapsible=icon]:flex">
                    <MenuTema />
                </div>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton onClick={() => router.post('/salir')} tooltip={{ children: 'Salir' }}>
                            <LogOut />
                            <span>Salir</span>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarFooter>
        </Sidebar>
    );
}
