import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { CampoTelefono } from '@/components/w0/campo-telefono';
import { QueGuarda } from '@/components/w0/que-guarda';
import { Head, Link, useForm, usePoll } from '@inertiajs/react';
import { FormEvent } from 'react';

interface Props {
    paso: 'numero' | 'qr' | 'codigo';
    numero?: string;
    qr?: string;
    enviado?: boolean;
}

function Numero() {
    const form = useForm({ numero: '' });
    const enviar = (e: FormEvent) => {
        e.preventDefault();
        form.post('/conectar');
    };

    return (
        <form onSubmit={enviar} className="grid gap-4">
            <div className="grid gap-2">
                <Label htmlFor="numero">Tu número de WhatsApp</Label>
                <CampoTelefono id="numero" value={form.data.numero} onChange={(v) => form.setData('numero', v)} invalido={!!form.errors.numero} />
                <InputError message={form.errors.numero} />
            </div>
            <Button type="submit" disabled={form.processing}>
                Continuar
            </Button>
        </form>
    );
}

function Qr({ qr }: { qr: string }) {
    usePoll(5000);

    return (
        <div className="grid gap-4">
            <ol className="text-muted-foreground list-decimal space-y-1 pl-5 text-sm">
                <li>Abre WhatsApp en tu celular.</li>
                <li>Entra a Dispositivos vinculados y toca Vincular un dispositivo.</li>
                <li>Escanea este código. La página entra sola cuando quede conectado.</li>
            </ol>
            <img src={qr} alt="Código QR para vincular" className="mx-auto size-64 max-w-full rounded-md border" />
            <Button variant="outline" asChild>
                <Link href="/conectar">Usar otro número</Link>
            </Button>
        </div>
    );
}

function Codigo({ enviado }: { enviado: boolean }) {
    const pedir = useForm({});
    const form = useForm({ codigo: '' });

    if (!enviado) {
        return (
            <div className="grid gap-4">
                <p className="text-muted-foreground text-sm">
                    Este número ya está conectado. Te mandamos un código de 6 dígitos a tu propio chat de WhatsApp.
                </p>
                <Button onClick={() => pedir.post('/codigo')} disabled={pedir.processing}>
                    Mandar código
                </Button>
            </div>
        );
    }

    return (
        <form
            className="grid gap-4"
            onSubmit={(e) => {
                e.preventDefault();
                form.post('/codigo/validar');
            }}
        >
            <div className="grid gap-2">
                <Label htmlFor="codigo">Código que llegó a tu chat</Label>
                <Input
                    id="codigo"
                    inputMode="numeric"
                    maxLength={6}
                    autoFocus
                    value={form.data.codigo}
                    onChange={(e) => form.setData('codigo', e.target.value)}
                />
                <InputError message={form.errors.codigo} />
                <p className="text-muted-foreground text-xs">Vence en 10 minutos. Máximo 5 intentos.</p>
            </div>
            <Button type="submit" disabled={form.processing}>
                Entrar
            </Button>
        </form>
    );
}

export default function Conectar({ paso, numero, qr, enviado = false }: Props) {
    return (
        <div className="bg-muted flex min-h-svh items-center justify-center p-4 sm:p-6">
            <Head title="Conectar" />
            <Card className="w-full max-w-md">
                <CardHeader>
                    <CardTitle className="text-xl">Entrar a whatsapp-0</CardTitle>
                    <CardDescription>{numero ? `Número +${numero}` : 'Entras con tu WhatsApp. No hay usuario ni contraseña.'}</CardDescription>
                </CardHeader>
                <CardContent className="grid gap-4">
                    {paso !== 'codigo' && <QueGuarda />}
                    {paso === 'numero' && <Numero />}
                    {paso === 'qr' && qr && <Qr qr={qr} />}
                    {paso === 'codigo' && <Codigo enviado={enviado} />}
                </CardContent>
            </Card>
        </div>
    );
}
