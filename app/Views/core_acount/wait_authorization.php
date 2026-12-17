<?php
//posme:2026-12-16
// Pantalla de espera: el USUARIO ya digito su clave y espera que el administrador autorice el ingreso
// (CORE_AUTHENTICATE_BY_EMAIL = true). Consulta el estado cada 5 segundos; al autorizarse entra solo.
// Misma paleta y componentes que core_acount/review_authorization.php.
// Variables: $nickname, $companyName, $vence, $urlStatus, $urlCancel, $urlLogin
$nickname    = isset($nickname) ? $nickname : "";
$companyName = isset($companyName) ? $companyName : "";
$vence       = isset($vence) ? $vence : "";
$urlStatus   = isset($urlStatus) ? $urlStatus : "";
$urlCancel   = isset($urlCancel) ? $urlCancel : "";
$urlLogin    = isset($urlLogin) ? $urlLogin : "";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#00628e">
    <title>::posMe:: Esperando autorización</title>

    <link rel="shortcut icon" href="<?php echo APP_URL_RESOURCE_CSS_JS; ?>/resource/theme-remark/assets/images/favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Manrope:wght@600;700;800&display=swap">

    <style>
        :root {
            --brand:        #00628e;
            --brand-deep:   #003a55;
            --accent:       #3fae55;
            --bg:           #f3f6f8;
            --surface:      #ffffff;
            --fg:           #14232c;
            --muted:        #5d6f7a;
            --line:         #d9e2e8;
            --field:        #f7fafb;
            --danger:       #c8372d;
            --danger-soft:  #fdecea;
            --ok-soft:      #e7f6ea;
            --font-display: "Manrope", system-ui, -apple-system, "Segoe UI", sans-serif;
            --font-body:    "Inter", system-ui, -apple-system, "Segoe UI", sans-serif;
            --radius:       12px;
        }

        * { box-sizing: border-box; }
        html, body { margin: 0; }
        body { background: var(--bg); color: var(--fg); font-family: var(--font-body); font-size: 15px; line-height: 1.5; min-height: 100vh; }
        [hidden] { display: none !important; }

        .top {
            color: #fff; background: radial-gradient(120% 90% at 0% 0%, var(--brand) 0%, var(--brand-deep) 70%);
            padding: 22px max(16px, env(safe-area-inset-right, 0px)) 52px max(16px, env(safe-area-inset-left, 0px));
            text-align: center;
        }
        .wordmark { font-family: var(--font-display); font-weight: 800; font-size: 24px; letter-spacing: -.02em; }
        .wordmark span { color: #7fdc8e; }
        .top p { margin: 4px 0 0; color: rgba(255,255,255,.8); font-size: 14px; }

        main {
            display: flex; flex-direction: column; align-items: center; gap: 20px;
            padding: 0 max(16px, env(safe-area-inset-right, 0px)) 32px max(16px, env(safe-area-inset-left, 0px));
        }
        .card {
            width: 100%; max-width: 480px; margin-top: -32px; background: var(--surface); border: 1px solid var(--line); border-radius: 18px; padding: 28px 26px;
            box-shadow: 0 1px 2px rgba(10,30,45,.04), 0 12px 32px rgba(10,30,45,.06); text-align: center;
        }

        /* Indicador de espera: reloj con anillo giratorio */
        .wait { position: relative; width: 64px; height: 64px; margin: 0 auto 14px; }
        .wait .ring { position: absolute; inset: 0; border: 4px solid rgba(0,98,142,.14); border-top-color: var(--brand); border-radius: 50%; animation: spin .9s linear infinite; }
        .wait .ico { position: absolute; inset: 10px; border-radius: 50%; display: grid; place-items: center; background: rgba(0,98,142,.08); color: var(--brand); }
        .state-ico { width: 64px; height: 64px; border-radius: 50%; display: grid; place-items: center; margin: 0 auto 14px; }
        .state-ico.ok  { background: var(--ok-soft); color: var(--accent); }
        .state-ico.err { background: var(--danger-soft); color: var(--danger); }
        @keyframes spin { to { transform: rotate(360deg); } }

        .card h1 { font-family: var(--font-display); font-size: 21px; margin: 0 0 6px; letter-spacing: -.01em; }
        .card h1.err { color: var(--danger); }
        .msg { color: var(--muted); margin: 0 0 18px; font-size: 14.5px; overflow-wrap: anywhere; }

        /* Datos de la solicitud */
        .data { margin: 0 0 18px; padding: 0; border: 1px solid var(--line); border-radius: var(--radius); overflow: hidden; text-align: left; }
        .data div { display: grid; grid-template-columns: 110px 1fr; gap: 12px; padding: 10px 14px; border-top: 1px solid var(--line); background: var(--field); }
        .data div:first-child { border-top: 0; }
        .data dt { color: var(--muted); font-size: 13px; font-weight: 600; }
        .data dd { margin: 0; font-size: 14px; overflow-wrap: anywhere; }
        .data dd.exp { color: var(--danger); font-weight: 600; }

        .steps { margin: 0 0 20px; padding: 0; list-style: none; text-align: left; font-size: 13.5px; color: var(--muted); }
        .steps li { display: flex; gap: 10px; align-items: flex-start; padding: 4px 0; }
        .steps b { flex: 0 0 22px; height: 22px; border-radius: 50%; background: rgba(0,98,142,.1); color: var(--brand); display: grid; place-items: center; font-size: 12px; }

        .hint { color: var(--muted); font-size: 12.5px; margin: 0 0 12px; min-height: 1.2em; }

        .btn {
            width: 100%; height: 50px; border-radius: var(--radius); font: 600 16px var(--font-body); cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px; transition: filter .15s, border-color .15s;
        }
        .btn:focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }
        .btn[disabled] { opacity: .7; cursor: progress; }
        .btn-light   { background: #fff; color: var(--fg); border: 1px solid var(--line); }
        .btn-light:hover { border-color: var(--brand); color: var(--brand); }
        .btn-primary { background: var(--brand); color: #fff; border: 0; }
        .btn-primary:hover { filter: brightness(1.08); }

        .foot { text-align: center; color: var(--muted); font-size: 12.5px; margin: 0; }

        @media (max-width: 480px) {
            .top  { padding-top: 18px; }
            .card { padding: 22px 18px; border-radius: 16px; }
            .card h1 { font-size: 19px; }
            .data div { grid-template-columns: 1fr; gap: 2px; }
        }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; animation: none !important; } }
    </style>
