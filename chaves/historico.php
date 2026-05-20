<?php
// ============================================================
// historico.php — Consulta histórica do LDR por período
// Projeto: ESP32 + LDR GPIO 34 + PHP/MySQL
// ============================================================

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireAuth();

$pdo  = getConnection();
$user = currentUser();

$pageTitle  = 'Histórico LDR';
$activeMenu = 'historico';

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function parseDateTimeInput(string $date, string $time, string $fallback): string {
    $date = trim($date);
    $time = trim($time);

    if ($date === '') {
        return $fallback;
    }

    if ($time === '') {
        $time = '00:00';
    }

    $dt = DateTime::createFromFormat('Y-m-d H:i', $date . ' ' . $time);
    if (!$dt) {
        return $fallback;
    }

    return $dt->format('Y-m-d H:i:s');
}

$defaultEnd   = date('Y-m-d H:i:s');
$defaultStart = date('Y-m-d H:i:s', strtotime('-24 hours'));

$deviceId = $_GET['device_id'] ?? 'esp32-01';
$dateIni  = $_GET['date_ini'] ?? date('Y-m-d', strtotime($defaultStart));
$timeIni  = $_GET['time_ini'] ?? date('H:i', strtotime($defaultStart));
$dateFim  = $_GET['date_fim'] ?? date('Y-m-d', strtotime($defaultEnd));
$timeFim  = $_GET['time_fim'] ?? date('H:i', strtotime($defaultEnd));
$limit    = isset($_GET['limit']) ? (int)$_GET['limit'] : 1000;

if ($limit < 10) {
    $limit = 10;
}
if ($limit > 10000) {
    $limit = 10000;
}

$startAt = parseDateTimeInput($dateIni, $timeIni, $defaultStart);
$endAt   = parseDateTimeInput($dateFim, $timeFim, $defaultEnd);

$devices = [];
$rows = [];
$errorMessage = null;

try {
    $devices = $pdo->query('SELECT device_id FROM iot_devices ORDER BY device_id ASC')->fetchAll(PDO::FETCH_COLUMN);

    if (!$devices) {
        $devices = ['esp32-01'];
    }

    if (!in_array($deviceId, $devices, true)) {
        $deviceId = $devices[0];
    }

    $stmt = $pdo->prepare(
        'SELECT
            id,
            device_id,
            button,
            ldr_digital,
            ldr_analog,
            led,
            created_at,
            ROUND((ldr_analog / 4095.0) * 3.3, 3) AS tensao_gpio34_v,
            ROUND((ldr_analog / 4095.0) * 100.0, 2) AS luminosidade_percentual,
            CASE WHEN ldr_digital = 1 THEN "Escuro" ELSE "Claro" END AS estado_luminosidade,
            CASE WHEN led = 1 THEN "Ligado" ELSE "Desligado" END AS estado_led
         FROM iot_readings
         WHERE device_id = :device_id
           AND created_at BETWEEN :start_at AND :end_at
         ORDER BY created_at ASC
         LIMIT ' . $limit
    );

    $stmt->execute([
        ':device_id' => $deviceId,
        ':start_at'  => $startAt,
        ':end_at'    => $endAt,
    ]);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    $errorMessage = $e->getMessage();
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="historico_ldr_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $deviceId) . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, [
        'id',
        'device_id',
        'created_at',
        'ldr_analog',
        'tensao_gpio34_v',
        'luminosidade_percentual',
        'ldr_digital',
        'estado_luminosidade',
        'led',
        'estado_led'
    ], ';');

    foreach ($rows as $row) {
        fputcsv($out, [
            $row['id'],
            $row['device_id'],
            $row['created_at'],
            $row['ldr_analog'],
            $row['tensao_gpio34_v'],
            $row['luminosidade_percentual'],
            $row['ldr_digital'],
            $row['estado_luminosidade'],
            $row['led'],
            $row['estado_led'],
        ], ';');
    }

    fclose($out);
    exit;
}

$total = count($rows);
$ldrValues = array_map(fn($r) => (int)$r['ldr_analog'], $rows);
$avgLdr = $total ? array_sum($ldrValues) / $total : 0;
$minLdr = $total ? min($ldrValues) : 0;
$maxLdr = $total ? max($ldrValues) : 0;
$avgVoltage = ($avgLdr / 4095.0) * 3.3;
$avgPercent = ($avgLdr / 4095.0) * 100.0;
$darkCount = 0;
$clearCount = 0;

foreach ($rows as $row) {
    if ((int)$row['ldr_digital'] === 1) {
        $darkCount++;
    } else {
        $clearCount++;
    }
}

