<?php
declare(strict_types=1);

use App\ContentData;
use App\Helpers;

$packages = ContentData::donatePackages();
$currentUser = $currentUser ?? null;
require __DIR__ . '/../partials/header.php';
?>
<div class="rk-page">
  <div class="rk-videobg" aria-hidden="true">
    <video class="rk-bg-video" autoplay muted loop playsinline>
      <source src="<?= Helpers::e(Helpers::baseUrl('assets/img/main.webm')) ?>" type="video/webm">
    </video>
    <div class="rk-scrim"></div>
  </div>

  <header class="rk-hero don-hero" aria-hidden="true"></header>

  <main class="don-main">
    <section class="panel don-hero-panel">
      <div class="don-intro">
        <span class="don-eyebrow"><span>★</span> Support the Project</span>
        <h1 class="don-title">Contribute and strengthen the <span class="hl">community</span></h1>
        <p class="don-lead">Your support keeps the servers running, funds new content, and helps us provide assistance. The game will always remain free to play.</p>

        <div class="don-badges">
          <span class="don-badge secure">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 3 5 6v5c0 4.4 3 8 7 9 4-1 7-4.6 7-9V6l-7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
            Secure Payment
          </span>
          <span class="don-badge instant">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M13 2 4 14h6l-1 8 9-12h-6l1-8Z"/></svg>
            Instant Delivery
          </span>
          <span class="don-badge rewards">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 21s-7.5-4.7-10-9.3C.4 8.4 2 4.8 5.4 4.3 7.5 4 9.4 5 12 7.6 14.6 5 16.5 4 18.6 4.3 22 4.8 23.6 8.4 22 11.7 19.5 16.3 12 21 12 21Z"/></svg>
            Exclusive Rewards
          </span>
        </div>

        <div class="don-trust">
          <span class="tr">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18"/></svg>
            PayPal &amp; Card
          </span>
          <span class="tr">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            Delivered in seconds
          </span>
          <span class="tr">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 4 2.3 4.7L19.5 9l-3.8 3.6.9 5.2L12 15.4 7.4 17.8l.9-5.2L4.5 9l5.2-.3L12 4Z"/></svg>
            No pay-to-win
          </span>
        </div>
      </div>

      <aside class="summary">
        <div class="sum-head">
          <span class="sh-title">Summary</span>
          <span class="sum-mode">Mode: Cart</span>
        </div>
        <div class="sum-body">
          <div class="sum-amount">
            <span class="sa-k">Amount</span>
            <span class="sa-v" id="donTotalDisplay">$0.00 USD</span>
          </div>
          <div class="sum-cart-list" id="donCartList" hidden></div>
          <div class="sum-row">
            <span class="sr-k" style="color:var(--ink-soft);">Payment Method</span>
            <span class="sr-v">
              <svg class="sum-pay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18"/></svg>
              PayPal / PromptPay
            </span>
          </div>
          <div class="sum-ref">
            <div class="ref-t">Referral Code</div>
            <p class="ref-d">If you have a referral code, enter it here to link your donation to the correct referrer.</p>
            <div class="sum-refrow">
              <input type="text" autocomplete="off" placeholder="ABC123" class="sum-refinput" id="donRefInput" <?= $currentUser ? '' : 'disabled' ?>>
              <button class="sum-verify" type="button" id="donRefBtn" <?= $currentUser ? '' : 'disabled' ?>>Verify</button>
            </div>
            <div id="donRefMsg" style="font-size:11.5px;margin-top:6px;display:none;"></div>
          </div>

          <?php if ($currentUser): ?>
            <a class="btn-honey btn-honey-lg sum-donate" id="donCheckoutBtn" href="<?= Helpers::e(DISCORD_URL) ?>" target="_blank" rel="noopener noreferrer">
              Proceed via Discord →
            </a>
          <?php else: ?>
            <a class="btn-honey btn-honey-lg sum-donate" href="<?= Helpers::e(Helpers::baseUrl('login')) ?>">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              Sign in to donate
            </a>
            <p class="sum-terms">Already have an account? <a href="<?= Helpers::e(Helpers::baseUrl('login')) ?>" class="sum-login-link">Log in here</a></p>
          <?php endif; ?>
          <p class="sum-terms">By donating, you agree to our Terms of Service. A receipt will be sent to your email.</p>
        </div>
      </aside>
    </section>

    <div class="don-tab">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M3.5 7 12 3l8.5 4-8.5 4-8.5-4Z"/><path d="M3.5 7v10L12 21l8.5-4V7"/><path d="M12 11v10"/></svg>
      Packages
    </div>

    <section class="panel pkg-panel">
      <div class="pkg-grid">
        <?php foreach ($packages as $pkg):
          $pid = (int)$pkg['id'];
          $price = (float)$pkg['price'];
          $feat = !empty($pkg['popular']);
        ?>
          <article class="pkg <?= $feat ? 'feat' : '' ?>" data-pid="<?= $pid ?>">
            <span class="pkg-badge">
              <?php if ($feat): ?><span class="bdot"></span><?php endif; ?>
              <?= Helpers::e($pkg['badge']) ?>
            </span>
            <h2 class="pkg-name"><?= Helpers::e($pkg['name']) ?></h2>
            <div class="pp-price">
              <span class="pp-amt">$<?= number_format($price, 2) ?></span>
              <span class="pp-cur">USD</span>
            </div>
            <ul class="pkg-rewards">
              <?php foreach ($pkg['rewards'] as $rw): ?>
                <li class="pkg-reward-row">
                  <span class="pkg-reward-left">
                    <img src="<?= Helpers::e(Helpers::itemSpriteUrl((int)$rw['item_id'])) ?>" alt="" onerror="this.style.display='none'">
                    <span><?= Helpers::e($rw['label']) ?></span>
                  </span>
                  <span class="pkg-reward-qty"><?= Helpers::e($rw['qty']) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
            <button type="button"
                    class="btn <?= $feat ? 'btn-honey' : 'btn-ghost' ?> add-btn"
                    data-don-add="<?= $pid ?>"
                    data-don-name="<?= Helpers::e($pkg['name']) ?>"
                    data-don-price="<?= number_format($price, 2, '.', '') ?>">
              + Add to Cart
            </button>
          </article>
        <?php endforeach; ?>
      </div>

      <div class="cart-bar">
        <span class="cart-ico">
          <span class="cart-ico-box" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2.5 3h2.2l2 12.2a1.6 1.6 0 0 0 1.6 1.3h8.7a1.6 1.6 0 0 0 1.6-1.3L21 7H6"/></svg>
          </span>
          <span>Cart &middot; <span id="donCountDisplay" style="color:var(--ink-soft);font-weight:700;">0 items</span></span>
        </span>
        <div style="display:flex;align-items:center;gap:14px;">
          <button type="button" class="btn btn-ghost btn-sm" id="donClearBtn" hidden>Clear Cart</button>
          <span class="cart-total">
            <span class="ct-k">Total</span>
            <span class="ct-v" id="donBarTotal">$0.00</span>
            <span class="ct-c">USD</span>
          </span>
        </div>
      </div>
    </section>
  </main>
