import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useForm } from '@inertiajs/react';
import { Download, Upload } from 'lucide-react';
import { FormEvent, useState } from 'react';

/** Sube la lista de trabajo en CSV. */
export function SubirLista({ variante = 'outline' }: { variante?: 'outline' | 'default' }) {
    const [abierto, setAbierto] = useState(false);
    const form = useForm<{ archivo: File | null }>({ archivo: null });
    const subir = (e: FormEvent) => {
        e.preventDefault();
        form.post('/contactos/importar', { forceFormData: true, onSuccess: () => setAbierto(false) });
    };

    return (
        <Dialog open={abierto} onOpenChange={setAbierto}>
            <DialogTrigger asChild>
                <Button variant={variante}>
                    <Upload /> Subir lista
                </Button>
            </DialogTrigger>
            <DialogContent>
                <form onSubmit={subir} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Subir lista</DialogTitle>
                        <DialogDescription>
                            Un CSV con las columnas empresa, nombre, telefono, ciudad, departamento. Solo de estos números se guarda algo.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="archivo">Archivo</Label>
                        <Input id="archivo" type="file" accept=".csv,.txt" onChange={(e) => form.setData('archivo', e.target.files?.[0] ?? null)} />
                        <InputError message={form.errors.archivo} />
                        <a href="/contactos/ejemplo.csv" className="text-muted-foreground inline-flex w-fit items-center gap-1 text-xs underline">
                            <Download className="size-3" /> Descargar ejemplo
                        </a>
                    </div>
                    <DialogFooter>
                        <Button type="submit" disabled={form.processing || !form.data.archivo}>
                            Subir
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
