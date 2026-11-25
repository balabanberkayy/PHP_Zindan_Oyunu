<?php

declare(strict_types=1);

namespace App\Repository;

interface GameRepositoryInterface
{
    /** @return array<string, mixed>|null */
    public function findUserByUsername(string $username): ?array;

    public function createUser(string $username, string $passwordHash, string $role = 'player'): bool;

    /** @param array<string, mixed> $state */
    public function saveGameState(string $username, array $state): void;

    /** @return array<string, mixed>|null */
    public function loadGameState(string $username): ?array;

    public function deleteSavedGame(string $username): void;

    public function recordDailyScore(string $username, string $date, int $seed, int $score, int $floor): void;

    /** @return array<int, array<string, mixed>> */
    public function getDailyLeaderboard(string $date, int $limit = 10): array;

    public function deleteScoreById(string $scoreId): bool;
}