<?php

namespace App\Http\Requests;

use App\Dominio\FilasLista;
use App\Enums\TipoLista;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Paso 1 del asistente: el tipo de lista y de dónde salen las personas (CSV, números pegados o contactos elegidos).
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
            'fuente' => ['required', Rule::in(['csv', 'texto', 'contactos'])],
            'archivo' => ['required_if:fuente,csv', 'nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'numeros' => ['required_if:fuente,texto', 'nullable', 'string', 'max:20000'],
            'contactos' => ['required_if:fuente,contactos', 'nullable', 'array', 'max:2000'],
            'contactos.*' => ['integer'],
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
            default => FilasLista::desdeContactos(array_map('intval', (array) $this->validated('contactos'))),
        };
    }

    /** Nombre de la lista: el del archivo, o el tipo con la fecha. */
    public function nombre(): string
    {
        $archivo = $this->archivo();
        if ($archivo !== null) {
            $base = trim((string) preg_replace('/[-_]+/', ' ', pathinfo($archivo->getClientOriginalName(), PATHINFO_FILENAME)));
            if ($base !== '') {
                return mb_substr($base, 0, 120);
            }
        }
        $corto = ['llamar' => 'Llamar hoy', 'on_hold' => 'On hold hoy', 'pbx' => 'PBX'][$this->tipo()->value];

        return $corto.' '.str_replace('.', '', now()->locale('es')->translatedFormat('j M'));
    }

    /** Con un error se vuelve al asistente del mismo tipo, no a la URL del POST. */
    protected function getRedirectUrl(): string
    {
        $tipo = TipoLista::tryFrom((string) $this->input('tipo')) ?? TipoLista::Llamar;

        return url('/listas/nueva?tipo='.$tipo->value);
    }

    private function archivo(): ?UploadedFile
    {
        $archivo = $this->file('archivo');

        return $archivo instanceof UploadedFile ? $archivo : null;
    }
}
