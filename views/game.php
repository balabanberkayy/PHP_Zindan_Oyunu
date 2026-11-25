<?php
use App\Core\Security;
/** @var string $csrfToken */
/** @var array<string, string>|null $user */
/** @var array<string, mixed>|null $initialPayload */
/** @var array<int, array<string, mixed>> $leaderboard */
/** @var string|null $error */
/** @var string|null $info */
/** @var bool $hasSavedGame */
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tohumlu Rastgele Zindan Oyunu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #121417; color: #e9ecef; }
        .dungeon-grid {
            display: grid;
            grid-template-columns: repeat(15, minmax(18px, 32px));
            gap: 2px;
            justify-content: center;
            background: #1e2126;
            padding: 8px;
            border-radius: 8px;
            overflow-x: auto;
        }
        .tile {
            aspect-ratio: 1 / 1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: clamp(0.85rem, 2.5vw, 1.35rem);
            background: #2b3038;
            border-radius: 4px;
            user-select: none;
        }
        .log-box {
            max-height: 150px;
            overflow-y: auto;
            font-size: 0.9rem;
            background: #1b1e23;
            border: 1px solid #343a40;
            border-radius: 6px;
            padding: 8px;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark border-bottom border-secondary px-3">
    <span class="navbar-brand mb-0 h1">🏰 Prosedürel Zindan</span>
    <?php if ($user !== null): ?>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-secondary">
                <?= Security::escape($user['username']) ?> (<?= Security::escape($user['role']) ?>)
            </span>
            <a href="index.php?action=logout" class="btn btn-sm btn-outline-danger">Çıkış</a>
        </div>
    <?php endif; ?>
</nav>

<div class="container my-3">
    <?php if ($error !== null): ?>
        <div class="alert alert-danger"><?= Security::escape($error) ?></div>
    <?php endif; ?>
    <?php if ($info !== null): ?>
        <div class="alert alert-success"><?= Security::escape($info) ?></div>
    <?php endif; ?>

    <?php if ($user === null): ?>
        <div class="row justify-content-center g-4 mt-2">
            <div class="col-md-5">
                <div class="card bg-dark text-light border-secondary">
                    <div class="card-header">Giriş Yap</div>
                    <div class="card-body">
                        <form method="POST" action="index.php">
                            <input type="hidden" name="action" value="login">
                            <input type="hidden" name="csrf_token" value="<?= Security::escape($csrfToken) ?>">
                            <div class="mb-2">
                                <label class="form-label">Kullanıcı Adı</label>
                                <input type="text" name="username" class="form-control" required placeholder="oyuncu1 veya admin">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Şifre</label>
                                <input type="password" name="password" class="form-control" required placeholder="123456">
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Giriş Yap</button>
                        </form>
                        <small class="text-muted d-block mt-2">Hazır hesaplar: <b>oyuncu1</b> / 123456 ve <b>admin</b> / 123456</small>
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="card bg-dark text-light border-secondary">
                    <div class="card-header">Kayıt Ol</div>
                    <div class="card-body">
                        <form method="POST" action="index.php">
                            <input type="hidden" name="action" value="register">
                            <input type="hidden" name="csrf_token" value="<?= Security::escape($csrfToken) ?>">
                            <div class="mb-2">
                                <label class="form-label">Kullanıcı Adı</label>
                                <input type="text" name="username" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Şifre</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-success w-100">Kayıt Ol</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <!-- Sol Panel: Zindan Haritası ve Kontroller -->
            <div class="col-lg-8">
                <div class="card bg-dark text-light border-secondary mb-3">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <span class="badge bg-info text-dark" id="stat-mode">Mod: <?= Security::escape((string) $initialPayload['mode']) ?></span>
                                <span class="badge bg-warning text-dark" id="stat-seed">Tohum: <?= (int) $initialPayload['seed'] ?></span>
                                <span class="badge bg-primary" id="stat-floor">Kat: <?= (int) $initialPayload['floor'] ?>/5</span>
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <a href="index.php?action=new_daily" class="btn btn-sm btn-warning">🏆 Günlük Yarışma</a>
                                <a href="index.php?action=new_free" class="btn btn-sm btn-outline-light">🎲 Serbest Tohum</a>
                                <button type="button" id="btn-resume" class="btn btn-sm btn-outline-info" <?= $hasSavedGame ? '' : 'disabled title="Önce oyunu kaydetmelisiniz"' ?>>
                                    📂 Kayıttan Devam Et
                                </button>
                                <button type="button" id="btn-save" class="btn btn-sm btn-outline-success">💾 Kaydet</button>
                            </div>
                        </div>

                        <!-- Oyuncu Durum Çubuğu -->
                        <div class="row text-center g-2 mb-3">
                            <div class="col-3"><div class="p-2 bg-secondary bg-opacity-25 rounded">❤️ HP: <strong id="stat-hp"><?= (int) $initialPayload['player']['hp'] ?></strong></div></div>
                            <div class="col-3"><div class="p-2 bg-secondary bg-opacity-25 rounded">⚔️ ATK: <strong id="stat-atk"><?= (int) $initialPayload['player']['atk'] ?></strong></div></div>
                            <div class="col-3"><div class="p-2 bg-secondary bg-opacity-25 rounded">🛡️ DEF: <strong id="stat-def"><?= (int) $initialPayload['player']['def'] ?></strong></div></div>
                            <div class="col-3"><div class="p-2 bg-secondary bg-opacity-25 rounded">⭐ Skor: <strong id="stat-score"><?= (int) $initialPayload['player']['score'] ?></strong></div></div>
                        </div>

                        <div id="status-banner" class="alert alert-secondary py-2 text-center mb-3">
                            <?= Security::escape((string) $initialPayload['message']) ?>
                        </div>

                        <!-- 15x15 Emoji Zindan Grid -->
                        <div id="dungeon-grid" class="dungeon-grid mb-3"></div>

                        <!-- Yön Tuşları (Mobil 375px + Masaüstü) -->
                        <div class="d-flex flex-column align-items-center gap-1">
                            <button type="button" class="btn btn-secondary px-4 move-btn" data-dir="up">⬆️</button>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-secondary px-4 move-btn" data-dir="left">⬅️</button>
                                <button type="button" class="btn btn-secondary px-4 move-btn" data-dir="down">⬇️</button>
                                <button type="button" class="btn btn-secondary px-4 move-btn" data-dir="right">➡️</button>
                            </div>
                            <small class="text-muted mt-1">Klavye ok tuşları veya WASD ile de hareket edebilirsiniz.</small>
                        </div>
                    </div>
                </div>

                <div class="log-box" id="game-log"></div>
            </div>

            <!-- Sağ Panel: Canlı Günlük Skor Tablosu (AJAX 3 sn) -->
            <div class="col-lg-4">
                <div class="card bg-dark text-light border-secondary">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>🏆 Günlük Skor Tablosu</span>
                        <span class="badge bg-success">Canlı (3sn)</span>
                    </div>
                    <div class="card-body p-2">
                        <table class="table table-dark table-sm table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Oyuncu</th>
                                    <th>Kat</th>
                                    <th>Skor</th>
                                    <?php if ($user['role'] === 'admin'): ?><th>İşlem</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody id="leaderboard-body">
                                <?php foreach ($leaderboard as $idx => $row): ?>
                                    <tr>
                                        <td><?= $idx + 1 ?></td>
                                        <td><?= Security::escape((string) $row['username']) ?></td>
                                        <td><?= (int) $row['floor'] ?></td>
                                        <td><strong><?= (int) $row['score'] ?></strong></td>
                                        <?php if ($user['role'] === 'admin'): ?>
                                            <td>
                                                <form method="POST" action="index.php" class="d-inline">
                                                    <input type="hidden" name="action" value="delete_score">
                                                    <input type="hidden" name="csrf_token" value="<?= Security::escape($csrfToken) ?>">
                                                    <input type="hidden" name="score_id" value="<?= Security::escape((string) $row['id']) ?>">
                                                    <button type="submit" class="btn btn-xs btn-danger py-0 px-1">Sil</button>
                                                </form>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($user !== null && $initialPayload !== null): ?>
<script>
    const csrfToken = <?= json_encode($csrfToken) ?>;
    const isAdmin = <?= json_encode($user['role'] === 'admin') ?>;
    let gameState = <?= json_encode($initialPayload, JSON_UNESCAPED_UNICODE) ?>;

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function renderGame(data) {
        gameState = data;
        document.getElementById('stat-mode').textContent = 'Mod: ' + data.mode;
        document.getElementById('stat-seed').textContent = 'Tohum: ' + data.seed;
        document.getElementById('stat-floor').textContent = 'Kat: ' + data.floor + '/' + data.maxFloors;
        document.getElementById('stat-hp').textContent = data.player.hp;
        document.getElementById('stat-atk').textContent = data.player.atk;
        document.getElementById('stat-def').textContent = data.player.def;
        document.getElementById('stat-score').textContent = data.player.score;

        const banner = document.getElementById('status-banner');
        banner.textContent = data.message || 'Hamle bekleniyor...';
        banner.className = 'alert py-2 text-center mb-3 ' +
            (data.status === 'won' ? 'alert-success' : (data.status === 'dead' ? 'alert-danger' : 'alert-secondary'));

        if (data.status !== 'playing') {
            document.getElementById('btn-resume').disabled = true;
        }

        const gridEl = document.getElementById('dungeon-grid');
        gridEl.innerHTML = '';
        data.grid.forEach(row => {
            row.forEach(cell => {
                const div = document.createElement('div');
                div.className = 'tile';
                div.textContent = cell;
                gridEl.appendChild(div);
            });
        });

        const logEl = document.getElementById('game-log');
        logEl.innerHTML = data.log.map(line => `<div>• ${escapeHtml(line)}</div>`).join('');
        logEl.scrollTop = logEl.scrollHeight;
    }

    async function sendMove(direction) {
        if (gameState.status !== 'playing') return;
        const formData = new URLSearchParams();
        formData.append('action', 'move');
        formData.append('direction', direction);
        formData.append('csrf_token', csrfToken);

        const res = await fetch('parca.php', { method: 'POST', body: formData });
        if (res.ok) {
            const data = await res.json();
            renderGame(data);
        }
    }

    document.querySelectorAll('.move-btn').forEach(btn => {
        btn.addEventListener('click', () => sendMove(btn.dataset.dir));
    });

    document.addEventListener('keydown', (e) => {
        const keyMap = { ArrowUp: 'up', w: 'up', W: 'up', ArrowDown: 'down', s: 'down', S: 'down', ArrowLeft: 'left', a: 'left', A: 'left', ArrowRight: 'right', d: 'right', D: 'right' };
        if (keyMap[e.key]) {
            e.preventDefault();
            sendMove(keyMap[e.key]);
        }
    });

    document.getElementById('btn-resume').addEventListener('click', () => {
        window.location.href = 'index.php?action=resume';
    });

    document.getElementById('btn-save').addEventListener('click', async () => {
        const formData = new URLSearchParams();
        formData.append('action', 'save');
        formData.append('csrf_token', csrfToken);

        const res = await fetch('parca.php', { method: 'POST', body: formData });
        const data = await res.json();
        const banner = document.getElementById('status-banner');

        if (res.ok && data.success) {
            banner.className = 'alert alert-success py-2 text-center mb-3';
            banner.textContent = data.message;
            const resumeBtn = document.getElementById('btn-resume');
            resumeBtn.disabled = false;
            resumeBtn.removeAttribute('title');
        } else {
            banner.className = 'alert alert-danger py-2 text-center mb-3';
            banner.textContent = data.error || 'Kaydetme başarısız oldu.';
        }
    });

    // Canlı skor tablosunu 3 saniyede bir AJAX ile güncelle (SDD 2.2)
    setInterval(async () => {
        const res = await fetch('parca.php?action=leaderboard');
        if (!res.ok) return;
        const data = await res.json();
        const tbody = document.getElementById('leaderboard-body');
        tbody.innerHTML = data.scores.map((row, idx) => `
            <tr>
                <td>${idx + 1}</td>
                <td>${escapeHtml(row.username)}</td>
                <td>${row.floor}</td>
                <td><strong>${row.score}</strong></td>
                ${isAdmin ? `
                    <td>
                        <form method="POST" action="index.php" class="d-inline">
                            <input type="hidden" name="action" value="delete_score">
                            <input type="hidden" name="csrf_token" value="${escapeHtml(csrfToken)}">
                            <input type="hidden" name="score_id" value="${escapeHtml(row.id)}">
                            <button type="submit" class="btn btn-xs btn-danger py-0 px-1">Sil</button>
                        </form>
                    </td>
                ` : ''}
            </tr>
        `).join('');
    }, 3000);

    renderGame(gameState);
</script>
<?php endif; ?>
</body>
</html>