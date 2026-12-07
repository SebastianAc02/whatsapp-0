import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Vacio } from '@/components/w0/vacio';
import AppLayout from '@/layouts/app-layout';
import { type DatosPlantilla, redactar } from '@/lib/redactar';
import { Head, useForm } from '@inertiajs/react';
import { FileText, Plus } from 'lucide-react';
import { useState } from 'react';

interface Plantilla {
    id: number;
    nombre: string;
    texto: string;
    version: number;
    versiones: number;
    vista_previa: string | null;
}

/** Cómo le llega el texto al contacto de ejemplo, mientras se escribe. */
function VistaPrevia({ texto, ejemplo }: { texto: string; ejemplo: DatosPlantilla }) {
    const r = redactar(texto, ejemplo);

    return (
        <div className="bg-muted/50 rounded-md border p-3 text-sm whitespace-pre-wrap">
            {r.texto ?? <span className="text-warn">Al contacto de ejemplo le falta: {r.faltantes.join(', ')}</span>}
        </div>
    );
}

function FormPlantilla({ plantilla, ejemplo }: { plantilla?: Plantilla; ejemplo: DatosPlantilla }) {
    const [abierto, setAbierto] = useState(false);
    const form = useForm({ nombre: plantilla?.nombre ?? '', texto: plantilla?.texto ?? '' });

    return (
        <Dialog open={abierto} onOpenChange={setAbierto}>
            <DialogTrigger asChild>
                {plantilla ? (
                    <Button size="sm" variant="outline">
                        Editar
                    </Button>
                ) : (
                    <Button>
                        <Plus /> Nuevo texto
                    </Button>
                )}
            </DialogTrigger>
            <DialogContent className="sm:max-w-lg">
                <form
                    className="grid gap-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        const opciones = { preserveScroll: true, onSuccess: () => setAbierto(false) };
                        if (plantilla) form.put(`/plantillas/${plantilla.id}`, opciones);
                        else
                            form.post('/plantillas', {
                                ...opciones,
                                onSuccess: () => {
                                    form.reset();
                                    setAbierto(false);
                                },
                            });
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>{plantilla ? `Editar ${plantilla.nombre}` : 'Nuevo texto'}</DialogTitle>
                        <DialogDescription>
                            Usa {'{nombre}'}, {'{empresa}'}, {'{ciudad}'} y {'{departamento}'}. De 2 a 4 líneas, una razón y una pregunta, sin precios
                            ni links.
                            {plantilla && ' Guardar crea una versión nueva; la anterior queda para comparar.'}
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="nombre">Nombre</Label>
                        <Input id="nombre" value={form.data.nombre} onChange={(e) => form.setData('nombre', e.target.value)} />
                        <InputError message={form.errors.nombre} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="texto">Texto</Label>
                        <Textarea id="texto" rows={7} value={form.data.texto} onChange={(e) => form.setData('texto', e.target.value)} />
                        <InputError message={form.errors.texto} />
                    </div>
                    {form.data.texto.trim() !== '' && (
                        <div className="grid gap-2">
                            <Label>Así le llega a {ejemplo.nombre ?? ejemplo.empresa}</Label>
                            <VistaPrevia texto={form.data.texto} ejemplo={ejemplo} />
                        </div>
                    )}
                    <DialogFooter>
                        <Button type="submit" disabled={form.processing}>
                            Guardar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function Plantillas({ plantillas, ejemplo }: { plantillas: Plantilla[]; ejemplo: DatosPlantilla }) {
    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Mensajes automáticos', href: '/reglas' },
                { title: 'Textos', href: '/plantillas' },
            ]}
        >
            <Head title="Textos" />
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-muted-foreground text-sm">
                    Así le llega cada texto a {ejemplo.nombre ?? ejemplo.empresa}, de {ejemplo.empresa}.
                </p>
                <FormPlantilla ejemplo={ejemplo} />
            </div>
            {plantillas.length === 0 ? (
                <Card className="py-0">
                    <CardContent className="px-0">
                        <Vacio icono={FileText} titulo="Sin textos" detalle="Crea uno con Nuevo texto." />
                    </CardContent>
                </Card>
            ) : (
                <div className="grid gap-3 md:grid-cols-2">
                    {plantillas.map((p) => (
                        <Card key={p.id} className="gap-3 py-4">
                            <CardContent className="grid gap-3 px-4">
                                <div className="flex items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <div className="font-medium">{p.nombre}</div>
                                        {p.versiones > 1 && (
                                            <div className="text-muted-foreground text-xs">
                                                Versión {p.version} de {p.versiones}
                                            </div>
                                        )}
                                    </div>
                                    <FormPlantilla plantilla={p} ejemplo={ejemplo} />
                                </div>
                                <VistaPrevia texto={p.texto} ejemplo={ejemplo} />
                            </CardContent>
                        </Card>
                    ))}
                </div>
            )}
        </AppLayout>
    );
}
