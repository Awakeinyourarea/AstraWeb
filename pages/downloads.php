<?php
declare(strict_types=1);

use App\Helpers;

require __DIR__ . '/../partials/header.php';
?>
<div class="rk-page">
  <div class="rk-videobg" aria-hidden="true">
    <video class="rk-bg-video" autoplay muted loop playsinline>
      <source src="<?= Helpers::e(Helpers::baseUrl('assets/img/main.webm')) ?>" type="video/webm">
    </video>
    <div class="rk-scrim"></div>
  </div>

  <header class="dl-hero">
    <div class="rk-hero-inner">
      <span class="dl-tag"><span class="dl-tag-dot"></span> Official client</span>
      <h1>Downloads</h1>
      <p>Download the full client and start your adventure on <?= Helpers::e(SITE_NAME) ?>.</p>
    </div>
  </header>

  <main class="dl-main">
    <section class="panel dl-main-panel">
      <div class="dl-installer">
        <div class="di-badge">
          <svg viewBox="0 0 24 24" fill="currentColor" style="width:12px;height:12px;" aria-hidden="true"><path d="M12 2.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.9 6.6 19l1.2-6L3.3 8.8l6.1-.7z"/></svg>
          Official installer
        </div>
        <div class="di-ico" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" style="width:46px;height:46px;"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.29 7 12 12 20.71 7"/><line x1="12" y1="22" x2="12" y2="12"/></svg>
        </div>
        <h2 class="di-name"><?= Helpers::e(SITE_NAME) ?> Installer</h2>
        <p class="di-desc">One small installer downloads and sets up the full <?= Helpers::e(SITE_EPISODE) ?> client for you — no manual extraction, no extra patches.</p>
        <a href="<?= Helpers::e(DOWNLOAD_FULL_URL) ?>" class="btn-honey di-btn" download>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Download
        </a>
        <span class="di-file">
          <svg viewBox="0 0 24 24" fill="currentColor" style="width:14px;height:14px;opacity:0.8;" aria-hidden="true"><path d="M3 5.5 10.5 4.4v7H3v-5.9zm8.5-1.3L21 2.8v8.6h-9.5V4.2zM3 12.6h7.5v7L3 18.5v-5.9zm8.5 0H21v8.6l-9.5-1.4v-7.2z"/></svg>
          <?= Helpers::e(SITE_NAME) ?>Installer.exe &middot; Windows 10 / 11
          <span class="di-lite-sep">&bull;</span>
          <a href="<?= Helpers::e(DOWNLOAD_PATCH_URL) ?>" class="di-lite-link">Lite Patch</a>
        </span>
      </div>

      <div class="dl-althead">
        <span class="at">Quick start</span>
        <span class="ln"></span>
      </div>

      <div class="dl-steps">
        <div class="dl-step">
          <span class="sn">1</span>
          <h4>Download the installer</h4>
          <p>Grab <b><?= Helpers::e(SITE_NAME) ?>Installer.exe</b> with the button above.</p>
        </div>
        <div class="dl-step">
          <span class="sn">2</span>
          <h4>Run &amp; install</h4>
          <p>Open it, choose a clean folder (avoid <code>Program Files</code>) and let it download the full client.</p>
        </div>
        <div class="dl-step">
          <span class="sn">3</span>
          <h4>Create your account &amp; play</h4>
          <p>Register a game account in the <a href="<?= Helpers::e(Helpers::baseUrl('register')) ?>" style="color:var(--gold-bright);font-weight:700;">control panel</a>, open the patcher and log in.</p>
        </div>
      </div>
    </section>

    <section class="panel help-panel">
      <div class="help-head">
        <span class="hh-ico" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9.3 9.2a2.7 2.7 0 0 1 5.2 1c0 1.8-2.7 2.3-2.7 2.3M12 17h.01"/></svg>
        </span>
        <div>
          <h2>Need help?</h2>
          <p>Find solutions and get support.</p>
        </div>
      </div>

      <div class="help-grid">
        <div class="issues">
          <h3>Common issues</h3>
          <ul>
            <li>Missing DLLs ( <code>msvcp140.dll</code> , <code>vcruntime140.dll</code> )</li>
            <li>Client freezing when connecting</li>
            <li>White screen or wrong resolution</li>
            <li>Windows 11 compatibility issues</li>
          </ul>
        </div>
        <div class="help-links">
          <a href="<?= Helpers::e(DISCORD_URL) ?>" target="_blank" rel="noopener noreferrer" class="help-link discord">
            <span class="hl-ico" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="currentColor" style="width:22px;height:22px;"><path d="M19.5 5.5A16 16 0 0 0 15.5 4l-.3.5c1.4.4 2.6 1 3.7 1.7a13 13 0 0 0-11.8 0c1.1-.7 2.3-1.3 3.7-1.7L10.5 4A16 16 0 0 0 6.5 5.5C4 9 3.3 12.5 3.5 16a16 16 0 0 0 5 2.5l.6-1c-.8-.3-1.6-.7-2.3-1.2l.6-.4a11.5 11.5 0 0 0 9.2 0l.6.4c-.7.5-1.5.9-2.3 1.2l.6 1a16 16 0 0 0 5-2.5c.3-4-.8-7.5-3.6-10.5zM9.5 14c-.8 0-1.5-.8-1.5-1.7s.7-1.7 1.5-1.7 1.5.8 1.5 1.7-.7 1.7-1.5 1.7zm5 0c-.8 0-1.5-.8-1.5-1.7s.7-1.7 1.5-1.7 1.5.8 1.5 1.7-.7 1.7-1.5 1.7z"/></svg>
            </span>
            <span class="hl-txt">
              <span class="hl-t">Discord</span>
              <span class="hl-s">Real-time support with staff and community</span>
            </span>
            <span class="hl-arrow">↗</span>
          </a>
          <a href="<?= Helpers::e(Helpers::baseUrl('wiki?doc=troubleshooting')) ?>" class="help-link wiki">
            <span class="hl-ico" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:22px;height:22px;"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
            </span>
            <span class="hl-txt">
              <span class="hl-t">Wiki</span>
              <span class="hl-s">Guides and tutorials for common issues</span>
            </span>
            <span class="hl-arrow">↗</span>
          </a>
        </div>
      </div>
    </section>
  </main>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
