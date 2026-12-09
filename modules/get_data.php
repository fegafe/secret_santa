<?php
require_once __DIR__ . '/config.php';

const MAX_PARTICIPANTS = 200;
const MAX_MESSAGE_LEN  = 10000; // bytes
const MAX_FOOTER_LEN   = 1000;  // bytes
const MAX_NAME_LEN     = 50;    // characters: secret_santa.name is varchar(50)

/** Character count (UTF-8), without depending on the mbstring extension. */
function text_length($s) {
    $n = preg_match_all('/./us', (string)$s);
    return $n === false ? strlen((string)$s) : $n;
}

// ---------------------------------------------------------------------------
// Database helpers (one shared connection, prepared statements only)
// ---------------------------------------------------------------------------

function db() {
    static $db = null;
    if ($db === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // errors throw exceptions
        $c  = cfg('db');
        $db = new mysqli($c['host'], $c['user'], $c['password'], $c['database'], (int)$c['port']);
        // Only set once the tables are utf8mb4 (see sql/2026-12-09_utf8mb4_and_fixes.sql).
        if (!empty($c['charset'])) $db->set_charset($c['charset']);
    }
    return $db;
}

/** Runs a prepared statement. $types uses bind_param letters (s, i, ...). */
function q($sql, $types = '', ...$params) {
    $stmt = db()->prepare($sql);
    if ($types !== '') $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $stmt;
}