</head>

<body>
<header class="top">
    <div class="wordmark">pos<span>Me</span></div>
    <p>Autorización de ingreso</p>
</header>

<main>
    <div class="card">
        <!-- Esperando -->
        <div class="wait" id="pmWait" aria-hidden="true">
            <div class="ring"></div>
            <div class="ico">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
            </div>
        </div>
        <!-- Estado final (autorizado / rechazado / vencido) -->
        <div class="state-ico" id="pmStateIco" hidden aria-hidden="true"></div>

        <h1 id="pmTitle">Esperando autorización</h1>
        <p class="msg" id="pmMsg" role="status" aria-live="polite">Enviamos un correo al administrador. Esta pantalla continuará sola cuando autorice tu ingreso.</p>

        <dl class="data" id="pmData">
            <div><dt>Usuario</dt><dd><?php echo esc($nickname); ?></dd></div>
            <div><dt>Compañía</dt><dd><?php echo esc($companyName); ?></dd></div>
            <div><dt>Vence</dt><dd class="exp"><?php echo esc($vence); ?></dd></div>
        </dl>

        <ul class="steps" id="pmSteps">
            <li><b>1</b><span>El administrador recibe el correo con tu solicitud.</span></li>
            <li><b>2</b><span>Al autorizar, entrarás automáticamente. No cierres esta ventana.</span></li>
        </ul>

        <p class="hint" id="pmHint"></p>

        <button type="button" class="btn btn-light" id="pmCancel">Cancelar solicitud</button>
        <button type="button" class="btn btn-primary" id="pmLogin" hidden>Volver al inicio de sesión</button>
    </div>

    <p class="foot">posMe · © <?php echo date("Y"); ?>. Todos los derechos reservados</p>
</main>