</div>

<script>
(() => {
  const cart = new Map();
  const sumEl = document.getElementById('donTotalDisplay');
  const barEl = document.getElementById('donBarTotal');
  const cntEl = document.getElementById('donCountDisplay');
  const listEl = document.getElementById('donCartList');
  const clearBtn = document.getElementById('donClearBtn');
  const refInput = document.getElementById('donRefInput');
  const refBtn = document.getElementById('donRefBtn');
  const refMsg = document.getElementById('donRefMsg');

  const esc = (s) => String(s).replace(/[&<>"']/g, (m) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

  const renderCart = () => {
    let total = 0;
    let count = 0;
    const rows = [];
    cart.forEach((item, pid) => {
      total += item.price * item.qty;
      count += item.qty;
      rows.push(
        '<div class="sum-cart-item">' +
          '<span><strong>' + esc(item.name) + '</strong> <span style="color:var(--ink-faint);">($' + item.price.toFixed(2) + ')</span></span>' +
          '<span class="ci-controls">' +
            '<button type="button" class="ci-btn" data-cart-op="dec" data-pid="' + pid + '">-</button>' +
            '<span style="min-width:18px;text-align:center;font-weight:800;">' + item.qty + '</span>' +
            '<button type="button" class="ci-btn" data-cart-op="inc" data-pid="' + pid + '">+</button>' +
            '<button type="button" class="ci-btn" data-cart-op="del" data-pid="' + pid + '" title="Remove">&times;</button>' +
          '</span>' +
        '</div>'
      );
    });

    if (sumEl) sumEl.textContent = '$' + total.toFixed(2) + ' USD';
    if (barEl) barEl.textContent = '$' + total.toFixed(2);
    if (cntEl) cntEl.textContent = count + ' item' + (count === 1 ? '' : 's');
    if (listEl) {
      listEl.innerHTML = rows.join('');
      listEl.hidden = count === 0;
    }
    if (clearBtn) clearBtn.hidden = count === 0;
  };

  document.querySelectorAll('[data-don-add]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const pid = btn.getAttribute('data-don-add');
      const name = btn.getAttribute('data-don-name') || 'Package';
      const price = parseFloat(btn.getAttribute('data-don-price') || '0');
      const cur = cart.get(pid) || { name, price, qty: 0 };
      cur.qty += 1;
      cart.set(pid, cur);
      renderCart();
    });
  });

  if (listEl) {
    listEl.addEventListener('click', (e) => {
      const b = e.target.closest('[data-cart-op]');
      if (!b) return;
      const pid = b.getAttribute('data-pid');
      const op = b.getAttribute('data-cart-op');
      const cur = cart.get(pid);
      if (!cur) return;
      if (op === 'inc') cur.qty += 1;
      else if (op === 'dec') {
        cur.qty -= 1;
        if (cur.qty <= 0) cart.delete(pid);
      } else if (op === 'del') {
        cart.delete(pid);
      }
      renderCart();
    });
  }

  if (clearBtn) {
    clearBtn.addEventListener('click', () => {
      cart.clear();
      renderCart();
    });
  }

  if (refBtn && refInput && refMsg) {
    refBtn.addEventListener('click', () => {
      const code = refInput.value.trim();
      refMsg.style.display = 'block';
      if (code.length >= 3) {
        refMsg.style.color = '#6ee7b7';
        refMsg.textContent = 'Referral code "' + code + '" attached to this donation summary.';
      } else {
        refMsg.style.color = '#fca5a5';
        refMsg.textContent = 'Please enter at least 3 characters for a referral code.';
      }
    });
  }
})();
</script>
<?php require __DIR__ . '/../partials/footer.php'; ?>
