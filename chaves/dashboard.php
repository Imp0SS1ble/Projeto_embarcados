<?php
// ============================================================
// dashboard.php — Painel operacional ESP32 + LDR + LED GPIO 5
// Template: Industrial Command Center
// ============================================================

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireAuth();

$pdo      = getConnection();
$user     = currentUser();
$deviceId = $_GET['device'] ?? 'esp32-01';

$devices = $pdo->query("SELECT device_id, last_seen FROM iot_devices ORDER BY device_id")->fetchAll();

$deviceStmt = $pdo->prepare('SELECT * FROM iot_devices WHERE device_id = ?');
$deviceStmt->execute([$deviceId]);
$device = $deviceStmt->fetch();

$pageTitle  = 'Dashboard IoT';
$activeMenu = 'dashboard';

require_once __DIR__ . '/includes/header.php';
?>

<style>
/* ============================================================
   Dashboard IoT — Console operacional
   ============================================================ */
.ops-shell { display: grid; gap: 1.2rem; }
.ops-hero {
    position: relative;
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 1rem;
    align-items: center;
    padding: 1.5rem;
    background:
        linear-gradient(135deg, color-mix(in srgb, var(--card) 90%, var(--accent) 10%), var(--card)),
        repeating-linear-gradient(90deg, transparent 0 24px, rgba(148,163,184,.08) 24px 25px);
    border: 1px solid color-mix(in srgb, var(--accent) 25%, var(--border-soft));
    border-left: 5px solid var(--accent);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
}
.ops-hero::after {
    content: 'ESP32';
    position: absolute;
    right: 1.2rem;
    bottom: -.9rem;
    font-family: 'Sora', sans-serif;
    font-size: 4rem;
    font-weight: 800;
    letter-spacing: -.08em;
    color: var(--accent);
    opacity: .07;
    pointer-events: none;
}
.ops-title { position: relative; z-index: 1; }
.ops-title span { display: inline-block; margin-bottom: .5rem; color: var(--accent); font-size: .72rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
.ops-title h1 { font-family:'Sora',sans-serif; font-size: clamp(1.35rem, 3vw, 2.1rem); line-height: 1.05; letter-spacing: -.05em; color: var(--t1); margin-bottom: .4rem; }
.ops-title p { color: var(--t2); max-width: 720px; font-size: .92rem; }
.ops-tools { position: relative; z-index: 1; display: flex; align-items: center; gap: .7rem; flex-wrap: wrap; justify-content: flex-end; }
.ops-select {
    min-width: 170px;
    background: var(--surface);
    color: var(--t1);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: .66rem .8rem;
    outline: none;
    font-weight: 700;
}
.ops-status {
    display: inline-flex;
    align-items: center;
    gap: .5rem;
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: .62rem .8rem;
    background: var(--surface);
    color: var(--t2);
    font-size: .78rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .06em;
}
.ops-status::before { content:''; width:9px; height:9px; border-radius:999px; background: currentColor; box-shadow: 0 0 0 5px color-mix(in srgb, currentColor 12%, transparent); }
.ops-status.online { color: var(--green); border-color: color-mix(in srgb, var(--green) 32%, var(--border)); }
.ops-status.offline { color: var(--red); border-color: color-mix(in srgb, var(--red) 32%, var(--border)); }
.ops-grid { display: grid; grid-template-columns: repeat(12, 1fr); gap: 1rem; }
.ops-card {
    background: var(--card);
    border: 1px solid var(--border-soft);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    padding: 1.15rem;
    position: relative;
    overflow: hidden;
}
.ops-card::before { content:''; position:absolute; inset:0 0 auto 0; height:3px; background: linear-gradient(90deg, var(--accent), var(--accent-2)); opacity:.82; }
.ops-card.metric { min-height: 154px; display: flex; flex-direction: column; justify-content: space-between; }
.ops-label { color: var(--t3); font-size: .68rem; font-weight: 800; text-transform: uppercase; letter-spacing: .12em; }
.ops-value { font-family:'Sora',sans-serif; color: var(--t1); font-size: 2rem; font-weight: 800; letter-spacing: -.04em; line-height: 1; margin-top: .7rem; }
.ops-sub { color: var(--t2); font-size: .82rem; margin-top: .6rem; }
.ops-metric-3 { grid-column: span 3; }
.ops-metric-4 { grid-column: span 4; }
.ops-metric-5 { grid-column: span 5; }
.ops-panel-main { grid-column: span 8; }
.ops-panel-side { grid-column: span 4; }
.ops-panel-title { display:flex; justify-content:space-between; align-items:center; gap:1rem; margin-bottom: 1rem; }
.ops-panel-title h3 { font-family:'Sora',sans-serif; font-size:.98rem; font-weight:800; color:var(--t1); }
.ops-panel-title span { color:var(--t3); font-size:.75rem; font-weight:700; }
.lux-bar { height: 22px; background: var(--surface); border:1px solid var(--border-soft); border-radius: 999px; overflow:hidden; margin-top:1rem; }
.lux-fill { height:100%; width:0%; background: linear-gradient(90deg, #1e293b, var(--accent), var(--yellow)); transition: width .35s ease; }
.io-state { display:flex; align-items:center; gap:.7rem; }
.io-badge { display:inline-flex; align-items:center; justify-content:center; min-width:78px; padding:.34rem .58rem; border-radius:var(--radius-sm); font-size:.75rem; font-weight:800; text-transform:uppercase; letter-spacing:.06em; }
.io-badge.on { background: var(--yellow-dim); color: var(--yellow); }
.io-badge.off { background: var(--border-soft); color: var(--t3); }
.io-badge.ok { background: var(--green-dim); color: var(--green); }
.io-badge.fail { background: var(--red-dim); color: var(--red); }
.command-stack { display:grid; gap:.75rem; }
.command-row { display:flex; justify-content:space-between; align-items:center; gap:1rem; padding:.9rem; background:var(--surface); border:1px solid var(--border-soft); border-radius:var(--radius-sm); }
.command-row strong { display:block; color:var(--t1); font-size:.88rem; }
.command-row span { color:var(--t3); font-size:.76rem; }
.switch { position:relative; display:inline-block; width:58px; height:32px; flex-shrink:0; }
.switch input { opacity:0; width:0; height:0; }
.slider { position:absolute; inset:0; cursor:pointer; background:var(--border); border-radius:999px; transition:.25s; }
.slider::before { content:''; position:absolute; width:24px; height:24px; left:4px; top:4px; background:#fff; border-radius:999px; box-shadow:0 3px 10px rgba(0,0,0,.25); transition:.25s; }
.switch input:checked + .slider { background:linear-gradient(135deg,var(--accent),var(--accent-2)); }
.switch input:checked + .slider::before { transform:translateX(26px); }
.command-buttons { display:grid; grid-template-columns:1fr 1fr; gap:.7rem; }
.chart-box { height:260px; background:var(--surface); border:1px solid var(--border-soft); border-radius:var(--radius-sm); padding:.75rem; }
#luminosityCanvas { width:100%; height:100%; }
.event-stream { display:grid; gap:.55rem; max-height:260px; overflow-y:auto; padding-right:.25rem; }
.event-item { display:flex; align-items:flex-start; gap:.65rem; padding:.7rem; background:var(--surface); border:1px solid var(--border-soft); border-radius:var(--radius-sm); color:var(--t2); font-size:.82rem; }
.event-dot { width:9px; height:9px; border-radius:999px; margin-top:.35rem; flex-shrink:0; background:var(--accent); box-shadow:0 0 0 5px var(--accent-dim); }
.event-time { margin-left:auto; white-space:nowrap; color:var(--t3); font-size:.72rem; }
.api-console { font-family:'Consolas','Fira Code',monospace; background:#020617; color:#cbd5e1; border:1px solid #1e293b; border-radius:var(--radius-sm); padding:1rem; overflow-x:auto; line-height:1.65; font-size:.78rem; }
.api-console .m { color:#22d3ee; font-weight:800; }
.api-console .u { color:#93c5fd; }
.api-console .c { color:#64748b; }
@media (max-width: 1120px) { .ops-metric-3, .ops-metric-4 { grid-column: span 6; } .ops-panel-main, .ops-panel-side { grid-column: span 12; } }
@media (max-width: 720px) { .ops-hero { grid-template-columns:1fr; } .ops-tools { justify-content:flex-start; } .ops-metric-3, .ops-metric-4, .ops-metric-5 { grid-column: span 12; } .command-buttons { grid-template-columns:1fr; } }
</style>

<div class="ops-shell">
    <section class="ops-hero">
        <div class="ops-title">
            <span>Servidor em nuvem · Apache · PHP · MySQL</span>
            <h1>Console Operacional do Sensor LDR</h1>
            <p>Supervisão da leitura analógica do GPIO 34, comunicação HTTP do ESP32 e acionamento do LED externo no GPIO 5.</p>
        </div>

        <div class="ops-tools">
            <span id="statusPill" class="ops-status offline">Aguardando</span>
            <select id="deviceSelect" class="ops-select" onchange="changeDevice(this.value)">
                <?php foreach ($devices as $d): ?>
                    <option value="<?= htmlspecialchars($d['device_id']) ?>" <?= $d['device_id'] === $deviceId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($d['device_id']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </section>

    <section class="ops-grid">
        <article class="ops-card metric ops-metric-3">
            <div>
                <div class="ops-label">Estado lógico calculado</div>
                <div id="ldrDigitalText" class="ops-value">—</div>
                <div id="ldrDigitalSub" class="ops-sub">Aguardando leitura do módulo LDR</div>
            </div>
        </article>

        <article class="ops-card metric ops-metric-3">
            <div>
                <div class="ops-label">Leitura analógica GPIO 34</div>
                <div id="ldrAnalogText" class="ops-value">—</div>
                <div class="ops-sub">ADC1 do ESP32: GPIO 34, faixa 0 a 4095</div>
            </div>
        </article>

        <article class="ops-card metric ops-metric-3">
            <div>
                <div class="ops-label">LED GPIO 5</div>
                <div id="ledText" class="ops-value">—</div>
                <div id="ledSub" class="ops-sub">Estado da saída digital</div>
            </div>
        </article>

        <article class="ops-card metric ops-metric-3">
            <div>
                <div class="ops-label">Último pacote</div>
                <div id="lastSeenText" class="ops-value" style="font-size:1.45rem">—</div>
                <div class="ops-sub">Atualização recebida pela API PHP</div>
            </div>
        </article>

        <article class="ops-card ops-panel-main">
            <div class="ops-panel-title">
                <h3>Luminosidade estimada</h3>
                <span id="luminosityClass">Sem classificação</span>
            </div>

            <div class="ops-value" id="luminosityPercent">—%</div>
            <div class="ops-sub">Percentual calculado a partir da leitura analógica do GPIO 34.</div>
            <div class="lux-bar"><div id="luminosityFill" class="lux-fill"></div></div>
        </article>

        <aside class="ops-card ops-panel-side">
            <div class="ops-panel-title">
                <h3>Comando de saída</h3>
                <span id="cmdStatus">Sem comando pendente</span>
            </div>

            <div class="command-stack">
                <div class="command-row">
                    <div>
                        <strong>LED GPIO 5</strong>
                        <span>Comando enviado para fila `iot_commands`</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="ledToggle" onchange="sendCommand('led', this.checked ? 1 : 0)">
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="command-buttons">
                    <button class="btn btn-primary" onclick="sendCommand('led', 1)">Ligar</button>
                    <button class="btn btn-secondary" onclick="sendCommand('led', 0)">Desligar</button>
                </div>
            </div>
        </aside>

        <article class="ops-card ops-panel-main">
            <div class="ops-panel-title">
                <h3>Tendência da porta GPIO 34</h3>
                <span>últimas 40 amostras ADC do navegador</span>
            </div>
            <div class="chart-box"><canvas id="luminosityCanvas"></canvas></div>
        </article>

        <aside class="ops-card ops-panel-side">
            <div class="ops-panel-title">
                <h3>Eventos</h3>
                <span>tempo real</span>
            </div>
            <div id="logList" class="event-stream">
                <div class="event-item">Nenhum evento registrado ainda.</div>
            </div>
        </aside>

        <article class="ops-card" style="grid-column: span 12">
            <div class="ops-panel-title">
                <h3>Referência da API</h3>
                <span>formato esperado pelo ESP32</span>
            </div>
            <div class="api-console"><span class="c">// ESP32 → servidor</span>
<span class="m">POST</span> <span class="u"><?= htmlspecialchars(rtrim($_SERVER['HTTP_HOST'] ?? 'seu-servidor.com', '/')) ?>/api/device.php</span>
Content-Type: application/json

{
  "device_id": "esp32-01",
  "ldr_digital": 1,
  "ldr_analog": 2870,
  "ldr_adc": 2870,
  "ldr_voltage": 2.31,
  "led": 1,
  "button": 1
}

<span class="c">// Dashboard → consulta</span>
<span class="m">GET</span> <span class="u"><?= htmlspecialchars(rtrim($_SERVER['HTTP_HOST'] ?? 'seu-servidor.com', '/')) ?>/api/device.php?device_id=esp32-01</span></div>
        </article>
    </section>
</div>

<script>
const API_BASE = <?= json_encode(APP_BASE . '/api') ?>;
let deviceId = <?= json_encode($deviceId) ?>;

let prevState = { ldrDigital: -1, adc34: -1, led: -1, online: null };
let logItems = [];
let gpio34History = [];

function pickNumber(...values) {
    for (const value of values) {
        if (value === undefined || value === null || value === '') continue;
        const n = Number(value);
        if (Number.isFinite(n)) return n;
    }
    return 0;
}

async function poll() {
    try {
        const res = await fetch(`${API_BASE}/device.php?device_id=${encodeURIComponent(deviceId)}`);
        const data = await res.json();
        updateUI(data);
    } catch (error) {
        setOffline();
    }
}

function updateUI(data) {
    const online = !!data.online;

    // Aceita tanto o padrão antigo do site quanto o padrão novo do firmware.
    const adc34 = pickNumber(data.ldr_analog, data.ldr_adc, data.gpio34, data.adc34, data.analog, data.adc);
    const ldrDigital = pickNumber(data.ldr_digital, data.dark, data.button);
    const led = pickNumber(data.led);
    const lastSeen = data.last_seen ?? null;

    updateStatus(online);
    updateLdrDigital(ldrDigital);
    updateLdrAnalog(adc34);
    updateLuminosity(adc34, data.luminosity);
    updateLed(led);
    updateLastSeen(lastSeen);
    registerChanges(ldrDigital, led, online);

    prevState = { ldrDigital, adc34, led, online };
}

function updateStatus(online) {
    const pill = document.getElementById('statusPill');
    pill.className = `ops-status ${online ? 'online' : 'offline'}`;
    pill.textContent = online ? 'Online' : 'Offline';
}

function updateLdrDigital(value) {
    const text = document.getElementById('ldrDigitalText');
    const sub = document.getElementById('ldrDigitalSub');

    if (value === 1) {
        text.textContent = 'Escuro';
        text.style.color = 'var(--yellow)';
        sub.textContent = 'D0 indica baixa luminosidade';
    } else {
        text.textContent = 'Claro';
        text.style.color = 'var(--accent)';
        sub.textContent = 'D0 indica presença de luz';
    }
}

function updateLdrAnalog(value) {
    document.getElementById('ldrAnalogText').textContent = Number.isFinite(value) ? value : '—';
}

function updateLuminosity(adc34, percentFromApi = null) {
    let percent = pickNumber(percentFromApi);

    if (percentFromApi === undefined || percentFromApi === null || percentFromApi === '') {
        percent = Math.round((adc34 / 4095) * 100);
    }

    percent = Math.min(100, Math.max(0, percent));

    document.getElementById('luminosityPercent').textContent = `${percent}%`;
    document.getElementById('luminosityFill').style.width = `${percent}%`;

    const classification = document.getElementById('luminosityClass');
    if (percent < 25) classification.textContent = 'Ambiente escuro';
    else if (percent < 60) classification.textContent = 'Luminosidade intermediária';
    else classification.textContent = 'Ambiente claro';

    // O gráfico deve representar a leitura real do GPIO 34, de 0 a 4095.
    gpio34History.push(adc34);
    if (gpio34History.length > 40) gpio34History.shift();
    drawLuminosityChart();
}

function updateLed(value) {
    const text = document.getElementById('ledText');
    const sub = document.getElementById('ledSub');

    if (value === 1) {
        text.textContent = 'Ligado';
        text.style.color = 'var(--yellow)';
        sub.textContent = 'GPIO 5 em nível lógico alto';
    } else {
        text.textContent = 'Desligado';
        text.style.color = 'var(--t3)';
        sub.textContent = 'GPIO 5 em nível lógico baixo';
    }

    document.getElementById('ledToggle').checked = !!value;
}

function updateLastSeen(lastSeen) {
    const el = document.getElementById('lastSeenText');
    if (!lastSeen) { el.textContent = '—'; return; }
    const date = new Date(String(lastSeen).replace(' ', 'T'));
    el.textContent = isNaN(date.getTime()) ? lastSeen : date.toLocaleTimeString('pt-BR');
}

function setOffline() {
    const pill = document.getElementById('statusPill');
    pill.className = 'ops-status offline';
    pill.textContent = 'Sem resposta';

    if (prevState.online !== false) addLog('Falha na comunicação com a API', 'var(--red)');
    prevState.online = false;
}

async function sendCommand(command, value) {
    const statusEl = document.getElementById('cmdStatus');
    statusEl.textContent = 'Enviando...';

    try {
        const res = await fetch(`${API_BASE}/command.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ device_id: deviceId, command, value })
        });

        const data = await res.json();
        if (data.status === 'queued') {
            statusEl.textContent = `Comando: ${command} = ${value}`;
            addLog(value ? 'Comando enviado: ligar LED' : 'Comando enviado: desligar LED', value ? 'var(--yellow)' : 'var(--t3)');
        } else {
            statusEl.textContent = `Erro: ${data.error ?? 'resposta inválida'}`;
            addLog('Erro ao registrar comando', 'var(--red)');
        }
    } catch (error) {
        statusEl.textContent = 'Falha no envio';
        addLog('Erro de comunicação ao enviar comando', 'var(--red)');
    }
}

function registerChanges(ldrDigital, led, online) {
    if (prevState.online !== online) addLog(online ? 'ESP32 conectado' : 'ESP32 offline', online ? 'var(--green)' : 'var(--red)');
    if (prevState.ldrDigital !== -1 && prevState.ldrDigital !== ldrDigital) addLog(ldrDigital ? 'LDR detectou baixa luz' : 'LDR detectou ambiente claro', ldrDigital ? 'var(--yellow)' : 'var(--accent)');
    if (prevState.led !== -1 && prevState.led !== led) addLog(led ? 'LED GPIO 5 ligado' : 'LED GPIO 5 desligado', led ? 'var(--yellow)' : 'var(--t3)');
}

function addLog(message, color) {
    const now = new Date().toLocaleTimeString('pt-BR');
    logItems.unshift({ message, color, time: now });
    if (logItems.length > 24) logItems.pop();

    document.getElementById('logList').innerHTML = logItems.map(item => `
        <div class="event-item">
            <span class="event-dot" style="background:${item.color};box-shadow:0 0 0 5px color-mix(in srgb, ${item.color} 14%, transparent)"></span>
            <span>${item.message}</span>
            <span class="event-time">${item.time}</span>
        </div>
    `).join('');
}

function drawLuminosityChart() {
    const canvas = document.getElementById('luminosityCanvas');
    const parent = canvas.parentElement;
    canvas.width = Math.max(280, parent.clientWidth - 20);
    canvas.height = Math.max(190, parent.clientHeight - 20);

    const ctx = canvas.getContext('2d');
    const w = canvas.width;
    const h = canvas.height;
    ctx.clearRect(0, 0, w, h);

    const padL = 36;
    const padR = 10;
    const padT = 10;
    const padB = 22;
    const plotW = w - padL - padR;
    const plotH = h - padT - padB;

    ctx.strokeStyle = 'rgba(148, 163, 184, 0.22)';
    ctx.fillStyle = 'rgba(148, 163, 184, 0.86)';
    ctx.lineWidth = 1;
    ctx.font = '11px Arial';

    for (let i = 0; i <= 4; i++) {
        const adcLabel = 4095 - Math.round((4095 / 4) * i);
        const y = padT + (plotH / 4) * i;
        ctx.beginPath();
        ctx.moveTo(padL, y);
        ctx.lineTo(w - padR, y);
        ctx.stroke();
        ctx.fillText(String(adcLabel), 2, y + 4);
    }

    if (gpio34History.length < 2) {
        ctx.fillText('Aguardando pelo menos 2 amostras do GPIO 34...', padL, padT + 24);
        return;
    }

    const stepX = plotW / (gpio34History.length - 1);
    const gradient = ctx.createLinearGradient(padL, 0, w - padR, 0);
    gradient.addColorStop(0, '#22d3ee');
    gradient.addColorStop(1, '#fbbf24');

    ctx.beginPath();
    ctx.lineWidth = 3;
    ctx.strokeStyle = gradient;

    gpio34History.forEach((value, index) => {
        const adc = Math.min(4095, Math.max(0, Number(value) || 0));
        const x = padL + index * stepX;
        const y = padT + plotH - (adc / 4095) * plotH;
        if (index === 0) ctx.moveTo(x, y);
        else ctx.lineTo(x, y);
    });

    ctx.stroke();
}

function changeDevice(id) {
    deviceId = id;
    prevState = { ldrDigital: -1, adc34: -1, led: -1, online: null };
    gpio34History = [];
    addLog(`Dispositivo selecionado: ${id}`, 'var(--blue)');
    const url = new URL(window.location);
    url.searchParams.set('device', id);
    window.history.replaceState({}, '', url);
    poll();
}

poll();
setInterval(poll, 1000);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
