<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Security;
use App\Repository\GameRepositoryInterface;

class AuthController
{
    public function __construct(private GameRepositoryInterface $repository)
    {
    }

    public function handleLogin(): ?string
    {
        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            return 'Güvenlik doğrulaması (CSRF) başarısız.';
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $user = $this->repository->findUserByUsername($username);
        if ($user === null || !password_verify($password, (string) $user['password'])) {
            return 'Kullanıcı adı veya şifre hatalı.';
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'username' => $user['username'],
            'role' => $user['role'],
        ];

        return null;
    }

    public function handleRegister(): ?string
    {
        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            return 'Güvenlik doğrulaması (CSRF) başarısız.';
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (strlen($username) < 3 || strlen($password) < 4) {
            return 'Kullanıcı adı en az 3, şifre en az 4 karakter olmalıdır.';
        }

        $created = $this->repository->createUser($username, password_hash($password, PASSWORD_DEFAULT), 'player');
        if (!$created) {
            return 'Bu kullanıcı adı zaten alınmış.';
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'username' => $username,
            'role' => 'player',
        ];

        return null;
    }

    public function logout(): void
    {
        Security::initSession();
        $_SESSION = [];
        session_destroy();
    }
}