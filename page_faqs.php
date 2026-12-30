<?php
/**
 * page_faqs.php
 * Shows the common questions of the present page. The text comes from seo_data.php.
 * Include it once in the shared footer file, directly before <footer class="neurostar-footer-section ...">.
 * Pages without questions print nothing.
 */
(function () {
    $data = require __DIR__ . '/seo_data.php';
    $file = basename($_SERVER['SCRIPT_NAME']);
    if (strtolower($file) === 'home.php') {
        $file = 'index.php';
    }
    $page = $data['pages'][$file] ?? null;
    if (empty($page['faqs'])) {
        return;
    }
    $e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
    ?>
<style>
.nsfaq{padding:48px 0;background:#f8fafc}
.nsfaq h2{color:#0a3d91;font-size:1.6rem;font-weight:700;margin:0 0 20px}
.nsfaq details{background:#fff;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:12px}
.nsfaq summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:16px;padding:16px 20px}
.nsfaq summary::-webkit-details-marker{display:none}
.nsfaq summary::after{content:"+";color:#0a3d91;font-size:1.4rem;line-height:1;flex:none}
.nsfaq details[open] summary::after{content:"\2212"}
.nsfaq summary:focus-visible{outline:2px solid #0a3d91;outline-offset:2px;border-radius:12px}
.nsfaq h3{font-size:1.02rem;font-weight:600;color:#0f172a;margin:0;line-height:1.45}
.nsfaq details p{margin:0;padding:0 20px 18px;color:#334155;line-height:1.7}
.nsfaq-src{font-size:.9rem;color:#475569;margin:18px 0 0}
.nsfaq-src a{color:#0a3d91;text-decoration:underline}
</style>
<section class="nsfaq" id="faq">
  <div class="container">
    <h2>Common questions</h2>
<?php foreach ($page['faqs'] as $i => $f) { ?>
    <details<?= $i === 0 ? ' open' : '' ?>>
      <summary><h3><?= $e($f[0]) ?></h3></summary>
      <p><?= $e($f[1]) ?></p>
    </details>
<?php } ?>
<?php if (!empty($page['sources'])) { ?>
    <p class="nsfaq-src">Read more:
<?php foreach ($page['sources'] as $i => $s) { ?>
      <a href="<?= $e($s[1]) ?>" target="_blank" rel="noopener"><?= $e($s[0]) ?></a><?= $i < count($page['sources']) - 1 ? ', ' : '' ?>

<?php } ?>
      <br>This information is general. It does not replace a doctor's advice.</p>
<?php } ?>
  </div>
</section>
<?php
})();
