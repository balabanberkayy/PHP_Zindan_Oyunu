<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Controller\GameController;
use App\Core\Security;
use App\Repository\JsonGameRepository;
use App\Service\GameEngine;

Security::initSession();

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$repository = new JsonGameRepository();

// SDD 2.2: Canlı skor tablosu 3 sn'de bir güncellenirken Session Locking olmaması için
// oturumu okuyup hemen session_write_close() çağırıyoruz.
if ($action === 'leaderboard') {
    session_write_close();
    $today = date('Y-m-d');
    echo json_encode([
        'date' => $today,
        'seed' => crc32($today),
        'scores' => $repository->getDailyLeaderboard($today),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Oturum açmanız gerekiyor.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$username = (string) $_SESSION['user']['username'];
$controller = new GameController(new GameEngine(), $repository);

if ($action === 'move' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $direction = (string) ($_POST['direction'] ?? '');
    $csrf = $_POST['csrf_token'] ?? null;
    $response = $controller->handleMoveAjax($username, $direction, is_string($csrf) ? $csrf : null);
    session_write_close();
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? null;
    if (!Security::verifyCsrfToken(is_string($csrf) ? $csrf : null)) {
        session_write_close();
        http_response_code(403);
        echo json_encode(['error' => 'Geçersiz CSRF token.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!isset($_SESSION['game_state'])) {
        session_write_close();
        http_response_code(400);
        echo json_encode(['error' => 'Kaydedilecek aktif bir oyun bulunamadı.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $repository->saveGameState($username, $_SESSION['game_state']);
    $verified = $repository->loadGameState($username);
    session_write_close();

    if ($verified === null) {
        http_response_code(500);
        echo json_encode(['error' => 'Kayıt dosyasına (data/saved_games.json) yazılamadı!'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => '💾 Oyun sunucuya (data/saved_games.json) başarıyla kaydedildi! (Kat: ' . $verified['floor'] . ', Skor: ' . $verified['player']['score'] . ')',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

session_write_close();
http_response_code(400);
echo json_encode(['error' => 'Bilinmeyen istek.'], JSON_UNESCAPED_UNICODE);