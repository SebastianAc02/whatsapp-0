import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Vacio } from '@/components/w0/vacio';
import AppLayout from '@/layouts/app-layout';
import { corta, fecha, queLePaso, resultadosEvento } from '@/lib/formato';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Inbox, ListChecks, Plus } from 'lucide-react';
import { useState } from 'react';

interface Regla {
    id: number;
    evento: string;
    plantilla_id: number | null;
    plantilla: string | null;
    demora_minutos: number;
    activa: boolean;
}

interface Props {
    reglas: Regla[];
    plantillas: { id: number; nombre: string; version: number }[];
    eventos: {
        id: number;
        evento: string;
        fuente: string;
        resultado: string;
        contacto: string | null;
        contacto_id: number | null;
        en: string | null;
    }[];
}

function demora(minutos: number): string {
    if (minutos === 0) return 'De inmediato';
    if (minutos % 1440 === 0) return `${minutos / 1440} día(s) después`;
    if (minutos % 60 === 0) return `${minutos / 60} hora(s) después`;
    return `${minutos} minutos después`;
}

function FormRegla({ regla, plantillas }: { regla?: Regla; plantillas: Props['plantillas'] }) {
    const [abierto, setAbierto] = useState(false);
    const form = useForm({
        evento: regla?.evento ?? '',
        plantilla_id: regla?.plantilla_id ?? null,
        demora_minutos: regla?.demora_minutos ?? 60,
        activa: regla?.activa ?? false,
    });

    return (
        <Dialog open={abierto} onOpenChange={setAbierto}>
            <DialogTrigger asChild>
                {regla ? (
                    <Button size="sm" variant="outline">
                        Editar
                    </Button>
                ) : (
                    <Button>
                        <Plus /> Nuevo
                    </Button>
                )}
            </DialogTrigger>
            <DialogContent>
                <form
                    className="grid gap-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        const opciones = { preserveScroll: true, onSuccess: () => setAbierto(false) };
                        if (regla) form.put(`/reglas/${regla.id}`, opciones);
                        else form.post('/reglas', opciones);
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>{regla ? 'Editar mensaje automático' : 'Nuevo mensaje automático'}</DialogTitle>
                        <DialogDescription>
                            Cuando pasa esto con un contacto, le sale este texto después de la espera, dentro del horario.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="evento">Cuando pasa</Label>
                        <Input
                            id="evento"
                            placeholder="dos_llamadas_sin_respuesta"
                            value={form.data.evento}
                            onChange={(e) => form.setData('evento', e.target.value)}
                        />
                        <InputError message={form.errors.evento} />
                    </div>
                    <div className="grid gap-2">
                        <Label>Texto</Label>
                        <Select
                            value={form.data.plantilla_id ? String(form.data.plantilla_id) : 'ninguna'}
                            onValueChange={(v) => form.setData('plantilla_id', v === 'ninguna' ? null : Number(v))}
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="ninguna">Sin texto</SelectItem>
                                {plantillas.map((p) => (
                                    <SelectItem key={p.id} value={String(p.id)}>
                                        {p.nombre} v{p.version}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={form.errors.plantilla_id} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="demora">Espera en minutos</Label>
                        <Input
                            id="demora"
                            type="number"
                            min={0}
                            value={form.data.demora_minutos}
                            onChange={(e) => form.setData('demora_minutos', Number(e.target.value))}
                        />
                        <InputError message={form.errors.demora_minutos} />
                    </div>
                    <div className="flex items-center gap-3">
                        <Switch id="activa" checked={form.data.activa} onCheckedChange={(v) => form.setData('activa', v)} />
                        <Label htmlFor="activa" className="m-0">
                            Prendido
                        </Label>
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

export default function Reglas({ reglas, plantillas, eventos }: Props) {
    const alternar = (r: Regla, activa: boolean) =>
        router.put(
            `/reglas/${r.id}`,
            { evento: r.evento, plantilla_id: r.plantilla_id, demora_minutos: r.demora_minutos, activa },
            { preserveScroll: true },
        );

    return (
        <AppLayout breadcrumbs={[{ title: 'Mensajes automáticos', href: '/reglas' }]}>
            <Head title="Mensajes automáticos" />
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-muted-foreground text-sm">
                    Lo que sale solo cuando pasa algo con un contacto. Los textos se editan en{' '}
                    <Link href="/plantillas" className="text-foreground underline">
                        Textos
                    </Link>
                    .
                </p>
                <FormRegla plantillas={plantillas} />
            </div>
            <Card className="py-0">
                <CardContent className="px-0">
                    {reglas.length === 0 ? (
                        <Vacio
                            icono={ListChecks}
                            titulo="Sin mensajes automáticos"
                            detalle="Crea uno con Nuevo: cuando pasa algo con un contacto, le sale un texto después de la espera."
                        />
                    ) : (
                        <>
                            <ul className="divide-y sm:hidden">
                                {reglas.map((r) => (
                                    <li key={r.id} className="flex items-center gap-3 p-4">
                                        <div className="min-w-0 flex-1">
                                            <div className="truncate text-sm font-medium">{queLePaso(r.evento)}</div>
                                            <div className="text-muted-foreground text-xs">
                                                {r.plantilla ?? 'Sin texto'} · <span className="tabular-nums">{demora(r.demora_minutos)}</span>
                                            </div>
                                        </div>
                                        <label className="flex size-10 shrink-0 items-center justify-center">
                                            <Switch
                                                checked={r.activa}
                                                disabled={!r.plantilla_id}
                                                onCheckedChange={(v) => alternar(r, v)}
                                                aria-label="Prendido"
                                            />
                                        </label>
                                        <FormRegla regla={r} plantillas={plantillas} />
                                    </li>
                                ))}
                            </ul>
                            <Table className="hidden sm:table">
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Cuando pasa</TableHead>
                                        <TableHead>Texto</TableHead>
                                        <TableHead>Cuándo sale</TableHead>
                                        <TableHead>Prendido</TableHead>
                                        <TableHead className="text-right" />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {reglas.map((r) => (
                                        <TableRow key={r.id}>
                                            <TableCell className="font-medium">{queLePaso(r.evento)}</TableCell>
                                            <TableCell>{r.plantilla ?? <span className="text-muted-foreground">Sin texto</span>}</TableCell>
                                            <TableCell className="tabular-nums">{demora(r.demora_minutos)}</TableCell>
                                            <TableCell>
                                                <Switch checked={r.activa} disabled={!r.plantilla_id} onCheckedChange={(v) => alternar(r, v)} />
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <FormRegla regla={r} plantillas={plantillas} />
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </>
                    )}
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">Lo último que se anotó</CardTitle>
                    <CardDescription>
                        Lo que pasó con tus contactos, tenga o no mensaje automático. Sirve para decidir qué más automatizar.
                    </CardDescription>
                </CardHeader>
                <CardContent className="px-0">
                    {eventos.length === 0 ? (
                        <Vacio
                            icono={Inbox}
                            titulo="Nada anotado todavía"
                            detalle="Llega cuando marcas a alguien en una lista de hoy o cuando otro sistema lo manda con el token de Mis datos."
                        />
                    ) : (
                        <>
                            <ul className="divide-y sm:hidden">
                                {eventos.map((e) => (
                                    <li key={e.id} className="grid gap-0.5 px-4 py-3">
                                        <div className="flex items-baseline justify-between gap-3">
                                            <span className="text-sm font-medium">{queLePaso(e.evento)}</span>
                                            <span className="text-muted-foreground shrink-0 text-xs tabular-nums" title={fecha(e.en)}>
                                                {corta(e.en)}
                                            </span>
                                        </div>
                                        <div className="text-muted-foreground truncate text-xs">
                                            {e.contacto_id ? (
                                                <Link href={`/contactos/${e.contacto_id}`} className="text-foreground">
                                                    {e.contacto ?? 'Sin nombre'}
                                                </Link>
                                            ) : (
                                                'Fuera de la lista'
                                            )}
                                            {' · '}
                                            {resultadosEvento[e.resultado] ?? e.resultado}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                            <Table className="hidden sm:table">
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Cuándo</TableHead>
                                        <TableHead>Qué pasó</TableHead>
                                        <TableHead>Contacto</TableHead>
                                        <TableHead>Fuente</TableHead>
                                        <TableHead className="hidden md:table-cell">Resultado</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {eventos.map((e) => (
                                        <TableRow key={e.id}>
                                            <TableCell className="whitespace-nowrap tabular-nums" title={fecha(e.en)}>
                                                {corta(e.en)}
                                            </TableCell>
                                            <TableCell>{queLePaso(e.evento)}</TableCell>
                                            <TableCell>
                                                {e.contacto_id ? (
                                                    <Link href={`/contactos/${e.contacto_id}`}>{e.contacto ?? 'Sin nombre'}</Link>
                                                ) : (
                                                    <span className="text-muted-foreground">Fuera de la lista</span>
                                                )}
                                            </TableCell>
                                            <TableCell>{e.fuente}</TableCell>
                                            <TableCell className="hidden md:table-cell">{resultadosEvento[e.resultado] ?? e.resultado}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </>
                    )}
                </CardContent>
            </Card>
        </AppLayout>
    );
}
