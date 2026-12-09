<?php ?>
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
    <div class="snow" aria-hidden="true" id="snow"></div>
    <div class="hero">
      <div class="logo"><?= $data['SD']['n_logo'];?></div>
      <div>
        <h1>Fiesta Navideña <?= $data['SD']['name'];?></h1>
        <h1 class="lead">Hola <?= $data['SS']['name'];?></p>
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
                <p> EL que es tu amigo secreto recibirá un correo con tu wishlist!:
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
<small style="position:absolute;bottom:0;;opacity:0.85">made by Fegafe, Powered by Random.org</small>
<script>
    const strings = [<?= $data['all']?>];
    const finalString = '<?= $data['AS']?>'; // The predefined winner
    let isSpinning = false;
    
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
        const baseInterval = 60; // Starting interval in ms
        
        const interval = setInterval(() => {
            // Show random string from the array
            const randomString = strings[Math.floor(Math.random() * strings.length)];
            display.textContent =  atob(randomString);
            
            counter++;
            
            // Gradually slow down
            if (counter >= totalSpins) {
                clearInterval(interval);
                
                // Final reveal with delay
                setTimeout(() => {
                    display.textContent = atob(finalString);
                    display.classList.remove('spinning');
                    display.classList.add('final');
                    isSpinning = false;
                    btn.disabled = false;
                    document.getElementById('side-panel').classList.remove('hide');
                }, 200);
            }
        }, baseInterval + (counter * 3)); // Gradually increase interval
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
    function sendmsg(element){
        let send = false;
        let textarea;
        let div;
        if (element.id == 'sendBtn_wish'){
            div = "wish-list";
            textarea = "wishlist";
            send = true;
        }
        else if (element.id == 'sendBtn_msg'){
            div    = "anon_message";
            textarea = "message";
            send = true;
        }
        if (send){
            const msg = document.getElementById(textarea).value;
            document.getElementById(div).innerHTML = "";
            const url = '<?= $path_segments[3]; ?>';
            const json = {"scope":textarea,"msg":msg,"url":url};
            console.log(json);
            fetch("https://gfsoluciones.cl/site/secret_santa/api/msg/", {
                method: "POST",
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(json),
              }).then(response => {
                                    if (!response.ok) {throw new Error('network returns error');}
                                    return response.json();
                }).then((resp) => {
                                    if (resp.status == "OK"){
                                        document.getElementById(div).innerHTML = "Mensaje enviado Correctamente";
                                    }
                                    else{
                                        document.getElementById(div).innerHTML = "Error al Enviar Mensaje";
                                    }
                    }).catch((error) => {console.log("error ", error);});
            
        }
    }
  </script>
</body>
</html>