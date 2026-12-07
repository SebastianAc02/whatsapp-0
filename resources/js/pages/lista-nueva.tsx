import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { telefonoLegible } from '@/lib/formato';
import { type DatosPlantilla, desconocidas, redactar } from '@/lib/redactar';
import { cn } from '@/lib/utils';
import { Head, router, useForm } from '@inertiajs/react';
import { Download, Pencil } from 'lucide-react';
import { ReactNode, useState } from 'react';

type Tipo = 'llamar' | 'on_hold' | 'pbx';
type Fuente = 'texto' | 'csv' | 'contactos';

interface Persona {
    fila: number;
    empresa: string;
    nombre: string;
    saludo: string | null;
    telefono: string;
    ciudad: string;
    departamento: string;
}

interface Revision {
    listos: Persona[];
    descartados: { fila: number; telefono: string; motivo: string }[];
    termina: Record<string, string | null>;
}

interface Plantilla {
    id: number;
    nombre: string;
    texto: string;
}

interface ContactoElegible {
    id: number;
    nombre: string | null;
    empresa: string;
    telefono: string;
}

interface Props {
    tipo: Tipo;
    titulo: string;
    revision: Revision | null;
    plantillas: Plantilla[];
    sugerida: number | null;
    sugerida_b: number | null;
    contactos?: ContactoElegible[];
}

type Datos = {
    tipo: Tipo;
    fuente: Fuente;
    numeros: string;
    archivo: File | null;
    contactos: number[];
    plantilla_a: string;
    plantilla_b: string;
    ritmo: string;
    saludos: Record<string, string>;
};

const fuentes: [Fuente, string][] = [
    ['texto', 'Pegar números'],
    ['csv', 'Subir CSV'],
    ['contactos', 'Elegir contactos'],
];

const ritmos: [string, string][] = [
    ['rapido', 'Rápido: cada 5 a 10 min'],
    ['normal', 'Normal (recomendado): cada 10 a 20 min'],
    ['lento', 'Lento: cada 20 a 40 min'],
];

function Paso({ n, titulo, activo, children }: { n: number; titulo: string; activo: boolean; children: ReactNode }) {
    return (
        <Card className={cn('gap-4', !activo && 'opacity-60')}>
            <CardHeader className="flex flex-row items-center gap-3">
                <span className="bg-muted text-muted-foreground flex size-7 shrink-0 items-center justify-center rounded-full text-sm font-medium">
                    {n}
                </span>
                <CardTitle className="text-base">{titulo}</CardTitle>
            </CardHeader>
            {activo && <CardContent className="grid gap-3">{children}</CardContent>}
        </Card>
    );
}

/** Un contacto de la lista con su mensaje ya armado. El saludo se corrige con un clic. */
function Previa({ p, textos, saludo, alCorregir }: { p: Persona; textos: string[]; saludo: string; alCorregir: (s: string) => void }) {
    const [editando, setEditando] = useState(false);
    const datos: DatosPlantilla = { nombre: saludo, empresa: p.empresa, ciudad: p.ciudad, departamento: p.departamento };

    return (
        <li className="grid gap-1 rounded-md border p-3 text-sm">
            <div className="text-muted-foreground flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
                <span className="text-foreground font-medium">{p.empresa || telefonoLegible(p.telefono)}</span>
                <span>·</span>
                {editando ? (
                    <Input
                        autoFocus
                        aria-label="Saludo"
                        className="h-10 w-36"
                        defaultValue={saludo}
                        onBlur={(e) => {
                            alCorregir(e.target.value.trim());
                            setEditando(false);
                        }}
                        onKeyDown={(e) => e.key === 'Enter' && e.currentTarget.blur()}
                    />
                ) : (
                    <button type="button" className="inline-flex min-h-10 items-center gap-1 underline" onClick={() => setEditando(true)}>
                        {saludo ? `Saludo: ${saludo}` : 'Sin nombre'} <Pencil className="size-3" />
                    </button>
                )}
            </div>
            {textos.map((t, i) => {
                const r = redactar(t, datos);
                return (
                    <p key={i} className={cn((!r.texto || desconocidas(t).length > 0) && 'text-muted-foreground')}>
                        {textos.length > 1 && <span className="text-muted-foreground">Texto {i + 1}: </span>}
                        {desconocidas(t).length > 0
                            ? 'Corrige el texto: tiene una variable que no existe.'
                            : (r.texto ?? `No le sale: le falta ${r.faltantes.join(' y ')}.`)}
                    </p>
                );
            })}
        </li>
    );
}

