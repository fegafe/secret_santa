<?php
// Rendered by index.php, which sets $data (from get_data) and $unique_url.
if (!function_exists('base_url')) { http_response_code(404); exit; } // only via index.php
$base = base_url();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link rel="icon" href="<?= e($base) ?>/img/favicon.ico" />
  <link rel="stylesheet" href="<?= e($base) ?>/style.css">
  <title>Amigo Secreto — Navidad</title>
  <style>
    /* Reset ligero */
    *{box-sizing:border-box;margin:0;padding:0}
  </style>
</head>
<body>
  <div class="card">
    <div class="snow" aria-hidden="true" id="snow"></div>
    <div class="hero">
      <div class="logo"><?= e($data['SD']['n_logo']) ?></div>
      <div>
        <h1>Fiesta Navideña <?= e($data['SD']['name']) ?></h1>
        <h1 class="lead">Hola <?= e($data['SS']['name']) ?></h1>
      </div>
    </div>
    <div class="main">
      <div class="panel">
        <h3>Tu amigo secreto es:</h3>
        <div class="container">
            <div class="display" id="display">Click to KNOW!!</div>
            <button id="spinBtn" onclick="startSpin()">VER</button>
        </div>
      </div>
      <aside id="side-panel" class="side hide">
            <div class="panel">
                <div class="controls_new">
                  <button class="btn" id="wishlstbtn" onclick="activa(this)">Manda tu Wish List!</button>
                  <button class="btn secondary" id="msgbtn" onclick="activa(this)">Mensaje a tu AS!</button>
                </div>
            <div class="wish-list" id="wish-list" style="display:none;">
                <p> EL que es tu amigo secreto recibirá un correo con tu wishlist!:</p>
                <textarea id="wishlist" name="wishlist" rows="5" cols="40" placeholder="Ingresa tu Wish list! DONT BE GREDDY!!"></textarea><br>
                <button class="btn" id="sendBtn_wish" onclick="sendmsg(this)">Enviar Wish List!</button>
            </div>
            <div class="anon_message" id="anon_message" style="display:none;">
                <p> Tu amigo secreto recibirá un correo anónimo con el mensaje que escribas:</p>
                <textarea id="message" name="user_message" rows="5" cols="40" placeholder="Enter your message here...No sea gil, no ponga su nombre!"></textarea><br>
                <button class="btn" id="sendBtn_msg" onclick="sendmsg(this)">Enviar Mensaje!</button>
            </div>
            </div>
      </aside>

    </div>
  </div>
<small style="position:absolute;bottom:0;opacity:0.85">made by Fegafe</small>
<script>
    const BASE        = <?= js($base) ?>;
    const UNIQUE_URL  = <?= js((string)$unique_url) ?>;
    const strings     = <?= js($data['all']) ?>;
    const finalString = <?= js($data['AS']) ?>; // The predefined winner
    let isSpinning = false;

    // base64 -> text, keeping accents and ñ intact (atob alone breaks UTF-8)
    function decodeName(b64){
        const bytes = Uint8Array.from(atob(b64), c => c.charCodeAt(0));
        return new TextDecoder().decode(bytes);
    }

    function startSpin() {
        if (isSpinning) return;

        isSpinning = true;
        const display = document.getElementById('display');
        const btn = document.getElementById('spinBtn');

        display.classList.add('spinning');
        display.classList.remove('final');
        btn.disabled = true;

        let counter = 0;
        const totalSpins = 30; // Total number of random changes
        const baseInterval = 60; // Interval in ms

        const interval = setInterval(() => {
            const randomString = strings[Math.floor(Math.random() * strings.length)];
            display.textContent = decodeName(randomString);
            counter++;

            if (counter >= totalSpins) {
                clearInterval(interval);
                setTimeout(() => {
                    display.textContent = decodeName(finalString);
                    display.classList.remove('spinning');
                    display.classList.add('final');
                    isSpinning = false;
                    btn.disabled = false;
                    document.getElementById('side-panel').classList.remove('hide');
                }, 200);
            }
        }, baseInterval);
    }

    // generación de copos de nieve decorativos
    (function makeSnow(){
      const wrapper = document.getElementById('snow');
      const count = 36;
      for(let i=0;i<count;i++){
        const s = document.createElement('span');
        s.style.left = Math.random()*100 + '%';
        s.style.width = (4+Math.random()*8)+'px';
        s.style.height = s.style.width;
        s.style.opacity = 0.4 + Math.random()*0.6;
        s.style.top = -(Math.random()*20+5)+'vh';
        s.style.animationDuration = (6+Math.random()*14)+'s';
        s.style.animationDelay = (Math.random()*6)+'s';
        wrapper.appendChild(s);
      }
    })();

    function activa(element){
        if (element.id == 'msgbtn'){
            document.getElementById('anon_message').style.display='block';
            document.getElementById('wish-list').style.display='none';
        }
        else if (element.id == 'wishlstbtn'){
            document.getElementById('wish-list').style.display='block';
            document.getElementById('anon_message').style.display='none';
        }
    }

    async function sendmsg(element){
        let textarea, div;
        if (element.id == 'sendBtn_wish'){
            div = "wish-list";
            textarea = "wishlist";
        }
        else if (element.id == 'sendBtn_msg'){
            div = "anon_message";
            textarea = "message";
        }
        else return;

        const msg = document.getElementById(textarea).value.trim();
        if (!msg) { alert('Escribe algo primero'); return; }

        const box = document.getElementById(div);
        element.disabled = true;
        let ok = false;
        try {
            const r = await fetch(BASE + "/api/msg", {
                method: "POST",
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({scope: textarea, msg: msg, url: UNIQUE_URL}),
            });
            const resp = await r.json().catch(() => ({}));
            ok = r.ok && resp.status == "OK";
        } catch (e) {
            ok = false;
        }
        if (ok) box.textContent = "Mensaje enviado Correctamente";
        else {
            // Keep the text so it can be retried.
            element.disabled = false;
            alert("Error al Enviar Mensaje, intenta de nuevo");
        }
    }
</script>
</body>
</html>
