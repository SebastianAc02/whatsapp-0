import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { Head, usePoll } from '@inertiajs/react';

interface Props {
    estado: 'conectado' | 'esperando_qr' | 'desconectado';
    qr: string | null;
    webhook: string;
}

const etiquetas: Record<Props['estado'], string> = {
    conectado: 'Conectado',
    esperando_qr: 'Esperando que escanees el QR',
    desconectado: 'Desconectado',
};

function Sondeo() {
    usePoll(5000);
    return null;
}

export default function Conexion({ estado, qr, webhook }: Props) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Conectar', href: '/conexion' }]}>
            <Head title="Conectar" />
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
                    {qr && <img src={qr} alt="Código QR para vincular" className="mx-auto size-64 rounded-md border" />}
                    <div className="grid gap-1">
                        <Label>Webhook que recibe los mensajes</Label>
                        <Input readOnly value={webhook} />
                    </div>
                </CardContent>
            </Card>
        </AppLayout>
    );
}