<script>
(function () {
    'use strict';

    var URL_STATUS   = <?php echo json_encode($urlStatus); ?>;
    var URL_CANCEL   = <?php echo json_encode($urlCancel); ?>;
    var URL_LOGIN    = <?php echo json_encode($urlLogin); ?>;
    var INTERVALO_MS = 5000;   // sondeo cada 5 segundos

    var temporizador = null;
    var detenido     = false;
    var cancelando   = false;
    var fallos       = 0;

    var wait      = document.getElementById('pmWait');
    var stateIco  = document.getElementById('pmStateIco');
    var title     = document.getElementById('pmTitle');
    var msg       = document.getElementById('pmMsg');
    var hint      = document.getElementById('pmHint');
    var data      = document.getElementById('pmData');
    var steps     = document.getElementById('pmSteps');
    var btnCancel = document.getElementById('pmCancel');
    var btnLogin  = document.getElementById('pmLogin');

    var ICO_OK  = '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M5 12.5 10 17l9-10"/></svg>';
    var ICO_ERR = '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><path d="M12 7v6M12 16.5h.01"/></svg>';

    // Estado final (rechazado, vencido o sin solicitud): se detiene el sondeo y se ofrece volver al login
    function mostrarFinal(texto, tituloFinal) {
        detenido = true;
        if (temporizador) { clearTimeout(temporizador); temporizador = null; }
        wait.hidden         = true;
        stateIco.className  = 'state-ico err';
        stateIco.innerHTML  = ICO_ERR;
        stateIco.hidden     = false;
        title.textContent   = tituloFinal;
        title.className     = 'err';
        msg.textContent     = texto;
        hint.textContent    = '';
        data.hidden         = true;
        steps.hidden        = true;
        btnCancel.hidden    = true;
        btnLogin.hidden     = false;
        btnLogin.focus();
    }

    // Autorizado: se muestra la confirmacion y se redirige al inicio
    function mostrarAutorizado(urlDestino) {
        detenido            = true;
        wait.hidden         = true;
        stateIco.className  = 'state-ico ok';
        stateIco.innerHTML  = ICO_OK;
        stateIco.hidden     = false;
        title.textContent   = 'Ingreso autorizado';
        msg.textContent     = 'Entrando al sistema…';
        steps.hidden        = true;
        btnCancel.hidden    = true;
        window.location     = urlDestino || URL_LOGIN;
    }

    function programar() {
        if (detenido) return;
        temporizador = setTimeout(consultarEstado, INTERVALO_MS);
    }

    // ---------- Sondeo del estado de la solicitud ----------
    async function consultarEstado() {
        if (detenido || cancelando) return;
        try {
            var res  = await fetch(URL_STATUS, { method: 'GET', credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } });
            var json = await res.json();

            // Sin datos: respuesta vacia o sin estado, se reintenta
            if (!json || !json.status) {
                hint.textContent = 'No se recibió respuesta del servidor, reintentando…';
                programar();
                return;
            }

            fallos           = 0;
            hint.textContent = '';

            // Con datos: se actua segun el estado de la solicitud
            switch (json.status) {
                case 'pending':
                    programar();
                    break;
                case 'authorized':
                    mostrarAutorizado(json.redirect);
                    break;
                case 'rejected':
                    mostrarFinal(json.message || 'El administrador rechazó el ingreso.', 'Ingreso rechazado');
                    break;
                case 'expired':
                    mostrarFinal(json.message || 'La solicitud de autorización venció.', 'Solicitud vencida');
                    break;
                case 'none':
                    mostrarFinal(json.message || 'No hay una solicitud de autorización pendiente.', 'Sin solicitud');
                    break;
                default:
                    hint.textContent = 'Estado desconocido, reintentando…';
                    programar();
            }
        }
        catch (ex) {
            // Error de red o respuesta no JSON: se sigue intentando sin detener la espera
            fallos++;
            hint.textContent = 'Sin conexión con el servidor, reintentando' + (fallos > 1 ? ' (' + fallos + ')' : '') + '…';
            console.error('Error al consultar la autorización', ex);
            programar();
        }
    }

    // ---------- Cancelar la solicitud ----------
    btnCancel.addEventListener('click', async function () {
        if (cancelando) return;   // evita doble envio
        cancelando = true;
        if (temporizador) { clearTimeout(temporizador); temporizador = null; }
        btnCancel.disabled    = true;
        btnCancel.textContent = 'Cancelando…';
        try {
            var res  = await fetch(URL_CANCEL, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
            var json = await res.json();

            // Con datos: solicitud cancelada, se redirige
            if (json && json.status === 'cancelled') {
                detenido = true;
                window.location = json.redirect || URL_LOGIN;
                return;
            }
            // Error o sin datos: se informa y se reanuda la espera
            hint.textContent = (json && json.message) ? json.message : 'No se pudo cancelar la solicitud.';
        }
        catch (ex) {
            hint.textContent = 'No se pudo conectar con el servidor para cancelar.';
            console.error('Error al cancelar la autorización', ex);
        }
        cancelando            = false;
        btnCancel.disabled    = false;
        btnCancel.textContent = 'Cancelar solicitud';
        programar();
    });

    // ---------- Volver al login ----------
    btnLogin.addEventListener('click', function () { window.location = URL_LOGIN; });

    // Primera consulta inmediata; luego cada 5 segundos
    consultarEstado();
})();
</script>
</body>
</html>
