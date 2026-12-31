<?php
/**
 * update-articles.php - one-time text update for the 8 Neurostar articles.
 * preview : update-articles.php?key=KEY&do=preview   shows what will change, saves nothing
 * save    : update-articles.php?key=KEY&do=save      makes a backup table, then saves
 * delete  : update-articles.php?key=KEY&do=delete    deletes this file from the server
 * It is safe to run save two times. A change that is already there is skipped.
 */

// ===== SETTINGS: fill these from the project code (see fullblog.php) =====
// Keep the secret off GitHub. The private control page sends it in the HTTPS request body.
$_GET['key'] = $_POST['key'] ?? $_GET['key'] ?? '';
$submittedKey = is_string($_GET['key']) ? $_GET['key'] : '';
define('SCRIPT_KEY', hash_equals('c32369bf7e00001a9ebadfe8d21a4b35d5cd83a638ca89c36c3fe6f0f3d4d1e1', hash('sha256', $submittedKey)) ? $submittedKey : '');
const DB_FILE      = 'db.connection/db_connection.php';               // the file that fullblog.php includes for the database connection
const DB_VARIABLE  = 'conn';                 // name of the connection variable in that file, without $
const TABLE        = 'blogs';                // table with the articles
const COL_SLUG     = 'slug';                 // column that is compared with ?id=
const COL_TITLE_TE = 'telugu_title';             // Telugu title
const COL_EN       = 'full_content';           // English content (HTML)
const COL_TE       = 'telugu_full_content';           // Telugu content (HTML)
const COL_DATES    = ['created_at'];                     // date columns of the table, for example ['created_at', 'updated_at']. They keep their value.
const COL_CATEGORY = '';                     // category column, or '' to leave the categories as they are
const CAT_TABLE    = '';                     // only if COL_CATEGORY holds an id: the category table
const CAT_ID       = 'id';
const CAT_NAME     = 'name';
// ===== END OF SETTINGS. Do not change anything below this line. =====

const RIGHT_NAME = 'Neurostar Multi Speciality Hospital';
const WRONG_NAMES = ['Neurostar Multispeciality Hospital', 'Neurostar Multispecialty Hospital'];
const SITE = 'https://neurostarhospital.com/';

$NHS_VEINS = ['Varicose veins, NHS', 'https://www.nhs.uk/conditions/varicose-veins/'];
$NHS_PAD   = ['Peripheral arterial disease, NHS', 'https://www.nhs.uk/conditions/peripheral-arterial-disease-pad/'];

