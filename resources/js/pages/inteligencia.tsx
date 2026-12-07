import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { MuestraChica } from '@/components/w0/estado-badge';
import { Vacio } from '@/components/w0/vacio';
import AppLayout from '@/layouts/app-layout';
import { queLePaso, xDeN } from '@/lib/formato';
import { Head } from '@inertiajs/react';
import { Lightbulb, ListChecks, MessageSquareText } from 'lucide-react';

interface Grupo {
    envios: number;
    respuestas: number;
}

interface Props {
    resumen: { porRegla: number; aMano: number; frenadosPorRegla: Record<string, number>; eventosSinRegla: Record<string, number> };
    reglas: Record<string, string>;
    porPlantilla: { plantilla_id: number; version: number; envios: number; respuestas: number; editados: number; nombre: string }[];
    hallazgos: { rasgo: string; con: Grupo; sin: Grupo; muestraChica: boolean; frase: string }[];
    propuestas: string[];
    muestraMinima: number;
}

function Cifra({ titulo, valor, detalle }: { titulo: string; valor: string; detalle: string }) {
    return (
        <Card className="gap-2">
            <CardHeader>
                <CardDescription>{titulo}</CardDescription>
                <CardTitle className="text-3xl font-semibold tracking-tight tabular-nums">{valor}</CardTitle>
            </CardHeader>
            <CardContent className="text-muted-foreground text-xs">{detalle}</CardContent>
        </Card>
    );
}

