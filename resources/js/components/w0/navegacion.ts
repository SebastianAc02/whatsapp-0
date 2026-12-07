import { type NavItem } from '@/types';
import { BarChart3, Clock, Database, FileText, ListChecks, Megaphone, QrCode, Users } from 'lucide-react';

export const navPrincipal: NavItem[] = [
    { title: 'Campañas', url: '/campanas', icon: Megaphone },
    { title: 'Contactos', url: '/contactos', icon: Users },
    { title: 'Programados', url: '/programados', icon: Clock },
    { title: 'Reglas', url: '/reglas', icon: ListChecks },
    { title: 'Inteligencia', url: '/inteligencia', icon: BarChart3 },
];

export const navMas: NavItem[] = [
    { title: 'Plantillas', url: '/plantillas', icon: FileText },
    { title: 'Mis datos', url: '/mis-datos', icon: Database },
    { title: 'Conectar', url: '/conexion', icon: QrCode },
];

export function activo(url: string, actual: string): boolean {
    return actual === url || actual.startsWith(`${url}/`) || actual.startsWith(`${url}?`);
}
