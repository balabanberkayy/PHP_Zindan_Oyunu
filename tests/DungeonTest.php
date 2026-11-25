<?php

declare(strict_types=1);

namespace Tests;

use App\Service\DungeonGenerator;
use App\Service\Factory\ItemFactory;
use App\Service\Factory\MonsterFactory;
use App\Service\GameEngine;
use App\Service\VisionService;
use PHPUnit\Framework\TestCase;

class DungeonTest extends TestCase
{
    public function testSameSeedProducesIdenticalDungeon(): void
    {
        $generator = new DungeonGenerator(15, 15);
        $map1 = $generator->generate(12345, 1);
        $map2 = $generator->generate(12345, 1);

        $this->assertSame($map1['grid'], $map2['grid']);
        $this->assertSame($map1['start'], $map2['start']);
        $this->assertSame($map1['exit'], $map2['exit']);
        $this->assertSame($map1['monsters'], $map2['monsters']);
    }

    public function testDifferentSeedsProduceDifferentDungeons(): void
    {
        $generator = new DungeonGenerator(15, 15);
        $map1 = $generator->generate(11111, 1);
        $map2 = $generator->generate(99999, 1);

        $this->assertNotSame($map1['grid'], $map2['grid']);
    }

    public function testHundredsOfSeedsAlwaysHavePathToExitViaBfs(): void
    {
        $generator = new DungeonGenerator(15, 15);

        for ($seed = 1; $seed <= 300; $seed++) {
            $map = $generator->generate($seed, ($seed % 5) + 1);
            $this->assertTrue(
                $generator->isPathAvailable($map['grid'], $map['start'], $map['exit']),
                "Tohum {$seed} için çıkışa yol bulunamadı."
            );
        }
    }

    public function testBfsDetectsBlockedExit(): void
    {
        $generator = new DungeonGenerator(5, 5);
        $grid = array_fill(0, 5, array_fill(0, 5, DungeonGenerator::TILE_WALL));
        $grid[1][1] = DungeonGenerator::TILE_FLOOR;
        $grid[3][3] = DungeonGenerator::TILE_EXIT;

        $this->assertFalse($generator->isPathAvailable($grid, ['x' => 1, 'y' => 1], ['x' => 3, 'y' => 3]));
    }

    public function testFogOfWarHidesTilesOutsideRadius(): void
    {
        $engine = new GameEngine();
        $state = $engine->startNewGame(42);
        $payload = $engine->buildClientPayload($state);

        $px = $state['player']['x'];
        $py = $state['player']['y'];

        for ($y = 0; $y < 15; $y++) {
            for ($x = 0; $x < 15; $x++) {
                if (max(abs($x - $px), abs($y - $py)) > VisionService::VISION_RADIUS) {
                    $this->assertSame('⬛', $payload['grid'][$y][$x]);
                }
            }
        }
    }

    public function testPlayerCannotWalkThroughWalls(): void
    {
        $engine = new GameEngine();
        $state = $engine->startNewGame(42);
        $px = $state['player']['x'];
        $py = $state['player']['y'];

        // Oyuncunun üst karesini zorla duvar yap
        $state['map']['grid'][$py - 1][$px] = DungeonGenerator::TILE_WALL;
        $result = $engine->move($state, 'up');

        $this->assertFalse($result['success']);
        $this->assertSame($px, $result['state']['player']['x']);
        $this->assertSame($py, $result['state']['player']['y']);
    }

    public function testCombatDamageFormulaMinimumOne(): void
    {
        $engine = new GameEngine();
        $state = $engine->startNewGame(42);
        $px = $state['player']['x'];
        $py = $state['player']['y'];

        $state['map']['grid'][$py][$px + 1] = DungeonGenerator::TILE_FLOOR;
        unset($state['map']['items'][($px + 1) . ',' . $py]);
        $state['map']['monsters'][($px + 1) . ',' . $py] = [
            'type' => 'dragon',
            'name' => 'Ejderha',
            'emoji' => '🐉',
            'hp' => 50,
            'maxHp' => 50,
            'atk' => 5,
            'def' => 999, // Oyuncu ATK'sından çok yüksek savunma
            'scoreValue' => 500,
        ];

        $result = $engine->move($state, 'right');
        $monsterAfter = $result['state']['map']['monsters'][($px + 1) . ',' . $py];

        // Max(1, ATK - DEF) gereği en az 1 hasar vurmalı
        $this->assertSame(49, $monsterAfter['hp']);
    }

    public function testReachingExitAdvancesToNextFloor(): void
    {
        $engine = new GameEngine();
        $state = $engine->startNewGame(42);
        $px = $state['player']['x'];
        $py = $state['player']['y'];

        unset($state['map']['monsters'][($px + 1) . ',' . $py], $state['map']['items'][($px + 1) . ',' . $py]);
        $state['map']['grid'][$py][$px + 1] = DungeonGenerator::TILE_EXIT;

        $result = $engine->move($state, 'right');
        $this->assertSame(2, $result['state']['floor']);
    }

    public function testMonsterFactoryCreatesValidEntities(): void
    {
        mt_srand(100);
        $monster = MonsterFactory::createForFloor(5);
        $this->assertNotEmpty($monster->name);
        $this->assertGreaterThan(0, $monster->hp);
    }

    public function testItemFactoryCreatesValidEntities(): void
    {
        mt_srand(100);
        $item = ItemFactory::createForFloor(3);
        $this->assertContains($item->type, ['potion', 'sword', 'shield']);
        $this->assertGreaterThan(0, $item->value);
    }
}