export default function ListaNueva({ tipo, titulo, revision, plantillas, sugerida, sugerida_b, contactos }: Props) {
    const textoDe = (id: number | null) => plantillas.find((p) => p.id === id)?.texto ?? '';
    const form = useForm<Datos>({
        tipo,
        fuente: 'texto',
        numeros: '',
        archivo: null,
        contactos: [],
        plantilla_a: textoDe(sugerida),
        plantilla_b: tipo === 'pbx' ? textoDe(sugerida_b) : '',
        ritmo: 'normal',
        saludos: {},
    });
    const [paso, setPaso] = useState(1);
    const [verDescartados, setVerDescartados] = useState(false);
    const [verTodos, setVerTodos] = useState(false);
    const [buscar, setBuscar] = useState('');
    const pbx = tipo === 'pbx';
    const listos = revision?.listos ?? [];
    const d = form.data;

    const cambiarFuente = (f: Fuente) => {
        form.setData('fuente', f);
        setPaso(1);
        if (f === 'contactos' && contactos === undefined) router.reload({ only: ['contactos'] });
    };

    const revisar = (extra: Partial<Datos> = {}) => {
        const datos = { ...d, ...extra };
        form.clearErrors();
        setPaso(1);
        router.post(
            '/listas/revisar',
            { tipo, fuente: datos.fuente, numeros: datos.numeros, archivo: datos.archivo, contactos: datos.contactos },
            {
                forceFormData: datos.fuente === 'csv',
                preserveState: true,
                preserveScroll: true,
                onError: (e) => form.setError(e as Record<keyof Datos, string>),
            },
        );
    };

    const textos = [d.plantilla_a, ...(pbx && d.plantilla_b.trim() ? [d.plantilla_b] : [])];
    const malas = [...new Set(textos.flatMap(desconocidas))];
    const saludoDe = (p: Persona) => d.saludos[p.telefono] ?? p.saludo ?? '';
    const sinMensaje = listos.filter(
        (p) => redactar(d.plantilla_a, { nombre: saludoDe(p), empresa: p.empresa, ciudad: p.ciudad, departamento: p.departamento }).texto === null,
    );
    const faltan = [
        ...new Set(
            sinMensaje.flatMap(
                (p) => redactar(d.plantilla_a, { nombre: saludoDe(p), empresa: p.empresa, ciudad: p.ciudad, departamento: p.departamento }).faltantes,
            ),
        ),
    ];
    const visibles = (contactos ?? []).filter((c) => `${c.nombre ?? ''} ${c.empresa} ${c.telefono}`.toLowerCase().includes(buscar.toLowerCase()));

    return (
        <AppLayout breadcrumbs={[{ title: titulo, href: `/listas/nueva?tipo=${tipo}` }]}>
            <Head title={titulo} />
            <div className="grid max-w-2xl gap-4">
                <p className="text-muted-foreground text-sm">
                    {pbx
                        ? 'Le escribe a cada número para pedir el del gerente, uno por uno y con pausas al azar.'
                        : tipo === 'llamar'
                          ? 'La gente que vas a llamar hoy. Cuando marques que no contestó, le sale el mensaje.'
                          : 'La gente que pasas a on hold hoy. Cuando la marques, le sale el mensaje.'}
                </p>

                <Paso n={1} titulo="¿Quiénes?" activo>
                    <div className="flex flex-wrap gap-2">
                        {fuentes.map(([f, etiqueta]) => (
                            <Button
                                key={f}
                                type="button"
                                variant={f === d.fuente ? 'default' : 'outline'}
                                className="min-h-10"
                                onClick={() => cambiarFuente(f)}
                            >
                                {etiqueta}
                            </Button>
                        ))}
                    </div>

                    {d.fuente === 'texto' && (
                        <div className="grid gap-2">
                            <Label htmlFor="numeros">Un número por línea. Si quieres, el nombre antes: Duber Pérez, 310 123 4567</Label>
                            <Textarea id="numeros" rows={6} value={d.numeros} onChange={(e) => form.setData('numeros', e.target.value)} />
                            <InputError message={form.errors.numeros} />
                        </div>
                    )}

                    {d.fuente === 'csv' && (
                        <div className="grid gap-2">
                            <p className="text-muted-foreground text-sm">
                                Columnas: empresa, nombre, telefono, ciudad, departamento. Solo el teléfono es obligatorio
                                {pbx ? ' (y la empresa, porque los textos de PBX la usan)' : ''}.{' '}
                                <a href="/listas/ejemplo.csv" className="text-foreground inline-flex items-center gap-1 underline">
                                    <Download className="size-3" /> Descargar ejemplo
                                </a>
                            </p>
                            <Label htmlFor="archivo">Archivo</Label>
                            <Input
                                id="archivo"
                                type="file"
                                accept=".csv,.txt"
                                onChange={(e) => {
                                    const archivo = e.target.files?.[0] ?? null;
                                    form.setData('archivo', archivo);
                                    if (archivo) revisar({ archivo });
                                }}
                            />
                            <InputError message={form.errors.archivo} />
                        </div>
                    )}

                    {d.fuente === 'contactos' && (
                        <div className="grid gap-2">
                            <Input placeholder="Buscar por nombre, empresa o número" value={buscar} onChange={(e) => setBuscar(e.target.value)} />
                            {contactos === undefined ? (
                                <p className="text-muted-foreground text-sm">Cargando contactos.</p>
                            ) : contactos.length === 0 ? (
                                <p className="text-muted-foreground text-sm">Todavía no tienes contactos. Pega los números o sube un CSV.</p>
                            ) : (
                                <ul className="grid max-h-72 gap-1 overflow-y-auto rounded-md border p-1">
                                    {visibles.map((c) => (
                                        <li key={c.id}>
                                            <label className="hover:bg-muted flex min-h-10 cursor-pointer items-center gap-3 rounded px-2 text-sm">
                                                <input
                                                    type="checkbox"
                                                    className="size-4"
                                                    checked={d.contactos.includes(c.id)}
                                                    onChange={(e) =>
                                                        form.setData(
                                                            'contactos',
                                                            e.target.checked ? [...d.contactos, c.id] : d.contactos.filter((x) => x !== c.id),
                                                        )
                                                    }
                                                />
                                                <span className="min-w-0 flex-1 truncate">
                                                    {c.nombre ?? telefonoLegible(c.telefono)}
                                                    {c.empresa && <span className="text-muted-foreground"> · {c.empresa}</span>}
                                                </span>
                                            </label>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            <InputError message={form.errors.contactos} />
                        </div>
                    )}

                    {d.fuente !== 'csv' && (
                        <div>
                            <Button
                                variant="outline"
                                disabled={d.fuente === 'texto' ? d.numeros.trim() === '' : d.contactos.length === 0}
                                onClick={() => revisar()}
                            >
                                Revisar {d.fuente === 'contactos' && d.contactos.length > 0 ? `${d.contactos.length} contactos` : 'números'}
                            </Button>
                        </div>
                    )}

                    {revision && (
                        <p className="text-sm">
                            {listos.length === 0 && revision.descartados.length === 0
                                ? 'No encontré a nadie: el archivo o el texto no trae filas con teléfono'
                                : `${listos.length} ${listos.length === 1 ? 'persona lista' : 'personas listas'}`}
                            {revision.descartados.length > 0 && (
                                <>
                                    , {revision.descartados.length} descartados{' '}
                                    <button type="button" className="underline" onClick={() => setVerDescartados(!verDescartados)}>
                                        ({verDescartados ? 'ocultar' : 'ver por qué'})
                                    </button>
                                </>
                            )}
                            .
                        </p>
                    )}
                    {revision && verDescartados && (
                        <ul className="text-muted-foreground grid gap-1 text-sm">
                            {revision.descartados.map((x) => (
                                <li key={x.fila}>
                                    Fila {x.fila} ({x.telefono || 'sin teléfono'}): {x.motivo}
                                </li>
                            ))}
                        </ul>
                    )}
                    {listos.length > 0 && paso === 1 && (
                        <div>
                            <Button onClick={() => setPaso(2)}>Seguir</Button>
                        </div>
                    )}
                </Paso>

                <Paso n={2} titulo="¿Qué les mandas?" activo={paso >= 2 && listos.length > 0}>
                    {(pbx ? (['plantilla_a', 'plantilla_b'] as const) : (['plantilla_a'] as const)).map((campo, i) => (
                        <div key={campo} className="grid gap-2">
                            <Label htmlFor={campo}>{pbx ? `Texto ${i + 1}` : 'Mensaje'}</Label>
                            <select
                                aria-label={pbx ? `Plantilla del texto ${i + 1}` : 'Plantilla'}
                                className="border-input bg-background h-10 rounded-md border px-3 text-sm"
                                value={plantillas.find((p) => p.texto === d[campo])?.id ?? ''}
                                onChange={(e) => form.setData(campo, e.target.value === '' ? '' : textoDe(Number(e.target.value)))}
                            >
                                <option value="">Escribir uno</option>
                                {plantillas.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.nombre}
                                    </option>
                                ))}
                            </select>
                            <Textarea id={campo} rows={3} value={d[campo]} onChange={(e) => form.setData(campo, e.target.value)} />
                            <InputError message={form.errors[campo]} />
                        </div>
                    ))}
                    <p className="text-muted-foreground text-xs">
                        Puedes poner {'{nombre}'}, {'{empresa}'}, {'{ciudad}'} o {'{departamento}'}.
                        {pbx && ' Con dos textos se reparten mitad y mitad para ver cuál consigue más números.'}
                    </p>
                    {malas.length > 0 && (
                        <p className="text-destructive text-sm">
                            {malas.map((m) => `{${m}}`).join(', ')} no existe. Puedes usar {'{nombre}'}, {'{empresa}'}, {'{ciudad}'} y{' '}
                            {'{departamento}'}.
                        </p>
                    )}

                    {sinMensaje.length > 0 && d.plantilla_a.trim() !== '' && (
                        <p className={cn('text-sm', sinMensaje.length === listos.length ? 'text-destructive' : 'text-warn')}>
                            A {sinMensaje.length} de {listos.length} no les sale porque les falta {faltan.join(' y ')}. Escribe un texto sin
                            {faltan.length > 1 ? ' esos datos' : ' ese dato'} o sube un CSV que los traiga.
                        </p>
                    )}
                    <div className="grid gap-2">
                        <span className="text-sm font-medium">Así les llega</span>
                        <ul className="grid gap-2">
                            {(verTodos ? listos : listos.slice(0, 3)).map((p) => (
                                <Previa
                                    key={p.telefono}
                                    p={p}
                                    textos={textos}
                                    saludo={saludoDe(p)}
                                    alCorregir={(s) => form.setData('saludos', { ...d.saludos, [p.telefono]: s })}
                                />
                            ))}
                        </ul>
                        {listos.length > 3 && (
                            <button type="button" className="min-h-10 justify-self-start text-sm underline" onClick={() => setVerTodos(!verTodos)}>
                                {verTodos ? 'Ver solo 3' : `Ver todos (${listos.length})`}
                            </button>
                        )}
                    </div>
                    {paso === 2 && (
                        <div>
                            <Button
                                disabled={d.plantilla_a.trim() === '' || malas.length > 0 || sinMensaje.length === listos.length}
                                onClick={() => setPaso(3)}
                            >
                                Seguir
                            </Button>
                        </div>
                    )}
                </Paso>

                <Paso n={3} titulo="¿Cuándo sale?" activo={paso >= 3}>
                    {pbx ? (
                        <>
                            <div role="radiogroup" className="grid gap-2">
                                {ritmos.map(([valor, etiqueta]) => (
                                    <label
                                        key={valor}
                                        className={cn(
                                            'flex min-h-11 cursor-pointer items-center gap-3 rounded-md border px-3 py-2 text-sm',
                                            d.ritmo === valor && 'border-primary bg-primary/5',
                                        )}
                                    >
                                        <input
                                            type="radio"
                                            name="ritmo"
                                            value={valor}
                                            checked={d.ritmo === valor}
                                            onChange={() => form.setData('ritmo', valor)}
                                        />
                                        <span>
                                            {etiqueta}
                                            {revision?.termina[valor] && (
                                                <span className="text-muted-foreground">, termina aprox. {revision.termina[valor]}</span>
                                            )}
                                            .
                                        </span>
                                    </label>
                                ))}
                            </div>
                            <p className="text-muted-foreground text-xs">Solo sale de lunes a viernes, de 8:00 a 18:00.</p>
                        </>
                    ) : (
                        <p className="text-sm">
                            Cada mensaje sale cuando marques a la persona en la lista con
                            {tipo === 'llamar' ? ' "No contestó"' : ' "Lo pasé a on hold"'}. Sale en el siguiente minuto y tienes 10 segundos para
                            deshacerlo.
                        </p>
                    )}
                    <InputError message={form.errors.tipo ?? form.errors.ritmo} />
                    <div>
                        <Button disabled={form.processing} onClick={() => form.post('/listas', { forceFormData: true })}>
                            Listo
                        </Button>
                    </div>
                </Paso>
            </div>
        </AppLayout>
    );
}
