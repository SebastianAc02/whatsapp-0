import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { paraInput } from '@/lib/formato';
import { cn } from '@/lib/utils';
import { router, useForm } from '@inertiajs/react';
import { MoreHorizontal, Pencil, Send, Square } from 'lucide-react';
import { useState } from 'react';

export interface ProgramadoFila {
    id: number;
    texto: string | null;
    estado: string;
    sale_a: string;
}

function EditarProgramado({ p, abierto, setAbierto }: { p: ProgramadoFila; abierto: boolean; setAbierto: (v: boolean) => void }) {
    const form = useForm({ texto: p.texto ?? '', sale_a: paraInput(p.sale_a) });
    const completar = p.estado === 'falta_dato';

    return (
        <Dialog open={abierto} onOpenChange={setAbierto}>
            <DialogContent>
                <form
                    className="grid gap-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.put(`/programados/${p.id}`, { preserveScroll: true, onSuccess: () => setAbierto(false) });
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>{completar ? 'Completar programado' : 'Editar programado'}</DialogTitle>
                        <DialogDescription>
                            {completar
                                ? 'La plantilla necesita un dato que esta cuenta no tiene. Escribe el texto a mano.'
                                : 'Se puede cambiar hasta que salga.'}
                        </DialogDescription>
                    </DialogHeader>
                    <Textarea rows={6} value={form.data.texto} onChange={(e) => form.setData('texto', e.target.value)} />
                    <InputError message={form.errors.texto} />
                    <div className="grid gap-2">
                        <Label>Sale a (hora de Bogotá)</Label>
                        <Input type="datetime-local" value={form.data.sale_a} onChange={(e) => form.setData('sale_a', e.target.value)} />
                        <InputError message={form.errors.sale_a} />
                    </div>
                    <DialogFooter>
                        <Button type="submit" disabled={form.processing || form.data.texto.trim() === ''}>
                            Guardar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

/**
 * Un solo botón visible según el estado ("Mandar ya" o "Completar") y el resto en el menú de tres puntos.
 * Solo para programados pendientes.
 */
export function AccionesProgramado({ p, className }: { p: ProgramadoFila; className?: string }) {
    const [editando, setEditando] = useState(false);

    if (p.estado !== 'programado' && p.estado !== 'falta_dato') {
        return null;
    }

    const frenar = () => router.post(`/programados/${p.id}/frenar`, {}, { preserveScroll: true });

    return (
        <div className={cn('flex items-center justify-end gap-1', className)}>
            {p.estado === 'programado' ? (
                <Button size="sm" onClick={() => router.post(`/programados/${p.id}/mandar`, {}, { preserveScroll: true })}>
                    <Send /> Mandar ya
                </Button>
            ) : (
                <Button size="sm" onClick={() => setEditando(true)}>
                    <Pencil /> Completar
                </Button>
            )}
            <DropdownMenu modal={false}>
                <DropdownMenuTrigger asChild>
                    <Button size="icon" variant="ghost" className="size-8" aria-label="Más acciones">
                        <MoreHorizontal />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuItem onSelect={() => setEditando(true)}>
                        <Pencil /> Editar
                    </DropdownMenuItem>
                    <DropdownMenuItem onSelect={frenar} className="text-destructive focus:text-destructive">
                        <Square /> Frenar
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            <EditarProgramado p={p} abierto={editando} setAbierto={setEditando} />
        </div>
    );
}
