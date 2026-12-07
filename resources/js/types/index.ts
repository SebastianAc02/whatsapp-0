import { LucideIcon } from 'lucide-react';

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
    /** Otras rutas que marcan este ítem como activo. */
    tambien?: string[];
}

export interface Espacio {
    numero: string;
    conectado: boolean;
}

export interface SharedData {
    name: string;
    espacio: Espacio | null;
    gateway: 'fake' | 'evolution';
    inteligencia: boolean;
    flash: { ok?: string | null; error?: string | null };
    [key: string]: unknown;
}

export interface Paginado<T> {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
}