function q_all($sql, $types = '', ...$params) {
    return q($sql, $types, ...$params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function q_one($sql, $types = '', ...$params) {
    $rows = q_all($sql, $types, ...$params);
    return $rows[0] ?? null;
}

function result($code, $status, $msg, $extra = []) {
    return array_merge(['code' => $code, 'status' => $status, 'msg' => $msg], $extra);
}

function get_sorteo($sorteo_id) {
    return q_one("SELECT ID, name, org_mail, sorted, mail_sent, notself, noPartners, footer
                  FROM secret_santa_sorteos WHERE ID = ?", 's', (string)$sorteo_id);
}

/** The footer shown in this draw's emails and page: its own, or the default from config. */
function sorteo_footer($sorteo) {
    $own = trim((string)($sorteo['footer'] ?? ''));
    return $own !== '' ? $own : (string)cfg('footer', '');
}

/** Validates a footer sent by the organizer page. Returns [footer, error]. */
function clean_footer($raw) {
    $footer = trim(str_replace("\r\n", "\n", (string)$raw));
    if (strlen($footer) > MAX_FOOTER_LEN) return [null, 'El mensaje del pie es demasiado largo'];
    return [$footer, null];
}

function sorteo_admin_url($sorteo_id) {
    return base_url() . '/sorteos/' . rawurlencode($sorteo_id);
}

// ---------------------------------------------------------------------------
// Randomness (local CSPRNG, no external service)
// ---------------------------------------------------------------------------

function random_key($len = 16) {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    $max   = strlen($chars) - 1;
    $key   = '';
    for ($i = 0; $i < $len; $i++) $key .= $chars[random_int(0, $max)];
    return $key;
}

function secure_shuffle(array $a) {
    for ($i = count($a) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$a[$i], $a[$j]] = [$a[$j], $a[$i]];
    }
    return $a;
}

// ---------------------------------------------------------------------------
// Participant page
// ---------------------------------------------------------------------------

/** Data for the page a participant opens from their personal link. */
function get_data($url) {
    if (!is_string($url) || $url === '') return ['Status' => 'ERROR'];

    $me = q_one("SELECT c.ID, c.name, c.sorteo_id, b.name AS AS_name
                 FROM secret_santa c JOIN secret_santa b ON b.ID = c.AS_ID
                 WHERE c.unique_url = ?", 's', $url);
    if (!$me) return ['Status' => 'ERROR'];

    q("UPDATE secret_santa SET lastseen = NOW(), seen = 1 WHERE unique_url = ?", 's', $url);

    $names  = array_column(q_all("SELECT name FROM secret_santa WHERE sorteo_id = ?", 's', $me['sorteo_id']), 'name');
    $sorteo = get_sorteo($me['sorteo_id']);

    return [
        'Status' => 'OK',
        'SS'     => ['name' => $me['name']],
        // Names are base64-encoded so the result is not visible at a glance in the page source.
        'all'    => array_map('base64_encode', $names),
        'AS'     => base64_encode($me['AS_name']),
        'SD'     => ['name' => $sorteo['name'] ?? '', 'n_logo' => cfg('logo_text', ''), 'footer' => sorteo_footer($sorteo)],
    ];
}

/** Sends a wishlist (to whoever gives me a gift) or an anonymous message (to my giftee). */
function setmail($data) {
    require_once __DIR__ . '/sendmail.php';

    $url   = is_object($data) && isset($data->url)   ? (string)$data->url   : '';
    $scope = is_object($data) && isset($data->scope) ? (string)$data->scope : '';
    $msg   = is_object($data) && isset($data->msg)   ? trim((string)$data->msg) : '';

    if ($url === '' || $msg === '' || !in_array($scope, ['wishlist', 'message'], true)) {
        return result(400, 'ERROR', 'Bad Request');
    }
    if (strlen($msg) > MAX_MESSAGE_LEN) {
        return result(400, 'ERROR', 'Mensaje demasiado largo');
    }

    if ($scope === 'wishlist') {
        // Recipient: the participant whose AS is the owner of this link.
        $row = q_one("SELECT c.name AS to_name, c.from_mail AS to_mail, c.sorteo_id
                      FROM secret_santa c JOIN secret_santa b ON b.ID = c.AS_ID
                      WHERE b.unique_url = ?", 's', $url);
        $title      = '¡Llegó una wishlist!';
        $intro      = 'La persona a la que le regalas te envió su wishlist. Úsala como inspiración:';
        $subject    = 'Wishlist de tu amigo secreto · ';
    } else {
        // Recipient: the AS of the owner of this link.
        $row = q_one("SELECT b.name AS to_name, b.from_mail AS to_mail, c.sorteo_id
                      FROM secret_santa c JOIN secret_santa b ON b.ID = c.AS_ID
                      WHERE c.unique_url = ?", 's', $url);
        $title      = 'Tienes un mensaje secreto';
        $intro      = 'Tu amigo secreto te escribió. No sabemos quién es… y tú tampoco 🤫';
        $subject    = 'Mensaje de tu amigo secreto · ';
    }
    if (!$row) return result(404, 'ERROR', 'Not Found');

    $sorteo  = get_sorteo($row['sorteo_id']);
    $s_name  = $sorteo['name'] ?? '';
    $footer  = sorteo_footer($sorteo);
    $html    = render_email([
        'preheader' => $intro,
        'eyebrow'   => 'Amigo Secreto · ' . $s_name,
        'title'     => $title,
        'greeting'  => 'Hola ' . $row['to_name'] . ',',
        'content'   => email_paragraph(e($intro)) . email_quote($msg),
        'footer'    => $footer,
    ]);
    $txt     = 'Hola ' . $row['to_name'] . ",\n\n" . $intro . "\n\n" . strip_format($msg) . "\n\n" . strip_format($footer);
    $smr     = sendmail($row['to_mail'], $row['to_name'], cfg('mail_from'), trim(cfg('from_name') . ' ' . $s_name),
                        $subject . $s_name, $html, $txt);

    return $smr === 'OK' ? result(200, 'OK', 'Enviado Correctamente')
                         : result(502, 'ERROR', 'No se pudo enviar el correo');
}

// ---------------------------------------------------------------------------
// Organizer page
// ---------------------------------------------------------------------------

/** Data for the organizer page, or null if the draw does not exist. */
function get_data_sorteo($sorteo_id) {
    $sorteo = get_sorteo($sorteo_id);
    if (!$sorteo) return null;

    $rows = q_all("SELECT c.ID, c.name, c.from_mail, COALESCE(d.name, '') AS fb_name,
                          COALESCE(c.mail_sent, 0) AS mail_sent, c.seen
                   FROM secret_santa c LEFT JOIN secret_santa d ON d.ID = c.forbidden
                   WHERE c.sorteo_id = ?", 's', $sorteo['ID']);
    $participantes = array_map(function ($p) {
        return ['name' => $p['name'], 'email' => $p['from_mail'], 'forbidden' => $p['fb_name'],
                'mail_sent' => (int)$p['mail_sent'], 'seen' => (int)$p['seen'], 'ID' => (int)$p['ID']];
    }, $rows);

    $sorteo['n_logo'] = cfg('logo_text', '');
    return ['participantes' => $participantes, 'data_sorteo' => $sorteo];
}

/** Validates the participant list sent by the organizer page. Returns [list, error]. */
function clean_participants($parts) {
    if (!is_array($parts) || count($parts) < 2) return [null, 'Se necesitan al menos 2 participantes'];
    if (count($parts) > MAX_PARTICIPANTS)        return [null, 'Demasiados participantes'];
    $out = [];
    foreach ($parts as $p) {
        $name      = trim((string)($p->name ?? ''));
        $email     = trim((string)($p->email ?? ''));
        $forbidden = trim((string)($p->forbidden ?? ''));
        if ($name === '')                                  return [null, 'Participante sin nombre'];
        if (text_length($name) > MAX_NAME_LEN)             return [null, 'El nombre "' . $name . '" es muy largo (máximo ' . MAX_NAME_LEN . ' caracteres)'];
        if (text_length($forbidden) > MAX_NAME_LEN)        $forbidden = ''; // can't match any valid name anyway
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))    return [null, 'Correo no válido: ' . $email];
        $out[] = ['name' => $name, 'email' => $email, 'forbidden' => $forbidden];
    }
    return [$out, null];
}

/** Inserts participants with fresh personal links and resolves "forbidden" names to IDs. */
function insert_participants($sorteo_id, array $parts) {
    $ids_by_name = [];
    $new_ids     = [];
    foreach ($parts as $p) {
        q("INSERT INTO secret_santa (sorteo_id, name, AS_ID, from_mail, unique_url, seen, lastseen)
           VALUES (?, ?, NULL, ?, ?, 0, 0)", 'ssss', $sorteo_id, $p['name'], $p['email'], random_key());
        $id = db()->insert_id;
        $new_ids[] = $id;
        if (!isset($ids_by_name[$p['name']])) $ids_by_name[$p['name']] = $id;
    }
    foreach ($parts as $i => $p) {
        if ($p['forbidden'] !== '' && isset($ids_by_name[$p['forbidden']])) {
            q("UPDATE secret_santa SET forbidden = ? WHERE ID = ?", 'ii', $ids_by_name[$p['forbidden']], $new_ids[$i]);
        }
    }
}

function new_sorteo($data_in) {
    if (!is_object($data_in)) return result(400, 'ERROR', 'Bad Request', ['goto' => '']);

    $name     = trim((string)($data_in->name ?? ''));
    $org_mail = trim((string)($data_in->org_mail ?? ''));
    if ($name === '')                                 return result(400, 'ERROR', 'Nombre no válido', ['goto' => '']);
    if (!filter_var($org_mail, FILTER_VALIDATE_EMAIL)) return result(400, 'ERROR', 'Correo del organizador no válido', ['goto' => '']);
    [$parts, $err] = clean_participants($data_in->parts ?? null);
    if ($err) return result(400, 'ERROR', $err, ['goto' => '']);

    [$footer, $err] = clean_footer($data_in->footer ?? '');
    if ($err) return result(400, 'ERROR', $err, ['goto' => '']);

    $noself     = empty($data_in->noSelf) ? 0 : 1;
    $nopartners = empty($data_in->noPartners) ? 0 : 1;
    $sorteo_id  = random_key();

    db()->begin_transaction();
    try {
        q("INSERT INTO secret_santa_sorteos (ID, name, created, org_mail, sorted, mail_sent, notself, noPartners, footer)
           VALUES (?, ?, CURRENT_TIMESTAMP(), ?, 0, 0, ?, ?, ?)",
          'sssiis', $sorteo_id, $name, $org_mail, $noself, $nopartners, $footer);
        insert_participants($sorteo_id, $parts);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollback();
        throw $e;
    }

    // The draw is saved; a failed email must not undo that (the page shows the link too).
    try {
        $org_mail_sent = send_organizer_mail($sorteo_id, $name, $org_mail, count($parts), $footer);
    } catch (Throwable $e) {
        error_log('Organizer mail failed: ' . $e->getMessage());
        $org_mail_sent = false;
    }

    $r = !empty($data_in->sortear) ? sort_sorteo($sorteo_id) : result(200, 'OK', 'OK', ['goto' => $sorteo_id]);
    $r['goto'] = $sorteo_id;
    $r['org_mail_sent'] = $org_mail_sent;
    return $r;
}

/** Emails the organizer the admin link of a new draw. Returns true if sent. */
function send_organizer_mail($sorteo_id, $name, $org_mail, $count, $footer) {
    require_once __DIR__ . '/sendmail.php';
    $link  = sorteo_admin_url($sorteo_id);
    $intro = 'Tu sorteo «' . $name . '» quedó creado con ' . $count . ' participantes. '
           . 'Desde este link puedes editarlo, sortear y enviar los correos a cada participante.';
    $warn  = 'Guarda este correo: el link es la única forma de volver a administrar el sorteo. '
           . 'No lo compartas, porque con él se puede ver quién le regala a quién.';
    $html  = render_email([
        'preheader'    => 'Guarda el link para administrar tu sorteo',
        'eyebrow'      => 'Amigo Secreto · Organizador',
        'title'        => 'Tu sorteo está listo',
        'greeting'     => 'Hola,',
        'content'      => email_paragraph(e($intro)) . email_paragraph('<strong>' . e($warn) . '</strong>'),
        'button_url'   => $link,
        'button_label' => 'Administrar sorteo',
        'footer'       => $footer !== '' ? $footer : (string)cfg('footer', ''),
    ]);
    $txt = "Hola,\n\n" . $intro . "\n\n" . $link . "\n\n" . $warn;
    $smr = sendmail($org_mail, '', cfg('mail_from'), trim(cfg('from_name') . ' ' . $name),
                    'Tu sorteo «' . $name . '» fue creado', $html, $txt);
    return $smr === 'OK';
}

/** Changes the footer of a draw. Allowed at any stage: it only affects future emails and the page. */
function set_footer($sorteo_id, $raw) {
    $sorteo = get_sorteo($sorteo_id);
    if (!$sorteo) return result(404, 'ERROR', 'Sorteo no encontrado', ['goto' => '']);
    [$footer, $err] = clean_footer($raw);
    if ($err) return result(400, 'ERROR', $err, ['goto' => $sorteo['ID']]);
    q("UPDATE secret_santa_sorteos SET footer = ? WHERE ID = ?", 'ss', $footer, $sorteo['ID']);
    return result(200, 'OK', 'Mensaje guardado', ['goto' => $sorteo['ID']]);
}

function update_sorteo($sorteo_id, $data_in) {
    if (!is_object($data_in)) return result(400, 'ERROR', 'Bad Request', ['goto' => '']);
    $sorteo = get_sorteo($sorteo_id);
    if (!$sorteo) return result(404, 'ERROR', 'Sorteo no encontrado', ['goto' => '']);
    // Once drawn, personal links exist and may have been sent: editing would invalidate them.
    if ($sorteo['sorted'] || $sorteo['mail_sent']) {
        return result(409, 'ERROR', 'El sorteo ya se realizó y no se puede editar', ['goto' => $sorteo['ID']]);
    }
    [$parts, $err] = clean_participants($data_in->parts ?? null);
    if ($err) return result(400, 'ERROR', $err, ['goto' => $sorteo['ID']]);

    [$footer, $err] = clean_footer($data_in->footer ?? '');
    if ($err) return result(400, 'ERROR', $err, ['goto' => $sorteo['ID']]);

    $noself     = empty($data_in->noSelf) ? 0 : 1;
    $nopartners = empty($data_in->noPartners) ? 0 : 1;

    db()->begin_transaction();
    try {
        q("UPDATE secret_santa_sorteos SET notself = ?, noPartners = ?, footer = ? WHERE ID = ?",
          'iiss', $noself, $nopartners, $footer, $sorteo['ID']);
        q("DELETE FROM secret_santa WHERE sorteo_id = ?", 's', $sorteo['ID']);
        insert_participants($sorteo['ID'], $parts);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollback();
        throw $e;
    }

    if (!empty($data_in->sortear)) return sort_sorteo($sorteo['ID']);
    return result(200, 'OK', 'OK', ['goto' => $sorteo['ID']]);
}

function change_mail($sorteo_id, $oldmail, $newmail) {
    $newmail = trim((string)$newmail);
    if (!filter_var($newmail, FILTER_VALIDATE_EMAIL)) return result(400, 'ERROR', 'Correo no válido', ['goto' => '']);
    $sorteo = get_sorteo($sorteo_id);
    if (!$sorteo) return result(404, 'ERROR', 'Sorteo no encontrado', ['goto' => '']);

    $stmt = q("UPDATE secret_santa SET from_mail = ? WHERE sorteo_id = ? AND from_mail = ?",
              'sss', $newmail, $sorteo['ID'], (string)$oldmail);
    if ($stmt->affected_rows < 1) return result(404, 'ERROR', 'Participante no encontrado', ['goto' => $sorteo['ID']]);
    return result(200, 'OK', 'Correo Cambiado Correctamente', ['goto' => $sorteo['ID']]);
}

/** Emails each participant their personal link. $uid = 0 sends to everyone. */
function send_sorteo_mail($sorteo_id, $uid) {
    require_once __DIR__ . '/sendmail.php';

    $sorteo = get_sorteo($sorteo_id);
    if (!$sorteo)          return result(404, 'ERROR', 'Sorteo no encontrado', ['goto' => '']);
    if (!$sorteo['sorted']) return result(409, 'ERROR', 'Primero hay que sortear', ['goto' => $sorteo['ID']]);

    $only_id = (int)$uid;
    if ($only_id === 0) {
        $people = q_all("SELECT ID, name, from_mail, unique_url FROM secret_santa WHERE sorteo_id = ?", 's', $sorteo['ID']);
    } else {
        $people = q_all("SELECT ID, name, from_mail, unique_url FROM secret_santa WHERE sorteo_id = ? AND ID = ?",
                        'si', $sorteo['ID'], $only_id);
    }
    if (!$people) return result(404, 'ERROR', 'Participante no encontrado', ['goto' => $sorteo['ID']]);

    $footer = sorteo_footer($sorteo);
    $failed = 0;

    foreach ($people as $p) {
        $link  = base_url() . '/uniqueurl/' . rawurlencode($p['unique_url']);
        $intro = 'Ya se hizo el sorteo de «' . $sorteo['name'] . '». Abre tu link personal para descubrir a quién le regalas.';
        $html  = render_email([
            'preheader'    => 'Descubre a quién le regalas',
            'eyebrow'      => 'Amigo Secreto · ' . $sorteo['name'],
            'title'        => '¡Ya tienes amigo secreto!',
            'greeting'     => 'Hola ' . $p['name'] . ',',
            'content'      => email_paragraph(e($intro))
                            . email_paragraph('Desde la misma página puedes enviarle tu wishlist a quien te regala, o un mensaje anónimo a tu amigo secreto.'),
            'button_url'   => $link,
            'button_label' => 'Ver mi amigo secreto',
            'note'         => 'Este link es solo tuyo: no lo reenvíes.',
            'footer'       => $footer,
        ]);
        $txt = 'Hola ' . $p['name'] . ",\n\n" . $intro . "\n\n" . $link . "\n\nEste link es solo tuyo: no lo reenvíes.\n\n" . strip_format($footer);
        $smr = sendmail($p['from_mail'], $p['name'], cfg('mail_from'), trim(cfg('from_name') . ' ' . $sorteo['name']),
                        '🎁 Descubre a quién le regalas · ' . $sorteo['name'], $html, $txt);
        if ($smr === 'OK') {
            q("UPDATE secret_santa SET mail_sent = 1 WHERE ID = ?", 'i', (int)$p['ID']);
        } else {
            $failed++;
        }
    }

    // Mark the draw as "mails sent" even with failures: the organizer page then
    // shows a per-person "Volver a Enviar" button, and the mail icon shows who got it.
    q("UPDATE secret_santa_sorteos SET mail_sent = 1 WHERE ID = ?", 's', $sorteo['ID']);

    if ($failed > 0) return result(502, 'ERROR', "$failed correo(s) no se pudieron enviar", ['goto' => $sorteo['ID']]);
    return result(200, 'OK', 'Enviado Correctamente', ['goto' => $sorteo['ID']]);
}

/** Organizer-only: returns the name of a participant's AS. */
function get_as($sorteo_id, $uid) {
    $row = q_one("SELECT b.name AS AS_name
                  FROM secret_santa c JOIN secret_santa b ON b.ID = c.AS_ID
                  WHERE c.ID = ? AND c.sorteo_id = ?", 'is', (int)$uid, (string)$sorteo_id);
    if (!$row) return ['code' => 404, 'status' => 'ERROR', 'as' => ''];
    return ['code' => 200, 'status' => 'OK', 'as' => $row['AS_name']];
}

// ---------------------------------------------------------------------------
// The draw
// ---------------------------------------------------------------------------

/** Whether giver $g may give to receiver $r, given the assignments made so far. */
function assignment_allowed($g, $r, array $assign, array $forbidden, $noSelf, $noMutual) {
    if ($noSelf && $g === $r) return false;
    if (($forbidden[$g] ?? 0) === $r) return false;
    if ($noMutual && $g !== $r && isset($assign[$r]) && $assign[$r] === $g) return false;
    return true;
}

/**
 * Finds a random assignment giver => receiver that respects all rules, using
 * backtracking so it only fails when no valid assignment exists (or the
 * search budget runs out on very large, very constrained groups).
 */
function find_assignment(array $ids, array $forbidden, $noSelf, $noMutual) {
    $givers = secure_shuffle($ids);
    $n      = count($givers);
    $assign = [];
    $taken  = [];
    $steps  = 0;

    $solve = function ($k) use (&$solve, &$assign, &$taken, &$steps, $givers, $n, $ids, $forbidden, $noSelf, $noMutual) {
        if ($k === $n) return true;
        if (++$steps > 200000) return false;
        $g = $givers[$k];
        foreach (secure_shuffle($ids) as $r) {
            if (isset($taken[$r])) continue;
            if (!assignment_allowed($g, $r, $assign, $forbidden, $noSelf, $noMutual)) continue;
            $assign[$g] = $r;
            $taken[$r]  = true;
            if ($solve($k + 1)) return true;
            unset($assign[$g], $taken[$r]);
        }
        return false;
    };

    return $solve(0) ? $assign : null;
}

/** Independent check of a finished assignment before it is saved. */
function validate_assignment(array $ids, array $assign, array $forbidden, $noSelf, $noMutual) {
    if (count($assign) !== count($ids)) return false;
    $receivers = array_values($assign);
    sort($receivers);
    $sorted_ids = $ids;
    sort($sorted_ids);
    if ($receivers !== $sorted_ids) return false;          // everyone gives once and receives once
    foreach ($assign as $g => $r) {
        if ($noSelf && $g === $r) return false;
        if (($forbidden[$g] ?? 0) === $r) return false;
        if ($noMutual && $g !== $r && ($assign[$r] ?? null) === $g) return false;
    }
    return true;
}

function sort_sorteo($sorteo_id) {
    $sorteo = get_sorteo($sorteo_id);
    if (!$sorteo) return result(404, 'ERROR', 'Sorteo no encontrado', ['goto' => '']);
    if ($sorteo['sorted']) return result(409, 'ERROR', 'El sorteo ya se realizó', ['goto' => $sorteo['ID']]);

    $rows = q_all("SELECT ID, COALESCE(forbidden, 0) AS forbidden FROM secret_santa WHERE sorteo_id = ?", 's', $sorteo['ID']);
    if (count($rows) < 2) return result(400, 'ERROR', 'Se necesitan al menos 2 participantes', ['goto' => $sorteo['ID']]);

    $ids       = [];
    $forbidden = [];
    foreach ($rows as $r) {
        $ids[] = (int)$r['ID'];
        $forbidden[(int)$r['ID']] = (int)$r['forbidden'];
    }
    $noSelf   = (bool)$sorteo['notself'];
    $noMutual = (bool)$sorteo['noPartners'];

    $assign = find_assignment($ids, $forbidden, $noSelf, $noMutual);
    if ($assign === null || !validate_assignment($ids, $assign, $forbidden, $noSelf, $noMutual)) {
        return result(422, 'ERROR', 'No es posible sortear con estas reglas', ['goto' => $sorteo['ID']]);
    }

    db()->begin_transaction();
    try {
        foreach ($assign as $giver => $receiver) {
            q("UPDATE secret_santa SET AS_ID = ? WHERE ID = ? AND sorteo_id = ?", 'iis', $receiver, $giver, $sorteo['ID']);
        }
        q("UPDATE secret_santa_sorteos SET sorted = 1 WHERE ID = ?", 's', $sorteo['ID']);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollback();
        throw $e;
    }
    return result(200, 'OK', 'OK', ['goto' => $sorteo['ID']]);
}
