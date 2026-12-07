import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { CampoTelefono } from '@/components/w0/campo-telefono';
import { useForm } from '@inertiajs/react';
import { Send } from 'lucide-react';

/** Te mandas un mensaje a ti mismo para confirmar que sale. No se guarda en ninguna parte. */
export function ProbarConexion({ numero }: { numero: string }) {
    const form = useForm({ telefono: numero, texto: 'Prueba de conexión' });

    return (
        <form
            className="grid grid-cols-1 gap-3 sm:grid-cols-2"
            onSubmit={(e) => {
                e.preventDefault();
                form.post('/conexion/prueba', { preserveScroll: true });
            }}
        >
            <div className="grid gap-2">
                <Label htmlFor="prueba-telefono">A qué número</Label>
                <CampoTelefono
                    id="prueba-telefono"
                    value={form.data.telefono}
                    onChange={(v) => form.setData('telefono', v)}
                    invalido={!!form.errors.telefono}
                />
                <InputError message={form.errors.telefono} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="prueba-texto">Texto</Label>
                <Input id="prueba-texto" value={form.data.texto} onChange={(e) => form.setData('texto', e.target.value)} />
                <InputError message={form.errors.texto} />
            </div>
            <div className="sm:col-span-2">
                <Button type="submit" disabled={form.processing}>
                    <Send /> Mandar prueba
                </Button>
            </div>
        </form>
    );
}
