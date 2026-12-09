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

// ---------------------------------------------------------------------------
// Light text formatting for user text (footer, wishlist, messages).
// Supported: **bold**, *italic*, __underline__, ~~strike~~, and lines starting
// with "- " as a bullet list. The text is HTML-escaped FIRST, so only these
// markers ever become tags. Keep in sync with formatText() in editor.js.
// ---------------------------------------------------------------------------

const FORMAT_PATTERNS = [
    '/\*\*(.+?)\*\*/u'                                  => '<strong>$1</strong>',
    '/__(.+?)__/u'                                      => '<u>$1</u>',
    '/~~(.+?)~~/u'                                      => '<s>$1</s>',
    '/(^|[^\w*])\*([^\s*](?:[^*]*[^\s*])?)\*(?![\w*])/u' => '$1<em>$2</em>',
];

function format_inline($escaped) {
    $out = preg_replace(array_keys(FORMAT_PATTERNS), array_values(FORMAT_PATTERNS), $escaped);
    return $out ?? $escaped;
}

/** User text -> safe HTML with the supported formatting. $list_style: inline CSS for <ul> (emails). */
function format_text($text, $list_style = '') {
    $lines   = explode("\n", str_replace("\r\n", "\n", (string)$text));
    $out     = '';
    $in_list = false;
    $first   = true;
    foreach ($lines as $line) {
        if (preg_match('/^\s*[-•]\s+(.*)$/u', $line, $m)) {
            if (!$in_list) {
                $out .= $list_style !== '' ? '<ul style="' . e($list_style) . '">' : '<ul>';
                $in_list = true;
            }
            $out .= '<li>' . format_inline(e($m[1])) . '</li>';
            continue;
        }
        if ($in_list) { $out .= '</ul>'; $in_list = false; }
        elseif (!$first) $out .= '<br>';
        $out .= format_inline(e($line));
        $first = false;
    }
    if ($in_list) $out .= '</ul>';
    return $out;
}

/** User text -> plain text without the formatting markers (for plain-text emails). */
function strip_format($text) {
    $plain = [
        '/\*\*(.+?)\*\*/u' => '$1', '/__(.+?)__/u' => '$1', '/~~(.+?)~~/u' => '$1',
        '/(^|[^\w*])\*([^\s*](?:[^*]*[^\s*])?)\*(?![\w*])/u' => '$1$2',
    ];
    $out = preg_replace(array_keys($plain), array_values($plain), (string)$text);
    return $out ?? (string)$text;
}

/** Cache-busting URL for a static file in the app folder. */
function asset_url($file) {
    return base_url() . '/' . $file . '?v=' . (int)@filemtime(dirname(__DIR__) . '/' . $file);
}

/** Encode a value for safe embedding inside a <script> block. */
function js($v) {
    return json_encode($v, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
}
