<?php
declare(strict_types=1);

use App\Auth;
use App\Helpers;

if ($currentUser) {
    header('Location: ' . Helpers::baseUrl('account'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $res = Auth::login((string)($_POST['userid'] ?? ''), (string)($_POST['password'] ?? ''));
        if ($res['ok']) {
            Helpers::setFlash('success', 'Welcome back to ' . SITE_NAME . '!');
            header('Location: ' . Helpers::baseUrl('account'));
            exit;
        }
        $error = $res['error'];
    }
}

require __DIR__ . '/../partials/header.php';
?>
<div class="rk-page">
  <div class="rk-videobg" aria-hidden="true">
    <video class="rk-bg-video" autoplay muted loop playsinline>
      <source src="<?= Helpers::e(Helpers::baseUrl('assets/img/main.webm')) ?>" type="video/webm">
    </video>
    <div class="rk-scrim"></div>
  </div>

  <main class="login-stage">
    <div class="login-card">
      <div class="login-head">
        <span class="login-mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M7 8h10l-1 3.5a4 4 0 0 1-3.9 3H11.9A4 4 0 0 1 8 11.5L7 8z"/><path d="M6.4 8h11.2a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1H6.4a1 1 0 0 0-1 1v1a1 1 0 0 0 1 1z"/><path d="M12 3v2"/></svg>
        </span>
        <div>
          <h1>Log in</h1>
          <p>Welcome back to <?= Helpers::e(SITE_NAME) ?></p>
        </div>
      </div>

      <div class="login-divider"></div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= Helpers::e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="<?= Helpers::e(Helpers::baseUrl('login')) ?>">
        <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">

        <div class="field">
          <label for="login-user">User <span style="color:var(--m-crimson);">*</span></label>
          <div class="login-input-wrap">
            <span class="ii" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="12" r="9"/><path d="M16 8.5c-.6 1.8-1.7 3-3.6 3s-3-1.2-3-2.8a2.6 2.6 0 0 1 4.6-1.7"/></svg></span>
            <input class="input" id="login-user" name="userid" type="text" required placeholder="Enter your username" autocomplete="username" value="<?= Helpers::e($_POST['userid'] ?? '') ?>">
          </div>
        </div>

        <div class="field">
          <label for="login-pass">Password <span style="color:var(--m-crimson);">*</span></label>
          <div class="login-input-wrap">
            <span class="ii" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="4" y="10.5" width="16" height="10" rx="2.5"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></svg></span>
            <input class="input" id="login-pass" name="password" type="password" required placeholder="Enter your password" autocomplete="current-password">
            <button class="login-eye" type="button" aria-label="Show password" onclick="const i=document.getElementById('login-pass');i.type=i.type==='password'?'text':'password';">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>

        <button class="btn-honey btn-honey-lg" type="submit" style="width:100%;">Log in</button>

        <div class="login-or">or</div>

        <a class="btn-discord" href="<?= Helpers::e(DISCORD_URL) ?>" target="_blank" rel="noopener noreferrer">
          <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19.27 5.33C17.94 4.71 16.5 4.26 15 4a.09.09 0 0 0-.07.03c-.18.33-.39.76-.53 1.09a16.09 16.09 0 0 0-4.8 0c-.14-.34-.35-.76-.54-1.09-.01-.02-.04-.03-.07-.03-1.5.26-2.93.71-4.27 1.33-.01 0-.02.01-.03.02-2.72 4.07-3.47 8.03-3.1 11.95 0 .02.01.04.03.05 1.8 1.32 3.53 2.12 5.24 2.65.03.01.06 0 .07-.02.4-.55.76-1.13 1.07-1.74.02-.04 0-.08-.04-.09-.57-.22-1.11-.48-1.64-.78-.04-.02-.04-.08-.01-.11.11-.08.22-.17.33-.25.02-.02.05-.02.07-.01 3.44 1.57 7.15 1.57 10.55 0 .02-.01.05-.01.07.01.11.09.22.17.33.26.04.03.04.09-.01.11-.52.31-1.07.56-1.64.78-.04.01-.05.06-.04.09.32.61.68 1.19 1.07 1.74.03.02.06.03.09.02 1.72-.53 3.45-1.33 5.25-2.65.02-.01.03-.03.03-.05.44-4.53-.73-8.46-3.1-11.95zM8.52 14.91c-1.03 0-1.89-.95-1.89-2.12s.84-2.12 1.89-2.12c1.06 0 1.9.96 1.89 2.12 0 1.17-.84 2.12-1.89 2.12zm6.97 0c-1.03 0-1.89-.95-1.89-2.12s.84-2.12 1.89-2.12c1.06 0 1.9.96 1.89 2.12 0 1.17-.83 2.12-1.89 2.12z"/></svg>
          Join Discord Community
        </a>
      </form>

      <div class="login-foot">
        Don&rsquo;t have an account? <a href="<?= Helpers::e(Helpers::baseUrl('register')) ?>">Register here</a>
      </div>
    </div>
  </main>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
