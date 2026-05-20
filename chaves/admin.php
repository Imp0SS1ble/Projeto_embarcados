<?php
// ============================================================
// admin.php — Painel administrativo
// Template: Industrial Command Center
// ============================================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireRole('admin');

$pdo = getConnection();

$totalUsers     = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$activeUsers    = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE active = 1")->fetchColumn();
$inactiveUsers  = $totalUsers - $activeUsers;
$totalPosts     = (int) $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$publishedPosts = (int) $pdo->query("SELECT COUNT(*) FROM posts WHERE status = 'published'")->fetchColumn();
$draftPosts     = (int) $pdo->query("SELECT COUNT(*) FROM posts WHERE status = 'draft'")->fetchColumn();
$archivedPosts  = (int) $pdo->query("SELECT COUNT(*) FROM posts WHERE status = 'archived'")->fetchColumn();

$deviceCount = 0;
$onlineDeviceCount = 0;
try {
    $deviceCount = (int) $pdo->query("SELECT COUNT(*) FROM iot_devices")->fetchColumn();
    $onlineDeviceCount = (int) $pdo->query("SELECT COUNT(*) FROM iot_devices WHERE last_seen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)")->fetchColumn();
} catch (Throwable $e) {
    $deviceCount = 0;
    $onlineDeviceCount = 0;
}

