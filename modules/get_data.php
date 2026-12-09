<?php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_USERNAME', 'gfsoluci_api_admin');
define('DB_PASSWORD', 'REDACTED');
define('DB_DATABASE', 'gfsoluci_api_services');

    function get_data($_url){
        try {
            $db     = mysqli_connect(DB_HOST,DB_USERNAME,DB_PASSWORD,DB_DATABASE,DB_PORT);
        } catch (Exception $e) {
            error_log('Caught exception: '.$e->getMessage());
        }
        $url = mysqli_real_escape_string($db,$_url);
        $query = "SELECT c.ID,c.name,c.AS_ID,c.from_mail,c.seen,c.sorteo_id,b.name as 'AS_name' FROM secret_santa as c inner join secret_santa as b WHERE c.unique_url = '$url' and c.AS_ID = b.ID";
        $qres = mysqli_query($db,$query);
        $num_rows = $qres->num_rows;
        if ($num_rows == 1) {
            $data = $qres->fetch_all(MYSQLI_ASSOC);
            $sql2 = "UPDATE secret_santa SET lastseen = NOW(),seen = True WHERE unique_url = '$url'";
            mysqli_query($db,$sql2);
           
            $sorteo = $data[0]['sorteo_id'];
            $sql3 = "select name FROM secret_santa WHERE sorteo_id = '$sorteo'";;
            $qres = mysqli_query($db,$sql3);
            $data_names = $qres->fetch_all(MYSQLI_ASSOC);
            $all_names = [];
            foreach ($data_names as $name){
                array_push($all_names,$name['name']);
            }
            
            $quoted_array = array_map(function($item) {
                    return "'" . base64_encode($item) . "'";
                }, $all_names);

            $all_nam = implode(', ', $quoted_array);
            $query    = "SELECT c.name,'GF' as n_logo FROM secret_santa_sorteos as c WHERE c.ID = '$sorteo'";
            $qres     = mysqli_query($db,$query);
            $sd       = $qres->fetch_all(MYSQLI_ASSOC);
            return ["Status"=>'OK',"SS"=>$data[0],'all'=>$all_nam,'AS'=>base64_encode($data[0]['AS_name']),'SD'=>$sd[0]];
        }
        else {
            return ["Status"=>'ERROR',"SS"=>[]];
        }
    }

    function get_data_sorteo($_sorteo_id){
        try {
            $db     = mysqli_connect(DB_HOST,DB_USERNAME,DB_PASSWORD,DB_DATABASE,DB_PORT);
        } catch (Exception $e) {
            error_log('Caught exception: '.$e->getMessage());
        }
        $sorteo_id = mysqli_real_escape_string($db,$_sorteo_id);
        $query = "SELECT c.ID,c.name,c.from_mail,COALESCE(d.name, '') as fb_name,COALESCE(c.mail_sent, '') as mail_sent ,c.seen FROM secret_santa as c left join secret_santa as d ON d.ID = c.forbidden WHERE c.sorteo_id = '$sorteo_id'";
        $qres = mysqli_query($db,$query);
        $num_rows = $qres->num_rows;
        $data = $qres->fetch_all(MYSQLI_ASSOC);
        $participantes = [];
        foreach ($data as $part){
            array_push($participantes,['name'=>$part['name'],'email'=>$part['from_mail'],'forbidden'=>$part['fb_name'],'mail_sent'=>$part['mail_sent'],'seen'=>$part['seen'],'ID'=>$part['ID']]);
        }
        $query = "SELECT c.*, 'GF' as n_logo FROM secret_santa_sorteos as c WHERE c.id = '$sorteo_id'";
        $qres = mysqli_query($db,$query);
        $num_rows = $qres->num_rows;
        $datas = $qres->fetch_all(MYSQLI_ASSOC);
        return ['participantes'=>json_encode($participantes),'data_sorteo'=>$datas[0]];
    }

    function setmail($data){
        require_once 'sendmail.php';
        try {
            $db     = mysqli_connect(DB_HOST,DB_USERNAME,DB_PASSWORD,DB_DATABASE,DB_PORT);
        } catch (Exception $e) {
            error_log('Caught exception: '.$e->getMessage());
        }
        $url = mysqli_real_escape_string($db,$data->url);
        if ($data->scope == 'wishlist'){
            $query      = "SELECT c.ID,c.name,c.AS_ID,c.from_mail,c.seen,c.sorteo_id,b.name as 'AS_name',b.from_mail as 'AS_mail' FROM secret_santa as c inner join secret_santa as b ON b.ID = c.AS_ID WHERE b.unique_url = '$url'";
            $qres       = mysqli_query($db,$query);
            $resp       = $qres->fetch_all(MYSQLI_ASSOC);
                
            $sorteo_id  = $resp[0]['name'];
            $query      = "SELECT c.name FROM secret_santa_sorteos as c WHERE c.ID = '$sorteo_id'";
            $qres       = mysqli_query($db,$query);
            $sorteo     = $qres->fetch_all(MYSQLI_ASSOC);
                        
            $footer     = "Nos vemos el 24 en Oxalix 55!";
            
            $to         = $resp[0]['from_mail'];
            $to_name    = $resp[0]['name'];
            $from       = 'secretsanta@gfsoluciones.cl';
            $from_name  = 'Amigo Secreto Gaete-Ferarri';
            $newmsg     = str_replace("\n","<br>",$data->msg);
            $html       = "'<h1>Hola <b>".$to_name."</b></h1><p>Quien es tu Amigo Secreto te envio su <b>WishList!</b></p><br>".$newmsg."<br><p>".$footer;
            $txt        = "Hola ".$to_name.":\n Quien es tu Amigo secreto te envio su WishList!:\n".$data->msg."\n".$footer;
            $subject    = 'Wish list de tu Amigo Secreto Navidad '.$sorteo[0]['name'];
            $smr        = sendmail($to,$to_name,$from,$from_name,$subject,$html,$txt);
            return ['code'=>200,'status'=>$smr,'msg'=>"Enviado Correctamente"];
        }
        else if ($data->scope == 'message'){
            $query      = "SELECT c.ID,c.name,c.AS_ID,c.from_mail,c.seen,c.sorteo_id,b.name as 'AS_name',b.from_mail as 'AS_mail' FROM secret_santa as c inner join secret_santa as b ON b.ID = c.AS_ID WHERE c.unique_url = '$url'";
            $qres       = mysqli_query($db,$query);
            $resp       = $qres->fetch_all(MYSQLI_ASSOC);
                
            $sorteo_id  = $resp[0]['name'];
            $query      = "SELECT c.name FROM secret_santa_sorteos as c WHERE c.ID = '$sorteo_id'";
            $qres       = mysqli_query($db,$query);
            $sorteo     = $qres->fetch_all(MYSQLI_ASSOC);
                        
            $footer     = "Nos vemos el 24 en Oxalix 55!";
            
            $to         = $resp[0]['AS_mail'];
            $to_name    = $resp[0]['AS_name'];
            $from       = 'secretsanta@gfsoluciones.cl';
            $from_name  = 'Amigo Secreto Gaete-Ferarri';
            $newmsg     = str_replace("\n","<br>",$data->msg);
            $html       = "'<h1>Hola <b>".$to_name."</b></h1><p>Tu Amigo Secreto te envio un <b>Mensaje!:</b></p><br>".$newmsg."<br><br><p>".$footer;
            $txt        = "Hola ".$to_name.":\n Tu Amigo secreto te envio un mensaje:\n".$data->msg."\n".$footer;
            $subject    = 'Mensaje de tu Amigo Secreto Navidad '.$sorteo[0]['name'];
            $smr        = sendmail($to,$to_name,$from,$from_name,$subject,$html,$txt);
            return ['code'=>200,'status'=>$smr,'msg'=>"Enviado Correctamente"];
        }
        return ['code'=>400, 'status'=>'ERROR','msg'=>"Bad Request"];
    }

    function change_mail($sorteo_id,$_oldmail,$_newmail){
        try {
            $db       = mysqli_connect(DB_HOST,DB_USERNAME,DB_PASSWORD,DB_DATABASE,DB_PORT);
            $oldmail  = mysqli_real_escape_string($db,$_oldmail);
            $newmail  = mysqli_real_escape_string($db,$_newmail);
            $query    = "UPDATE secret_santa SET from_mail = '$newmail' WHERE sorteo_id = '$sorteo_id' and from_mail = '$oldmail'";
            $qres     = mysqli_query($db,$query);
            return ['code'=>200,'status'=>'OK','msg'=>"Correo Cambiado Correctamente",'goto'=>$sorteo_id];
        } catch (Exception $e) {
            error_log('Caught exception send_sorteo_mail: '.$e->getMessage());
            return ['code'=>500, 'status'=>'ERROR','msg'=>"Error",'goto'=>''];
        }
    }

    function send_sorteo_mail($sorteo_id,$_uid){
        require_once 'sendmail.php';
        try {
            $db     = mysqli_connect(DB_HOST,DB_USERNAME,DB_PASSWORD,DB_DATABASE,DB_PORT);
            
            $query    = "SELECT c.name FROM secret_santa_sorteos as c WHERE c.ID = '$sorteo_id'";
            $qres     = mysqli_query($db,$query);
            $sorteo   = $qres->fetch_all(MYSQLI_ASSOC);
            $only_id  = intval($_uid);

            if ($only_id == 0) $query    = "SELECT c.ID,c.name,c.from_mail as mail,c.unique_url FROM secret_santa as c WHERE c.sorteo_id = '$sorteo_id'";
            else               $query    = "SELECT c.ID,c.name,c.from_mail as mail,c.unique_url FROM secret_santa as c WHERE c.sorteo_id = '$sorteo_id' and c.ID = $only_id";
            $qres     = mysqli_query($db,$query);
            $num_rows = $qres->num_rows;
            $datas    = $qres->fetch_all(MYSQLI_ASSOC);

            for ($i = 0; $i<$num_rows;$i++){
                $uid       = $datas[$i]['ID'];
                $to        = $datas[$i]['mail'];
                $to_name   = $datas[$i]['name'];
                $tunique   = $datas[$i]['unique_url'];
                $link      = "https://gfsoluciones.cl/site/secret_santa/uniqueurl/".$tunique;
                $from      = 'secretsanta@gfsoluciones.cl';
                $from_name = 'Amigo Secreto '.$sorteo[0]['name'];
                $footer    = "Nos vemos el 24 en Oxalix 55!";
                $templatePath = 'modules/mail_link.html';
                $IMG_link     = "";
                if (file_exists($templatePath)) {
                    $html = file_get_contents($templatePath);
                } else {
                    die('Email template not found!');
                }
                $html = str_replace('{{S_NAME}}', $sorteo[0]['name'], $html);
                $html = str_replace('{{NAME}}',   $to_name, $html);
                $html = str_replace('{{LINK}}',   $link,    $html);
                $html = str_replace('{{FOOTER}}', $footer,    $html);
                $html = str_replace('{{IMG}}',    $footer,    $html);
                // $html      = "'<h1>Hola <b>".$to_name."</b></h1><p>Tu <b>link</b> para ver tu amigo secreto es:</p><br>".$link."<br><br><p>Nos Vemos el 24 en Oxalix 55!'";
                $txt       = "Hola ".$to_name.":\n Tu link para ver tu amigo secreto es:\n ".$link."\n".$footer;
                $subject   = 'Revisa quien es tu Amigo Secreto';
                $smr = sendmail($to,$to_name,$from,$from_name,$subject,$html,$txt);
                $query    = "UPDATE secret_santa SET mail_sent = 1 WHERE sorteo_id = '$sorteo_id' and ID = $uid";
                $qres     = mysqli_query($db,$query);
            }
            
            $query    = "UPDATE secret_santa_sorteos SET mail_sent = 1 WHERE ID = '$sorteo_id'";
            $qres     = mysqli_query($db,$query);
            return ['code'=>200,'status'=>'OK','msg'=>"Enviado Correctamente",'goto'=>$sorteo_id];
            
        } catch (Exception $e) {
            error_log('Caught exception send_sorteo_mail: '.$e->getMessage());
            return ['code'=>500, 'status'=>'ERROR','msg'=>"Error",'goto'=>''];
        }
    }

    function new_sorteo($data_in){
        
        $_name       = $data_in->name;
        $_org_mail   = $data_in->org_mail;
        $parts      = $data_in->parts;
        $noself     = ($data_in->noSelf == 'on') ? 1 : 0;
        $nopartners = ($data_in->noPartners == 'on') ? 1 : 0;
        
        try {
            $db     = mysqli_connect(DB_HOST,DB_USERNAME,DB_PASSWORD,DB_DATABASE,DB_PORT);

            $cuni = count($parts)+1;
            $uniq_ids = get_random_keys($cuni);
            $standardized_text = str_replace("\r\n", "\n", $uniq_ids);
            // Split by \n
            $uniq_id = explode("\n", $standardized_text);
            $name = mysqli_real_escape_string($db,$_name);
            $org_mail = mysqli_real_escape_string($db,$_org_mail);
            $sorteo_id = $uniq_id[0];
            $sql2 = "INSERT INTO `secret_santa_sorteos`(`ID`, `name`, `created`, `org_mail`, `sorted`, `mail_sent`, `notself`, `noPartners`) VALUES ('$sorteo_id', '$name', current_timestamp(),'$org_mail',0,0,$noself,$nopartners);";
            mysqli_query($db,$sql2);
            $sql  = "INSERT INTO `secret_santa`( `sorteo_id`, `name`, `AS_ID`, `from_mail`, `unique_url`, `seen`, `lastseen`) VALUES\n";
            $values = [];
            for ($i = 0; $i < count($parts); $i++){
                $tname = $parts[$i]->name;
                $tmail = $parts[$i]->email;
                $j = $i + 1;
                array_push($values,"('$sorteo_id','$tname',NULL,'$tmail','$uniq_id[$j]',0,0)");
            }
            $sql =  $sql.implode(', ', $values);
            $sql = $sql.";";
            mysqli_query($db,$sql);

            for ($i = 0; $i < count($parts); $i++){
                $tname = $parts[$i]->name;
                $tmail = $parts[$i]->email;
                $tforbidden = $parts[$i]->forbidden;
                if ($tforbidden != ""){
                    $sql = "UPDATE `secret_santa` SET forbidden = (Select ID from `secret_santa` where name = '$tforbidden' and sorteo_id = '$sorteo_id' ) where sorteo_id = '$sorteo_id' and from_mail = '$tmail'";
                    mysqli_query($db,$sql);
                }
            }
            if ($data_in->sortear) {
                $rsort = sort_sorteo($sorteo_id);
                return ['code'=>$rsort['code'], 'status'=>$rsort['status'],'msg'=>$rsort['msg'],'goto'=>$rsort['goto']];
            }
            return ['code'=>200, 'status'=>'OK','msg'=>'OK','goto'=>$uniq_id[0]];
        } catch (Exception $e) {
            error_log('Caught exception: '.$e->getMessage());
            return ['code'=>500, 'status'=>'ERROR','msg'=>"Error",'goto'=>''];
        }
        
    }

    function get_as($_sorteo_id,$_uid){
        try {
            $db       = mysqli_connect(DB_HOST,DB_USERNAME,DB_PASSWORD,DB_DATABASE,DB_PORT);
            $uid       = mysqli_real_escape_string($db,$_uid);
            $sorteo_id = mysqli_real_escape_string($db,$_sorteo_id);
            $query    = "SELECT b.name as 'AS_name' FROM secret_santa as c inner join secret_santa as b ON b.ID = c.AS_ID WHERE c.ID = '$uid' and c.sorteo_id = '$sorteo_id'";
            $qres     = mysqli_query($db,$query);
            $num_rows = $qres->num_rows;
            $datas    = $qres->fetch_all(MYSQLI_ASSOC);
            return ['code'=>200, 'status'=>'OK','as'=>$datas[0]['AS_name']];
        } catch (Exception $e) {
            error_log('Caught exception: '.$e->getMessage());
            return ['code'=>500, 'status'=>'ERROR','as'=>"Error"];
        }
        return ['code'=>400, 'status'=>'ERROR','as'=>"BAD REQUEST"];
    }

    function update_sorteo($sorteo_id,$data_in){
        $parts      = $data_in->parts;
        $noself     = ($data_in->noSelf == 'on') ? 1 : 0;
        $nopartners = ($data_in->noPartners == 'on') ? 1 : 0;
        try {
            $db     = mysqli_connect(DB_HOST,DB_USERNAME,DB_PASSWORD,DB_DATABASE,DB_PORT);
            
            $sqlupd = "UPDATE `secret_santa_sorteos` SET notself = $noself, noPartners = $nopartners WHERE ID = '$sorteo_id'";
            mysqli_query($db,$sqlupd);
            
            $cuni = count($parts) + 1;
            $uniq_ids = get_random_keys($cuni);
            $standardized_text = str_replace("\r\n", "\n", $uniq_ids);
            $uniq_id = explode("\n", $standardized_text);
            $sql2 = "DELETE FROM `secret_santa` where sorteo_id = '$sorteo_id';";
            mysqli_query($db,$sql2);
            $sql = "INSERT INTO `secret_santa`( `sorteo_id`, `name`, `AS_ID`, `from_mail`, `unique_url`, `seen`, `lastseen`) VALUES\n";
            $values = [];
            for ($i = 0; $i < count($parts); $i++){
                $tname = $parts[$i]->name;
                $tmail = $parts[$i]->email;
                $j = $i + 1;
                array_push($values,"('$sorteo_id','$tname',NULL,'$tmail','$uniq_id[$j]',0,0)");
            }
            $sql =  $sql.implode(', ', $values);
            $sql = $sql.";";
            mysqli_query($db,$sql);
            
            for ($i = 0; $i < count($parts); $i++){
                $tname = $parts[$i]->name;
                $tmail = $parts[$i]->email;
                $tforbidden = $parts[$i]->forbidden;
                if ($tforbidden != ""){
                    $sql = "UPDATE `secret_santa` SET forbidden = (Select ID from `secret_santa` where name = '$tforbidden' and sorteo_id = '$sorteo_id' ) where sorteo_id = '$sorteo_id' and from_mail = '$tmail'";
                    mysqli_query($db,$sql);
                }
            }
            if ($data_in->sortear) {
                $rsort = sort_sorteo($sorteo_id);
                return ['code'=>$rsort['code'], 'status'=>$rsort['status'],'msg'=>$rsort['msg'],'goto'=>$rsort['goto']];
            }
            return ['code'=>200, 'status'=>'OK','msg'=>'OK','goto'=>$uniq_id[0]];
        } catch (Exception $e) {
            error_log('Caught exception: '.$e->getMessage());
            return ['code'=>500, 'status'=>'ERROR','msg'=>"Error",'goto'=>""];
        }
    }

    function get_random_keys($cant){
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://www.random.org/strings/?num=".$cant."&len=16&digits=on&upperalpha=on&loweralpha=on&unique=on&format=plain&rnd=new");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Return the response as a string
        $response = curl_exec($ch);
        curl_close($ch);
        
        return $response;
    }
    
    function get_random_list($max){
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://www.random.org/sequences/?min=0&max=".$max."&col=1&format=plain&rnd=new");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Return the response as a string
        $response = curl_exec($ch);
        curl_close($ch);
        $standardized_text = str_replace("\r\n", "\n", $response);
        $randlist = explode("\n", $standardized_text);
        array_pop($randlist);
        return $randlist;
    }

    function get_random_nums($cant,$min,$max){
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://www.random.org/integers/?num=".$cant."&min=".$min."&max=".$max."&col=1&base=10&format=plain&rnd=new");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Return the response as a string
        $response = curl_exec($ch);
        curl_close($ch);
        $standardized_text = str_replace("\r\n", "\n", $response);
        $randlist = explode("\n", $standardized_text);
        array_pop($randlist);
        return $randlist;
    }

    function sort_sorteo($sorteo_id){
        try {
            $db     = mysqli_connect(DB_HOST,DB_USERNAME,DB_PASSWORD,DB_DATABASE,DB_PORT);
            
            $confq  = "SELECT * from `secret_santa_sorteos` WHERE ID = '$sorteo_id'";
            $qres   = mysqli_query($db,$confq);
            $confr  = $qres->fetch_all(MYSQLI_ASSOC);
            $conf   = $confr[0];
            
            $qdata  = "SELECT ID,COALESCE(forbidden,0) as forbidden from `secret_santa` WHERE sorteo_id = '$sorteo_id'";
            $qres   = mysqli_query($db,$qdata);
            $res    = $qres->fetch_all(MYSQLI_ASSOC);
            $cant   = count($res);
            $sorted = [];
            $order  = [];
            for ($i=0;$i<$cant;$i++){
                $sorted[$res[$i]['ID']] = ['forbidden'=>$res[$i]['forbidden'],'AS_ID'=>0];
                array_push($order,$res[$i]['ID']);
                // error_log(json_encode($sorted));
            }
            $fail = true;
            $try  = 0;
            while ($fail){
                $try++;
                $fail = false;
                $avai     = $order;
                $randlist = get_random_list($cant-1);
                $randnums = get_random_nums($cant*2,99,99999);
                error_log("randnums: ".implode('.',$randnums));
                for ($i=0; $i<$cant; $i++){
                    $posible = $avai;
                    $cu      = $order[$randlist[$i]];
                    if ($sorted[$cu]['forbidden'] != 0) $posible = array_diff($posible, [$sorted[$cu]['forbidden']]);
                    if ($conf['notself'])               $posible = array_diff($posible, [$cu]);
                    if ($conf['noPartners']){
                        foreach ($sorted as $tcu => $val){
                            if ($val['AS_ID'] == $cu) {
                                $posible = array_diff($posible, [$tcu]);
                            }
                        }
                    }
                    $temp3 = [];
                    foreach ($posible as $p) array_push($temp3,$p);
                    
                    if (count($temp3) > 1) $as_key = intval(intval($randnums[$i])%(count($temp3)));
                    else if (count($temp3) == 0){
                        $fail = true;
                        break;
                    }
                    else $as_key = 0;
                    $sorted[$cu]['AS_ID'] = $temp3[$as_key];
                    $avai = array_diff($avai, [$temp3[$as_key]]);
                }
                if ($try > 10){
                    error_log("Tryed over 10 times");
                    return ['code'=>500, 'status'=>'ERROR','msg'=>"Error"];
                }
            }
            error_log("Tryed ".$try." times");
            error_log(json_encode($sorted));
            foreach ($sorted as $tcu => $val){
                $ascu = $val['AS_ID'];
                $sqlupd = "UPDATE `secret_santa` SET AS_ID = $ascu WHERE sorteo_id = '$sorteo_id' and ID = $tcu";
                mysqli_query($db,$sqlupd);
            }

            ##VALIDATE+
            $qdata  = "SELECT ID,COALESCE(forbidden,0) as forbidden from `secret_santa` WHERE sorteo_id = '$sorteo_id'";
            $qres   = mysqli_query($db,$qdata);
            $res    = $qres->fetch_all(MYSQLI_ASSOC);
            $cant   = count($res);
            $sortedf = [];
            $status = true;
            for ($i=0;$i<$cant;$i++){
                $sorted[$res[$i]['ID']] = ['forbidden'=>$res[$i]['forbidden'],'AS_ID'=>0];
                array_push($order,$res[$i]['ID']);
            }
            
            foreach ($sortedf as $tcu => $val){
                $f      = $val['forbidden'];
                $ascu   = $val['AS_ID'];
                $asas   = $val['AS_ID'];
                if ($f == $ascu) $status = false;
                if ($conf['noPartners'] and ($tcu == $asas)) $status = false;
                if ($conf['notself'] and ($tcu == $ascu)) $status = false;
            }
            
            if ($status){
                $sqlupd = "UPDATE `secret_santa_sorteos` SET sorted = 1 WHERE ID = '$sorteo_id'";
                mysqli_query($db,$sqlupd);
                return ['code'=>200, 'status'=>'OK','msg'=>'OK','goto'=>$sorteo_id];
            }
            error_log("Validation Failed!!");
            return ['code'=>500, 'status'=>'ERROR','msg'=>"Error",'goto'=>""];
        } catch (Exception $e) {
            error_log('Caught exception: '.$e->getMessage());
            return ['code'=>500, 'status'=>'ERROR','msg'=>"Error",'goto'=>""];
        }
    }
?>