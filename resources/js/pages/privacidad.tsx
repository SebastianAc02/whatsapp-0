import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Head, Link } from '@inertiajs/react';

const secciones: [string, string[]][] = [
    [
        'Qué se guarda',
        [
            'Los mensajes que mandas y recibes con los números de tu lista: los que subes en un CSV, agregas de a uno o pones en una lista para escribirles.',
            'Para cada uno: el número, el nombre y la empresa que tú escribiste, el texto de cada mensaje y su hora.',
            'Lo que la app hace por ti: qué mensajes programó, cuáles salieron y cuáles frenaste.',
        ],
    ],
    [
        'Qué no se guarda',
        [
            'Nada de chats personales ni de grupos. Si te escribe alguien que no está en tu lista, no queda ni el número ni el texto.',
            'Tu libreta de contactos no se lee ni se copia.',
            'El historial viejo de un chat solo entra si tú lo subes para ese chat.',
        ],
    ],
    [
        'Tu control',
        [
            'En Mis datos puedes exportar todo lo guardado en un archivo, o borrarlo.',
            'Al desconectar te pregunta si quieres borrar todo. Si dices que sí, no queda nada en el servidor.',
            'Al desconectar, la sesión de WhatsApp se cierra y se borra del servidor. Del lado del celular, la cierras en Dispositivos vinculados.',
        ],
    ],
];

export default function Privacidad() {
    return (
        <div className="bg-muted flex min-h-svh justify-center p-4 sm:p-6">
            <Head title="Privacidad" />
            <Card className="h-fit w-full max-w-2xl">
                <CardHeader>
                    <CardTitle className="text-xl">Privacidad</CardTitle>
                    <p className="text-muted-foreground text-sm">La app solo guarda lo que tiene que ver con los números que tú le das.</p>
                </CardHeader>
                <CardContent className="grid gap-5 text-sm">
                    {secciones.map(([titulo, puntos]) => (
                        <section key={titulo} className="grid gap-2">
                            <h2 className="font-medium">{titulo}</h2>
                            <ul className="text-muted-foreground list-disc space-y-1 pl-5">
                                {puntos.map((p) => (
                                    <li key={p}>{p}</li>
                                ))}
                            </ul>
                        </section>
                    ))}
                    <Link href="/" className="w-fit underline">
                        Volver
                    </Link>
                </CardContent>
            </Card>
        </div>
    );
}
