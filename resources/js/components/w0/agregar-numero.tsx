import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { CampoTelefono } from '@/components/w0/campo-telefono';
import { useForm } from '@inertiajs/react';
import { UserPlus } from 'lucide-react';
import { FormEvent, useEffect, useRef, useState } from 'react';

type Perfil = { tiene_whatsapp: boolean | null; nombre: string | null };

/** Pregunta a WhatsApp, sin guardar nada, si el número tiene cuenta y cómo se llama en su perfil. */
async function consultarPerfil(telefono: string, senal: AbortSignal): Promise<Perfil | null> {
    const xsrf = decodeURIComponent(document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1] ?? '');
    const r = await fetch('/contactos/perfil', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': xsrf },
        body: JSON.stringify({ telefono }),
        signal: senal,
    });

    return r.ok ? ((await r.json()) as Perfil) : null;
}

/** Suma un número de a uno a la lista y abre su chat. */
export function AgregarNumero({ variante = 'outline' }: { variante?: 'outline' | 'default' }) {
    const [abierto, setAbierto] = useState(false);
    const form = useForm({ telefono: '', nombre: '', empresa: '', ciudad: '' });
    const [perfil, setPerfil] = useState<Perfil | null>(null);
    const nombreTocado = useRef(false);
    const nombrePuesto = useRef(false);
    const { setData } = form;

    useEffect(() => {
        setPerfil(null);
        // El nombre que puso el perfil del número anterior no se le queda al nuevo.
        if (nombrePuesto.current && !nombreTocado.current) {
            nombrePuesto.current = false;
            setData('nombre', '');
        }
        if (form.data.telefono.replace(/\D/g, '').length < 8) {
            return;
        }
        const control = new AbortController();
        const espera = setTimeout(() => {
            consultarPerfil(form.data.telefono, control.signal)
                .then((p) => {
                    setPerfil(p);
                    if (p?.nombre && !nombreTocado.current) {
                        nombrePuesto.current = true;
                        setData('nombre', p.nombre);
                    }
                })
                .catch(() => {});
        }, 500);

        return () => {
            clearTimeout(espera);
            control.abort();
        };
    }, [form.data.telefono, setData]);

    const agregar = (e: FormEvent) => {
        e.preventDefault();
        form.post('/contactos');
    };
    const campos: ['empresa' | 'ciudad', string][] = [
        ['empresa', 'Empresa'],
        ['ciudad', 'Ciudad'],
    ];

    return (
        <Dialog open={abierto} onOpenChange={setAbierto}>
            <DialogTrigger asChild>
                <Button variant={variante}>
                    <UserPlus /> Agregar número
                </Button>
            </DialogTrigger>
            <DialogContent>
                <form onSubmit={agregar} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Agregar un número</DialogTitle>
                        <DialogDescription>Entra a tu lista: de aquí en adelante sus mensajes se guardan.</DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="telefono">Teléfono</Label>
                        <CampoTelefono
                            id="telefono"
                            value={form.data.telefono}
                            onChange={(v) => form.setData('telefono', v)}
                            invalido={!!form.errors.telefono}
                        />
                        {perfil?.tiene_whatsapp === false && (
                            <p className="text-sm text-amber-700 dark:text-amber-400">Este número no tiene WhatsApp.</p>
                        )}
                        <InputError message={form.errors.telefono} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="nombre">Guardar como</Label>
                        {perfil?.nombre && <p className="text-muted-foreground -mt-1 text-xs">En su WhatsApp: {perfil.nombre}</p>}
                        <Input
                            id="nombre"
                            placeholder="Cómo lo quieres guardar"
                            value={form.data.nombre}
                            onChange={(e) => {
                                nombreTocado.current = true;
                                form.setData('nombre', e.target.value);
                            }}
                        />
                        <InputError message={form.errors.nombre} />
                    </div>
                    {campos.map(([campo, etiqueta]) => (
                        <div key={campo} className="grid gap-2">
                            <Label htmlFor={campo}>{etiqueta}</Label>
                            <Input id={campo} placeholder="Opcional" value={form.data[campo]} onChange={(e) => form.setData(campo, e.target.value)} />
                        </div>
                    ))}
                    <DialogFooter>
                        <Button type="submit" disabled={form.processing || form.data.telefono.trim() === ''}>
                            Agregar y abrir chat
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
