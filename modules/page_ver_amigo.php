<?php
// Rendered by index.php, which sets $data (from get_data) and $unique_url.
if (!function_exists('base_url')) { http_response_code(404); exit; } // only via index.php
$base   = base_url();
$footer = trim((string)($data['SD']['footer'] ?? ''));
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <meta name="robots" content="noindex" />
  <link rel="icon" href="<?= e($base) ?>/img/favicon.ico" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;1,9..144,500&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('style.css')) ?>">
  <title>Tu amigo secreto · <?= e($data['SD']['name']) ?></title>
</head>
<body>
  <div class="lights" aria-hidden="true">
    <span class="bulb"></span><span class="bulb"></span><span class="bulb"></span><span class="bulb"></span>
    <span class="bulb"></span><span class="bulb"></span><span class="bulb"></span>
  </div>
  <div class="snow" aria-hidden="true" id="snow"></div>

  <main class="page narrow">
    <header class="hero center">
      <div class="logo"><?= e($data['SD']['n_logo']) ?></div>
      <div>
        <p class="eyebrow">Amigo Secreto · <?= e($data['SD']['name']) ?></p>
        <h1>Hola, <?= e($data['SS']['name']) ?></h1>
      </div>
    </header>

    <section class="panel reveal-card">
      <p class="label">Tu amigo secreto es…</p>
      <div class="display" id="display" aria-live="polite"><span class="gift" aria-hidden="true">🎁</span></div>
      <button class="btn big" id="spinBtn" type="button">Descubrir</button>
      <p class="hint">🔒 Este link es solo tuyo. No lo compartas.</p>
      <?php if ($footer !== ''): ?>
      <div class="note"><?= format_text($footer) ?></div>
      <?php endif; ?>
    </section>

    <section id="side-panel" class="panel hide" style="margin-top:24px">
      <div class="tabs" role="tablist">
        <button class="tab active" id="wishlstbtn" type="button" role="tab">📝 Mi wishlist</button>
        <button class="tab" id="msgbtn" type="button" role="tab">💌 Mensaje anónimo</button>
      </div>

      <div class="tabpane" id="wish-list">
        <p>Quien te regala recibirá tu wishlist por correo. Sin pistas sobre quién es.</p>
        <textarea id="wishlist" data-format rows="6" maxlength="5000" placeholder="Ideas de regalo, tallas, colores favoritos… ¡sin abusar! 😄"></textarea>
        <div class="btn-row"><button class="btn" id="sendBtn_wish" type="button">Enviar wishlist</button></div>
      </div>

      <div class="tabpane hide" id="anon_message">
        <p>Tu amigo secreto recibirá este mensaje por correo, sin saber que viene de ti.</p>
        <textarea id="message" data-format rows="6" maxlength="5000" placeholder="Escribe tu mensaje… ¡y no pongas tu nombre!"></textarea>
        <div class="btn-row"><button class="btn" id="sendBtn_msg" type="button">Enviar mensaje anónimo</button></div>
      </div>
    </section>
  </main>
  <small class="real-footer">made by Fegafe</small>

<script>
    const BASE        = <?= js($base) ?>;
    const UNIQUE_URL  = <?= js((string)$unique_url) ?>;
    const strings     = <?= js($data['all']) ?>;
    const finalString = <?= js($data['AS']) ?>;
    let isSpinning = false;
    let revealed   = false;

    // base64 -> text, keeping accents and ñ intact (atob alone breaks UTF-8)
    function decodeName(b64){
        const bytes = Uint8Array.from(atob(b64), c => c.charCodeAt(0));
        return new TextDecoder().decode(bytes);
    }

    const display = document.getElementById('display');
    const spinBtn = document.getElementById('spinBtn');

    function startSpin(){
        if (isSpinning) return;
        isSpinning = true;
        spinBtn.disabled = true;
        display.classList.add('spinning');
        display.classList.remove('final');

        // Slows down progressively, like a roulette
        let counter = 0;
        const totalSpins = 26;
        const tick = () => {
            display.textContent = decodeName(strings[Math.floor(Math.random() * strings.length)]);
            counter++;
            if (counter < totalSpins) return setTimeout(tick, 50 + counter * counter * 0.6);
            setTimeout(() => {
                display.textContent = decodeName(finalString);
                display.classList.remove('spinning');
                display.classList.add('final');
                isSpinning = false;
                spinBtn.disabled = false;
                spinBtn.textContent = 'Ver de nuevo';
                spinBtn.classList.add('secondary');
                if (!revealed){
                    revealed = true;
                    const panel = document.getElementById('side-panel');
                    panel.classList.remove('hide');
                    panel.classList.add('fade-in');
                }
            }, 250);
        };
        tick();
    }
    spinBtn.addEventListener('click', startSpin);

    // Tabs
    const tabs = {wishlstbtn: 'wish-list', msgbtn: 'anon_message'};
    Object.keys(tabs).forEach(id => {
        document.getElementById(id).addEventListener('click', () => {
            Object.entries(tabs).forEach(([tabId, paneId]) => {
                document.getElementById(tabId).classList.toggle('active', tabId === id);
                document.getElementById(paneId).classList.toggle('hide', tabId !== id);
            });
        });
    });

    async function sendmsg(button, scope, textareaId, paneId, doneText){
        const textarea = document.getElementById(textareaId);
        const msg = textarea.value.trim();
        if (!msg){ textarea.focus(); return; }

        button.disabled = true;
        button.textContent = 'Enviando…';
        let ok = false;
        try {
            const r = await fetch(BASE + '/api/msg', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({scope, msg, url: UNIQUE_URL}),
            });
            const resp = await r.json().catch(() => ({}));
            ok = r.ok && resp.status == 'OK';
        } catch (e) {
            ok = false;
        }
        if (ok){
            document.getElementById(paneId).innerHTML = '<div class="sent"><span>✨</span>' + doneText + '</div>';
        } else {
            // Keep the text so it can be retried.
            button.disabled = false;
            button.textContent = 'Reintentar';
            alert('No se pudo enviar. Intenta de nuevo en un momento.');
        }
    }
    document.getElementById('sendBtn_wish').addEventListener('click', e =>
        sendmsg(e.currentTarget, 'wishlist', 'wishlist', 'wish-list', '¡Wishlist enviada!'));
    document.getElementById('sendBtn_msg').addEventListener('click', e =>
        sendmsg(e.currentTarget, 'message', 'message', 'anon_message', '¡Mensaje enviado!'));

    // Decorative snow
    (function makeSnow(){
      const wrapper = document.getElementById('snow');
      for (let i = 0; i < 40; i++){
        const s = document.createElement('span');
        const size = 2 + Math.random() * 5;
        s.style.left = Math.random() * 100 + '%';
        s.style.width = s.style.height = size + 'px';
        s.style.opacity = 0.25 + Math.random() * 0.55;
        s.style.top = -(Math.random() * 20 + 5) + 'vh';
        s.style.animationDuration = (9 + Math.random() * 14) + 's';
        s.style.animationDelay = (Math.random() * 10) + 's';
        wrapper.appendChild(s);
      }
    })();
</script>
<script src="<?= e(asset_url('editor.js')) ?>"></script>
</body>
</html>