$roleRows = $pdo->query("
    SELECT role, COUNT(*) AS total
    FROM users
    GROUP BY role
    ORDER BY FIELD(role, 'admin','editor','visitor')
")->fetchAll();
$roleCounts = array_column($roleRows, 'total', 'role');

$newUsers30 = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
$newPosts30 = (int) $pdo->query("SELECT COUNT(*) FROM posts WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();

$topAuthors = $pdo->query("
    SELECT u.name, u.role, u.job, COUNT(p.id) AS total,
           SUM(p.status = 'published') AS published
    FROM users u
    LEFT JOIN posts p ON p.user_id = u.id
    GROUP BY u.id
    ORDER BY total DESC
    LIMIT 6
")->fetchAll();

$recentActivity = $pdo->query("
    SELECT 'user' AS type, name AS label, created_at, 'created' AS action FROM users
    UNION ALL
    SELECT 'post' AS type, title AS label, created_at, 'created' AS action FROM posts
    ORDER BY created_at DESC
    LIMIT 10
")->fetchAll();

$pageTitle  = 'Administração';
$activeMenu = 'admin';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h2>Administração do Sistema</h2>
        <p>Controle de usuários, publicações e estado geral do ambiente PHP/MySQL.</p>
    </div>
    <div class="toolbar">
        <a href="<?= APP_BASE ?>/users/create.php" class="btn btn-primary">Novo usuário</a>
        <a href="<?= APP_BASE ?>/dashboard.php" class="btn btn-secondary">Dashboard IoT</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-icon">USERS</span>
        <span class="stat-label">Usuários</span>
        <span class="stat-value stat-accent"><?= $totalUsers ?></span>
        <span class="stat-sub"><?= $activeUsers ?> ativos · <?= $inactiveUsers ?> inativos</span>
    </div>

    <div class="stat-card">
        <span class="stat-icon">POSTS</span>
        <span class="stat-label">Publicações</span>
        <span class="stat-value stat-purple"><?= $totalPosts ?></span>
        <span class="stat-sub"><?= $publishedPosts ?> publicadas</span>
    </div>

    <div class="stat-card">
        <span class="stat-icon">IOT</span>
        <span class="stat-label">Dispositivos</span>
        <span class="stat-value stat-blue"><?= $deviceCount ?></span>
        <span class="stat-sub"><?= $onlineDeviceCount ?> online nos últimos 30 s</span>
    </div>

    <div class="stat-card">
        <span class="stat-icon">30D</span>
        <span class="stat-label">Novos registros</span>
        <span class="stat-value stat-yellow"><?= $newUsers30 + $newPosts30 ?></span>
        <span class="stat-sub"><?= $newUsers30 ?> usuários · <?= $newPosts30 ?> posts</span>
    </div>
</div>

<div class="admin-grid">
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1.15rem">
            <div>
                <div class="section-kicker" style="margin:0 0 .35rem">Acessos</div>
                <h3 style="font-family:'Sora',sans-serif;font-size:1rem">Distribuição por perfil</h3>
            </div>
        </div>

        <?php
        $roleConfig = [
            'admin'   => ['Admin',   'var(--green)'],
            'editor'  => ['Editor',  'var(--purple)'],
            'visitor' => ['Visitor', 'var(--blue)'],
        ];
        foreach ($roleConfig as $role => [$label, $color]):
            $count = (int)($roleCounts[$role] ?? 0);
            $pct = $totalUsers > 0 ? round(($count / $totalUsers) * 100) : 0;
        ?>
        <div class="role-bar-row">
            <span class="role-bar-label"><?= $label ?></span>
            <div class="role-bar-track"><div class="role-bar-fill" style="width:<?= $pct ?>%;background:<?= $color ?>"></div></div>
            <span class="role-bar-count"><?= $count ?></span>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1.15rem">
            <div>
                <div class="section-kicker" style="margin:0 0 .35rem">Conteúdo</div>
                <h3 style="font-family:'Sora',sans-serif;font-size:1rem">Publicações por status</h3>
            </div>
        </div>

        <?php
        $statusConfig = [
            'Publicados' => ['var(--green)',  $publishedPosts],
            'Rascunhos'  => ['var(--yellow)', $draftPosts],
            'Arquivados' => ['var(--t3)',     $archivedPosts],
        ];
        foreach ($statusConfig as $label => [$color, $count]):
            $pct = $totalPosts > 0 ? round(($count / $totalPosts) * 100) : 0;
        ?>
        <div class="role-bar-row">
            <span class="role-bar-label"><?= $label ?></span>
            <div class="role-bar-track"><div class="role-bar-fill" style="width:<?= $pct ?>%;background:<?= $color ?>"></div></div>
            <span class="role-bar-count"><?= $count ?></span>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="section-kicker" style="margin:0 0 .35rem">Ranking</div>
        <h3 style="font-family:'Sora',sans-serif;font-size:1rem;margin-bottom:1rem">Autores com mais publicações</h3>

        <?php foreach ($topAuthors as $i => $a): ?>
        <div style="display:flex;align-items:center;gap:.8rem;padding:.75rem 0;border-bottom:1px solid var(--border-soft)">
            <span style="width:28px;height:28px;display:flex;align-items:center;justify-content:center;background:var(--surface);border:1px solid var(--border-soft);border-radius:var(--radius-sm);font-family:'Sora',sans-serif;font-weight:800;color:var(--t3)"><?= $i + 1 ?></span>
            <div style="flex:1;min-width:0">
                <a href="<?= APP_BASE ?>/users/<?= urlencode($a['name']) ?>" style="display:block;color:var(--t1);font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars($a['name']) ?></a>
                <span class="badge role-<?= htmlspecialchars($a['role']) ?>"><?= ucfirst($a['role']) ?></span>
            </div>
            <div style="text-align:right">
                <strong style="font-family:'Sora',sans-serif;color:var(--t1)"><?= (int)$a['total'] ?></strong>
                <div style="font-size:.72rem;color:var(--t3)"><?= (int)$a['published'] ?> pub.</div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($topAuthors)): ?><p style="color:var(--t3);font-size:.875rem">Nenhum dado disponível.</p><?php endif; ?>
    </div>

    <div class="card">
        <div class="section-kicker" style="margin:0 0 .35rem">Eventos</div>
        <h3 style="font-family:'Sora',sans-serif;font-size:1rem;margin-bottom:1rem">Atividade recente</h3>

        <?php foreach ($recentActivity as $ev): ?>
        <div class="activity-item">
            <span class="activity-dot <?= $ev['type'] === 'post' ? 'purple' : '' ?>"></span>
            <div>
                <div class="activity-text">
                    <?php if ($ev['type'] === 'user'): ?>
                        Usuário <strong><?= htmlspecialchars($ev['label']) ?></strong> cadastrado.
                    <?php else: ?>
                        Publicação <strong><?= htmlspecialchars(mb_strimwidth($ev['label'], 0, 46, '…')) ?></strong> criada.
                    <?php endif; ?>
                </div>
                <div class="activity-time"><?= date('d/m/Y H:i', strtotime($ev['created_at'])) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($recentActivity)): ?><p style="color:var(--t3);font-size:.875rem">Nenhuma atividade registrada.</p><?php endif; ?>
    </div>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
        <div>
            <div class="section-kicker" style="margin:0 0 .35rem">Ações</div>
            <h3 style="font-family:'Sora',sans-serif;font-size:1rem">Operações administrativas</h3>
        </div>
        <div class="toolbar">
            <a href="<?= APP_BASE ?>/users/create.php" class="btn btn-secondary">Criar usuário</a>
            <a href="<?= APP_BASE ?>/posts/create.php" class="btn btn-secondary">Criar publicação</a>
            <a href="<?= APP_BASE ?>/users/index.php" class="btn btn-ghost">Gerenciar usuários</a>
            <a href="<?= APP_BASE ?>/posts/index.php" class="btn btn-ghost">Gerenciar posts</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
