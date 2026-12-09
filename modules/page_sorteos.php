<?php
// Rendered by index.php, which sets $sorteo_id, $participantes and $data_s.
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

    <div class="lights" aria-hidden="true">
      <div class="bulb" style="background:#ffd6e0"></div>
      <div class="bulb" style="background:#fff1a8"></div>
      <div class="bulb" style="background:#bde0ff"></div>
      <div class="bulb" style="background:#d1f7c4"></div>
      <div class="bulb" style="background:#ffd6e0"></div>
    </div>

    <div class="snow" aria-hidden="true" id="snow"></div>

    <div class="hero">
      <div class="logo"><?= e($data_s['n_logo']) ?></div>
      <div>
        <h1>Amigo Secreto — <?= e($data_s['name']) ?></h1>
        <p class="lead">Crea un sorteo al instante, configura reglas y Envia correo a los participantes</p>
      </div>
    </div>

    <div class="main">
      <div class="panel">
      <div id="anadir_part" class="new_parts">
        <h3>Añadir participantes</h3>
        <div class="form-row">
          <input type="text" id="nameInput" placeholder="Nombre - correo - prohibido (opcional) (ej: Ana - ana@mail.com - Luis)" aria-label="Nombre del participante" />
          <button class="btn" id="addBtn">Añadir</button>
        </div>
        </div>
        <div class="controls_new">
          <button class="btn secondary" id="clearBtn">Limpiar lista</button>
          <button class="btn secondary" id="shuffleBtn">Mezclar</button>
        </div>
        <small style="opacity:0.8;margin-left:auto">Participantes: <strong id="count">0</strong></small>

        <ul class="list" id="participantsList" aria-live="polite"></ul>

        <small id="consejo" style="display:block;margin-top:12px;opacity:0.85">Consejo: agrega al menos 3 personas para mejores resultados.<br>Puedes incluir mas participanetes y reglas después de crear y antes de sortear.</small>
      </div>

      <aside class="side">
        <div class="panel">
          <h3>Configuración</h3>
          <h4>Nombre del Sorteo</h4>
            <div class="form-row">
              <input type="text" id="sorteoname" placeholder="Establece el nombre del sorteo" aria-label="Nombre Sorteo" />
            </div>
          <h4>Email Organizador</h4>
            <div class="form-row">
              <input type="text" id="orgmail" placeholder="Mail del Organizador" aria-label="Mail Organizador" />
            </div>
          <div class="options">
            <label class="switch"><input type="checkbox" id="noSelf" checked /> No asignarse a sí mismo</label>
            <label class="switch"><input type="checkbox" id="noPartners" /> Evitar parejas recíprocas (A ⇄ B)</label>
            <label style="font-size:13px;opacity:0.9">Nota: las reglas se aplican al generar los emparejamientos.</label>
          </div>

          <h3 id="conf_title">Crear Sorteo</h3>
          <div class="result" id="result">
            <div style="display:flex;align-items:center;gap:10px">
              <button class="btn" id="generateBtn">Crear Sorteo</button>
              <button class="btn secondary" id="sort">Sortear!</button>
              <button class="btn secondary" id="send_emails">Enviar Correos</button>
            </div>
            <div class="pairs" id="pairs"></div>
          </div>
        </div>
      </aside>
    </div>

  </div>
  <small class="real-footer">made by Fegafe</small>
  <script>
    // Utilidades
    const $ = sel => document.querySelector(sel);

    // Datos del servidor
    const BASE      = <?= js($base) ?>;
    const SORTEO_ID = <?= js((string)$data_s['ID']) ?>;
    const issorteo  = <?= js($sorteo_id !== null) ?>;
    const issorted  = <?= js((bool)$data_s['sorted']) ?>;
    const mailsent  = <?= js((bool)$data_s['mail_sent']) ?>;

    // Estado
    let participants = <?= js($participantes) ?>;
    let sortear = false;
    const nameInput = $('#nameInput');
    const addBtn = $('#addBtn');
    const participantsList = $('#participantsList');
    const count = $('#count');
    const clearBtn = $('#clearBtn');
    const shuffleBtn = $('#shuffleBtn');
    const generateBtn = $('#generateBtn');
    const pairsEl = $('#pairs');

    $('#noSelf').checked     = <?= js((bool)$data_s['notself']) ?>;
    $('#noPartners').checked = <?= js((bool)$data_s['noPartners']) ?>;

    function setStatus(text){ pairsEl.textContent = text; }

    /** Calls the API; always resolves to {ok, status, msg, ...} instead of throwing. */
    async function api(method, path, body){
        try {
            const opts = {method};
            if (body !== undefined){
                opts.headers = {'Content-Type': 'application/json'};
                opts.body = JSON.stringify(body);
            }
            const r = await fetch(BASE + '/api/' + path, opts);
            const data = await r.json().catch(() => ({}));
            return Object.assign({ok: r.ok && data.status === 'OK'}, data);
        } catch (e) {
            return {ok: false, msg: 'Error de red'};
        }
    }

    function gotoSorteo(id){ location.href = BASE + '/sorteos/' + encodeURIComponent(id); }

    if (!issorted) {
        pairsEl.innerHTML = '<small style="opacity:0.9">Aun puede editar Participanetes no se ha realizado el sorteo</small>';
        $('#send_emails').style.display = 'none';
    }
    else {
        if (mailsent) {
            $('#send_emails').style.display = 'none';
            pairsEl.innerHTML = '<small style="opacity:0.9">Todo Listo!<br>(Proximamente ver sorteo y log de Organizador)</small>';
        }
        else {
            $('#send_emails').style.display = 'block';
            pairsEl.innerHTML = '<small style="opacity:0.9">Ahora envie los correos!</small>';
        }
        clearBtn.style.display = 'none';
        shuffleBtn.style.display = 'none';
        $('#anadir_part').style.display = 'none';
        $('#consejo').style.display = 'none';
        generateBtn.style.display = 'none';
        $('#sort').style.display = 'none';
        $('#noSelf').disabled     = true;
        $('#noPartners').disabled = true;
    }

    if (issorteo) {
        $('#conf_title').textContent = "Acciones";
        $('#sorteoname').value    = <?= js((string)$data_s['name']) ?>;
        $('#orgmail').value       = <?= js((string)$data_s['org_mail']) ?>;
        $('#sorteoname').disabled = true;
        $('#orgmail').disabled    = true;
        generateBtn.textContent = 'Update Sorteo';
    }
    else {
        pairsEl.innerHTML = '<small style="opacity:0.9">Agrega participantes y Crea el sorteo para iniciar</small>';
        $('#sort').style.display = 'none';
        $('#send_emails').style.display = 'none';
    }

    function showcard(card){
        card.parentNode.querySelector(".pextra").classList.toggle('show');
    }

    function avatar(p){ return escapeHtml((p.name||'').trim().charAt(0).toUpperCase()||'?'); }

    function renderParticipants(){
      participantsList.innerHTML = '';
      participants.forEach((p, i) =>{
        const li = document.createElement('li');
        li.className = 'item';
        const id = Number(p.ID) || 0;
        let mail_icon = "";
        let seen_icon = "";
        if (p.mail_sent > 0) mail_icon = `<img title="Enviado" src="${BASE}/img/mail.svg" width="20px"/>`;
        if (p.seen > 0)      seen_icon = `<img title="Visto" src="${BASE}/img/eye.svg" width="29px"/>`;
        if (mailsent){
            li.innerHTML = `
              <div class="pcard long">
                <div class="avatar">${avatar(p)}</div>
                <div class="name">${escapeHtml(p.name)}</div><div class="pstatus"> ${seen_icon} ${mail_icon}</div>
              </div>
              <div class="pextra">
                  <div class="mail">${escapeHtml(p.email)}</div>
                  <div class="controls">
                    <button class="btn secondary" data-uid="${id}" onclick="send_mails(this)">Volver a Enviar</button>
                    <button class="btn secondary" data-uid="${id}" onclick="reveal(this)">Revelar</button>
                  </div>
              </div>
            `;
        }
        else if (issorted){
            li.innerHTML = `
              <div class="pcard">
                  <div class="avatar">${avatar(p)}</div>
                  <div class="name">${escapeHtml(p.name)}</div>
              </div>
              <div class="pextra">
                  <div class="mail">${escapeHtml(p.email)}</div>
                  <div class="controls">
                      <button class="btn secondary" data-uid="${id}" onclick="reveal(this)">Revelar</button>
                  </div>
              </div>
            `;
        }
        else {
            li.innerHTML = `
              <div class="pcard">
                <div class="avatar">${avatar(p)}</div>
                <div class="name">${escapeHtml(p.name)}</div>
              </div>
              <div class="pextra">
                  <div class="mail">${escapeHtml(p.email)}</div>
                  <div class="forbidden">${escapeHtml(p.forbidden)}</div>
                  <div class="controls">
                    <button class="btn secondary" onclick="removeParticipant(${i})">Eliminar</button>
                  </div>
              </div>
            `;
        }
        participantsList.appendChild(li);
      });
      count.textContent = participants.length;
      bindCards();
    }

    function escapeHtml(s){
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function addParticipant(raw){
      const input = (raw||'').trim();
      if(!input) return;
      const vals = input.split('-', 3);
      const name = (vals[0]||'').trim();
      const email = (vals[1]||'').trim();
      let forbidden = "";
      if (vals.length == 3) forbidden = (vals[2]||'').trim();
      if (!name) { alert('Falta el nombre'); return; }
      if (checkmail(email)){
          participants.push({name,email,forbidden});
          nameInput.value='';
          renderParticipants();
      }
      else {alert('Not valid MAIL'); return; }
    }

    function checkmail(email){
        return /^(([^<>()[\]\\.,;:\s@\"]+(\.[^<>()[\]\\.,;:\s@\"]+)*)|(\".+\"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/.test(email);
    }

    addBtn.addEventListener('click', ()=>addParticipant(nameInput.value));
    nameInput.addEventListener('keydown', e=>{ if(e.key==='Enter'){ addParticipant(nameInput.value); } });

    clearBtn.addEventListener('click', ()=>{ if(confirm('¿Borrar todos los participantes?')){ participants=[]; renderParticipants(); } });
    shuffleBtn.addEventListener('click', ()=>{ participants = shuffle(Array.from(participants)); renderParticipants(); });

    window.removeParticipant = function(i){ participants.splice(i,1); renderParticipants(); }

    async function crearSorteo(){
        if (participants.length < 2){ alert('Necesitas al menos 2 participantes.'); return; }
        const name     = $('#sorteoname').value.trim();
        const org_mail = $('#orgmail').value.trim();

        if (!checkmail(org_mail)) { alert('Not valid ORG MAIL'); return; }
        if (name == "") { alert('Not valid Name'); return; }

        const body = {
            name, org_mail,
            parts: participants.map(p => ({name: p.name, email: p.email, forbidden: p.forbidden || ''})),
            noSelf: $('#noSelf').checked,
            noPartners: $('#noPartners').checked,
            sortear
        };
        sortear = false;
        setStatus('Guardando...');
        const resp = await api('POST', 'newsorteo/' + encodeURIComponent(SORTEO_ID), body);
        if (resp.ok){
            setStatus("Sorteo Creado Correctamente");
            gotoSorteo(resp.goto);
        }
        else {
            setStatus("Error al crear Sorteo" + (resp.msg ? ': ' + resp.msg : ''));
            // The draw may have been saved even if the drawing step failed.
            if (!issorteo && resp.goto) setTimeout(() => gotoSorteo(resp.goto), 2500);
        }
    }

    async function send_mails(element){
        $('#send_emails').style.display = 'none';
        setStatus("Enviando Correos");
        const uid = element ? Number(element.dataset.uid) : 0;
        const resp = await api('POST', 'mails/' + encodeURIComponent(SORTEO_ID), {uid});
        if (resp.ok){
            setStatus("Correos enviados correctamente");
            gotoSorteo(resp.goto);
        }
        else {
            setStatus("Error al enviar Correos" + (resp.msg ? ': ' + resp.msg : ''));
            if (resp.goto) setTimeout(() => gotoSorteo(resp.goto), 2500);
        }
    }

    async function reveal(element){
        const uid = Number(element.dataset.uid);
        const resp = await api('GET', 'reveal/' + encodeURIComponent(SORTEO_ID) + '/' + uid);
        if (resp.ok) alert('El AS es: ' + resp.as);
        else setStatus("Error al revelar" + (resp.msg ? ': ' + resp.msg : ''));
    }

    generateBtn.addEventListener('click', crearSorteo);
    $('#sort').addEventListener('click', ()=>{ sortear = true; crearSorteo(); });
    $('#send_emails').addEventListener('click', ()=>{ send_mails(null); });

    function shuffle(a){
      for(let i=a.length-1;i>0;i--){ const j=Math.floor(Math.random()*(i+1)); [a[i],a[j]]=[a[j],a[i]]; }
      return a;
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

    // Card toggling and inline email editing (re-bound after every render)
    function bindCards(){
        document.querySelectorAll('.pcard').forEach(card => {
            card.addEventListener('click', ()=>{ showcard(card); });
        });
        document.querySelectorAll('.mail').forEach(mail => {
            mail.addEventListener('click', function(){
                if (this.querySelector('input')) return; // already editing
                const cell   = this;
                const oldVal = cell.innerText;
                const input  = document.createElement('input');
                input.type  = 'text';
                input.value = oldVal;
                cell.innerHTML = '';
                cell.appendChild(input);
                input.focus();
                input.addEventListener('keypress', e => { if (e.key === 'Enter') input.blur(); });
                input.addEventListener('blur', async function(){
                    const newVal = input.value.trim();
                    cell.innerText = newVal;
                    if (oldVal === newVal) return;
                    if (!checkmail(newVal)){
                        alert('Not valid MAIL');
                        cell.innerText = oldVal;
                        return;
                    }
                    if (!issorted){
                        participants.forEach(p => { if (p.email == oldVal) p.email = newVal; });
                        renderParticipants();
                        return;
                    }
                    const resp = await api('PUT', 'mails/' + encodeURIComponent(SORTEO_ID), {oldmail: oldVal, newmail: newVal});
                    if (resp.ok){
                        setStatus("Correo cambiado exitosamente");
                        gotoSorteo(resp.goto);
                    }
                    else {
                        cell.innerText = oldVal;
                        setStatus("Error al cambiar correo" + (resp.msg ? ': ' + resp.msg : ''));
                    }
                });
            });
        });
    }

    renderParticipants();
  </script>
</body>
</html>
