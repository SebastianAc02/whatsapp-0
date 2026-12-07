<?php

namespace App\Acciones;

use App\Models\Contacto;
use Illuminate\Validation\ValidationException;

/**
 * Suma un número suelto a la lista de trabajo. Si ya está, devuelve el que existe.
 * Sin empresa, la cuenta se llama como el contacto o como el número.
 */
class AgregarContacto
{
    /**
     * @param  array{telefono: string, nombre?: string|null, empresa?: string|null, ciudad?: string|null}  $datos
     */
    public function handle(array $datos): Contacto
    {
        $telefono = ImportarCsv::telefono($datos['telefono']);
        if ($telefono === null) {
            throw ValidationException::withMessages(['telefono' => 'Ese número no es válido. Escríbelo con el indicativo o como celular de 10 dígitos.']);
        }

        $existente = Contacto::firstWhere('telefono', $telefono);
        if ($existente !== null) {
            return $existente;
        }

        $nombre = trim((string) ($datos['nombre'] ?? ''));
        $empresa = trim((string) ($datos['empresa'] ?? '')) ?: ($nombre ?: '+'.$telefono);

        return ImportarCsv::alta(['empresa' => $empresa, 'nombre' => $nombre, 'ciudad' => trim((string) ($datos['ciudad'] ?? '')), 'departamento' => ''], $telefono);
    }
}