$chartData = array_map(function ($row) {
    return [
        'time' => date('H:i:s', strtotime($row['created_at'])),
        'created_at' => $row['created_at'],
        'ldr_analog' => (int)$row['ldr_analog'],
        'percent' => (float)$row['luminosidade_percentual'],
        'voltage' => (float)$row['tensao_gpio34_v'],
    ];
}, $rows);

require_once __DIR__ . '/includes/header.php';
?>

<style>
.history-shell { display: grid; gap: 1.2rem; }
.history-header {
    background: var(--card);
    border: 1px solid var(--border-soft);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    padding: 1.35rem;
    border-left: 5px solid var(--accent);
}
.history-header h1 {
    font-family: 'Sora', sans-serif;
    color: var(--t1);
    font-size: 1.45rem;
    line-height: 1.1;
    margin-bottom: .35rem;
}
.history-header p { color: var(--t2); font-size: .92rem; max-width: 850px; }
.filter-card {
    background: var(--card);
    border: 1px solid var(--border-soft);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    padding: 1.15rem;
}
.filter-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(120px, 1fr));
    gap: .85rem;
    align-items: end;
}
.form-field { display: flex; flex-direction: column; gap: .35rem; }
.form-field label {
    color: var(--t3);
    font-size: .68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .08em;
}
.form-field input,
.form-field select {
    width: 100%;
    outline: none;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: .68rem .75rem;
    color: var(--t1);
    font: inherit;
    font-size: .88rem;
}
.form-field input:focus,
.form-field select:focus { border-color: var(--accent); box-shadow: 0 0 0 4px var(--accent-dim); }
.actions-row { display: flex; gap: .65rem; flex-wrap: wrap; }
.summary-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 1rem; }
.summary-card {
    background: var(--card);
    border: 1px solid var(--border-soft);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    padding: 1rem;
    min-height: 120px;
}
.summary-label { color: var(--t3); font-size: .68rem; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; }
.summary-value { font-family: 'Sora', sans-serif; color: var(--t1); font-size: 1.75rem; font-weight: 800; margin-top: .55rem; line-height: 1; }
.summary-sub { color: var(--t2); font-size: .8rem; margin-top: .55rem; }
.chart-card, .table-card {
    background: var(--card);
    border: 1px solid var(--border-soft);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    padding: 1.15rem;
}
.card-title { display: flex; justify-content: space-between; gap: 1rem; align-items: center; margin-bottom: .9rem; }
.card-title h2 { font-family: 'Sora', sans-serif; color: var(--t1); font-size: 1rem; }
.card-title span { color: var(--t3); font-size: .78rem; font-weight: 700; }
.chart-wrap { height: 330px; background: var(--surface); border: 1px solid var(--border-soft); border-radius: var(--radius-sm); padding: .8rem; }
#historyChart { width: 100%; height: 100%; display: block; }
.table-scroll { overflow: auto; max-height: 540px; border: 1px solid var(--border-soft); border-radius: var(--radius-sm); }
table.history-table { width: 100%; border-collapse: collapse; min-width: 920px; }
.history-table th { position: sticky; top: 0; background: var(--surface); z-index: 1; padding: .72rem .8rem; color: var(--t3); text-align: left; font-size: .68rem; text-transform: uppercase; letter-spacing: .08em; border-bottom: 1px solid var(--border-soft); }
.history-table td { padding: .72rem .8rem; color: var(--t2); border-bottom: 1px solid var(--border-soft); font-size: .86rem; }
.history-table tr:hover td { background: var(--card-hover); }
.badge-state { display: inline-flex; align-items: center; padding: .22rem .55rem; border-radius: var(--radius-sm); font-size: .72rem; font-weight: 800; }
.badge-dark { background: var(--yellow-dim); color: var(--yellow); }
.badge-clear { background: var(--blue-dim); color: var(--blue); }
.badge-on { background: var(--green-dim); color: var(--green); }
.badge-off { background: var(--border-soft); color: var(--t3); }
.empty-box { padding: 2rem; color: var(--t3); text-align: center; }
.error-box { padding: 1rem; border-radius: var(--radius-sm); color: var(--red); background: var(--red-dim); border: 1px solid color-mix(in srgb, var(--red) 28%, transparent); }
@media (max-width: 1100px) {
    .filter-grid { grid-template-columns: repeat(3, 1fr); }
    .summary-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 640px) {
    .filter-grid, .summary-grid { grid-template-columns: 1fr; }
}
</style>

