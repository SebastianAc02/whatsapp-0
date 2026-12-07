import InputError from '@/components/input-error';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { Head, useForm } from '@inertiajs/react';
import { Download } from 'lucide-react';

interface Props {
    numero: string | null;
    token: string | null;
    conteos: Record<string, number>;
    url: string;
}

export default function MisDatos({ numero, token, conteos, url }: Props) {
    const form = useForm({ numero: '' });

    return (
        <AppLayout breadcrumbs={[{ title: 'Mis datos', href: '/mis-datos' }]}>
            <Head title="Mis datos" />
            <div className="grid gap-4 md:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Lo que está guardado</CardTitle>
                        <CardDescription>Todo pertenece al espacio del número {numero}. Nada de otros números se guarda.</CardDescription>
                    </CardHeader>
                    <CardContent className="px-0">
                        <Table>
                            <TableBody>
                                {Object.entries(conteos).map(([tabla, n]) => (
                                    <TableRow key={tabla}>
                                        <TableCell>{tabla}</TableCell>
                                        <TableCell className="text-right tabular-nums">{n}</TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                    <CardFooter>
                        <Button asChild variant="outline">
                            <a href="/mis-datos/exportar">
                                <Download /> Exportar todo
                            </a>
                        </Button>
                    </CardFooter>
                </Card>

                <div className="grid content-start gap-4">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Recibir eventos de otro sistema</CardTitle>
                            <CardDescription>POST a esta dirección con el token en la cabecera Authorization: Bearer.</CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-3">
                            <div className="grid gap-1">
                                <Label>Dirección</Label>
                                <Input readOnly value={url} />
                            </div>
                            <div className="grid gap-1">
                                <Label>Token</Label>
                                <Input readOnly value={token ?? ''} className="font-mono text-xs" />
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="border-destructive/40">
                        <CardHeader>
                            <CardTitle className="text-base">Borrar todo</CardTitle>
                            <CardDescription>
                                Borra contactos, cuentas, mensajes, plantillas, reglas y la conexión de WhatsApp. No se puede deshacer.
                            </CardDescription>
                        </CardHeader>
                        <CardFooter>
                            <AlertDialog>
                                <AlertDialogTrigger asChild>
                                    <Button variant="destructive">Borrar todo</Button>
                                </AlertDialogTrigger>
                                <AlertDialogContent>
                                    <AlertDialogHeader>
                                        <AlertDialogTitle>¿Borrar todo el espacio?</AlertDialogTitle>
                                        <AlertDialogDescription>
                                            Escribe el número {numero} para confirmar. Después de esto no queda nada guardado.
                                        </AlertDialogDescription>
                                    </AlertDialogHeader>
                                    <div className="grid gap-2">
                                        <Input
                                            value={form.data.numero}
                                            onChange={(e) => form.setData('numero', e.target.value)}
                                            placeholder={numero ?? ''}
                                        />
                                        <InputError message={form.errors.numero} />
                                    </div>
                                    <AlertDialogFooter>
                                        <AlertDialogCancel>Cancelar</AlertDialogCancel>
                                        <AlertDialogAction
                                            disabled={form.data.numero !== numero || form.processing}
                                            className="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                                            onClick={(e) => {
                                                e.preventDefault();
                                                form.delete('/mis-datos');
                                            }}
                                        >
                                            Borrar todo
                                        </AlertDialogAction>
                                    </AlertDialogFooter>
                                </AlertDialogContent>
                            </AlertDialog>
                        </CardFooter>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
