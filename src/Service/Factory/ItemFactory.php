<?php

declare(strict_types=1);

namespace App\Service\Factory;

use App\Model\Item;

class ItemFactory
{
    public static function createForFloor(int $floor): Item
    {
        $roll = mt_rand(1, 3);

        return match ($roll) {
            1 => new Item('potion', 'Can İksiri', '🧪', 25 + ($floor * 5)),
            2 => new Item('sword', 'Keskin Kılıç', '⚔️', 2 + (int) ceil($floor / 2)),
            default => new Item('shield', 'Demir Kalkan', '🛡️', 1 + (int) floor($floor / 2)),
        };
    }
}