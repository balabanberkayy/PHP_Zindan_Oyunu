<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Controller\AuthController;
use App\Controller\GameController;
use App\Core\Security;
use App\Repository\JsonGameRepository;
use App\Service\GameEngine;

Security::initSession();

$repository = new JsonGameRepository();
$authController = new AuthController($repository);
$gameController = new GameController(new GameEngine(), $repository);

$error = null;
$info = null;
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'logout') {
    $authController->logout();
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'login') {
        $error = $authController->handleLogin();
    } elseif ($action === 'register') {
        $error = $authController->handleRegister();
    } elseif ($action === 'delete_score' && ($_SESSION['user']['role'] ?? '') === 'admin') {
        if (Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $repository->deleteScoreById((string) ($_POST['score_id'] ?? ''));
            $info = 'Skor kaydı yönetici tarafından silindi.';
        }
    }
}

$csrfToken = Security::generateCsrfToken();
$user = $_SESSION['user'] ?? null;
$initialPayload = null;
$hasSavedGame = false;

if ($user !== null) {
    $username = (string) $user['username'];
    $hasSavedGame = $repository->loadGameState($username) !== null;

    if ($action === 'new_daily') {
        $initialPayload = $gameController->startOrResume($username, 'daily');
    } elseif ($action === 'new_free') {
        $customSeed = isset($_GET['seed']) && $_GET['seed'] !== '' ? (int) $_GET['seed'] : null;
        $initialPayload = $gameController->startOrResume($username, 'free', $customSeed);
    } elseif ($action === 'resume') {
        $initialPayload = $gameController->startOrResume($username, 'resume');
    } elseif (isset($_SESSION['game_state'])) {
        $engine = new GameEngine();
        $initialPayload = $engine->buildClientPayload($_SESSION['game_state'], 'Oyun hazır.');
    } else {
        // Giriş yapıldığında otomatik kayıt yüklemez, yeni günlük oyun başlatır;
        // kayıtlı oyuna geçmek için "Kayıttan Devam Et" butonu kullanılır.
        $initialPayload = $gameController->startOrResume($username, 'daily');
    }
}

$today = date('Y-m-d');
$leaderboard = $repository->getDailyLeaderboard($today);

require dirname(__DIR__) . '/views/game.php';