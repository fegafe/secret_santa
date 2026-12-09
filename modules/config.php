<?php
/**
 * Loads the app configuration (credentials, URLs, texts) from a file that is
 * not committed. Lookup order:
 *   1. the path in the SECRET_SANTA_CONFIG environment variable
 *   2. secret_santa_config.php one level above the web root (outside public_html)
 *   3. config.php in the app folder (blocked from the web by .htaccess)
 * See config.sample.php for the expected keys.
 */
function app_config() {
    static $cfg = null;
    if ($cfg !== null) return $cfg;

    $candidates = [];
    if (getenv('SECRET_SANTA_CONFIG')) $candidates[] = getenv('SECRET_SANTA_CONFIG');
    if (!empty($_SERVER['DOCUMENT_ROOT'])) {
        $candidates[] = dirname(rtrim($_SERVER['DOCUMENT_ROOT'], '/\\')) . '/secret_santa_config.php';
    }
    $candidates[] = dirname(__DIR__) . '/config.php';

    foreach ($candidates as $file) {
        if (is_file($file)) {
            $cfg = require $file;
            return $cfg;
        }
    }
    error_log('Secret Santa: no configuration file found');
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'ERROR', 'msg' => 'Server not configured']);
    exit;
}

function cfg($key, $default = null) {
    $c = app_config();
    return array_key_exists($key, $c) ? $c[$key] : $default;
}

function base_url() {
    return rtrim(cfg('base_url'), '/');
}

/** Escape for HTML text and attributes. */
function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** Encode a value for safe embedding inside a <script> block. */
function js($v) {
    return json_encode($v, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
}
