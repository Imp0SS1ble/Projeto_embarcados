<?php
// ============================================================
// weather.php — Módulo removido
// A previsão do tempo foi retirada do template.
// ============================================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireAuth();

header('Location: ' . APP_BASE . '/dashboard.php');
exit;
