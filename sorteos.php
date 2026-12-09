<?php 
    $request_uri = $_SERVER['REQUEST_URI'];
    $path = parse_url($request_uri, PHP_URL_PATH);
    $path_segments = explode('/', trim($path, '/'));
    if (count($path_segments) == 4){
        $issorteo = 'true';
        require_once('modules/get_data.php');
        $data_sorteo = get_data_sorteo($path_segments[3]);
        $participantes = $data_sorteo['participantes'];
        $data_s = $data_sorteo['data_sorteo'];
    }
    else{
        $participantes = "[]";
        $issorteo = 'false';
        $data_s = ['name'=>'Nuevo Sorteo','mail_sent'=>0,'sorted'=>0,'ID'=>"",'org_mail'=>'','notself'=>0,'noPartners'=>0,'n_logo'=>'NS'];
    }
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link rel="icon" href="https://gfsoluciones.cl/site/secret_santa/img/favicon.ico" />
  <link rel="stylesheet" href="https://gfsoluciones.cl/site/secret_santa/style.css">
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
      <div class="logo"><?= $data_s['n_logo'];?></div>
      <div>
        <h1>Amigo Secreto — <?= $data_s['name'];?></h1>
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
    <small class="real-footer">made by Fegafe, Powered by Random.org</small>