$ARTICLES = [
    'living-with-pacemaker-precautions' => [
        'names' => true,
        'en' => [
            // [old paragraph, new paragraph]. A new value of null deletes the paragraph.
            ['Living with a pacemaker requires ongoing attention to device function and overall heart health. Neurostar Multispeciality Hospital, Kakinada, provides a setting for patients to seek medical guidance regarding heart-related symptoms and cardiovascular health.', null],
            ['Dr. V. Guru Kiran Dangeti, Cardiologist (MBBS, MD – General Medicine, DM – Cardiology), is a suitable specialist to acknowledge in an educational article about heart rhythm conditions and cardiovascular care, subject to confirmation of his current role at the hospital.',
             'A pacemaker needs regular checks even when you feel well. Dr. V. Guru Kiran Dengeti, MD (General Medicine), DM (Cardiology), is the cardiologist at Neurostar Multi Speciality Hospital, Kakinada. Call 91214 76777 to ask about his OP timings, and bring your pacemaker card and old reports.'],
        ],
        'te_words' => [['Dr. V. Guru Kiran Dangeti', 'Dr. V. Guru Kiran Dengeti']],
        'before' => 'Medical disclaimer:',
        'page' => ['Cardiology and heart care', 'cardiology.php'],
        'source' => ['Pacemakers, NHS', 'https://www.nhs.uk/tests-and-treatments/pacemaker-implantation/'],
    ],
    'stroke-warning-signs-and-emergency-care' => [
        'category' => 'Neurology',
        'title_te' => [['మెదడుస్ట్రోక్', 'మెదడు స్ట్రోక్']],
        'en' => [
            ['If you are searching for stroke treatment in Kakinada, stroke emergency care in Kakinada, or a neurosurgeon in Kakinada, timely evaluation at a specialized hospital can be an important step when warning signs appear.',
             'If anyone near you in Kakinada shows these signs, bring them to the Neurostar emergency department at any hour. Call 91214 76777 on the way so that the team is ready.'],
        ],
        'te' => [
            ['మీరు కాకినాడలో స్ట్రోక్ చికిత్స, కాకినాడలో స్ట్రోక్ ఎమర్జెన్సీ కేర్ లేదా కాకినాడలో న్యూరోసర్జన్ కోసం వెతుకుతున్నట్లయితే, స్ట్రోక్ లక్షణాలు కనిపించినప్పుడు ఆలస్యం చేయకుండా ప్రత్యేక వైద్య కేంద్రంలో అత్యవసరంగా పరీక్షలు చేయించుకోవడం ఎంతో ముఖ్యం.',
             'కాకినాడలో ఎవరికైనా ఈ లక్షణాలు కనిపిస్తే, ఏ సమయంలోనైనా వెంటనే న్యూరోస్టార్ హాస్పిటల్ ఎమర్జెన్సీకి తీసుకురండి. వచ్చే దారిలో 91214 76777 కు ఫోన్ చేయండి.'],
        ],
        'page' => ['Neurology and stroke care', 'neurology.php'],
        'source' => ['Stroke, NHS', 'https://www.nhs.uk/conditions/stroke/'],
    ],
    'paralysis-causes-symptoms-treatment' => [
        'category' => 'Neurology',
        'names' => true,
        'page' => ['Neurology and stroke care', 'neurology.php'],
        'source' => ['Paralysis, NHS', 'https://www.nhs.uk/symptoms/paralysis/'],
    ],
    'peripheral-artery-disease-leg-pain' => [
        'category' => 'Vascular Care',
        'names' => true,
        'page' => ['Vascular surgery', 'Vascular-surgery.php'],
        'source' => $NHS_PAD,
    ],
    'diabetic-foot-wounds-warning-signs' => [
        'category' => 'Vascular Care',
        'page' => ['Vascular surgery', 'Vascular-surgery.php'],
        'source' => $NHS_PAD,
    ],
    'obesity-varicose-veins-causes-treatment' => [
        'names' => true,
        'page' => ['Varicose veins care', 'Vascular-surgery.php'],
        'source' => $NHS_VEINS,
    ],
    'leg-heaviness-swelling-varicose-veins' => [
        'page' => ['Varicose veins care', 'Vascular-surgery.php'],
        'source' => $NHS_VEINS,
    ],
    'heart-attack-symptoms-beyond-left-chest-pain' => [
        'names' => true,
        'page' => ['Cardiology and heart care', 'cardiology.php'],
        'source' => ['Heart attack, NHS', 'https://www.nhs.uk/conditions/heart-attack/'],
    ],
];

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
if (strlen(SCRIPT_KEY) < 32 || !hash_equals(SCRIPT_KEY, (string)($_GET['key'] ?? ''))) {
    http_response_code(404);
    exit("Not found\n");
}
$do = $_GET['do'] ?? 'preview';
if ($do === 'delete') {
    exit(@unlink(__FILE__) ? "This file is deleted from the server.\n" : "Could not delete. Delete update-articles.php by hand.\n");
}
if ($do !== 'preview' && $do !== 'save') {
    exit("Use do=preview, do=save or do=delete\n");
}
$save = $do === 'save';

require_once __DIR__ . '/' . DB_FILE;
$db = ${DB_VARIABLE} ?? null;
if (!($db instanceof mysqli) && !($db instanceof PDO)) {
    exit("STOP: no database connection in \$" . DB_VARIABLE . ". Correct DB_FILE and DB_VARIABLE.\n");
}
if ($db instanceof mysqli) {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
} else {
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}

function q(string $name): string { return '`' . str_replace('`', '``', $name) . '`'; }

