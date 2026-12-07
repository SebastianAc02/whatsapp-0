import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useForm } from '@inertiajs/react';
import { UserPlus } from 'lucide-react';
import { FormEvent, useState } from 'react';

/** Suma un número de a uno a la lista y abre su chat. */
export function AgregarNumero({ variante = 'outline' }: { variante?: 'outline' | 'default' }) {
    const [abierto, setAbierto] = useState(false);
    const form = useForm({ telefono: '', nombre: '', empresa: '', ciudad: '' });
    const agregar = (e: FormEvent) => {
        e.preventDefault();
        form.post('/contactos');
    };
    const campos: [keyof typeof form.data, string, string][] = [
        ['nombre', 'Nombre', 'Opcional'],
        ['empresa', 'Empresa', 'Opcional'],
        ['ciudad', 'Ciudad', 'Opcional'],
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
                        <Input
                            id="telefono"
                            inputMode="tel"
                            placeholder="310 123 4567"
                            value={form.data.telefono}
                            onChange={(e) => form.setData('telefono', e.target.value)}
                        />
                        <InputError message={form.errors.telefono} />
                    </div>
                    {campos.map(([campo, etiqueta, ayuda]) => (
                        <div key={campo} className="grid gap-2">
                            <Label htmlFor={campo}>{etiqueta}</Label>
                            <Input id={campo} placeholder={ayuda} value={form.data[campo]} onChange={(e) => form.setData(campo, e.target.value)} />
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