</body>
</html>
  <script>
    // Utilidades
    const $ = sel => document.querySelector(sel);
    const $$ = sel => Array.from(document.querySelectorAll(sel));

    // Estado
    let participants = [];
    let pairs = [];
    const issorteo = <?= $issorteo;?>;
    const issorted = <?= $data_s['sorted'];?>;
    const mailsent = <?= $data_s['mail_sent'];?>;
    const nameInput = $('#nameInput');
    const addBtn = $('#addBtn');
    const participantsList = $('#participantsList');
    const count = $('#count');
    const clearBtn = $('#clearBtn');
    const shuffleBtn = $('#shuffleBtn');
    let sortear    = false;
    const generateBtn = $('#generateBtn');
    const revealBtn = $('#revealBtn');
    const pairsEl = $('#pairs');
    const downloadBtn = $('#downloadBtn');
    const printBtn = $('#printBtn');
    
    document.getElementById('noSelf').checked     = <?= $data_s['notself'] ?>;
    document.getElementById('noPartners').checked = <?= $data_s['noPartners'] ?>;
    
    if (!issorted) {
        pairsEl.innerHTML = '<small style="opacity:0.9">Aun puede editar Participanetes no se ha realizado el sorteo</small>';
        document.getElementById('send_emails').style.display = 'none';

    }
    else {
        if (mailsent) {
            document.getElementById('send_emails').style.display = 'none';
            pairsEl.innerHTML = '<small style="opacity:0.9">Todo Listo!<br>(Proximamente ver sorteo y log de Organizador)</small>';
        }
        else {
            document.getElementById('send_emails').style.display = 'block';
            document.getElementById('send_emails').style.display = 'block';
            pairsEl.innerHTML = '<small style="opacity:0.9">Ahora envie los correos!</small>';
        }
        clearBtn.style.display = 'none';
        shuffleBtn.style.display = 'none';
        document.getElementById('anadir_part').style.display = 'none';
        document.getElementById('consejo').style.display = 'none';
        generateBtn.style.display = 'none';
        document.getElementById('sort').style.display = 'none';
        document.getElementById('noSelf').disabled       = true;
        document.getElementById('noPartners').disabled   = true;
    }
   
    if (issorteo) {
        document.getElementById('conf_title').innerHTML = "Acciones";
        document.getElementById('sorteoname').value     = '<?= $data_s['name'];?>';
        document.getElementById('orgmail').value        = '<?= $data_s['org_mail'];?>';
        document.getElementById('sorteoname').disabled  = true;
        document.getElementById('orgmail').disabled     = true;
        generateBtn.innerHTML = 'Update Sorteo';
    }
    else {
        pairsEl.innerHTML = '<small style="opacity:0.9">Agrega participantes y Crea el sorteo para iniciar</small>';
        document.getElementById('sort').style.display = 'none';
        document.getElementById('send_emails').style.display = 'none';
    }
    
    function showcard(card){
        const parent = card.parentNode;
        const pextra = parent.querySelector(".pextra");
        pextra.classList.toggle('show');
    }
    
    function renderParticipants(){
      participantsList.innerHTML = '';
      participants.forEach((p, i) =>{
        const li = document.createElement('li');
        li.className = 'item';
        let id = p.ID;
        let mail_icon = "";
        let seen_icon = "";
        if (p.mail_sent > 0) mail_icon = `<img title="Enviado"  src="https://gfsoluciones.cl/site/secret_santa/img/mail.svg"  width="20px"/>`;
        if (p.seen > 0)      seen_icon = `<img title="Visto"  src="https://gfsoluciones.cl/site/secret_santa/img/eye.svg"  width="29px"/>`;
        if(mailsent){
            li.innerHTML = `
              <div class="pcard long">
              <div class="avatar">${(p.name||'').trim().charAt(0).toUpperCase()||'?'}</div>
                <div class="name">${escapeHtml(p.name)}</div><div class="pstatus"> ${seen_icon} ${mail_icon}</div>
              </div>
              <div class="pextra">
                  <div class="mail">${escapeHtml(p.email)}</div>
                  <div class="controls">
                    <button class="btn secondary" id="pid_${id}" onclick="send_mails(this)">Volver a Enviar</button>
                    <button class="btn secondary" id="pid_${id}_rev" onclick="reveal(this)">Revelar</button>
                  </div>
              </div>
            `;
        }
        else{
            if (issorted){
            li.innerHTML = `
              <div class="pcard">
                  <div class="avatar">${(p.name||'').trim().charAt(0).toUpperCase()||'?'}</div>
                  <div class="name">${escapeHtml(p.name)}</div>
               </div>
              <div class="pextra">
                  <div class="mail">${escapeHtml(p.email)}</div>
                  <div class="controls">
                      <button class="btn secondary" id="pid_{$id}_rev" onclick="reveal(this)">Revelar</button>
                  </div>
                </div>
            `;
            }
            else{
            li.innerHTML = `
              <div class="pcard">
                <div class="avatar">${(p.name||'').trim().charAt(0).toUpperCase()||'?'}</div>
                <div class="name">${escapeHtml(p.name)}</div>
               </div>
              <div class="pextra">
                  <div class="mail">${escapeHtml(p.email)}</div>
                  <div class="forbidden">${escapeHtml(p.forbidden)}</div>
                  <div class="controls">
                    <button class="btn secondary" data-i="${i}" onclick="removeParticipant(${i})">Eliminar</button>
                  </div>
              </div>
            `;
            }
        }
        participantsList.appendChild(li);
      });
      count.textContent = participants.length;
    }

    function escapeHtml(s){return (s||'').replace(/[&<>"]/g, c=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;' }[c]));}

    function addParticipant(raw){
      const input = (raw||'').trim();
      if(!input) return;
      const vals = input.split('-', 3);
      const name = (vals[0]||'').trim();
      const email = (vals[1]||'').trim();
      let forbidden = "";
      if (vals.length == 3) forbidden = (vals[2]||'').trim();
      if (checkmail(email)){
          participants.push({name,email,forbidden});
          nameInput.value='';
          renderParticipants();
      }
      else {alert('Not valid MAIL'); return; }
    }
    
    function checkmail(email){
        return email.match(/^(([^<>()[\]\\.,;:\s@\"]+(\.[^<>()[\]\\.,;:\s@\"]+)*)|(\".+\"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/);
    }
    
    addBtn.addEventListener('click', ()=>addParticipant(nameInput.value));
    nameInput.addEventListener('keydown', e=>{ if(e.key==='Enter'){ addParticipant(nameInput.value); } });

    clearBtn.addEventListener('click', ()=>{ if(confirm('¿Borrar todos los participantes?')){ participants=[]; pairs=[]; renderParticipants();  } });
    shuffleBtn.addEventListener('click', ()=>{ participants = shuffle(Array.from(participants)); renderParticipants(); });

    window.removeParticipant = function(i){ participants.splice(i,1); renderParticipants(); }
    function crearSorteo(){
        if(participants.length < 2){ alert('Necesitas al menos 2 participantes.'); return; }
        const name     = document.getElementById('sorteoname').value;
        const org_mail = document.getElementById('orgmail').value;
        
        if (!checkmail(org_mail)) {alert('Not valid ORG MAIL'); return; }
        if (name == "") {alert('Not valid Name'); return; }
        
        const noSelf     = document.getElementById('noSelf').checked;
        const noPartners = document.getElementById('noPartners').checked;
        
        json1 = {'name':name,'org_mail':org_mail,'parts':participants,'noSelf':noSelf,'noPartners':noPartners,'sortear':sortear};
        console.log(json1);
        fetch("https://gfsoluciones.cl/site/secret_santa/api/newsorteo/<?= $data_s['ID'];?>", {
                method: "POST",
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(json1),
              }).then(response => {
                                    if (!response.ok) {throw new Error('network returns error');}
                                    return response.json();
                }).then((resp) => {
                                    if (resp.status == "OK"){
                                        pairsEl.innerHTML = "Sorteo Creado Correctamente";
                                        location.href = "https://gfsoluciones.cl/site/secret_santa/sorteos/"+resp.goto;
                                    }
                                    else{
                                        pairsEl.innerHTML = "Error al crear Sorteo";
                                    }
                    }).catch((error) => {console.log("error ", error);});
    }

    function crearSorteo(){
        if(participants.length < 2){ alert('Necesitas al menos 2 participantes.'); return; }
        const name     = document.getElementById('sorteoname').value;
        const org_mail = document.getElementById('orgmail').value;
        
        if (!checkmail(org_mail)) {alert('Not valid ORG MAIL'); return; }
        if (name == "") {alert('Not valid Name'); return; }
        
        const noSelf     = document.getElementById('noSelf').checked;
        const noPartners = document.getElementById('noPartners').checked;
        
        json1 = {'name':name,'org_mail':org_mail,'parts':participants,'noSelf':noSelf,'noPartners':noPartners,'sortear':sortear};
        console.log(json1);
        fetch("https://gfsoluciones.cl/site/secret_santa/api/newsorteo/<?= $data_s['ID'];?>", {
                method: "POST",
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(json1),
              }).then(response => {
                                    if (!response.ok) {throw new Error('network returns error');}
                                    return response.json();
                }).then((resp) => {
                                    if (resp.status == "OK"){
                                        pairsEl.innerHTML = "Sorteo Creado Correctamente";
                                        location.href = "https://gfsoluciones.cl/site/secret_santa/sorteos/"+resp.goto;
                                    }
                                    else{
                                        pairsEl.innerHTML = "Error al crear Sorteo";
                                    }
                    }).catch((error) => {console.log("error ", error);});
    }

    function send_mails(element){
        document.getElementById('send_emails').style.display = 'none';
        pairsEl.innerHTML = "Enviando Correos";
        let uid = '';
        if (element) uid = element.id.replace('pid_','');
        json1 = {'sorteo':'<?= $data_s['ID'];?>','uid':uid};
        console.log(json1);
        fetch("https://gfsoluciones.cl/site/secret_santa/api/mails/<?= $data_s['ID'];?>", {
            
            method: "POST",
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(json1),
          }).then(response => {
                                if (!response.ok) {throw new Error('network returns error');}
                                return response.json();
            }).then((resp) => {
                                if (resp.status == "OK"){
                                    pairsEl.innerHTML = "Correos enviados correctamente";
                                    location.href = "https://gfsoluciones.cl/site/secret_santa/sorteos/"+resp.goto;
                                }
                                else{
                                    pairsEl.innerHTML = "Error al enviar Correos";
                                }
                }).catch((error) => {console.log("error ", error);});
    }

    generateBtn.addEventListener('click', crearSorteo);
    document.getElementById('sort').addEventListener('click', ()=>{sortear = true;crearSorteo();});
    document.getElementById('send_emails').addEventListener('click', ()=>{send_mails(null);});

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

    participants = <?= $participantes ?>;
    renderParticipants();
    
    const cards = document.querySelectorAll('.pcard');
    
    cards.forEach(card => {
        card.addEventListener('click', ()=>{showcard(card);})
    });
    
    const mail_v = document.querySelectorAll('.mail');
    mail_v.forEach(mail => {
            mail.addEventListener('click', function(event){
            var cvalue = this.innerText;
            var input;
            if (!this.querySelector('input')) { // Prevent creating multiple inputs
                input = document.createElement('input');
                input.type  = 'text';
                input.value = cvalue;
                this.innerHTML = '';
                this.appendChild(input);
                input.focus();
            }
            if (typeof input !== 'undefined') {
                input.addEventListener('blur', function() {
                    const newValue   = this.value;
                    const parentCell = this.parentNode;
                    parentCell.innerText = newValue;
                    // You can add logic here to save the updated value
                    if (cvalue != newValue){
                            if (!issorted) {
                            participants.forEach((p, i) =>{
                                if (p.email == cvalue){
                                    participants[i].email = newValue;
                                }
                            });
                            renderParticipants();
                            return;
                        }
                        const json1 = {'oldmail': cvalue,'newmail':newValue};
                        // console.log(json1);
                        fetch("https://gfsoluciones.cl/site/secret_santa/api/mails/<?= $data_s['ID'];?>", {
                            method: "PUT",
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify(json1),
                          }).then(response => {
                                                if (!response.ok) {throw new Error('network returns error');}
                                                return response.json();
                            }).then((resp) => {
                                                if (resp.status == "OK"){
                                                    pairsEl.innerHTML = "Correos Cambiado exitosamente";
                                                    location.href = "https://gfsoluciones.cl/site/secret_santa/sorteos/"+resp.goto;
                                                }
                                                else{
                                                    pairsEl.innerHTML = "Error al enviar Correos";
                                                }
                                }).catch((error) => {console.log("error ", error);});
                    }
                });
                input.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                          this.blur(); // Trigger blur to save changes
                    }
                });
            }
        });
    });
    function reveal(partid){
        console.log(partid);
        const uid = partid.id.replace('pid_','');
        fetch("https://gfsoluciones.cl/site/secret_santa/api/reveal/<?= $data_s['ID'];?>/"+uid, {
            method: "GET",
          }).then(response => {
                                if (!response.ok) {throw new Error('network returns error');}
                                return response.json();
            }).then((resp) => {
                                if (resp.status == "OK"){
                                    {alert('El AS es: '+resp.as);}
                                }
                                else{
                                    pairsEl.innerHTML = "Error al enviar Correos";
                                }
                }).catch((error) => {console.log("error ", error);});
    }
  </script>
