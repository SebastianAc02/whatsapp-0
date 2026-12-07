import { type NavItem } from '@/types';
import { BarChart3, Clock, Database, Home, MessageSquareText, QrCode, ShieldCheck, Users } from 'lucide-react';

const inteligencia: NavItem = { title: 'Inteligencia', url: '/inteligencia', icon: BarChart3 };

/** Menú principal. Inteligencia aparece cuando ya hay envíos suficientes para decir algo. */
export function navPrincipal(conInteligencia: boolean): NavItem[] {
    return [
        { title: 'Inicio', url: '/', icon: Home },
        { title: 'Programados', url: '/programados', icon: Clock },
        ...(conInteligencia ? [inteligencia] : []),
    ];
}

export const navAjustes: NavItem[] = [
    { title: 'Contactos', url: '/contactos', icon: Users },
    { title: 'Mensajes automáticos', url: '/reglas', icon: MessageSquareText, tambien: ['/plantillas'] },
    { title: 'Conexión', url: '/conexion', icon: QrCode },
    { title: 'Mis datos', url: '/mis-datos', icon: Database },
    { title: 'Privacidad', url: '/privacidad', icon: ShieldCheck },
];

/** En celular la barra de abajo lleva Inicio, Programados (e Inteligencia si aparece) y "Más". */
export const navCelular = (conInteligencia: boolean) => navPrincipal(conInteligencia).slice(0, 3);

export const navMasCelular = (conInteligencia: boolean) => [...navPrincipal(conInteligencia).slice(3), ...navAjustes];

function coincide(url: string, actual: string): boolean {
    if (url === '/') return actual === '/' || actual.startsWith('/?');
    return actual === url || actual.startsWith(`${url}/`) || actual.startsWith(`${url}?`);
}

export function activo(item: NavItem | string, actual: string): boolean {
    if (typeof item === 'string') return coincide(item, actual);
    return [item.url, ...(item.tambien ?? [])].some((u) => coincide(u, actual));
}
