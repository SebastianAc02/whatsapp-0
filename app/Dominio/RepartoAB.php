<?php

namespace App\Dominio;

/**
 * Baraja la lista y alterna A, B, A, B: cada plantilla queda con la mitad, con diferencia de uno como máximo.
 */
class RepartoAB
{
    /**
     * @template T
     *
     * @param  list<T>  $items
     * @return list<array{0: T, 1: 'A'|'B'}>
     */
    public static function repartir(array $items): array
    {
        shuffle($items);
        $repartidos = [];
        foreach ($items as $i => $item) {
            $repartidos[] = [$item, $i % 2 === 0 ? 'A' : 'B'];
        }

        return $repartidos;
    }
}
