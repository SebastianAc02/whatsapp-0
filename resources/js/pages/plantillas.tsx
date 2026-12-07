import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { Vacio } from '@/components/w0/vacio';
import AppLayout from '@/layouts/app-layout';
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
    faltantes: string[];
}

function FormPlantilla({ plantilla }: { plantilla?: Plantilla }) {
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
                        <Plus /> Nueva plantilla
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
                        <DialogTitle>{plantilla ? `Editar ${plantilla.nombre}` : 'Nueva plantilla'}</DialogTitle>
                        <DialogDescription>
                            Usa [Nombre], [empresa], [ciudad] y [departamento]. De 2 a 4 líneas, una razón y una pregunta, sin precios ni links.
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

export default function Plantillas({ plantillas, ejemplo }: { plantillas: Plantilla[]; ejemplo: string | null }) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Plantillas', href: '/plantillas' }]}>
            <Head title="Plantillas" />
            <div className="flex justify-end">
                <FormPlantilla />
            </div>
            <Card className="py-0">
                <CardContent className="px-0">
                    {plantillas.length === 0 ? (
                        <Vacio
                            icono={FileText}
                            titulo="Sin plantillas"
                            detalle="Crea una con Nueva plantilla. Las reglas y la caja de mensaje de la ficha parten de ellas."
                        />
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Plantilla</TableHead>
                                    <TableHead>Texto</TableHead>
                                    <TableHead>Vista previa{ejemplo ? ` con ${ejemplo}` : ''}</TableHead>
                                    <TableHead className="text-right" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {plantillas.map((p) => (
                                    <TableRow key={p.id}>
                                        <TableCell className="align-top">
                                            <div className="font-medium">{p.nombre}</div>
                                            <div className="text-muted-foreground text-xs">
                                                Versión {p.version} de {p.versiones}
                                            </div>
                                        </TableCell>
                                        <TableCell className="max-w-sm align-top whitespace-pre-wrap">{p.texto}</TableCell>
                                        <TableCell className="max-w-sm align-top whitespace-pre-wrap">
                                            {p.vista_previa ?? (
                                                <span className="text-warn">
                                                    {p.faltantes.length > 0
                                                        ? `Al contacto de ejemplo le falta: ${p.faltantes.join(', ')}`
                                                        : 'Sin contactos para la vista previa'}
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-right align-top">
                                            <FormPlantilla plantilla={p} />
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                </CardContent>
            </Card>
        </AppLayout>
    );
}