export default function Inteligencia({ resumen, reglas, porPlantilla, hallazgos, propuestas, muestraMinima }: Props) {
    const total = resumen.porRegla + resumen.aMano;
    const frenados = Object.entries(resumen.frenadosPorRegla);
    const sinRegla = Object.entries(resumen.eventosSinRegla);

    return (
        <AppLayout breadcrumbs={[{ title: 'Inteligencia', href: '/inteligencia' }]}>
            <Head title="Inteligencia" />
            {propuestas.length > 0 && (
                <Card className="border-primary/40 bg-primary/5 gap-3">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Lightbulb className="text-primary size-4" /> Propuestas
                        </CardTitle>
                        <CardDescription>Salen solo de grupos con muestra suficiente. Tú decides si se aplican.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <ul className="marker:text-primary grid list-disc gap-1.5 pl-5 text-sm">
                            {propuestas.map((p) => (
                                <li key={p}>{p}</li>
                            ))}
                        </ul>
                    </CardContent>
                </Card>
            )}

            <div className="grid gap-4 md:grid-cols-3">
                <Cifra
                    titulo="Salieron solos"
                    valor={xDeN(resumen.porRegla, total)}
                    detalle="Mensajes que salieron por un mensaje automático, sobre el total enviado."
                />
                <Cifra titulo="Salieron a mano" valor={xDeN(resumen.aMano, total)} detalle="Escritos a mano desde el celular." />
                <Cifra
                    titulo="Muestra mínima"
                    valor={`${muestraMinima} envíos`}
                    detalle="Por debajo de este número un grupo no alcanza para concluir."
                />
            </div>

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">Respuesta por texto</CardTitle>
                    <CardDescription>Cuenta como respuesta un mensaje del contacto dentro de las 48 horas siguientes al envío.</CardDescription>
                </CardHeader>
                <CardContent className="px-0">
                    {porPlantilla.length === 0 ? (
                        <Vacio
                            icono={MessageSquareText}
                            titulo="Sin envíos con un texto guardado"
                            detalle="Arma una lista o prende un mensaje automático. Aquí sale cuántos respondieron."
                        />
                    ) : (
                        <>
                            <ul className="divide-y px-6 sm:hidden">
                                {porPlantilla.map((f) => (
                                    <li key={f.plantilla_id} className="grid gap-1 py-3 text-sm">
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="font-medium">
                                                {f.nombre} v{f.version}
                                            </span>
                                            {f.envios < muestraMinima && <MuestraChica />}
                                        </div>
                                        <span className="text-muted-foreground tabular-nums">
                                            Respondieron {xDeN(f.respuestas, f.envios)} · editados {xDeN(f.editados, f.envios)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                            <Table className="hidden sm:table">
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Texto</TableHead>
                                        <TableHead>Respondieron</TableHead>
                                        <TableHead>Editados antes de salir</TableHead>
                                        <TableHead />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {porPlantilla.map((f) => (
                                        <TableRow key={f.plantilla_id}>
                                            <TableCell className="font-medium">
                                                {f.nombre} v{f.version}
                                            </TableCell>
                                            <TableCell className="tabular-nums">{xDeN(f.respuestas, f.envios)}</TableCell>
                                            <TableCell className="tabular-nums">{xDeN(f.editados, f.envios)}</TableCell>
                                            <TableCell className="text-right">{f.envios < muestraMinima && <MuestraChica />}</TableCell>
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
                    <CardTitle className="text-base">Qué rasgo del mensaje se asocia con respuesta</CardTitle>
                    <CardDescription>Compara los mensajes que tienen el rasgo contra los que no lo tienen.</CardDescription>
                </CardHeader>
                <CardContent className="px-0">
                    {hallazgos.length === 0 ? (
                        <Vacio
                            icono={ListChecks}
                            titulo="Sin comparaciones todavía"
                            detalle="Aparecen cuando hay mensajes enviados con y sin cada rasgo."
                        />
                    ) : (
                        <>
                            <ul className="divide-y px-6 sm:hidden">
                                {hallazgos.map((h) => (
                                    <li key={h.rasgo} className="grid gap-1 py-3 text-sm">
                                        <div className="flex items-center justify-between gap-2">
                                            <span>{h.frase}</span>
                                            {h.muestraChica && <MuestraChica />}
                                        </div>
                                        <span className="text-muted-foreground tabular-nums">
                                            Con el rasgo {xDeN(h.con.respuestas, h.con.envios)} · sin el rasgo {xDeN(h.sin.respuestas, h.sin.envios)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                            <Table className="hidden sm:table">
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Rasgo</TableHead>
                                        <TableHead>Con el rasgo</TableHead>
                                        <TableHead>Sin el rasgo</TableHead>
                                        <TableHead />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {hallazgos.map((h) => (
                                        <TableRow key={h.rasgo}>
                                            <TableCell>{h.frase}</TableCell>
                                            <TableCell className="tabular-nums">{xDeN(h.con.respuestas, h.con.envios)}</TableCell>
                                            <TableCell className="tabular-nums">{xDeN(h.sin.respuestas, h.sin.envios)}</TableCell>
                                            <TableCell className="text-right">{h.muestraChica && <MuestraChica />}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </>
                    )}
                </CardContent>
            </Card>

            <div className="grid gap-4 md:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Frenados por mensaje automático</CardTitle>
                        <CardDescription>Mensajes que alguien paró antes de salir. Muchos en uno indican que sale cuando no debe.</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-2">
                        {frenados.length === 0 && <p className="text-muted-foreground text-sm">Ninguno frenado.</p>}
                        {frenados.map(([id, n]) => (
                            <div key={id} className="flex items-center justify-between text-sm">
                                <span>{reglas[id] ? queLePaso(reglas[id]) : `automático ${id}`}</span>
                                <Badge variant="secondary" className="tabular-nums">
                                    {n}
                                </Badge>
                            </div>
                        ))}
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Lo que se anota sin mensaje automático</CardTitle>
                        <CardDescription>Candidatos a automatizar.</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-2">
                        {sinRegla.length === 0 && <p className="text-muted-foreground text-sm">Todo lo anotado tiene su mensaje automático.</p>}
                        {sinRegla.map(([evento, n]) => (
                            <div key={evento} className="flex items-center justify-between text-sm">
                                <span>{queLePaso(evento)}</span>
                                <Badge variant="secondary" className="tabular-nums">
                                    {n}
                                </Badge>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
