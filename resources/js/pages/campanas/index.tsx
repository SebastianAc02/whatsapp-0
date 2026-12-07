import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { EstadoCampanaBadge, motivoPausa } from '@/components/w0/campana';
import { Vacio } from '@/components/w0/vacio';
import AppLayout from '@/layouts/app-layout';
import { corta } from '@/lib/formato';
import { Head, Link, useForm } from '@inertiajs/react';
import { Download, Megaphone, Plus } from 'lucide-react';
import { FormEvent, useState } from 'react';

interface Fila {
    id: number;
    nombre: string;
    estado: string;
    motivo_pausa: string | null;
    total: number;
    enviados: number;
    creada: string | null;
}

type FormCampana = {
    nombre: string;
    plantilla_a: string;
    plantilla_b: string;
    intervalo_min: number;
    intervalo_max: number;
    archivo: File | null;
};

function NuevaCampana() {
    const [abierta, setAbierta] = useState(false);
    const form = useForm<FormCampana>({ nombre: '', plantilla_a: '', plantilla_b: '', intervalo_min: 10, intervalo_max: 20, archivo: null });
    const crear = (e: FormEvent) => {
        e.preventDefault();
        form.post('/campanas', { forceFormData: true });
    };

    return (
        <Dialog open={abierta} onOpenChange={setAbierta}>
            <DialogTrigger asChild>
                <Button>
                    <Plus /> Nueva campaña
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-xl">
                <form onSubmit={crear} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Nueva campaña</DialogTitle>
                        <DialogDescription>
                            Le escribe a cada número de la lista con una de dos plantillas, mitad y mitad, con una pausa al azar entre un mensaje y
                            otro. Solo sale de lunes a viernes de 8:00 a 18:00.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="nombre">Nombre</Label>
                        <Input
                            id="nombre"
                            placeholder="Conmutadores diciembre"
                            value={form.data.nombre}
                            onChange={(e) => form.setData('nombre', e.target.value)}
                        />
                        <InputError message={form.errors.nombre} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="plantilla_a">Plantilla A</Label>
                        <Textarea
                            id="plantilla_a"
                            rows={3}
                            value={form.data.plantilla_a}
                            onChange={(e) => form.setData('plantilla_a', e.target.value)}
                        />
                        <InputError message={form.errors.plantilla_a} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="plantilla_b">Plantilla B</Label>
                        <Textarea
                            id="plantilla_b"
                            rows={3}
                            value={form.data.plantilla_b}
                            onChange={(e) => form.setData('plantilla_b', e.target.value)}
                        />
                        <InputError message={form.errors.plantilla_b} />
                        <p className="text-muted-foreground text-xs">
                            Puedes usar {'{empresa}'}, {'{ciudad}'} y {'{departamento}'}. Si a una fila le falta ese dato, ese mensaje no sale.
                        </p>
                    </div>
                    <div className="grid grid-cols-2 gap-4">
                        <div className="grid gap-2">
                            <Label htmlFor="min">Pausa mínima (minutos)</Label>
                            <Input
                                id="min"
                                type="number"
                                min={1}
                                value={form.data.intervalo_min}
                                onChange={(e) => form.setData('intervalo_min', Number(e.target.value))}
                            />
                            <InputError message={form.errors.intervalo_min} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="max">Pausa máxima (minutos)</Label>
                            <Input
                                id="max"
                                type="number"
                                min={1}
                                value={form.data.intervalo_max}
                                onChange={(e) => form.setData('intervalo_max', Number(e.target.value))}
                            />
                            <InputError message={form.errors.intervalo_max} />
                        </div>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="archivo">Lista en CSV</Label>
                        <Input id="archivo" type="file" accept=".csv,.txt" onChange={(e) => form.setData('archivo', e.target.files?.[0] ?? null)} />
                        <InputError message={form.errors.archivo} />
                        <p className="text-muted-foreground text-xs">
                            Columnas: empresa, telefono, ciudad, departamento. El nombre es opcional.{' '}
                            <a href="/campanas/ejemplo.csv" className="text-foreground inline-flex items-center gap-1 underline">
                                <Download className="size-3" /> Bajar ejemplo
                            </a>
                        </p>
                    </div>
                    <DialogFooter>
                        <Button type="submit" disabled={form.processing || !form.data.archivo}>
                            Crear y programar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function Campanas({ campanas }: { campanas: Fila[] }) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Campañas', href: '/campanas' }]}>
            <Head title="Campañas" />
            <div className="flex items-center justify-between gap-4">
                <p className="text-muted-foreground text-sm">
                    Escríbele a una lista de números con dos plantillas y mira cuál consigue más números de gerente.
                </p>
                <NuevaCampana />
            </div>
            <Card className="py-0">
                <CardContent className="px-0">
                    {campanas.length === 0 ? (
                        <Vacio icono={Megaphone} titulo="Sin campañas" detalle="Crea una con su lista en CSV y dos plantillas para comparar." />
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Campaña</TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead>Avance</TableHead>
                                    <TableHead className="hidden sm:table-cell">Creada</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {campanas.map((c) => (
                                    <TableRow key={c.id}>
                                        <TableCell>
                                            <Link href={`/campanas/${c.id}`} className="font-medium hover:underline">
                                                {c.nombre}
                                            </Link>
                                            {motivoPausa(c.motivo_pausa) && (
                                                <div className="text-warn mt-1 max-w-md text-xs whitespace-normal">{motivoPausa(c.motivo_pausa)}</div>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            <EstadoCampanaBadge estado={c.estado} />
                                        </TableCell>
                                        <TableCell className="tabular-nums">
                                            {c.enviados} de {c.total} enviados
                                        </TableCell>
                                        <TableCell className="text-muted-foreground hidden sm:table-cell">{corta(c.creada)}</TableCell>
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
