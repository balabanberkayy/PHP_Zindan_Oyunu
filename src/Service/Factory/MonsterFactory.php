<?php

declare(strict_types=1);

namespace App\Service\Factory;

use App\Model\Monster;

class MonsterFactory
{
    public static function createForFloor(int $floor): Monster
    {
        $roll = mt_rand(1, 100);

        // Üst katlara çıktıkça Ejderha ve İskelet olasılığı ve gücü artar
        if ($floor >= 4 && $roll > 65) {
            return new Monster(
                'dragon',
                'Ejderha',
                '🐉',
                45 + ($floor * 5),
                45 + ($floor * 5),
                12 + ($floor * 2),
                4 + $floor,
                150 * $floor
            );
        }

        if ($floor >= 2 && $roll > 40) {
            return new Monster(
                'skeleton',
                'İskelet',
                '💀',
                25 + ($floor * 4),
                25 + ($floor * 4),
                8 + $floor,
                2 + (int) floor($floor / 2),
                75 * $floor
            );
        }

        return new Monster(
            'goblin',
            'Goblin',
            '👺',
            15 + ($floor * 3),
            15 + ($floor * 3),
            5 + $floor,
            1,
            40 * $floor
        );
    }
}