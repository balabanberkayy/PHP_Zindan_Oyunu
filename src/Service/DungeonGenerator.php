<?php

declare(strict_types=1);

namespace App\Service;

use App\Service\Factory\ItemFactory;
use App\Service\Factory\MonsterFactory;
use SplQueue;

class DungeonGenerator
{
    public const TILE_WALL = 'wall';
    public const TILE_FLOOR = 'floor';
    public const TILE_EXIT = 'exit';

    private int $width;
    private int $height;

    public function __construct(int $width = 15, int $height = 15)
    {
        $this->width = $width;
        $this->height = $height;
    }

    /**
     * @return array{
     *   width: int,
     *   height: int,
     *   grid: array<int, array<int, string>>,
     *   start: array{x: int, y: int},
     *   exit: array{x: int, y: int},
     *   monsters: array<string, array<string, int|string>>,
     *   items: array<string, array<string, int|string>>
     * }
     */
    public function generate(int $seed, int $floor): array
    {
        $attempt = 0;

        while (true) {
            // Deterministik tohumlama (FR-02)
            mt_srand($seed + ($floor * 1000) + $attempt);
            $attempt++;

            $grid = array_fill(0, $this->height, array_fill(0, $this->width, self::TILE_WALL));
            $rooms = [];
            $roomCount = mt_rand(4, 6);

            for ($r = 0; $r < $roomCount; $r++) {
                $rw = mt_rand(3, 5);
                $rh = mt_rand(3, 5);
                $rx = mt_rand(1, $this->width - $rw - 1);
                $ry = mt_rand(1, $this->height - $rh - 1);

                for ($y = $ry; $y < $ry + $rh; $y++) {
                    for ($x = $rx; $x < $rx + $rw; $x++) {
                        $grid[$y][$x] = self::TILE_FLOOR;
                    }
                }

                $rooms[] = [
                    'cx' => (int) floor($rx + $rw / 2),
                    'cy' => (int) floor($ry + $rh / 2),
                ];
            }

            // Odaları L-şeklinde koridorlarla bağla
            for ($i = 1; $i < count($rooms); $i++) {
                $this->carveCorridor($grid, $rooms[$i - 1], $rooms[$i]);
            }

            $start = ['x' => $rooms[0]['cx'], 'y' => $rooms[0]['cy']];
            $lastRoom = $rooms[count($rooms) - 1];
            $exit = ['x' => $lastRoom['cx'], 'y' => $lastRoom['cy']];

            if ($start['x'] === $exit['x'] && $start['y'] === $exit['y']) {
                continue;
            }

            $grid[$exit['y']][$exit['x']] = self::TILE_EXIT;

            // BFS ile erişilebilirlik kontrolü (FR-03)
            if (!$this->isPathAvailable($grid, $start, $exit)) {
                continue;
            }

            // Harita onaylandı: Canavar ve eşyaları yerleştir
            $monsters = [];
            $items = [];
            $floorTiles = [];

            for ($y = 1; $y < $this->height - 1; $y++) {
                for ($x = 1; $x < $this->width - 1; $x++) {
                    if ($grid[$y][$x] === self::TILE_FLOOR && !($x === $start['x'] && $y === $start['y'])) {
                        $floorTiles[] = ['x' => $x, 'y' => $y];
                    }
                }
            }

            shuffle($floorTiles);
            $monsterCount = min(count($floorTiles), 2 + $floor);
            $itemCount = min(count($floorTiles) - $monsterCount, 2 + (int) floor($floor / 2));

            $idx = 0;
            for ($m = 0; $m < $monsterCount; $m++, $idx++) {
                $pos = $floorTiles[$idx];
                $key = "{$pos['x']},{$pos['y']}";
                $monsters[$key] = MonsterFactory::createForFloor($floor)->toArray();
            }

            for ($it = 0; $it < $itemCount; $it++, $idx++) {
                $pos = $floorTiles[$idx];
                $key = "{$pos['x']},{$pos['y']}";
                $items[$key] = ItemFactory::createForFloor($floor)->toArray();
            }

            return [
                'width' => $this->width,
                'height' => $this->height,
                'grid' => $grid,
                'start' => $start,
                'exit' => $exit,
                'monsters' => $monsters,
                'items' => $items,
            ];
        }
    }

    /**
     * SplQueue kullanarak BFS ile başlangıçtan çıkışa yol olup olmadığını kontrol eder.
     *
     * @param array<int, array<int, string>> $grid
     * @param array{x: int, y: int} $start
     * @param array{x: int, y: int} $exit
     */
    public function isPathAvailable(array $grid, array $start, array $exit): bool
    {
        /** @var SplQueue<array{x: int, y: int}> $queue */
        $queue = new SplQueue();
        $visited = [];

        $queue->enqueue($start);
        $visited["{$start['x']},{$start['y']}"] = true;

        $directions = [[0, -1], [0, 1], [-1, 0], [1, 0]];

        while (!$queue->isEmpty()) {
            $current = $queue->dequeue();

            if ($current['x'] === $exit['x'] && $current['y'] === $exit['y']) {
                return true;
            }

            foreach ($directions as [$dx, $dy]) {
                $nx = $current['x'] + $dx;
                $ny = $current['y'] + $dy;
                $key = "{$nx},{$ny}";

                if (
                    $ny >= 0 && $ny < $this->height &&
                    $nx >= 0 && $nx < $this->width &&
                    !isset($visited[$key]) &&
                    $grid[$ny][$nx] !== self::TILE_WALL
                ) {
                    $visited[$key] = true;
                    $queue->enqueue(['x' => $nx, 'y' => $ny]);
                }
            }
        }

        return false;
    }

    /**
     * @param array<int, array<int, string>> $grid
     * @param array{cx: int, cy: int} $from
     * @param array{cx: int, cy: int} $to
     */
    private function carveCorridor(array &$grid, array $from, array $to): void
    {
        $x = $from['cx'];
        $y = $from['cy'];

        while ($x !== $to['cx']) {
            $grid[$y][$x] = self::TILE_FLOOR;
            $x += ($to['cx'] > $x) ? 1 : -1;
        }

        while ($y !== $to['cy']) {
            $grid[$y][$x] = self::TILE_FLOOR;
            $y += ($to['cy'] > $y) ? 1 : -1;
        }
    }
}