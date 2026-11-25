<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Security;
use App\Repository\GameRepositoryInterface;
use App\Service\GameEngine;

class GameController
{
    public function __construct(
        private GameEngine $engine,
        private GameRepositoryInterface $repository
    ) {
    }

    /** @return array<string, mixed> */
    public function startOrResume(string $username, string $mode = 'daily', ?int $customSeed = null): array
    {
        if ($mode === 'resume') {
            $saved = $this->repository->loadGameState($username);
            if ($saved !== null) {
                $_SESSION['game_state'] = $saved;
                return $this->engine->buildClientPayload($saved, '📂 Kayıtlı oyuna devam ediliyor.');
            }

            // Kayıtlı oyun yoksa mevcut oturumdaki oyunu bozmadan uyarı ver
            if (isset($_SESSION['game_state'])) {
                return $this->engine->buildClientPayload(
                    $_SESSION['game_state'],
                    '⚠️ Henüz kaydedilmiş bir oyununuz bulunmuyor.'
                );
            }

            $mode = 'daily';
        }

        $seed = ($mode === 'daily')
            ? crc32(date('Y-m-d'))
            : ($customSeed ?? random_int(10000, 99999));

        $state = $this->engine->startNewGame($seed, $mode);
        $_SESSION['game_state'] = $state;

        return $this->engine->buildClientPayload($state, 'Yeni zindan oluşturuldu.');
    }

    /** @return array<string, mixed> */
    public function handleMoveAjax(string $username, string $direction, ?string $csrfToken): array
    {
        if (!Security::verifyCsrfToken($csrfToken)) {
            http_response_code(403);
            return ['error' => 'Geçersiz CSRF token.'];
        }

        $state = $_SESSION['game_state'] ?? $this->repository->loadGameState($username);
        if ($state === null) {
            $state = $this->engine->startNewGame(crc32(date('Y-m-d')), 'daily');
        }

        $result = $this->engine->move($state, $direction);
        $newState = $result['state'];
        $_SESSION['game_state'] = $newState;

        if ($newState['status'] !== 'playing') {
            $this->repository->deleteSavedGame($username);
            if ($newState['mode'] === 'daily') {
                $this->repository->recordDailyScore(
                    $username,
                    date('Y-m-d'),
                    (int) $newState['seed'],
                    (int) $newState['player']['score'],
                    (int) $newState['floor']
                );
            }
        }

        return $this->engine->buildClientPayload($newState, $result['message']);
    }
}