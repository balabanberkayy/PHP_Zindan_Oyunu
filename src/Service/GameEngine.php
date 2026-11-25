<?php

declare(strict_types=1);

namespace App\Service;

class GameEngine
{
    public const MAX_FLOORS = 5;

    public function __construct(
        private DungeonGenerator $generator = new DungeonGenerator(),
        private VisionService $visionService = new VisionService()
    ) {
    }

    /** @return array<string, mixed> */
    public function startNewGame(int $seed, string $mode = 'free'): array
    {
        $map = $this->generator->generate($seed, 1);

        return [
            'seed' => $seed,
            'mode' => $mode,
            'floor' => 1,
            'status' => 'playing', // playing | won | dead
            'player' => [
                'x' => $map['start']['x'],
                'y' => $map['start']['y'],
                'hp' => 100,
                'maxHp' => 100,
                'atk' => 12,
                'def' => 3,
                'score' => 0,
            ],
            'map' => $map,
            'log' => ["Zindana giriş yapıldı! (Tohum: {$seed}, Kat: 1/" . self::MAX_FLOORS . ")"],
        ];
    }

    /**
     * @param array<string, mixed> $state
     * @return array{state: array<string, mixed>, message: string, success: bool}
     */
    public function move(array $state, string $direction): array
    {
        if (($state['status'] ?? '') !== 'playing') {
            return ['state' => $state, 'message' => 'Oyun sona erdi, yeni oyun başlatın.', 'success' => false];
        }

        $delta = match ($direction) {
            'up' => [0, -1],
            'down' => [0, 1],
            'left' => [-1, 0],
            'right' => [1, 0],
            default => null,
        };

        if ($delta === null) {
            return ['state' => $state, 'message' => 'Geçersiz yön komutu.', 'success' => false];
        }

        $nx = (int) $state['player']['x'] + $delta[0];
        $ny = (int) $state['player']['y'] + $delta[1];
        $map = $state['map'];

        // Sınır ve duvar kontrolü (Sunucu taraflı doğrulama)
        if (
            $ny < 0 || $ny >= $map['height'] ||
            $nx < 0 || $nx >= $map['width'] ||
            $map['grid'][$ny][$nx] === DungeonGenerator::TILE_WALL
        ) {
            return ['state' => $state, 'message' => '🧱 Duvara çarptın! Bu yöne geçemezsin.', 'success' => false];
        }

        $key = "{$nx},{$ny}";

        // 1. Hedefte Canavar Varsa Savaş (FR-06: Max(1, ATK - DEF))
        if (isset($map['monsters'][$key])) {
            $monster = $map['monsters'][$key];
            $playerDmg = max(1, (int) $state['player']['atk'] - (int) $monster['def']);
            $monster['hp'] -= $playerDmg;

            if ($monster['hp'] <= 0) {
                unset($state['map']['monsters'][$key]);
                $state['player']['x'] = $nx;
                $state['player']['y'] = $ny;
                $state['player']['score'] += (int) $monster['scoreValue'];
                $msg = "{$monster['emoji']} {$monster['name']} yenildi! (+{$monster['scoreValue']} puan)";
                $this->appendLog($state, $msg);
                return ['state' => $state, 'message' => $msg, 'success' => true];
            }

            // Canavar hayatta kaldı, karşı saldırı yapar
            $monsterDmg = max(1, (int) $monster['atk'] - (int) $state['player']['def']);
            $state['player']['hp'] -= $monsterDmg;
            $state['map']['monsters'][$key] = $monster;

            if ($state['player']['hp'] <= 0) {
                $state['player']['hp'] = 0;
                $state['status'] = 'dead';
                $msg = "💀 {$monster['name']} seni alt etti! Oyun bitti.";
                $this->appendLog($state, $msg);
                return ['state' => $state, 'message' => $msg, 'success' => true];
            }

            $msg = "⚔️ {$monster['name']} ile çatışma: Sen {$playerDmg} vurdun (Kalan HP: {$monster['hp']}), o {$monsterDmg} vurdu.";
            $this->appendLog($state, $msg);
            return ['state' => $state, 'message' => $msg, 'success' => true];
        }

        // 2. Oyuncuyu yeni kareye taşı
        $state['player']['x'] = $nx;
        $state['player']['y'] = $ny;
        $msg = 'İlerledin.';

        // 3. Karede Eşya Varsa Topla
        if (isset($map['items'][$key])) {
            $item = $map['items'][$key];
            unset($state['map']['items'][$key]);

            if ($item['type'] === 'potion') {
                $state['player']['hp'] = min((int) $state['player']['maxHp'], (int) $state['player']['hp'] + (int) $item['value']);
                $msg = "🧪 {$item['name']} içildi! (+{$item['value']} HP)";
            } elseif ($item['type'] === 'sword') {
                $state['player']['atk'] += (int) $item['value'];
                $msg = "⚔️ {$item['name']} alındı! (+{$item['value']} ATK)";
            } elseif ($item['type'] === 'shield') {
                $state['player']['def'] += (int) $item['value'];
                $msg = "🛡️ {$item['name']} kuşanıldı! (+{$item['value']} DEF)";
            }
            $state['player']['score'] += 25;
            $this->appendLog($state, $msg);
            return ['state' => $state, 'message' => $msg, 'success' => true];
        }

        // 4. Çıkış Kapısına Ulaşıldıysa Sonraki Kata Geç veya Oyunu Bitir
        if ($map['grid'][$ny][$nx] === DungeonGenerator::TILE_EXIT) {
            $state['player']['score'] += 100 * (int) $state['floor'];

            if ((int) $state['floor'] >= self::MAX_FLOORS) {
                $state['status'] = 'won';
                $msg = "🏆 Tebrikler! 5 katlı zindanı tamamladın! Toplam Skor: {$state['player']['score']}";
                $this->appendLog($state, $msg);
                return ['state' => $state, 'message' => $msg, 'success' => true];
            }

            $nextFloor = (int) $state['floor'] + 1;
            $nextMap = $this->generator->generate((int) $state['seed'], $nextFloor);
            $state['floor'] = $nextFloor;
            $state['map'] = $nextMap;
            $state['player']['x'] = $nextMap['start']['x'];
            $state['player']['y'] = $nextMap['start']['y'];

            $msg = "🚪 Çıkış bulundu! Kat {$nextFloor}/" . self::MAX_FLOORS . " seviyesine indin.";
            $this->appendLog($state, $msg);
            return ['state' => $state, 'message' => $msg, 'success' => true];
        }

        return ['state' => $state, 'message' => $msg, 'success' => true];
    }

    /**
     * İstemciye gönderilecek güvenli JSON verisini hazırlar (haritanın gizli kısımları asla gönderilmez).
     *
     * @param array<string, mixed> $state
     * @return array<string, mixed>
     */
    public function buildClientPayload(array $state, string $message = ''): array
    {
        return [
            'status' => $state['status'],
            'floor' => $state['floor'],
            'maxFloors' => self::MAX_FLOORS,
            'seed' => $state['seed'],
            'mode' => $state['mode'],
            'player' => $state['player'],
            'grid' => $this->visionService->getMaskedEmojiGrid($state),
            'log' => $state['log'],
            'message' => $message,
        ];
    }

    /** @param array<string, mixed> $state */
    private function appendLog(array &$state, string $entry): void
    {
        $state['log'][] = $entry;
        if (count($state['log']) > 8) {
            array_shift($state['log']);
        }
    }
}