<?php
$method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_segments = explode('/', trim($path, '/'));
if ($method === 'GET') {
    if ($path_segments[2] === 'uniqueurl') {
        if (count($path_segments) >= 4){
            require_once('modules/get_data.php');
            $data = get_data($path_segments[3]);
            if ($data['Status'] == 'OK') include 'ver_amigo.php';
            else sendResponse(400, ['Status'=>'Bad Request']);
            exit;
        }
    }
    else if ($path_segments[2] === 'sorteos'){
        include_once 'sorteos.php';
        exit;
    }
    else if ($path_segments[2] === 'api' && $path_segments[3] === 'reveal'){
        require_once 'modules/get_data.php';
        $resp = get_as($path_segments[4],$path_segments[5]);
        sendResponse($resp['code'], ['status'=>$resp['status'],'as'=>$resp['as']]);
    }
}
else if ($method === 'POST'){
    if ($path_segments[2] === 'api' && $path_segments[3] === 'msg'){
        require_once 'modules/get_data.php';
        $data_in = json_decode(file_get_contents("php://input"));
        $resp = setmail($data_in);
        sendResponse($resp['code'], ['status'=>$resp['status'],'msg'=>$resp['msg']]);
    }
    else if ($path_segments[2] === 'api' && $path_segments[3] === 'newsorteo'){
        require_once 'modules/get_data.php';
        $data_in = json_decode(file_get_contents("php://input"));
        if (count($path_segments)==5)
        {
            $resp = update_sorteo($path_segments[4],$data_in);
            sendResponse($resp['code'], ['status'=>$resp['status'],'msg'=>$resp['msg'],'goto'=>$resp['goto']]);
        }
        else if (count($path_segments)==4){
            $resp = new_sorteo($data_in);
            sendResponse($resp['code'], ['status'=>$resp['status'],'msg'=>$resp['msg'],'goto'=>$resp['goto']]);
        }
    }
    else if ($path_segments[2] === 'api' && $path_segments[3] === 'mails'){
        if (count($path_segments)==5){
            require_once 'modules/get_data.php';
            $data_in = json_decode(file_get_contents("php://input"));
            $resp = send_sorteo_mail($path_segments[4],$data_in->uid);
            sendResponse($resp['code'], ['status'=>$resp['status'],'msg'=>$resp['msg'],'goto'=>$resp['goto']]);
        }
    }
}
else if ($method === 'PUT'){
    if ($path_segments[2] === 'api' && $path_segments[3] === 'mails'){
        if (count($path_segments)==5){
            require_once 'modules/get_data.php';
            $data_in = json_decode(file_get_contents("php://input"));
            $resp = change_mail($path_segments[4],$data_in->oldmail,$data_in->newmail,);
            sendResponse($resp['code'], ['status'=>$resp['status'],'msg'=>$resp['msg'],'goto'=>$resp['goto']]);
        }
        
    }
}
sendResponse(418, ['Status'=>'i\'m a Teapot! Outside']);

function sendResponse($codigo, $datos = null) {
    http_response_code($codigo);
    if ($datos == null) {
        $datos=['Status'=>'Fail'];
    }
    echo json_encode($datos);
    die();
}
?>