<div class="history-shell">
    <div class="history-header">
        <h1>Histórico de leituras do LDR</h1>
        <p>
            Consulta das leituras gravadas na tabela <strong>iot_readings</strong>. Use os filtros para analisar períodos específicos,
            exportar CSV e validar o comportamento do sensor no GPIO 34.
        </p>
    </div>

    <?php if ($errorMessage): ?>
        <div class="error-box">
            <strong>Erro ao consultar histórico:</strong> <?= h($errorMessage) ?>
        </div>
    <?php endif; ?>

    <form method="get" class="filter-card">
        <div class="filter-grid">
            <div class="form-field">
                <label for="device_id">Dispositivo</label>
                <select id="device_id" name="device_id">
                    <?php foreach ($devices as $dev): ?>
                        <option value="<?= h($dev) ?>" <?= $dev === $deviceId ? 'selected' : '' ?>><?= h($dev) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-field">
                <label for="date_ini">Data inicial</label>
                <input type="date" id="date_ini" name="date_ini" value="<?= h($dateIni) ?>">
            </div>

            <div class="form-field">
                <label for="time_ini">Hora inicial</label>
                <input type="time" id="time_ini" name="time_ini" value="<?= h($timeIni) ?>">
            </div>

            <div class="form-field">
                <label for="date_fim">Data final</label>
                <input type="date" id="date_fim" name="date_fim" value="<?= h($dateFim) ?>">
            </div>

            <div class="form-field">
                <label for="time_fim">Hora final</label>
                <input type="time" id="time_fim" name="time_fim" value="<?= h($timeFim) ?>">
            </div>

            <div class="form-field">
                <label for="limit">Limite</label>
                <input type="number" id="limit" name="limit" min="10" max="10000" step="10" value="<?= h($limit) ?>">
            </div>
        </div>

        <div class="actions-row" style="margin-top:1rem">
            <button type="submit" class="btn btn-primary">Consultar período</button>
            <a class="btn btn-secondary" href="?device_id=<?= urlencode($deviceId) ?>&date_ini=<?= urlencode($dateIni) ?>&time_ini=<?= urlencode($timeIni) ?>&date_fim=<?= urlencode($dateFim) ?>&time_fim=<?= urlencode($timeFim) ?>&limit=<?= urlencode((string)$limit) ?>&export=csv">Exportar CSV</a>
            <a class="btn btn-ghost" href="<?= APP_BASE ?>/dashboard.php">Voltar ao dashboard</a>
        </div>
    </form>

    <div class="summary-grid">
        <div class="summary-card">
            <div class="summary-label">Amostras</div>
            <div class="summary-value"><?= number_format($total, 0, ',', '.') ?></div>
            <div class="summary-sub">registros encontrados</div>
        </div>

        <div class="summary-card">
            <div class="summary-label">LDR médio</div>
            <div class="summary-value"><?= number_format($avgLdr, 0, ',', '.') ?></div>
            <div class="summary-sub">faixa ADC 0 a 4095</div>
        </div>

        <div class="summary-card">
            <div class="summary-label">Tensão média</div>
            <div class="summary-value"><?= number_format($avgVoltage, 3, ',', '.') ?> V</div>
            <div class="summary-sub">estimativa no GPIO 34</div>
        </div>

        <div class="summary-card">
            <div class="summary-label">Luminosidade média</div>
            <div class="summary-value"><?= number_format($avgPercent, 1, ',', '.') ?>%</div>
            <div class="summary-sub">percentual calculado</div>
        </div>

        <div class="summary-card">
            <div class="summary-label">Claro / Escuro</div>
            <div class="summary-value" style="font-size:1.3rem"><?= $clearCount ?> / <?= $darkCount ?></div>
            <div class="summary-sub">amostras por estado digital</div>
        </div>
    </div>

    <div class="chart-card">
        <div class="card-title">
            <h2>Tendência do LDR no período</h2>
            <span><?= h($startAt) ?> até <?= h($endAt) ?></span>
        </div>
        <div class="chart-wrap">
            <canvas id="historyChart"></canvas>
        </div>
    </div>

    <div class="table-card">
        <div class="card-title">
            <h2>Registros do período</h2>
            <span>ordenado por data/hora crescente</span>
        </div>

        <?php if (!$rows): ?>
            <div class="empty-box">Nenhuma leitura encontrada para o período selecionado.</div>
        <?php else: ?>
            <div class="table-scroll">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Data/hora</th>
                            <th>Dispositivo</th>
                            <th>ADC GPIO 34</th>
                            <th>Tensão (V)</th>
                            <th>Luminosidade (%)</th>
                            <th>Estado LDR</th>
                            <th>LED</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach (array_reverse($rows) as $row): ?>
                        <tr>
                            <td><?= h($row['id']) ?></td>
                            <td><?= h($row['created_at']) ?></td>
                            <td><?= h($row['device_id']) ?></td>
                            <td><strong><?= h($row['ldr_analog']) ?></strong></td>
                            <td><?= number_format((float)$row['tensao_gpio34_v'], 3, ',', '.') ?></td>
                            <td><?= number_format((float)$row['luminosidade_percentual'], 2, ',', '.') ?></td>
                            <td>
                                <?php if ((int)$row['ldr_digital'] === 1): ?>
                                    <span class="badge-state badge-dark">Escuro</span>
                                <?php else: ?>
                                    <span class="badge-state badge-clear">Claro</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int)$row['led'] === 1): ?>
                                    <span class="badge-state badge-on">Ligado</span>
                                <?php else: ?>
                                    <span class="badge-state badge-off">Desligado</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
