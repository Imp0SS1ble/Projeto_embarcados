<?php
// ============================================================
// index.php — Página inicial sem módulo de previsão do tempo
// Template: Industrial Command Center
// ============================================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireAuth();

$pdo  = getConnection();
$user = currentUser();

$totalUsers  = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalPosts  = (int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();
$myPostsStmt = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE user_id = ?');
$myPostsStmt->execute([$user['id']]);
$myPosts = (int) $myPostsStmt->fetchColumn();

$totalDevices = 0;
$onlineDevices = 0;
try {
    $totalDevices = (int) $pdo->query('SELECT COUNT(*) FROM iot_devices')->fetchColumn();
    $onlineDevices = (int) $pdo->query("SELECT COUNT(*) FROM iot_devices WHERE last_seen >= DATE_SUB(NOW(), INTERVAL 30 SECOND)")->fetchColumn();
} catch (Throwable $e) {
    $totalDevices = 0;
    $onlineDevices = 0;
}

$pageTitle  = 'Central IoT';
$activeMenu = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<div class="welcome-hero">
    <h1>Central de Monitoramento IoT</h1>
    <p>
        Ambiente em nuvem para supervisão do ESP32, registro de leituras do LDR,
        acionamento do LED GPIO 5 e administração do sistema PHP/MySQL.
    </p>
</div>

<div class="section-kicker">Operação</div>

<div class="quick-grid">
    <a href="<?= APP_BASE ?>/dashboard.php" class="quick-card">
        <span class="quick-card-icon">IO</span>
        <span class="quick-card-text">
            <strong>Dashboard IoT</strong>
            <span>Monitorar LDR, LED e comunicação do ESP32</span>
        </span>
    </a>


    <a href="<?= APP_BASE ?>/historico.php" class="quick-card">
        <span class="quick-card-icon blue">HIS</span>
        <span class="quick-card-text">
            <strong>Histórico LDR</strong>
            <span>Consultar leituras por período e exportar CSV</span>
        </span>
    </a>

    <a href="<?= APP_BASE ?>/posts/index.php" class="quick-card">
        <span class="quick-card-icon purple">DB</span>
        <span class="quick-card-text">
            <strong>Registros</strong>
            <span>Visualizar publicações e dados cadastrados</span>
        </span>
    </a>

    <a href="<?= APP_BASE ?>/users/index.php" class="quick-card">
        <span class="quick-card-icon blue">US</span>
        <span class="quick-card-text">
            <strong>Usuários</strong>
            <span>Consultar usuários do sistema</span>
        </span>
    </a>

    <?php if (hasRole('editor')): ?>
    <a href="<?= APP_BASE ?>/posts/create.php" class="quick-card">
        <span class="quick-card-icon yellow">+</span>
        <span class="quick-card-text">
            <strong>Novo registro</strong>
            <span>Criar uma nova publicação</span>
        </span>
    </a>
    <?php endif; ?>

    <a href="<?= APP_BASE ?>/users/<?= urlencode($user['name']) ?>" class="quick-card">
        <span class="quick-card-icon">ID</span>
        <span class="quick-card-text">
            <strong>Perfil</strong>
            <span>Consultar sua página de usuário</span>
        </span>
    </a>

    <?php if (hasRole('admin')): ?>
    <a href="<?= APP_BASE ?>/admin.php" class="quick-card">
        <span class="quick-card-icon red">AD</span>
        <span class="quick-card-text">
            <strong>Administração</strong>
            <span>Indicadores, usuários e publicações</span>
        </span>
    </a>
    <?php endif; ?>
</div>

<div class="section-kicker">Resumo do sistema</div>

<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-icon">ESP32</span>
        <span class="stat-label">Dispositivos IoT</span>
        <span class="stat-value stat-accent"><?= $totalDevices ?></span>
        <span class="stat-sub"><?= $onlineDevices ?> online nos últimos 30 s</span>
    </div>

    <div class="stat-card">
        <span class="stat-icon">PHP</span>
        <span class="stat-label">Publicações</span>
        <span class="stat-value stat-purple"><?= $totalPosts ?></span>
        <span class="stat-sub">registros no banco MySQL</span>
    </div>

    <div class="stat-card">
        <span class="stat-icon">SQL</span>
        <span class="stat-label">Usuários</span>
        <span class="stat-value stat-blue"><?= $totalUsers ?></span>
        <span class="stat-sub">contas cadastradas no sistema</span>
    </div>

    <div class="stat-card">
        <span class="stat-icon">ACL</span>
        <span class="stat-label">Seu acesso</span>
        <span class="stat-value stat-yellow" style="font-size:1.45rem"><?= ucfirst($user['role']) ?></span>
        <span class="stat-sub">
            <?= match($user['role']) {
                'admin'   => 'permissão administrativa completa',
                'editor'  => 'permissão para criação e edição',
                'visitor' => 'permissão de leitura',
                default   => 'permissão padrão'
            } ?>
        </span>
    </div>
</div>

<div class="card">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap">
        <div>
            <div class="section-kicker" style="margin:0 0 .55rem">Ambiente</div>
            <h2 style="font-family:'Sora',sans-serif;font-size:1.1rem;margin-bottom:.35rem">Servidor em nuvem preparado para IoT</h2>
            <p style="color:var(--t2);max-width:820px;font-size:.92rem">
                Template configurado sem previsão do tempo. A aplicação passa a priorizar a leitura do sensor LDR,
                o envio de dados pelo ESP32, o armazenamento no MySQL e a visualização em dashboard PHP.
            </p>
        </div>
        <a href="<?= APP_BASE ?>/dashboard.php" class="btn btn-primary">Abrir Dashboard</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
