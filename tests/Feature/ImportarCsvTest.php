<?php

use App\Acciones\ImportarCsv;
use App\Models\Contacto;
use App\Models\Cuenta;
use Illuminate\Http\UploadedFile;

it('crea, marca repetidas e inválidas por número de fila', function () {
    espacio();
    $csv = "empresa,nombre,telefono,ciudad,departamento\n"
        ."Red Andina,Carlos,310 123 4567,Pasto,Nariño\n"
        ."Cable Sur,Ana,hola,Ipiales,Nariño\n"
        ."Red Andina,Carlos,+57 310 123 4567,Pasto,Nariño\n";

    $r = app(ImportarCsv::class)->handle(UploadedFile::fake()->createWithContent('lista.csv', $csv));

    expect($r)->toBe(['creadas' => 1, 'repetidas' => [3], 'invalidas' => [2]])
        ->and(Contacto::sole()->telefono)->toBe('573101234567')
        ->and(Cuenta::sole()->ciudad)->toBe('Pasto');
});

it('acepta punto y coma y sube por la ruta', function () {
    $e = espacio();
    $csv = "empresa;nombre;telefono;ciudad;departamento\nRed Andina;Carlos;3101234567;Pasto;Nariño\n";

    entrarA($e)->post('/contactos/importar', ['archivo' => UploadedFile::fake()->createWithContent('lista.csv', $csv)])
        ->assertSessionHas('ok');

    expect(Contacto::count())->toBe(1);
});

it('rechaza un archivo que no es CSV', function () {
    $e = espacio();
    entrarA($e)->post('/contactos/importar', ['archivo' => UploadedFile::fake()->create('foto.png', 10, 'image/png')])
        ->assertSessionHasErrors('archivo');
});

it('guarda un número de otro país con su indicativo', function () {
    espacio();
    $csv = "empresa,nombre,telefono\n"
        ."Bay Net,Joe,+1 415 555 2671\n"
        ."Red Andina,Carlos,3101234567\n";

    $r = app(ImportarCsv::class)->handle(UploadedFile::fake()->createWithContent('lista.csv', $csv));

    expect($r['creadas'])->toBe(2)
        ->and(Contacto::pluck('telefono')->sort()->values()->all())->toBe(['14155552671', '573101234567']);
});