const chartData = <?= json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const canvas = document.getElementById('historyChart');
const ctx = canvas.getContext('2d');

function resizeCanvas() {
    const rect = canvas.parentElement.getBoundingClientRect();
    const dpr = window.devicePixelRatio || 1;
    canvas.width = Math.max(300, Math.floor(rect.width * dpr));
    canvas.height = Math.max(220, Math.floor(rect.height * dpr));
    canvas.style.width = rect.width + 'px';
    canvas.style.height = rect.height + 'px';
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    drawChart();
}

function cssVar(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
}

function drawChart() {
    const rect = canvas.getBoundingClientRect();
    const w = rect.width;
    const h = rect.height;
    ctx.clearRect(0, 0, w, h);

    const pad = { left: 54, right: 18, top: 18, bottom: 42 };
    const plotW = w - pad.left - pad.right;
    const plotH = h - pad.top - pad.bottom;

    ctx.font = '12px system-ui, sans-serif';
    ctx.lineWidth = 1;
    ctx.strokeStyle = cssVar('--border-soft') || '#d1d5db';
    ctx.fillStyle = cssVar('--t3') || '#64748b';

    for (let i = 0; i <= 4; i++) {
        const y = pad.top + (plotH / 4) * i;
        ctx.beginPath();
        ctx.moveTo(pad.left, y);
        ctx.lineTo(w - pad.right, y);
        ctx.stroke();

        const value = Math.round(4095 - (4095 / 4) * i);
        ctx.fillText(String(value), 8, y + 4);
    }

    ctx.strokeStyle = cssVar('--border') || '#cbd5e1';
    ctx.beginPath();
    ctx.moveTo(pad.left, pad.top);
    ctx.lineTo(pad.left, h - pad.bottom);
    ctx.lineTo(w - pad.right, h - pad.bottom);
    ctx.stroke();

    if (!chartData.length) {
        ctx.fillStyle = cssVar('--t3') || '#64748b';
        ctx.textAlign = 'center';
        ctx.fillText('Sem dados no período selecionado', w / 2, h / 2);
        ctx.textAlign = 'left';
        return;
    }

    const xFor = (index) => {
        if (chartData.length === 1) return pad.left + plotW / 2;
        return pad.left + (index / (chartData.length - 1)) * plotW;
    };

    const yFor = (value) => pad.top + plotH - (Math.max(0, Math.min(4095, value)) / 4095) * plotH;

    const accent = cssVar('--accent') || '#0369a1';
    const accent2 = cssVar('--accent-2') || '#0f766e';
    const gradient = ctx.createLinearGradient(pad.left, 0, w - pad.right, 0);
    gradient.addColorStop(0, accent);
    gradient.addColorStop(1, accent2);

    ctx.strokeStyle = gradient;
    ctx.lineWidth = 2.5;
    ctx.beginPath();

    chartData.forEach((p, i) => {
        const x = xFor(i);
        const y = yFor(Number(p.ldr_analog || 0));
        if (i === 0) ctx.moveTo(x, y);
        else ctx.lineTo(x, y);
    });

    ctx.stroke();

    ctx.fillStyle = accent;
    chartData.forEach((p, i) => {
        if (chartData.length > 80 && i % Math.ceil(chartData.length / 80) !== 0) return;
        const x = xFor(i);
        const y = yFor(Number(p.ldr_analog || 0));
        ctx.beginPath();
        ctx.arc(x, y, 2.4, 0, Math.PI * 2);
        ctx.fill();
    });

    ctx.fillStyle = cssVar('--t3') || '#64748b';
    ctx.textAlign = 'left';
    ctx.fillText(chartData[0].time, pad.left, h - 16);
    ctx.textAlign = 'right';
    ctx.fillText(chartData[chartData.length - 1].time, w - pad.right, h - 16);
    ctx.textAlign = 'left';
}

window.addEventListener('resize', resizeCanvas);
resizeCanvas();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
