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
        $pass = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirm'] ?? '');
        if ($pass !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $res = Auth::register(
                (string)($_POST['userid'] ?? ''),
                $pass,
                (string)($_POST['email'] ?? ''),
                (string)($_POST['sex'] ?? 'M'),
                (string)($_POST['birthdate'] ?? '2000-01-01')
            );
            if ($res['ok']) {
                Helpers::setFlash('success', 'Account created! You can now log into the game client.');
                header('Location: ' . Helpers::baseUrl('account'));
                exit;
            }
            $error = $res['error'];
        }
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
    <div class="login-card" style="width:min(520px,100%);">
      <div class="login-head">
        <span class="login-mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
        </span>
        <div>
          <h1>Create Account</h1>
          <p>Start your adventure on <?= Helpers::e(SITE_NAME) ?></p>
        </div>
      </div>

      <div class="login-divider"></div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= Helpers::e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="<?= Helpers::e(Helpers::baseUrl('register')) ?>">
        <input type="hidden" name="_csrf" value="<?= Helpers::e(Helpers::csrfToken()) ?>">

        <div class="field">
          <label for="reg-user">Username (4–23 chars) <span style="color:var(--m-crimson);">*</span></label>
          <input class="input" id="reg-user" name="userid" type="text" required minlength="4" maxlength="23" pattern="[A-Za-z0-9_]{4,23}" placeholder="A-Z, 0-9, _" value="<?= Helpers::e($_POST['userid'] ?? '') ?>">
        </div>

        <div class="field">
          <label for="reg-email">Email Address <span style="color:var(--m-crimson);">*</span></label>
          <input class="input" id="reg-email" name="email" type="email" required placeholder="you@example.com" value="<?= Helpers::e($_POST['email'] ?? '') ?>">
        </div>

        <div class="grid-2" style="gap:12px;">
          <div class="field">
            <label for="reg-pass">Password <span style="color:var(--m-crimson);">*</span></label>
            <input class="input" id="reg-pass" name="password" type="password" required minlength="4" maxlength="32">
          </div>
          <div class="field">
            <label for="reg-pass2">Confirm Password <span style="color:var(--m-crimson);">*</span></label>
            <input class="input" id="reg-pass2" name="password_confirm" type="password" required minlength="4" maxlength="32">
          </div>
        </div>

        <div class="grid-2" style="gap:12px;">
          <div class="field">
            <label for="reg-sex">Gender</label>
            <select class="select" id="reg-sex" name="sex" style="width:100%;">
              <option value="M" <?= ($_POST['sex'] ?? 'M') === 'M' ? 'selected' : '' ?>>Male</option>
              <option value="F" <?= ($_POST['sex'] ?? '') === 'F' ? 'selected' : '' ?>>Female</option>
            </select>
          </div>
          <div class="field">
            <label for="reg-birth">Birthdate</label>
            <input class="input" id="reg-birth" name="birthdate" type="date" value="<?= Helpers::e($_POST['birthdate'] ?? '2000-01-01') ?>">
          </div>
        </div>

        <button class="btn-honey btn-honey-lg" type="submit" style="width:100%;margin-top:6px;">Register Account</button>
      </form>

      <div class="login-foot">
        Already have an account? <a href="<?= Helpers::e(Helpers::baseUrl('login')) ?>">Log in here</a>
      </div>
    </div>
  </main>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
