<?php
// Rendered by index.php, which sets $sorteo_id, $participantes and $data_s.
if (!function_exists('base_url')) { http_response_code(404); exit; } // only via index.php
$base = base_url();
$is_new = $sorteo_id === null;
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
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('style.css')) ?>">
  <title><?= $is_new ? 'Nuevo sorteo' : e($data_s['name']) ?> · Amigo Secreto</title>
</head>
<body>
  <div class="lights" aria-hidden="true">
    <span class="bulb"></span><span class="bulb"></span><span class="bulb"></span><span class="bulb"></span>
    <span class="bulb"></span><span class="bulb"></span><span class="bulb"></span>
  </div>
  <div class="snow" aria-hidden="true" id="snow"></div>

  <main class="page">
    <header class="hero">
      <div class="logo"><?= e($data_s['n_logo']) ?></div>
      <div>
        <p class="eyebrow">Amigo Secreto · Organizador</p>
        <h1><?= $is_new ? 'Nuevo sorteo' : e($data_s['name']) ?></h1>
        <p class="lead">Agrega a los participantes, define las reglas y envía a cada uno su link personal por correo.</p>
      </div>
    </header>

    <div class="main">
      <!-- Participants -->
      <section class="panel">
        <div class="panel-head">
          <h2>Participantes</h2>
          <span class="count-pill"><span id="count">0</span> personas</span>
        </div>

        <div id="anadir_part">
          <div class="add-row">
            <input type="text" id="nameInput" maxlength="50" placeholder="Nombre" aria-label="Nombre" autocomplete="off" />
            <input type="email" id="mailInput" placeholder="correo@ejemplo.com" aria-label="Correo" autocomplete="off" />
            <input type="text" id="forbiddenInput" maxlength="50" placeholder="No le regala a… (opcional)" aria-label="No le regala a" list="namesList" autocomplete="off" />
            <button class="btn" id="addBtn" type="button">Añadir</button>
          </div>
          <datalist id="namesList"></datalist>
          <p class="hint" id="consejo">Consejo: agrega al menos 3 personas. Usa “No le regala a” para evitar parejas o regalos repetidos. Haz click en un correo para corregirlo.</p>
        </div>

        <ul class="list" id="participantsList" aria-live="polite"></ul>
        <div class="empty hide" id="emptyState"><span class="big-emoji">🎄</span>Todavía no hay participantes.</div>

        <div class="btn-row" id="listTools">
          <button class="btn ghost small" id="shuffleBtn" type="button">↻ Mezclar orden</button>
          <button class="btn ghost small" id="clearBtn" type="button">Vaciar lista</button>
        </div>
      </section>

      <aside class="side">
        <!-- Actions -->
        <section class="panel">
          <h2 id="conf_title" style="margin-bottom:16px">Progreso</h2>
          <ol class="steps" id="steps">
            <li>Crear</li><li>Sortear</li><li>Enviar</li><li>¡Listo!</li>
          </ol>
          <div class="btn-row">
            <button class="btn" id="generateBtn" type="button">Crear sorteo</button>
            <button class="btn green" id="sort" type="button">🎲 Sortear</button>
            <button class="btn" id="send_emails" type="button">✉️ Enviar correos</button>
          </div>
          <div class="status" id="pairs" role="status"></div>

          <?php if (!$is_new): ?>
          <div class="callout" style="margin-top:18px">
            <strong>🔑 Guarda este link</strong>
            Es la única forma de volver a este sorteo. No lo compartas: permite ver quién le regala a quién.
            <div class="copy-row">
              <input type="text" id="adminLink" readonly value="<?= e($base . '/sorteos/' . rawurlencode($data_s['ID'])) ?>" aria-label="Link de administración" />
              <button class="btn secondary small" id="copyBtn" type="button">Copiar</button>
            </div>
          </div>
          <?php endif; ?>
        </section>

        <!-- Settings -->
        <section class="panel">
          <h2 style="margin-bottom:16px">Configuración</h2>
          <div class="field">
            <label for="sorteoname">Nombre del sorteo</label>
            <input type="text" id="sorteoname" placeholder="Ej: Familia Pérez 2026" />
          </div>
          <div class="field">
            <label for="orgmail">Tu correo (organizador)</label>
            <input type="email" id="orgmail" placeholder="tu@correo.com" />
            <small>Te enviaremos aquí el link para administrar el sorteo.</small>
          </div>
          <div class="field">
            <label for="footerInput">Mensaje al pie de los correos</label>
            <textarea id="footerInput" data-format data-emoji rows="3" maxlength="1000" placeholder="<?= e(cfg('footer', 'Ej: Nos vemos el 24 a las 21:00. Presupuesto: $20.000')) ?>"></textarea>
            <small>Aparece en todos los correos y en la página de cada participante. Fecha, lugar, presupuesto…</small>
            <button class="btn secondary small hide" id="saveFooterBtn" type="button" style="justify-self:start;margin-top:4px">Guardar mensaje</button>
          </div>

          <h3>Reglas</h3>
          <label class="switch"><input type="checkbox" id="noSelf" checked /> Nadie se regala a sí mismo</label>
          <label class="switch"><input type="checkbox" id="noPartners" /> Evitar parejas recíprocas (A ⇄ B)</label>
        </section>
      </aside>
    </div>
  </main>
  <small class="real-footer">made by Fegafe</small>

  <script>
    const $ = sel => document.querySelector(sel);

    // Server data
    const BASE      = <?= js($base) ?>;
    const SORTEO_ID = <?= js((string)$data_s['ID']) ?>;
    const issorteo  = <?= js(!$is_new) ?>;
    const issorted  = <?= js((bool)$data_s['sorted']) ?>;
    const mailsent  = <?= js((bool)$data_s['mail_sent']) ?>;
    let participants = <?= js($participantes) ?>;

    // 0 = new, 1 = created, 2 = drawn, 3 = emails sent
    const stage    = !issorteo ? 0 : !issorted ? 1 : !mailsent ? 2 : 3;
    const editable = stage < 2;
    let sortear = false;

    const participantsList = $('#participantsList');
    const generateBtn = $('#generateBtn');
    const sortBtn     = $('#sort');
    const sendBtn     = $('#send_emails');
    const statusEl    = $('#pairs');

    // ---------- Helpers ----------

    function escapeHtml(s){
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }
    function checkmail(email){
        return /^[^\s@<>()[\]\\,;:"]+@([a-zA-Z0-9-]+\.)+[a-zA-Z]{2,}$/.test(email);
    }
    function setStatus(text, kind){
        statusEl.className = 'status' + (kind ? ' ' + kind : '');
        statusEl.textContent = text || '';
    }
    const AVATAR_COLORS = ['#b3243b', '#2f7a5a', '#c9a24a', '#3d6b8c', '#8a4f7d', '#d0663a', '#4f7a2f'];
    function avatarColor(name){
        let h = 0;
        for (const ch of String(name)) h = (h * 31 + ch.codePointAt(0)) >>> 0;
        return AVATAR_COLORS[h % AVATAR_COLORS.length];
    }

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
    const withMsg = (text, resp) => text + (resp.msg ? ': ' + resp.msg : '');

    // ---------- Initial state ----------

    $('#noSelf').checked     = <?= js((bool)$data_s['notself']) ?>;
    $('#noPartners').checked = <?= js((bool)$data_s['noPartners']) ?>;
    $('#footerInput').value  = <?= js((string)($data_s['footer'] ?? '')) ?>;

    document.querySelectorAll('#steps li').forEach((li, i) => {
        if (i < stage) li.classList.add('done');
        if (i === stage) li.classList.add('current');
    });

    if (issorteo){
        $('#sorteoname').value    = <?= js((string)$data_s['name']) ?>;
        $('#orgmail').value       = <?= js((string)$data_s['org_mail']) ?>;
        $('#sorteoname').disabled = true;
        $('#orgmail').disabled    = true;
        generateBtn.textContent   = 'Guardar cambios';
        generateBtn.classList.add('secondary');
    }
    if (stage === 0){
        sortBtn.classList.add('hide');
        sendBtn.classList.add('hide');
        setStatus('Agrega participantes, completa la configuración y crea el sorteo.');
    }
    else if (stage === 1){
        sendBtn.classList.add('hide');
        setStatus('Aún puedes editar participantes y reglas. Cuando estés listo, ¡sortea!');
    }
    else {
        ['#anadir_part', '#listTools'].forEach(s => $(s).classList.add('hide'));
        generateBtn.classList.add('hide');
        sortBtn.classList.add('hide');
        $('#noSelf').disabled = true;
        $('#noPartners').disabled = true;
        if (stage === 2) setStatus('¡Sorteo realizado! Ahora envía los correos con el link de cada participante.', 'ok');
        else { sendBtn.classList.add('hide'); setStatus('Todo listo 🎉 Los correos fueron enviados. Puedes reenviar a alguien desde la lista.', 'ok'); }
    }
    // The footer can still change after the draw; it is saved with its own button then.
    if (issorteo) $('#saveFooterBtn').classList.remove('hide');

    // ---------- Participants list ----------

    function renderParticipants(){
      participantsList.innerHTML = '';
      participants.forEach((p, i) => {
        const li = document.createElement('li');
        li.className = 'item';
        const id = Number(p.ID) || 0;

        let tags = '';
        if (p.forbidden) tags += `<span class="tag no" title="No le regala a">🚫 ${escapeHtml(p.forbidden)}</span>`;
        if (stage === 3){
            tags += p.mail_sent > 0 ? `<span class="tag ok">✉️ Enviado</span>` : `<span class="tag no">✉️ Sin enviar</span>`;
            if (p.seen > 0) tags += `<span class="tag gold">👀 Lo vio</span>`;
        }

        let controls = '';
        if (editable) controls = `<button class="btn ghost small" type="button" onclick="removeParticipant(${i})" aria-label="Eliminar">✕</button>`;
        else {
            controls = `<button class="btn secondary small" type="button" data-uid="${id}" onclick="reveal(this)">Revelar</button>`;
            if (stage === 3) controls += `<button class="btn secondary small" type="button" data-uid="${id}" onclick="send_mails(this)">Reenviar</button>`;
        }

        li.innerHTML = `
          <div class="avatar" style="background:${avatarColor(p.name)}">${escapeHtml((p.name||'').trim().charAt(0).toUpperCase()||'?')}</div>
          <div class="info">
            <div class="name">${escapeHtml(p.name)}</div>
            <div class="meta"><span class="mail" title="Click para editar">${escapeHtml(p.email)}</span>${tags}</div>
          </div>
          <div class="controls">${controls}</div>`;
        participantsList.appendChild(li);
      });
      $('#count').textContent = participants.length;
      $('#emptyState').classList.toggle('hide', participants.length > 0);
      $('#namesList').innerHTML = participants.map(p => `<option value="${escapeHtml(p.name)}">`).join('');
      bindMailEditing();
    }

    function addParticipant(){
      const name      = $('#nameInput').value.trim();
      const email     = $('#mailInput').value.trim();
      const forbidden = $('#forbiddenInput').value.trim();
      if (!name)  { $('#nameInput').focus(); return setStatus('Falta el nombre.', 'err'); }
      if ([...name].length > 50) { $('#nameInput').focus(); return setStatus('El nombre es muy largo (máximo 50 caracteres).', 'err'); }
      if (!checkmail(email)) { $('#mailInput').focus(); return setStatus('El correo no es válido.', 'err'); }
      if (participants.some(p => p.name.toLowerCase() === name.toLowerCase())) return setStatus('Ya hay alguien con ese nombre.', 'err');
      if (forbidden && forbidden.toLowerCase() === name.toLowerCase()) return setStatus('Una persona no puede tenerse a sí misma como prohibida.', 'err');
      participants.push({name, email, forbidden});
      ['#nameInput', '#mailInput', '#forbiddenInput'].forEach(s => $(s).value = '');
      $('#nameInput').focus();
      setStatus('');
      renderParticipants();
    }

    $('#addBtn').addEventListener('click', addParticipant);
    ['#nameInput', '#mailInput', '#forbiddenInput'].forEach(s =>
        $(s).addEventListener('keydown', e => { if (e.key === 'Enter') addParticipant(); }));

    $('#clearBtn').addEventListener('click', () => { if (confirm('¿Borrar todos los participantes?')) { participants = []; renderParticipants(); } });
    $('#shuffleBtn').addEventListener('click', () => {
        for (let i = participants.length - 1; i > 0; i--){ const j = Math.floor(Math.random()*(i+1)); [participants[i], participants[j]] = [participants[j], participants[i]]; }
        renderParticipants();
    });
    window.removeParticipant = function(i){ participants.splice(i, 1); renderParticipants(); };

    // Click an email to edit it (locally before the draw, on the server after)
    function bindMailEditing(){
        participantsList.querySelectorAll('.mail').forEach(cell => {
            cell.addEventListener('click', function(){
                if (cell.querySelector('input')) return;
                const oldVal = cell.textContent;
                const input  = document.createElement('input');
                input.type = 'email';
                input.value = oldVal;
                cell.textContent = '';
                cell.appendChild(input);
                input.focus();
                input.addEventListener('keydown', e => { if (e.key === 'Enter') input.blur(); if (e.key === 'Escape') { input.value = oldVal; input.blur(); } });
                input.addEventListener('blur', async () => {
                    const newVal = input.value.trim();
                    cell.textContent = newVal;
                    if (oldVal === newVal) return;
                    if (!checkmail(newVal)){ cell.textContent = oldVal; return setStatus('El correo no es válido.', 'err'); }
                    if (editable){
                        participants.forEach(p => { if (p.email === oldVal) p.email = newVal; });
                        return renderParticipants();
                    }
                    setStatus('Guardando correo…', 'busy');
                    const resp = await api('PUT', 'mails/' + encodeURIComponent(SORTEO_ID), {oldmail: oldVal, newmail: newVal});
                    if (resp.ok){
                        participants.forEach(p => { if (p.email === oldVal) p.email = newVal; });
                        renderParticipants();
                        setStatus('Correo actualizado. Usa “Reenviar” si necesitas mandarle su link de nuevo.', 'ok');
                    } else {
                        cell.textContent = oldVal;
                        setStatus(withMsg('No se pudo cambiar el correo', resp), 'err');
                    }
                });
            });
        });
    }

    // ---------- Actions ----------

    async function crearSorteo(){
        if (participants.length < 2) return setStatus('Necesitas al menos 2 participantes.', 'err');
        const name     = $('#sorteoname').value.trim();
        const org_mail = $('#orgmail').value.trim();
        if (!name) { $('#sorteoname').focus(); return setStatus('Ponle un nombre al sorteo.', 'err'); }
        if (!checkmail(org_mail)) { $('#orgmail').focus(); return setStatus('Tu correo de organizador no es válido.', 'err'); }

        const body = {
            name, org_mail,
            parts: participants.map(p => ({name: p.name, email: p.email, forbidden: p.forbidden || ''})),
            noSelf: $('#noSelf').checked,
            noPartners: $('#noPartners').checked,
            footer: $('#footerInput').value,
            sortear
        };
        const drawing = sortear;
        sortear = false;
        [generateBtn, sortBtn].forEach(b => b.disabled = true);
        setStatus(drawing ? 'Sorteando…' : 'Guardando…', 'busy');

        const resp = await api('POST', 'newsorteo/' + encodeURIComponent(SORTEO_ID), body);
        if (resp.ok){
            let msg = drawing ? '¡Sorteo realizado!' : (issorteo ? 'Cambios guardados.' : '¡Sorteo creado!');
            if (!issorteo) msg += resp.org_mail_sent ? ' Te enviamos el link de administración a ' + org_mail + '.' : ' (No pudimos enviarte el correo con el link: guárdalo desde la página.)';
            setStatus(msg, 'ok');
            setTimeout(() => gotoSorteo(resp.goto), issorteo ? 400 : 1600);
        }
        else {
            [generateBtn, sortBtn].forEach(b => b.disabled = false);
            setStatus(withMsg(drawing ? 'No se pudo sortear' : 'No se pudo guardar', resp), 'err');
            // A new draw may have been saved even if the drawing step failed.
            if (!issorteo && resp.goto) setTimeout(() => gotoSorteo(resp.goto), 2500);
        }
    }

    async function send_mails(element){
        const uid = element ? Number(element.dataset.uid) : 0;
        if (element) element.disabled = true; else sendBtn.disabled = true;
        setStatus(uid ? 'Reenviando correo…' : 'Enviando correos…', 'busy');
        const resp = await api('POST', 'mails/' + encodeURIComponent(SORTEO_ID), {uid});
        if (resp.ok){
            setStatus(uid ? 'Correo reenviado.' : '¡Correos enviados!', 'ok');
            setTimeout(() => gotoSorteo(resp.goto), 900);
        }
        else {
            if (element) element.disabled = false; else sendBtn.disabled = false;
            setStatus(withMsg('Error al enviar correos', resp), 'err');
            if (resp.goto) setTimeout(() => gotoSorteo(resp.goto), 2500);
        }
    }

    async function reveal(element){
        if (element.dataset.shown){
            element.textContent = 'Revelar';
            delete element.dataset.shown;
            return;
        }
        const resp = await api('GET', 'reveal/' + encodeURIComponent(SORTEO_ID) + '/' + Number(element.dataset.uid));
        if (resp.ok){
            element.textContent = '🎁 ' + resp.as;
            element.dataset.shown = '1';
        }
        else setStatus(withMsg('No se pudo revelar', resp), 'err');
    }

    generateBtn.addEventListener('click', crearSorteo);
    sortBtn.addEventListener('click', () => {
        if (!confirm('¿Sortear ahora? Después ya no podrás editar participantes ni reglas.')) return;
        sortear = true;
        crearSorteo();
    });
    sendBtn.addEventListener('click', () => send_mails(null));

    $('#saveFooterBtn').addEventListener('click', async () => {
        const btn = $('#saveFooterBtn');
        btn.disabled = true;
        const resp = await api('PUT', 'footer/' + encodeURIComponent(SORTEO_ID), {footer: $('#footerInput').value});
        btn.disabled = false;
        setStatus(resp.ok ? 'Mensaje guardado.' : withMsg('No se pudo guardar el mensaje', resp), resp.ok ? 'ok' : 'err');
    });

    const copyBtn = $('#copyBtn');
    if (copyBtn) copyBtn.addEventListener('click', async () => {
        const input = $('#adminLink');
        try { await navigator.clipboard.writeText(input.value); }
        catch (e) { input.select(); document.execCommand('copy'); }
        copyBtn.textContent = '¡Copiado!';
        setTimeout(() => copyBtn.textContent = 'Copiar', 1500);
    });

    // Decorative snow
    (function makeSnow(){
      const wrapper = $('#snow');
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

    renderParticipants();
  </script>
  <script src="<?= e(asset_url('editor.js')) ?>"></script>
</body>
</html>
