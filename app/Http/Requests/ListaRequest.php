<?php

namespace App\Http\Requests;

use App\Dominio\FilasLista;
use App\Enums\TipoLista;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Paso 1 del asistente: el tipo de lista y de dónde salen las personas (CSV, números pegados, contactos elegidos
 * o las filas ya revisadas que el asistente junta de varias fuentes).
 *
 * @phpstan-import-type Fila from FilasLista
 */
class ListaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::enum(TipoLista::class)],
            'fuente' => ['required', Rule::in(['csv', 'texto', 'contactos', 'filas'])],
            'archivo' => ['required_if:fuente,csv', 'nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'numeros' => ['required_if:fuente,texto', 'nullable', 'string', 'max:20000'],
            'contactos' => ['required_if:fuente,contactos', 'nullable', 'array', 'max:2000'],
            'contactos.*' => ['integer'],
            'filas' => ['required_if:fuente,filas', 'nullable', 'array', 'max:2000'],
            'filas.*.telefono' => ['nullable', 'string', 'max:40'],
            'filas.*.nombre' => ['nullable', 'string', 'max:120'],
            'filas.*.empresa' => ['nullable', 'string', 'max:120'],
            'filas.*.ciudad' => ['nullable', 'string', 'max:120'],
            'filas.*.departamento' => ['nullable', 'string', 'max:120'],
            'nombre' => ['nullable', 'string', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'archivo.required_if' => 'Elige el archivo de la lista.',
            'archivo.file' => 'No se pudo leer el archivo. Vuelve a elegirlo.',
            'archivo.mimes' => 'Ese archivo no es un CSV. En Excel: Archivo, Guardar como, CSV.',
            'archivo.max' => 'El archivo pesa más de 2 MB. Pártelo en dos listas.',
            'numeros.required_if' => 'Pega al menos un número.',
            'numeros.max' => 'Son demasiados números para pegar. Súbelos en un CSV.',
            'contactos.required_if' => 'Elige al menos un contacto.',
            'contactos.max' => 'Son demasiados contactos para una lista. Elige hasta 2.000.',
            'filas.required_if' => 'Agrega al menos un número.',
            'filas.max' => 'Son demasiadas personas para una lista. Déjala en 2.000.',
            'filas.*' => 'Una de las filas trae un dato demasiado largo.',
            'nombre.max' => 'El nombre de la lista es muy largo. Déjalo en menos de 120 letras.',
            'tipo.*' => 'Elige qué lista quieres armar.',
            'fuente.*' => 'Elige de dónde salen las personas.',
        ];
    }

    public function tipo(): TipoLista
    {
        return TipoLista::from((string) $this->validated('tipo'));
    }

    /** @return list<Fila> */
    public function filas(): array
    {
        return match ($this->validated('fuente')) {
            'csv' => $this->archivo() === null ? [] : FilasLista::desdeCsv($this->archivo()),
            'texto' => FilasLista::desdeTexto((string) $this->validated('numeros')),
            'filas' => $this->filasRevisadas(),
            default => FilasLista::desdeContactos(array_map('intval', (array) $this->validated('contactos'))),
        };
    }

    /** Nombre de la lista: el que escribió el dueño, el del archivo, o el tipo con la fecha. */
    public function nombre(): string
    {
        $escrito = trim((string) $this->validated('nombre'));
        if ($escrito !== '') {
            return $escrito;
        }
        $archivo = $this->archivo();
        if ($archivo !== null) {
            $base = trim((string) preg_replace('/[-_]+/', ' ', pathinfo($archivo->getClientOriginalName(), PATHINFO_FILENAME)));
            if ($base !== '') {
                return mb_substr($base, 0, 120);
            }
        }

        return self::nombrePorDefecto($this->tipo());
    }

    /** "Llamar hoy 7 dic", "On hold hoy 7 dic" o "PBX 7 dic". */
    public static function nombrePorDefecto(TipoLista $tipo): string
    {
        $corto = ['llamar' => 'Llamar hoy', 'on_hold' => 'On hold hoy', 'pbx' => 'PBX'][$tipo->value];

        return $corto.' '.str_replace('.', '', now()->locale('es')->translatedFormat('j M'));
    }

    /** Con un error se vuelve al asistente del mismo tipo, no a la URL del POST. */
    protected function getRedirectUrl(): string
    {
        $tipo = TipoLista::tryFrom((string) $this->input('tipo')) ?? TipoLista::Llamar;

        return url('/listas/nueva?tipo='.$tipo->value);
    }

    /** @return list<Fila> */
    private function filasRevisadas(): array
    {
        $filas = [];
        foreach (array_values((array) $this->validated('filas')) as $i => $f) {
            $f = (array) $f;
            $filas[] = [
                'fila' => $i + 1, 'empresa' => trim((string) ($f['empresa'] ?? '')), 'nombre' => trim((string) ($f['nombre'] ?? '')),
                'telefono' => trim((string) ($f['telefono'] ?? '')), 'ciudad' => trim((string) ($f['ciudad'] ?? '')),
                'departamento' => trim((string) ($f['departamento'] ?? '')),
            ];
        }

        return $filas;
    }

    private function archivo(): ?UploadedFile
    {
        $archivo = $this->file('archivo');

        return $archivo instanceof UploadedFile ? $archivo : null;
    }
}
