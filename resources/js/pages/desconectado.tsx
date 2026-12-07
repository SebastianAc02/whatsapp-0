import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Head, Link } from '@inertiajs/react';

/** Después de desconectar: lo que falta del lado del celular. */
export default function Desconectado({ dispositivo }: { dispositivo: string }) {
    return (
        <div className="bg-muted flex min-h-svh items-center justify-center p-4 sm:p-6">
            <Head title="Desconectado" />
            <Card className="w-full max-w-md">
                <CardHeader>
                    <CardTitle className="text-xl">Quedaste desconectado</CardTitle>
                    <CardDescription>En el servidor ya no queda ninguna sesión de tu WhatsApp.</CardDescription>
                </CardHeader>
                <CardContent className="grid gap-4 text-sm">
                    <p>
                        Abre WhatsApp en tu celular, ve a Dispositivos vinculados, busca «{dispositivo}» y toca Cerrar sesión. Así la conexión queda
                        cerrada del todo.
                    </p>
                    <Button asChild variant="outline">
                        <Link href="/conectar">Volver a conectar</Link>
                    </Button>
                </CardContent>
            </Card>
        </div>
    );
}
