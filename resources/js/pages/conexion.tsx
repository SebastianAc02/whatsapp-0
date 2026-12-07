import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { ProbarConexion } from '@/components/w0/probar-conexion';
import { QueGuarda } from '@/components/w0/que-guarda';
import AppLayout from '@/layouts/app-layout';
import { Head, router, usePoll } from '@inertiajs/react';
import { Download, Unplug } from 'lucide-react';
import { useState } from 'react';

interface Props {
    estado: 'conectado' | 'esperando_qr' | 'desconectado';
    qr: string | null;
    numero: string;
}

const etiquetas: Record<Props['estado'], string> = {
    conectado: 'Conectado',
    esperando_qr: 'Esperando que escanees el QR',
    desconectado: 'Desconectado',
};

/** Desconectar en tres pasos: qué hacer con los datos, confirmar si se borran, y la pantalla final (otra página). */
function Desconectar() {
    const [abierto, setAbierto] = useState(false);
    const [paso, setPaso] = useState<'pregunta' | 'confirmar'>('pregunta');
    const [enviando, setEnviando] = useState(false);
    const salir = (borrar: boolean) => {
        setEnviando(true);
        router.post('/desconectar', { borrar }, { onFinish: () => setEnviando(false) });
    };

    return (
        <Dialog
            open={abierto}
            onOpenChange={(v) => {
                setAbierto(v);
                setPaso('pregunta');
            }}
        >
            <DialogTrigger asChild>
                <Button variant="outline">
                    <Unplug /> Desconectar
                </Button>
            </DialogTrigger>
            <DialogContent>
                {paso === 'pregunta' ? (
                    <>
                        <DialogHeader>
                            <DialogTitle>¿Quieres eliminar todos tus datos del servidor?</DialogTitle>
                            <DialogDescription>
                                Si solo desconectas, tus contactos y mensajes quedan guardados para cuando vuelvas a conectar.
                            </DialogDescription>
                        </DialogHeader>
                        <DialogFooter className="gap-2">
                            <Button variant="outline" onClick={() => setPaso('confirmar')}>
                                Sí, borrar todo
                            </Button>
                            <Button disabled={enviando} onClick={() => salir(false)}>
                                No, solo desconectar
                            </Button>
                        </DialogFooter>
                    </>
                ) : (
                    <>
                        <DialogHeader>
                            <DialogTitle>Esto no se puede deshacer</DialogTitle>
                            <DialogDescription>
                                Se borran tus contactos, mensajes y textos, y se desconecta el WhatsApp. Si quieres una copia, exporta primero.
                            </DialogDescription>
                        </DialogHeader>
                        <DialogFooter className="gap-2">
                            <Button variant="outline" asChild>
                                <a href="/mis-datos/exportar">
                                    <Download /> Exportar primero
                                </a>
                            </Button>
                            <Button variant="destructive" disabled={enviando} onClick={() => salir(true)}>
                                Borrar todo y desconectar
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}

function Sondeo() {
    usePoll(5000);
    return null;
}

export default function Conexion({ estado, qr, numero }: Props) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Conexión', href: '/conexion' }]}>
            <Head title="Conexión" />
            {estado !== 'conectado' && <Sondeo />}
            <Card className="max-w-xl">
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        WhatsApp <Badge variant={estado === 'conectado' ? 'default' : 'secondary'}>{etiquetas[estado]}</Badge>
                    </CardTitle>
                    <CardDescription>
                        {estado === 'conectado'
                            ? 'El número está vinculado. Los mensajes de contactos de tu lista llegan solos.'
                            : 'En el celular: WhatsApp, Dispositivos vinculados, Vincular un dispositivo, y escanea este código. La página se actualiza sola.'}
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid gap-4">
                    {qr && <QueGuarda />}
                    {qr && <img src={qr} alt="Código QR para vincular" className="mx-auto size-64 max-w-full rounded-md border" />}
                </CardContent>
            </Card>
            {estado === 'conectado' && (
                <Card className="max-w-xl">
                    <CardHeader>
                        <CardTitle className="text-base">Probar conexión</CardTitle>
                        <CardDescription>Te mandas un mensaje a ti mismo y confirmas que sale. No se guarda en ninguna parte.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <ProbarConexion numero={numero} />
                    </CardContent>
                </Card>
            )}
            <div className="max-w-xl">
                <Desconectar />
            </div>
        </AppLayout>
    );
}
