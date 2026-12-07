import { Link } from '@inertiajs/react';

/** Qué guarda y qué no, en cuatro líneas. Va antes del QR. */
export function QueGuarda() {
    return (
        <div className="bg-muted/50 grid gap-1 rounded-md border p-3 text-sm">
            <p className="font-medium">Qué guarda y qué no</p>
            <ul className="text-muted-foreground list-disc space-y-0.5 pl-5">
                <li>Guarda solo los mensajes con los números de tu lista.</li>
                <li>No guarda nada de chats personales ni de grupos, ni siquiera el número.</li>
                <li>Puedes exportar o borrar todo cuando quieras, y al desconectar te pregunta.</li>
            </ul>
            <Link href="/privacidad" className="text-foreground w-fit text-xs underline">
                Más detalle
            </Link>
        </div>
    );
}
