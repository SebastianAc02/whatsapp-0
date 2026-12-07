import { cn } from '@/lib/utils';
import { ChevronDown } from 'lucide-react';
import { useState } from 'react';
import { type Country, getCountries, getCountryCallingCode, parsePhoneNumber } from 'react-phone-number-input';
import banderas from 'react-phone-number-input/flags';
import nombres from 'react-phone-number-input/locale/es';

const paises = getCountries()
    .map((pais) => ({ pais, nombre: nombres[pais] ?? pais, codigo: getCountryCallingCode(pais) }))
    .sort((a, b) => a.nombre.localeCompare(b.nombre, 'es'));

function leer(texto: string): { pais: Country; numero: string } | null {
    try {
        const telefono = parsePhoneNumber(texto);
        return telefono?.country ? { pais: telefono.country, numero: telefono.nationalNumber } : null;
    } catch {
        return null;
    }
}

/** Separa un valor guardado (con o sin "+") en país y número nacional. Sin "+" se asume Colombia. */
function inicial(valor: string): { pais: Country; texto: string } {
    const digitos = valor.replace(/\D/g, '');
    if (digitos === '') {
        return { pais: 'CO', texto: '' };
    }
    if (!valor.trim().startsWith('+') && (digitos.length === 10 || (digitos.startsWith('57') && digitos.length === 12))) {
        return { pais: 'CO', texto: digitos.slice(-10) };
    }
    const leido = leer('+' + digitos);

    return leido ? { pais: leido.pais, texto: leido.numero } : { pais: 'CO', texto: valor };
}

/** Lo que se manda al servidor: con "+" e indicativo cuando hay país elegido. */
function componer(pais: Country, texto: string): string {
    if (texto.trim() === '') {
        return '';
    }

    return texto.trim().startsWith('+') ? texto.trim() : `+${getCountryCallingCode(pais)} ${texto.trim()}`;
}

type Props = {
    id: string;
    value: string;
    onChange: (valor: string) => void;
    placeholder?: string;
    invalido?: boolean;
    className?: string;
};

/**
 * Teléfono con selector de país. Arranca en Colombia (+57) y se cambia solo:
 * "+" se lee como internacional, un "1" al comienzo pasa a +1, "57" con 12 dígitos queda en Colombia,
 * y "3" o "60" al comienzo es un número colombiano.
 */
export function CampoTelefono({ id, value, onChange, placeholder = '310 123 4567', invalido, className }: Props) {
    const [estado, setEstado] = useState(() => inicial(value));
    const actual = paises.find((p) => p.pais === estado.pais) ?? paises[0];
    const Bandera = banderas[estado.pais];

    const cambiar = (pais: Country, texto: string) => {
        setEstado({ pais, texto });
        onChange(componer(pais, texto));
    };

    const escribir = (texto: string) => {
        const digitos = texto.replace(/\D/g, '');
        if (texto.trim().startsWith('+')) {
            const leido = leer(texto);
            return leido ? cambiar(leido.pais, leido.numero) : cambiar(estado.pais, texto);
        }
        if (estado.pais === 'CO' && digitos.startsWith('57') && digitos.length === 12) {
            return cambiar('CO', digitos.slice(2));
        }
        if (estado.pais === 'CO' && digitos.startsWith('1')) {
            return cambiar('US', texto.replace(/^\D*1/, ''));
        }
        if (/^(3|60)/.test(digitos)) {
            return cambiar('CO', texto);
        }
        cambiar(estado.pais, texto);
    };

    return (
        <div
            className={cn(
                'border-input bg-background ring-offset-background focus-within:ring-ring flex h-10 w-full items-center rounded-md border focus-within:ring-2 focus-within:ring-offset-2',
                invalido && 'border-destructive',
                className,
            )}
        >
            <label className="hover:bg-muted relative flex h-full shrink-0 cursor-pointer items-center gap-1.5 rounded-l-md border-r px-2.5">
                <span className="sr-only">País</span>
                <span className="flex h-3.5 w-5 overflow-hidden rounded-[2px] [&>svg]:size-full">{Bandera && <Bandera title={actual.nombre} />}</span>
                <span className="text-sm tabular-nums">+{actual.codigo}</span>
                <ChevronDown className="text-muted-foreground size-3.5" />
                <select
                    value={estado.pais}
                    onChange={(e) => cambiar(e.target.value as Country, estado.texto.startsWith('+') ? '' : estado.texto)}
                    className="absolute inset-0 size-full cursor-pointer opacity-0"
                    aria-label="País"
                >
                    {paises.map((p) => (
                        <option key={p.pais} value={p.pais}>
                            {p.nombre} +{p.codigo}
                        </option>
                    ))}
                </select>
            </label>
            <input
                id={id}
                type="tel"
                inputMode="tel"
                autoComplete="tel"
                placeholder={placeholder}
                value={estado.texto}
                onChange={(e) => escribir(e.target.value)}
                aria-invalid={invalido || undefined}
                className="placeholder:text-muted-foreground h-full w-0 min-w-0 flex-1 rounded-r-md bg-transparent px-3 text-base tabular-nums outline-hidden md:text-sm"
            />
        </div>
    );
}
