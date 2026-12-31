<?php
// Run locally with PHP CLI. Keep the private confirmation page off the web server.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if ($argc !== 2 || !is_dir($argv[1])) {
    exit("Usage: php database/build_article_update.php <private output directory>\n");
}
$output = realpath($argv[1]);
$project = dirname(__DIR__);
if (stripos($output . DIRECTORY_SEPARATOR, $project . DIRECTORY_SEPARATOR) === 0) {
    exit("Choose a directory outside the website.\n");
}
$sql = file_get_contents(__DIR__ . '/neurostar_articles_20261231.sql');
$parts = preg_split('/^COMMIT;\s*$/m', $sql);
if (count($parts) !== 2 || substr_count($parts[0], 'START TRANSACTION;') !== 1) {
    throw new RuntimeException('Expected exactly one article update transaction.');
}
$template = file_get_contents(__DIR__ . '/article_update.template.php');
if (substr_count($template, '__ARTICLE_UPDATE_SQL__') !== 1 || substr_count($template, '__KEY_DIGEST__') !== 1) {
    throw new RuntimeException('Invalid update template.');
}
$key = bin2hex(random_bytes(32));
$serverFile = strtr($template, [
    '__KEY_DIGEST__' => hash('sha256', $key),
    '__ARTICLE_UPDATE_SQL__' => trim($parts[0]),
]);
$filename = 'neurostar-articles-20261231.php';
$privateFile = <<<HTML
<!doctype html>
<html lang="te"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="referrer" content="no-referrer">
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'; form-action https://neurostarhospital.com; base-uri 'none'">
<title>Neurostar | Apply article changes</title>
<style>
body{background:#f2f6fa;color:#1c354d;font:17px/1.8 "Segoe UI","Nirmala UI",sans-serif;margin:0}
main{max-width:660px;background:white;margin:6vh auto;padding:clamp(20px,5vw,46px);border-radius:16px}
h1{font-size:27px;line-height:1.45}strong{color:#92205b}code{overflow-wrap:anywhere}li{margin:14px 0}
button{background:#124d79;color:white;border:0;padding:14px 22px;font:600 17px "Segoe UI",sans-serif;border-radius:10px;cursor:pointer}
button:hover{background:#0b3354}small{display:block;margin-top:18px}
</style>
<main>
<strong>NEUROSTAR &nbsp; / &nbsp; 31 DEC 2026</strong>
<h1>8 ఆర్టికల్స్‌లో 22 మార్పులు</h1>
<p><strong>ఈ HTML ఫైల్ మీ కంప్యూటర్‌లోనే ఉంచండి. దీన్ని upload లేదా share చేయకండి.</strong></p>
<ol>
<li><code>Upload</code> ఫోల్డర్‌లోని <code>{$filename}</code> ఒక్కటే <b>neurostarhospital.com</b>లో <code>fullblog.php</code> ఉన్న ఫోల్డర్‌కి upload చేయండి.</li>
<li>ఆ తర్వాత కింది బటన్ నొక్కితే live databaseలో 8 articles, categoriesకి backup తీసుకుని మార్పులు చేస్తుంది. URLs, ఫొటోలు, తేదీలు అలాగే ఉంటాయి.</li>
<li>ఫలితాల్లో 8 articles, Blogs పేజీ సరిగ్గా ఉన్నాయో చూసి, upload చేసిన <code>{$filename}</code> ఫైల్‌ను server నుంచి తీసేయండి.</li>
</ol>
<form method="post" action="https://neurostarhospital.com/{$filename}">
<input type="hidden" name="approval" value="{$key}">
<button type="submit">Apply 22 changes to live website</button>
</form>
<small>ఇది ఈ 8 ఆర్టికల్స్‌కి, categoriesకి మాత్రమే backup తీసుకుంటుంది. హోస్టింగ్‌లో పూర్తి database backup సదుపాయం ఉంటే ముందుగా ఉపయోగించండి.</small>
</main></html>
HTML;
if (file_exists("$output/Apply-articles-PRIVATE.html") || !mkdir("$output/Upload", 0700)) {
    throw new RuntimeException('Use an empty private directory to keep the pair together.');
}
if (file_put_contents("$output/Apply-articles-PRIVATE.html", $privateFile) !== strlen($privateFile)
    || file_put_contents("$output/Upload/$filename", $serverFile) !== strlen($serverFile)) {
    throw new RuntimeException('Incomplete package. Do not upload it.');
}
echo "Created Upload/$filename and Apply-articles-PRIVATE.html\n";
