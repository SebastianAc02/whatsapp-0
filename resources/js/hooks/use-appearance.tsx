import { useEffect, useState } from 'react';

export type Appearance = 'light' | 'dark' | 'system';

const prefersDark = () => window.matchMedia('(prefers-color-scheme: dark)').matches;

const applyTheme = (appearance: Appearance) => {
    const isDark = appearance === 'dark' || (appearance === 'system' && prefersDark());

    document.documentElement.classList.toggle('dark', isDark);
};

const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');

const handleSystemThemeChange = () => {
    const currentAppearance = localStorage.getItem('appearance') as Appearance;
    applyTheme(currentAppearance || 'light');
};

export function initializeTheme() {
    const savedAppearance = (localStorage.getItem('appearance') as Appearance) || 'light';

    applyTheme(savedAppearance);

    // Add the event listener for system theme changes...
    mediaQuery.addEventListener('change', handleSystemThemeChange);
}

const listeners = new Set<(mode: Appearance) => void>();

export function useAppearance() {
    const [appearance, setAppearance] = useState<Appearance>('light');

    // Todas las instancias del hook comparten el tema: al cambiarlo en un lugar, se entera el resto.
    const updateAppearance = (mode: Appearance) => {
        localStorage.setItem('appearance', mode);
        applyTheme(mode);
        listeners.forEach((listener) => listener(mode));
    };

    useEffect(() => {
        const savedAppearance = localStorage.getItem('appearance') as Appearance | null;
        setAppearance(savedAppearance || 'light');
        listeners.add(setAppearance);

        return () => {
            listeners.delete(setAppearance);
        };
    }, []);

    return { appearance, updateAppearance };
}
