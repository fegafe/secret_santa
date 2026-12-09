<?php
require_once __DIR__ . '/modules/config.php';

function sendResponse($code, $data = null) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data ?? ['status' => 'ERROR', 'msg' => 'Fail']);
    exit;
}

function sendResult(array $r) {
    $code = $r['code'];
    unset($r['code']);
    sendResponse($code, $r);
}

function notFoundPage($msg) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>No encontrado</title></head>'
       . '<body style="font-family:sans-serif;text-align:center;padding:3em"><h1>' . e($msg) . '</h1></body></html>';
    exit;
}

function readJsonBody() {
    $data = json_decode(file_get_contents('php://input'));
    if (!is_object($data)) sendResponse(400, ['status' => 'ERROR', 'msg' => 'Bad Request']);
    return $data;
}

set_exception_handler(function (Throwable $e) {
    error_log('Unhandled ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) sendResponse(500, ['status' => 'ERROR', 'msg' => 'Error interno']);
    exit;
});

// Route relative to the app's base path (e.g. /site/secret_santa).
$method   = $_SERVER['REQUEST_METHOD'];
$path     = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '', '/');
$basePath = trim(parse_url(base_url(), PHP_URL_PATH) ?? '', '/');
if ($basePath !== '' && strpos($path . '/', $basePath . '/') === 0) {
    $path = trim(substr($path, strlen($basePath)), '/');
}
$route = $path === '' ? [] : array_map('rawurldecode', explode('/', $path));
$n     = count($route);
$r0    = $route[0] ?? '';
$r1    = $route[1] ?? '';

if ($method === 'GET') {
    if ($r0 === 'uniqueurl' && $n === 2) {
        require_once __DIR__ . '/modules/get_data.php';
        $unique_url = $route[1];
        $data = get_data($unique_url);
        if ($data['Status'] !== 'OK') notFoundPage('Link no válido');
        include __DIR__ . '/modules/page_ver_amigo.php';
        exit;
    }
    if ($r0 === 'sorteos' && $n <= 2) {
        $sorteo_id     = null;
        $participantes = [];
        $data_s        = ['name' => 'Nuevo Sorteo', 'mail_sent' => 0, 'sorted' => 0, 'ID' => '', 'org_mail' => '',
                          'notself' => 1, 'noPartners' => 0, 'n_logo' => cfg('logo_text', ''), 'footer' => ''];
        if ($n === 2) {
            require_once __DIR__ . '/modules/get_data.php';
            $found = get_data_sorteo($route[1]);
            if ($found === null) notFoundPage('Sorteo no encontrado');
            $sorteo_id     = $found['data_sorteo']['ID'];
            $participantes = $found['participantes'];
            $data_s        = $found['data_sorteo'];
        }
        include __DIR__ . '/modules/page_sorteos.php';
        exit;
    }
    if ($r0 === 'api' && $r1 === 'reveal' && $n === 4) {
        require_once __DIR__ . '/modules/get_data.php';
        $resp = get_as($route[2], $route[3]);
        sendResponse($resp['code'], ['status' => $resp['status'], 'as' => $resp['as']]);
    }
}
elseif ($method === 'POST') {
    if ($r0 === 'api' && $r1 === 'msg' && $n === 2) {
        require_once __DIR__ . '/modules/get_data.php';
        sendResult(setmail(readJsonBody()));
    }
    if ($r0 === 'api' && $r1 === 'newsorteo' && ($n === 2 || $n === 3)) {
        require_once __DIR__ . '/modules/get_data.php';
        $body = readJsonBody();
        sendResult($n === 3 ? update_sorteo($route[2], $body) : new_sorteo($body));
    }
    if ($r0 === 'api' && $r1 === 'mails' && $n === 3) {
        require_once __DIR__ . '/modules/get_data.php';
        $body = readJsonBody();
        sendResult(send_sorteo_mail($route[2], $body->uid ?? 0));
    }
}
elseif ($method === 'PUT') {
    if ($r0 === 'api' && $r1 === 'mails' && $n === 3) {
        require_once __DIR__ . '/modules/get_data.php';
        $body = readJsonBody();
        sendResult(change_mail($route[2], $body->oldmail ?? '', $body->newmail ?? ''));
    }
    if ($r0 === 'api' && $r1 === 'footer' && $n === 3) {
        require_once __DIR__ . '/modules/get_data.php';
        $body = readJsonBody();
        sendResult(set_footer($route[2], $body->footer ?? ''));
    }
}

sendResponse(404, ['status' => 'ERROR', 'msg' => 'Not Found']);
