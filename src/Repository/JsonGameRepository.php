<?php

declare(strict_types=1);

namespace App\Repository;

class JsonGameRepository implements GameRepositoryInterface
{
    private string $dataDir;

    public function __construct(?string $dataDir = null)
    {
        $this->dataDir = $dataDir ?? dirname(__DIR__, 2) . '/data';
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0777, true);
        }
        $this->seedInitialData();
    }

    public function findUserByUsername(string $username): ?array
    {
        $users = $this->readJson('users.json');
        foreach ($users as $user) {
            if ($user['username'] === $username) {
                return $user;
            }
        }
        return null;
    }

    public function createUser(string $username, string $passwordHash, string $role = 'player'): bool
    {
        if ($this->findUserByUsername($username) !== null) {
            return false;
        }
        $users = $this->readJson('users.json');
        $users[] = [
            'id' => uniqid('usr_', true),
            'username' => $username,
            'password' => $passwordHash,
            'role' => $role,
        ];
        $this->writeJson('users.json', $users);
        return true;
    }

    public function saveGameState(string $username, array $state): void
    {
        $saves = $this->readJson('saved_games.json');
        $saves[$username] = $state;
        $this->writeJson('saved_games.json', $saves);
    }

    public function loadGameState(string $username): ?array
    {
        $saves = $this->readJson('saved_games.json');
        return $saves[$username] ?? null;
    }

    public function deleteSavedGame(string $username): void
    {
        $saves = $this->readJson('saved_games.json');
        unset($saves[$username]);
        $this->writeJson('saved_games.json', $saves);
    }

    public function recordDailyScore(string $username, string $date, int $seed, int $score, int $floor): void
    {
        $scores = $this->readJson('daily_scores.json');
        $updated = false;

        foreach ($scores as $index => $row) {
            if (($row['username'] ?? '') === $username && ($row['date'] ?? '') === $date) {
                // Aynı oyuncunun aynı güne ait kaydı varsa sadece yeni skor daha yüksekse güncelle
                if ($score > (int) ($row['score'] ?? 0)) {
                    $scores[$index]['score'] = $score;
                    $scores[$index]['floor'] = $floor;
                    $scores[$index]['seed'] = $seed;
                    $scores[$index]['created_at'] = date('H:i:s');
                }
                $updated = true;
                break;
            }
        }

        if (!$updated) {
            $scores[] = [
                'id' => uniqid('scr_', true),
                'username' => $username,
                'date' => $date,
                'seed' => $seed,
                'score' => $score,
                'floor' => $floor,
                'created_at' => date('H:i:s'),
            ];
        }

        $this->writeJson('daily_scores.json', $scores);
    }

    public function getDailyLeaderboard(string $date, int $limit = 10): array
    {
        $scores = $this->readJson('daily_scores.json');
        $bestByUser = [];

        foreach ($scores as $row) {
            if (($row['date'] ?? '') !== $date) {
                continue;
            }
            $user = (string) ($row['username'] ?? '');
            if (!isset($bestByUser[$user]) || (int) $row['score'] > (int) $bestByUser[$user]['score']) {
                $bestByUser[$user] = $row;
            }
        }

        $filtered = array_values($bestByUser);
        usort($filtered, static fn(array $a, array $b): int => ((int) $b['score'] <=> (int) $a['score']));

        return array_slice($filtered, 0, $limit);
    }

    public function deleteScoreById(string $scoreId): bool
    {
        $scores = $this->readJson('daily_scores.json');
        $before = count($scores);
        $scores = array_values(array_filter(
            $scores,
            static fn(array $row): bool => ($row['id'] ?? '') !== $scoreId
        ));
        $this->writeJson('daily_scores.json', $scores);
        return count($scores) < $before;
    }

    /** @return array<mixed> */
    private function readJson(string $filename): array
    {
        $path = $this->dataDir . '/' . $filename;
        if (!file_exists($path)) {
            return [];
        }
        $content = file_get_contents($path);
        if ($content === false || $content === '') {
            return [];
        }
        $decoded = json_decode($content, true);
        return is_array($decoded) ? $decoded : [];
    }

    /** @param array<mixed> $data */
    private function writeJson(string $filename, array $data): void
    {
        $path = $this->dataDir . '/' . $filename;
        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    private function seedInitialData(): void
    {
        $usersPath = $this->dataDir . '/users.json';
        if (!file_exists($usersPath)) {
            $this->writeJson('users.json', [
                [
                    'id' => 'usr_admin',
                    'username' => 'admin',
                    'password' => password_hash('123456', PASSWORD_DEFAULT),
                    'role' => 'admin',
                ],
                [
                    'id' => 'usr_demo',
                    'username' => 'oyuncu1',
                    'password' => password_hash('123456', PASSWORD_DEFAULT),
                    'role' => 'player',
                ],
            ]);
        }

        $scoresPath = $this->dataDir . '/daily_scores.json';
        if (!file_exists($scoresPath)) {
            $today = date('Y-m-d');
            $seed = crc32($today);
            $this->writeJson('daily_scores.json', [
                ['id' => 'scr_1', 'username' => 'ahmet_melih', 'date' => $today, 'seed' => $seed, 'score' => 640, 'floor' => 5, 'created_at' => '11:20:00'],
                ['id' => 'scr_2', 'username' => 'berkay_b', 'date' => $today, 'seed' => $seed, 'score' => 420, 'floor' => 4, 'created_at' => '13:45:00'],
                ['id' => 'scr_3', 'username' => 'mustafa_arif', 'date' => $today, 'seed' => $seed, 'score' => 310, 'floor' => 3, 'created_at' => '15:10:00'],
            ]);
        }
    }
}