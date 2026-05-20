<?php
// ============================================================
// login.php — Página de login
// Template: Industrial Command Center
// ============================================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . APP_BASE . '/index.php');
    exit;
}

$erros = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['password'] ?? '';

    if (empty($email)) $erros[] = 'Informe o e-mail.';
    if (empty($senha)) $erros[] = 'Informe a senha.';

    if (empty($erros)) {
        $pdo  = getConnection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND active = 1 LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($senha, $user['password'])) {
            loginUser($user);
            $redirect = $_GET['redirect'] ?? (APP_BASE . '/index.php');
            header('Location: ' . $redirect);
            exit;
        }

        $erros[] = 'E-mail ou senha incorretos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= APP_BASE ?>/style.css">
    <script>(function(){var t=localStorage.getItem('theme')||'dark';document.documentElement.setAttribute('data-theme',t);})();</script>
</head>
<body class="auth-body">
    <button class="theme-toggle auth-theme-btn" onclick="toggleTheme()" title="Alternar tema">
        <span class="icon-moon">◐</span><span class="icon-sun">☼</span>
    </button>

    <div class="auth-card">
        <div class="auth-logo">
            <span class="logo-mark">IO</span>
            <span class="logo-text"><?= APP_NAME ?></span>
        </div>

        <h2 class="auth-title">Acesso ao Painel IoT</h2>
        <p class="auth-sub">Entre para acessar o servidor PHP/MySQL e o dashboard do ESP32.</p>

        <?php if (isset($_GET['registered'])): ?>
            <div class="alert alert-success"><span>OK</span><div>Conta criada com sucesso. Faça login para continuar.</div></div>
        <?php endif; ?>

        <?php if ($erros): ?>
            <div class="alert alert-danger">
                <span>!</span>
                <div><?= implode('<br>', array_map('htmlspecialchars', $erros)) ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" class="form-grid" novalidate>
            <div class="form-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email"
                       value="<?= htmlspecialchars($email) ?>"
                       placeholder="usuario@ifsp.edu.br" autocomplete="email" required>
            </div>

            <div class="form-group">
                <label for="password">Senha</label>
                <input type="password" id="password" name="password"
                       placeholder="Informe sua senha" autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Entrar no sistema</button>
        </form>

        <p class="auth-footer">
            Não possui conta? <a href="<?= APP_BASE ?>/register.php">Criar cadastro</a>
        </p>
    </div>

<script>
function toggleTheme(){var h=document.documentElement;var c=h.getAttribute('data-theme')||'dark';var n=c==='dark'?'light':'dark';h.setAttribute('data-theme',n);localStorage.setItem('theme',n);}
</script>
</body>
</html>