function run($db, string $sql, array $values = []): array
{
    if ($db instanceof PDO) {
        $st = $db->prepare($sql);
        $st->execute($values);
        return $st->columnCount() ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
    }
    $st = $db->prepare($sql);
    if ($values) {
        $st->bind_param(str_repeat('s', count($values)), ...$values);
    }
    $st->execute();
    $res = $st->get_result();
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

function plain(string $html): string
{
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
}

function same(string $text): string
{
    return str_replace([...WRONG_NAMES, 'Dangeti'], [RIGHT_NAME, RIGHT_NAME, 'Dengeti'], $text);
}

function paragraph(string $html, string $old, ?string $new, array &$log, string $where): string
{
    $count = 0;
    $out = preg_replace_callback('~<p\b[^>]*>.*?</p>~su', function ($m) use ($old, $new, &$count) {
        if (same(plain($m[0])) !== same($old)) {
            return $m[0];
        }
        $count++;
        return $new === null ? '' : '<p>' . htmlspecialchars($new, ENT_NOQUOTES, 'UTF-8') . '</p>';
    }, $html);
    $short = mb_substr($old, 0, 45, 'UTF-8') . '...';
    if ($count === 1) {
        $log[] = "CHANGE   $where: " . ($new === null ? 'delete' : 'replace') . " paragraph \"$short\"";
        return $out;
    }
    $left = mb_strpos(same(plain($html)), mb_substr(same($old), 0, 45, 'UTF-8'), 0, 'UTF-8') !== false;
    $done = $count === 0 && !$left && ($new === null || strpos(plain($html), $new) !== false);
    $log[] = $done ? "ALREADY  $where: \"$short\"" : "PROBLEM  $where: found $count times \"$short\"";
    return $html;
}

function words(string $text, string $old, string $new, array &$log, string $where): string
{
    $n = substr_count($text, $old);
    if ($n) {
        $log[] = "CHANGE   $where: \"$old\" to \"$new\", $n place(s)";
        return str_replace($old, $new, $text);
    }
    $log[] = strpos($text, $new) !== false ? "ALREADY  $where: \"$new\"" : "PROBLEM  $where: \"$old\" not found";
    return $text;
}

function lastLines(string $html, array $a, array &$log): string
{
    $page = SITE . $a['page'][1];
    $url = $a['source'][1];
    if (strpos($html, 'href="' . $url . '"') !== false) {
        $log[] = "ALREADY  English: page link and source";
        return $html;
    }
    $add = '<p>Read more: <a href="' . $page . '">' . $a['page'][0] . '</a></p>'
         . '<p>Source: <a href="' . $url . '" target="_blank" rel="noopener">' . $a['source'][0] . '</a></p>';
    $pos = strlen(rtrim(preg_replace('~(?:\s*<p\b[^>]*>(?:\s|&nbsp;|<br\s*/?>)*</p>)+\s*$~u', '', $html)));
    if (isset($a['before'])) {
        $found = null;
        preg_match_all('~<p\b[^>]*>.*?</p>~su', $html, $all, PREG_OFFSET_CAPTURE);
        foreach ($all[0] as $m) {
            if (strpos(plain($m[0]), $a['before']) === 0) {
                $found = $m[1];
            }
        }
        if ($found === null) {
            $log[] = "PROBLEM  English: \"{$a['before']}\" not found, so the lines go to the end";
        } else {
            $pos = $found;
        }
    }
    $log[] = "CHANGE   English: add \"Read more: {$a['page'][0]}\" and \"Source: {$a['source'][0]}\"";
    return substr($html, 0, $pos) . $add . substr($html, $pos);
}

$t = q(TABLE);
echo $save ? "SAVE\n" : "PREVIEW. Nothing is saved.\n";
echo 'Website: ' . ($_SERVER['HTTP_HOST'] ?? 'unknown') . "\n";
if ($save) {
    $copy = TABLE . '_backup_20261231';
    if (!run($db, 'SELECT 1 AS x FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$copy])) {
        run($db, 'CREATE TABLE ' . q($copy) . " AS SELECT * FROM $t");
    }
    $a = run($db, "SELECT COUNT(*) AS n FROM $t")[0]['n'];
    $b = run($db, 'SELECT COUNT(*) AS n FROM ' . q($copy))[0]['n'];
    if ((int)$b < 8) {
        exit("STOP: the backup table $copy has only $b rows. Nothing is changed.\n");
    }
    echo "Backup table: $copy, $b rows (articles table: $a rows)\n";
}

$totals = ['CHANGE' => 0, 'ALREADY' => 0, 'PROBLEM' => 0];
foreach ($ARTICLES as $slug => $a) {
    echo "\n== $slug\n";
    $log = [];
    $rows = run($db, "SELECT * FROM $t WHERE " . q(COL_SLUG) . ' = ?', [$slug]);
    if (count($rows) !== 1) {
        $log[] = 'PROBLEM  article found ' . count($rows) . ' times';
    } elseif (strpos((string)$rows[0][COL_EN], '<p') === false || strpos((string)$rows[0][COL_TE], '<p') === false) {
        $log[] = 'PROBLEM  no HTML paragraphs in the content columns. Check COL_EN and COL_TE.';
    } else {
        $row = $rows[0];
        $set = [];
        $en = $row[COL_EN];
        $te = $row[COL_TE];
        foreach ($a['en'] ?? [] as [$old, $new]) {
            $en = paragraph($en, $old, $new, $log, 'English');
        }
        foreach ($a['te'] ?? [] as [$old, $new]) {
            $te = paragraph($te, $old, $new, $log, 'Telugu');
        }
        foreach ($a['te_words'] ?? [] as [$old, $new]) {
            $te = words($te, $old, $new, $log, 'Telugu');
        }
        if (!empty($a['names'])) {
            foreach (['English' => &$en, 'Telugu' => &$te] as $where => &$text) {
                $n = 0;
                $text = str_replace(WRONG_NAMES, RIGHT_NAME, $text, $n);
                $log[] = $n ? "CHANGE   $where: hospital name, $n place(s)"
                    : (strpos($text, RIGHT_NAME) !== false ? "ALREADY  $where: hospital name" : "PROBLEM  $where: hospital name not found");
            }
            unset($text);
        }
        $en = lastLines($en, $a, $log);
        if (isset($a['title_te'])) {
            $title = $row[COL_TITLE_TE];
            foreach ($a['title_te'] as [$old, $new]) {
                $title = words($title, $old, $new, $log, 'Telugu title');
            }
            if ($title !== $row[COL_TITLE_TE]) {
                $set[COL_TITLE_TE] = $title;
            }
        }
        if (isset($a['category']) && COL_CATEGORY !== '') {
            $value = $a['category'];
            if (CAT_TABLE !== '') {
                $cat = run($db, 'SELECT ' . q(CAT_ID) . ' AS i FROM ' . q(CAT_TABLE) . ' WHERE ' . q(CAT_NAME) . ' = ?', [$value]);
                $value = $cat[0]['i'] ?? null;
            }
            if ($value === null) {
                $log[] = "PROBLEM  category \"{$a['category']}\" is not in the category table";
            } elseif ((string)$value === (string)$row[COL_CATEGORY]) {
                $log[] = "ALREADY  category {$a['category']}";
            } else {
                $log[] = "CHANGE   category to {$a['category']}";
                $set[COL_CATEGORY] = $value;
            }
        }
        if ($en !== $row[COL_EN]) {
            $set[COL_EN] = $en;
        }
        if ($te !== $row[COL_TE]) {
            $set[COL_TE] = $te;
        }
        if ($save && $set) {
            $parts = [];
            foreach (array_keys($set) as $col) {
                $parts[] = q($col) . ' = ?';
            }
            foreach (COL_DATES as $col) {
                $parts[] = q($col) . ' = ' . q($col);
            }
            run($db, "UPDATE $t SET " . implode(', ', $parts) . ' WHERE ' . q(COL_SLUG) . ' = ?', [...array_values($set), $slug]);
            $now = run($db, "SELECT * FROM $t WHERE " . q(COL_SLUG) . ' = ?', [$slug])[0];
            $same = true;
            foreach ($set as $col => $v) {
                $same = $same && (string)$now[$col] === (string)$v;
            }
            $log[] = $same ? 'SAVED' : 'PROBLEM  the saved text is different from the new text. Restore from the backup table.';
        }
    }
    foreach ($log as $line) {
        echo $line, "\n";
        $k = strtok($line, ' ');
        if (isset($totals[$k])) {
            $totals[$k]++;
        }
    }
}
echo "\nTOTAL: {$totals['CHANGE']} changes, {$totals['ALREADY']} already there, {$totals['PROBLEM']} problems\n";
