<?php

declare(strict_types=1);

namespace App\Service;

class VisionService
{
    public const VISION_RADIUS = 2;

    /**
     * Oyuncunun yalnızca görüş yarıçapı (2 birim) içindeki kareleri görünür yapar,
     * dışındaki kareleri sunucu tarafında 'hidden' olarak maskeler.
     *
     * @param array<string, mixed> $state
     * @return array<int, array<int, string>>
     */
    public function getMaskedEmojiGrid(array $state): array
    {
        $map = $state['map'];
        $px = (int) $state['player']['x'];
        $py = (int) $state['player']['y'];
        $view = [];

        for ($y = 0; $y < $map['height']; $y++) {
            $row = [];
            for ($x = 0; $x < $map['width']; $x++) {
                $distance = max(abs($x - $px), abs($y - $py));

                if ($distance > self::VISION_RADIUS) {
                    // Görüş dışı kare gizlenir (FR-05)
                    $row[] = '⬛';
                    continue;
                }

                $key = "{$x},{$y}";
                if ($x === $px && $y === $py) {
                    $row[] = '🧙‍♂️';
                } elseif (isset($map['monsters'][$key])) {
                    $row[] = (string) $map['monsters'][$key]['emoji'];
                } elseif (isset($map['items'][$key])) {
                    $row[] = (string) $map['items'][$key]['emoji'];
                } elseif ($map['grid'][$y][$x] === DungeonGenerator::TILE_EXIT) {
                    $row[] = '🚪';
                } elseif ($map['grid'][$y][$x] === DungeonGenerator::TILE_WALL) {
                    $row[] = '🧱';
                } else {
                    $row[] = '⬜';
                }
            }
            $view[] = $row;
        }

        return $view;
    }
}