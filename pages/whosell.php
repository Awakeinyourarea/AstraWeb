<?php
declare(strict_types=1);

use App\Helpers;
use App\ServerData;

$search = trim((string)($_GET['q'] ?? ''));
$sort = (string)($_GET['sort'] ?? 'price-asc');
$allowedSorts = ['price-asc', 'price-desc', 'amount-desc', 'amount-asc', 'name-asc', 'name-desc'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'price-asc';
}
$perPage = (int)($_GET['size'] ?? 25);
if (!in_array($perPage, [10, 25, 50, 100], true)) {
    $perPage = 25;
}
$page = max(1, (int)($_GET['p'] ?? 1));
$result = ServerData::whosell($search, $page, $perPage, $sort);
$rows = $result['rows'];
$shopsData = $result['shops'] ?? [];

$sortLink = static function (string $col) use ($search, $perPage, $sort): string {
    $next = match ($col) {
        'name'   => $sort === 'name-asc' ? 'name-desc' : 'name-asc',
        'amount' => $sort === 'amount-desc' ? 'amount-asc' : 'amount-desc',
        default  => $sort === 'price-asc' ? 'price-desc' : 'price-asc',
    };
    return Helpers::baseUrl('whosell?q=' . urlencode($search) . '&sort=' . $next . '&size=' . $perPage . '&p=1');
};

require __DIR__ . '/../partials/header.php';
?>
<div class="rk-page">
  <div class="rk-videobg" aria-hidden="true">
    <video class="rk-bg-video" autoplay muted loop playsinline>
      <source src="<?= Helpers::e(Helpers::baseUrl('assets/img/main.webm')) ?>" type="video/webm">
    </video>
    <div class="rk-scrim"></div>
  </div>

  <header class="rk-hero rk-hero-slim" style="padding:120px 20px 92px;">
    <div class="rk-hero-inner">
      <div class="eyebrow">Market &middot; Vending</div>
      <h1>Who <span class="hl">Sell</span></h1>
      <p>Live vending board: every item a player shop is selling right now, with seller, price and map location. Click any listing to open the full shop.</p>
      <div class="ws-hero-stats" id="wsHeroStats">
        <div class="ws-hstat"><span class="hv"><?= number_format((int)$result['total']) ?></span><span class="hl2">Listings</span></div>
        <div class="ws-hstat"><span class="hv"><?= number_format((int)($result['total_shops'] ?? 0)) ?></span><span class="hl2">Shops</span></div>
        <div class="ws-hstat"><span class="hv"><?= number_format((int)($result['total_maps'] ?? 0)) ?></span><span class="hl2">Maps</span></div>
      </div>
    </div>
  </header>

  <main class="rk-main">
    <section class="panel rk-top">
      <div class="rk-phead">
        <div>
          <div class="rk-eyebrow-acc">Who Sell</div>
          <div class="rk-title">Ranking and <span class="hl">sales listings</span></div>
          <p class="rk-sub">Search any item, sort by price and open the seller shop in one click.</p>
        </div>
        <button type="button" class="rk-refresh rk-refresh-btn" id="wsRefreshBtn"><span class="ri">↻</span> <span class="rt">Refresh</span></button>
      </div>

      <form class="ws-toolbar" id="wsFilterForm" method="get" action="<?= Helpers::e(Helpers::baseUrl('whosell')) ?>">
        <div class="ws-field grow">
          <label class="rk-field-label" for="ws-q">Search</label>
          <div class="ws-search-wrap">
            <svg class="ws-search-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
            </svg>
            <input id="ws-q" class="rk-search" type="search" name="q" value="<?= Helpers::e($search) ?>" placeholder="Search item, seller or map...">
          </div>
        </div>
        <div class="ws-field ws-sort">
          <label class="rk-field-label" for="ws-sort">Sort by</label>
          <div class="rk-field" style="min-width:0;">
            <select id="ws-sort" class="rk-select" name="sort">
              <option value="price-asc" <?= $sort === 'price-asc' ? 'selected' : '' ?>>Price (lowest)</option>
              <option value="price-desc" <?= $sort === 'price-desc' ? 'selected' : '' ?>>Price (highest)</option>
              <option value="amount-desc" <?= $sort === 'amount-desc' ? 'selected' : '' ?>>Amount (highest)</option>
              <option value="amount-asc" <?= $sort === 'amount-asc' ? 'selected' : '' ?>>Amount (lowest)</option>
              <option value="name-asc" <?= $sort === 'name-asc' ? 'selected' : '' ?>>Name (A-Z)</option>
            </select>
            <span class="fi">▾</span>
          </div>
        </div>
        <div class="ws-field ws-size">
          <label class="rk-field-label" for="ws-size">Per page</label>
          <div class="rk-field" style="min-width:0;">
            <select id="ws-size" class="rk-select" name="size">
              <?php foreach ([10, 25, 50, 100] as $sz): ?>
                <option value="<?= $sz ?>" <?= $perPage === $sz ? 'selected' : '' ?>><?= $sz ?></option>
              <?php endforeach; ?>
            </select>
            <span class="fi">▾</span>
          </div>
        </div>
      </form>

      <div class="ws-meta" id="wsAjaxMeta">
        Showing <b><?= number_format(count($rows)) ?></b> of <b><?= number_format((int)$result['total']) ?></b> results
      </div>
    </section>

    <div class="rk-content" id="wsAjaxBoard">
      <section class="panel rk-board">
        <div class="rk-scroll">
          <div class="rk-thead ws-grid-cols">
            <a class="ws-th <?= str_starts_with($sort, 'name-') ? 'active' : '' ?>" href="<?= Helpers::e($sortLink('name')) ?>">
              Item<?php if (str_starts_with($sort, 'name-')): ?><span class="dir">(<?= $sort === 'name-asc' ? 'asc' : 'desc' ?>)</span><?php endif; ?>
            </a>
            <a class="ws-th num <?= str_starts_with($sort, 'amount-') ? 'active' : '' ?>" href="<?= Helpers::e($sortLink('amount')) ?>">
              Amount<?php if (str_starts_with($sort, 'amount-')): ?><span class="dir">(<?= $sort === 'amount-asc' ? 'asc' : 'desc' ?>)</span><?php endif; ?>
            </a>
            <a class="ws-th num <?= str_starts_with($sort, 'price-') ? 'active' : '' ?> ws-th-price" href="<?= Helpers::e($sortLink('price')) ?>">
              Price<?php if (str_starts_with($sort, 'price-')): ?><span class="dir">(<?= $sort === 'price-asc' ? 'asc' : 'desc' ?>)</span><?php endif; ?>
            </a>
            <div class="ws-th ws-th-shop">Shop</div>
            <div class="ws-th"></div>
          </div>

          <?php if (empty($rows)): ?>
            <div style="text-align:center;color:var(--ink-faint);padding:52px 20px;">
              <strong style="display:block;font-size:16px;color:var(--ink-soft);margin-bottom:4px;">No active shops found</strong>
              No vending items match your search right now.
            </div>
          <?php else: foreach ($rows as $r):
            $vid = (int)$r['vending_id'];
            $nid = (int)$r['nameid'];
            $ref = (int)$r['refine'];
            $slots = (int)$r['item_slots'];
            $itemHref = Helpers::baseUrl('item?id=' . $nid);
            $itemImg = Helpers::itemSpriteUrl($nid);
          ?>
            <div class="rk-row ws-grid-cols ws-row" role="button" tabindex="0" data-open-shop="<?= $vid ?>">
              <div class="ws-item">
                <span class="ws-icon-link ws-tt-trigger" data-item-id="<?= $nid ?>" data-item-img="<?= Helpers::e($itemImg) ?>">
                  <div class="ws-icon">
                    <img src="<?= Helpers::e($itemImg) ?>" alt="<?= Helpers::e($r['item_name']) ?>" loading="lazy" onerror="if(!this.dataset.fb){this.dataset.fb='1';this.src='<?= Helpers::e(Helpers::itemSpriteFallbackUrl($nid)) ?>';}else{this.style.display='none';}">
                  </div>
                  <?php if ($ref > 0): ?><span class="ws-pip">+<?= $ref ?></span><?php endif; ?>
                </span>
                <div class="ws-name-wrap">
                  <div class="ws-name">
                    <?php if ($ref > 0): ?><span class="ws-ref">+<?= $ref ?></span><?php endif; ?>
                    <span class="ws-nm"><?= Helpers::e($r['item_name']) ?></span>
                    <?php if ($slots > 0): ?><span class="ws-id">[<?= $slots ?>]</span><?php endif; ?>
                  </div>
                  <div class="ws-sub">
                    <span class="ws-id">ID: <?= $nid ?></span>
                    <?php if (!empty($r['card_items'])): ?>
                      <span class="ws-cards" title="<?= Helpers::e(implode(', ', $r['cards'])) ?>">
                        <?php foreach ($r['card_items'] as $ci):
                          $cImg = Helpers::itemSpriteUrl((int)$ci['id']);
                        ?>
                          <a class="ws-card-link ws-tt-trigger"
                             href="<?= Helpers::e(Helpers::baseUrl('item?id=' . (int)$ci['id'])) ?>"
                             data-item-id="<?= (int)$ci['id'] ?>"
                             data-item-img="<?= Helpers::e($cImg) ?>"
                             title="<?= Helpers::e($ci['name']) ?>"
                             onclick="event.stopPropagation()">
                            <img src="<?= Helpers::e($cImg) ?>" alt="<?= Helpers::e($ci['name']) ?>">
                          </a>
                        <?php endforeach; ?>
                      </span>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <div class="ws-amt">
                <span class="ws-amt-box"><?= number_format((int)$r['amount']) ?></span>
              </div>

              <div class="ws-price">
                <svg class="ws-coin" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                  <circle cx="12" cy="12" r="10" fill="currentColor" opacity="0.24"/>
                  <circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="1.8"/>
                  <path d="M12 7.2 13.4 10l3.1.4-2.2 2.1.5 3.1L12 14.1l-2.8 1.5.5-3.1L7.5 10.4l3.1-.4z"/>
                </svg>
                <span class="ws-pv"><?= number_format((int)$r['price']) ?></span>
              </div>

              <div class="ws-shop">
                <div class="ws-sname">
                  <span class="ws-shop-tag <?= $r['currency_tag'] === 'COINS' ? 'coins' : '' ?>"><?= Helpers::e($r['currency_tag']) ?></span>
                  <span class="ws-sname-text" title="<?= Helpers::e($r['title']) ?>"><?= Helpers::e($r['title']) ?></span>
                </div>
                <div class="ws-shop-meta">
                  Seller: <strong><?= Helpers::e($r['vendor_name']) ?></strong>
                  &middot; Location: <span class="loc"><?= Helpers::e($r['map']) ?> <?= (int)$r['x'] ?>, <?= (int)$r['y'] ?></span>
                </div>
              </div>

              <div class="ws-act">
                <button type="button" class="ws-view" data-open-shop="<?= $vid ?>">View shop &rsaquo;</button>
              </div>
            </div>
          <?php endforeach; endif; ?>
        </div>

        <div class="rk-foot">
          <?php
            $startNum = $result['total'] > 0 ? (($page - 1) * $perPage + 1) : 0;
            $endNum = min((int)$result['total'], ($page - 1) * $perPage + count($rows));
          ?>
          <div class="rk-count">Showing <b><?= number_format($startNum) ?>-<?= number_format($endNum) ?></b> of <b><?= number_format((int)$result['total']) ?></b> Listings</div>
          <?php if ($result['pages'] > 1): ?>
            <div class="pager" style="margin-top:0;">
              <?php for ($p = 1; $p <= min(10, $result['pages']); $p++): ?>
                <a class="pg <?= $p === $page ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::baseUrl('whosell?q=' . urlencode($search) . "&sort={$sort}&size={$perPage}&p={$p}")) ?>"><?= $p ?></a>
              <?php endfor; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>
      <script type="application/json" id="wsShopsJson"><?= str_replace('</', '<\/', json_encode($shopsData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></script>
    </div>
  </main>
</div>

<!-- HoneyRO-style Seller Shop Modal -->
<div class="ws-modal" id="wsShopModal" role="dialog" aria-modal="true" aria-labelledby="wsModalTitle">
  <div class="ws-modal-card">
    <div class="ws-mhead">
      <div>
        <div class="rk-eyebrow-acc">Vendor Shop</div>
        <div style="display:flex;align-items:center;gap:8px;margin-top:4px;flex-wrap:wrap;">
          <span class="ws-shop-tag" id="wsModalTag">ZENY</span>
          <h2 style="margin:0;font-size:21px;" id="wsModalTitle">Shop Title</h2>
        </div>
        <div style="font-size:12.5px;color:var(--ink-soft);margin-top:5px;" id="wsModalSub">Seller &middot; Location</div>
      </div>
      <button type="button" class="ws-mclose" id="wsModalClose" aria-label="Close modal">&times;</button>
    </div>

    <div class="ws-mtools">
      <div style="display:flex;align-items:center;gap:8px;">
        <label for="wsModalSort" style="font-size:11px;font-weight:800;letter-spacing:0.1em;text-transform:uppercase;color:var(--ink-faint);">Sort by</label>
        <select id="wsModalSort" class="rk-select" style="width:170px;padding:7px 28px 7px 10px;font-size:12.5px;">
          <option value="price-asc">Price (lowest)</option>
          <option value="price-desc">Price (highest)</option>
          <option value="name-asc">Name (A-Z)</option>
        </select>
      </div>
      <div style="display:flex;gap:8px;align-items:center;">
        <button type="button" class="btn btn-ghost btn-sm" id="wsModalNaviBtn">Copy /navi</button>
        <button type="button" class="rk-refresh rk-refresh-btn" id="wsModalRefreshBtn" style="padding:7px 12px;"><span class="ri">↻</span> <span class="rt">Refresh</span></button>
      </div>
    </div>

    <div class="ws-mbody" id="wsModalBody"></div>

    <div class="ws-mtotal">
      <span style="font-size:11.5px;font-weight:800;letter-spacing:0.12em;text-transform:uppercase;color:var(--ink-faint);">Total Inventory Value</span>
      <span style="display:inline-flex;align-items:center;gap:7px;">
        <svg class="ws-coin" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
          <circle cx="12" cy="12" r="10" fill="currentColor" opacity="0.24"/>
          <circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="1.8"/>
          <path d="M12 7.2 13.4 10l3.1.4-2.2 2.1.5 3.1L12 14.1l-2.8 1.5.5-3.1L7.5 10.4l3.1-.4z"/>
        </svg>
        <span class="ws-pv" id="wsModalTotal">0</span>
      </span>
    </div>
  </div>
</div>

<div id="wkItemTooltip" role="tooltip" aria-hidden="true"></div>

<script>
(() => {
  const form = document.getElementById('wsFilterForm');
  const searchEl = document.getElementById('ws-q');
  const heroStatsEl = document.getElementById('wsHeroStats');
  const metaEl = document.getElementById('wsAjaxMeta');
  const boardEl = document.getElementById('wsAjaxBoard');
  const refreshBtn = document.getElementById('wsRefreshBtn');
  const modalRefreshBtn = document.getElementById('wsModalRefreshBtn');

  const itemHrefBase = <?= json_encode(Helpers::baseUrl('item?id=')) ?>;
  const apiItemBase = <?= json_encode(Helpers::baseUrl('api/item?id=')) ?>;
  const modal = document.getElementById('wsShopModal');
  const mTitle = document.getElementById('wsModalTitle');
  const mTag = document.getElementById('wsModalTag');
  const mSub = document.getElementById('wsModalSub');
  const mBody = document.getElementById('wsModalBody');
  const mTotal = document.getElementById('wsModalTotal');
  const mSort = document.getElementById('wsModalSort');
  const mNaviBtn = document.getElementById('wsModalNaviBtn');
  const mClose = document.getElementById('wsModalClose');

  let shops = {};
  const loadShops = () => {
    const el = document.getElementById('wsShopsJson');
    if (el) {
      try { shops = JSON.parse(el.textContent || '{}') || {}; } catch (_) {}
    }
  };
  loadShops();

  let activeShop = null;
  let activeCtrl = null;

  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
  const spriteSrc = (id) => <?= json_encode(Helpers::baseUrl('api/sprite?type=item&id=')) ?> + id;
  const spriteFallback = <?= json_encode(Helpers::itemSpriteFallbackUrl(0)) ?>;
  const coinSvg = '<svg class="ws-coin" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="currentColor" opacity="0.24"/><circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 7.2 13.4 10l3.1.4-2.2 2.1.5 3.1L12 14.1l-2.8 1.5.5-3.1L7.5 10.4l3.1-.4z"/></svg>';

  const renderModalItems = () => {
    if (!activeShop || !mBody) return;
    const items = [...(activeShop.items || [])];
    const mode = mSort ? mSort.value : 'price-asc';
    items.sort((a, b) => {
      if (mode === 'price-desc') return b.price - a.price;
      if (mode === 'name-asc') return String(a.item_name).localeCompare(String(b.item_name));
      return a.price - b.price;
    });

    let totalVal = 0;
    mBody.innerHTML = items.map((it) => {
      totalVal += (Number(it.price) * Number(it.amount));
      const refBadge = it.refine > 0 ? '<span class="ws-pip">+' + Number(it.refine) + '</span>' : '';
      const slotTxt = it.item_slots > 0 ? ' [' + Number(it.item_slots) + ']' : '';
      const fullName = (it.refine > 0 ? '+' + Number(it.refine) + ' ' : '') + it.item_name + slotTxt;
      const cardsHtml = (it.card_items && it.card_items.length)
        ? '<span style="display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap;font-size:12px;color:var(--ink-soft);">Slots: <strong style="color:#fff;">' + (it.item_slots > 0 ? Number(it.item_slots) : it.card_items.length) + '</strong> <span class="ws-cards">' + it.card_items.map((c) =>
            '<a class="ws-card-link ws-tt-trigger" href="' + itemHrefBase + Number(c.id) + '" data-item-id="' + Number(c.id) + '" data-item-img="' + spriteSrc(c.id) + '" title="' + esc(c.name) + '"><img src="' + spriteSrc(c.id) + '" alt="' + esc(c.name) + '"></a>'
          ).join('') + '</span></span>'
        : (it.item_slots > 0
            ? '<span style="font-size:12px;color:var(--ink-soft);">Slots: <strong style="color:#fff;">' + Number(it.item_slots) + '</strong> <span style="color:var(--ink-faint);">(Empty)</span></span>'
            : '<span style="font-size:12px;color:var(--ink-faint);">No slots</span>');

      const descContent = (it.desc_html && it.desc_html.trim() !== '')
        ? it.desc_html + '<div style="margin-top:6px;color:var(--ink-faint);">Database: ' + Number(it.nameid) + '</div>'
        : '<div>Type: <span style="color:#fff;font-weight:700;">' + esc(it.item_type || 'Etc') + '</span> &middot; Weight: <span class="ro-c-green">' + Number(it.weight || 0) + '</span>' + (Number(it.def || 0) > 0 ? ' &middot; Def: ' + Number(it.def) : '') + '</div><div style="margin-top:4px;color:var(--ink-faint);">Database: ' + Number(it.nameid) + '</div>';

      return '<div class="ws-mitem">' +
        '<div class="ws-mitem-top">' +
          '<div class="ws-mitem-left">' +
            '<div class="ws-mitem-ico"><img src="' + spriteSrc(it.nameid) + '" alt="" onerror="this.onerror=null;this.src=\'' + esc(spriteFallback) + '\';">' + refBadge + '</div>' +
            '<div style="min-width:0;">' +
              '<div><a href="' + itemHrefBase + Number(it.nameid) + '" style="font-family:var(--font-display);font-size:16px;font-weight:800;color:#fff;text-decoration:none;">' + (it.refine > 0 ? '<span style="color:var(--gold-bright);">+' + Number(it.refine) + '</span> ' : '') + esc(it.item_name + slotTxt) + '</a></div>' +
              '<div style="font-size:12px;color:var(--ink-faint);margin-top:2px;">ID: ' + Number(it.nameid) + '</div>' +
            '</div>' +
          '</div>' +
          '<div class="ws-mitem-price">' +
            '<div style="display:inline-flex;align-items:center;gap:6px;">' + coinSvg + '<span class="ws-pv" style="font-size:17px;">' + Number(it.price).toLocaleString() + '</span></div>' +
            '<div class="ws-mitem-stock">x<b>' + Number(it.amount).toLocaleString() + '</b> in stock</div>' +
          '</div>' +
        '</div>' +
        '<div class="ws-mitem-desc">' + descContent + '</div>' +
        '<div class="ws-mitem-foot">' +
          '<div>' + cardsHtml + '</div>' +
          '<button type="button" class="btn btn-ghost btn-sm ws-copy-name" data-copy-name="' + esc(fullName) + '">Copy name</button>' +
        '</div>' +
      '</div>';
    }).join('');

    mBody.querySelectorAll('.ws-copy-name').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const val = btn.getAttribute('data-copy-name') || '';
        try { await navigator.clipboard.writeText(val); btn.textContent = 'Copied!'; setTimeout(() => { btn.textContent = 'Copy name'; }, 1200); } catch (_) {}
      });
    });

    if (mTotal) mTotal.textContent = totalVal.toLocaleString();
  };

  const openShop = (vid) => {
    const shop = shops[vid] || shops[String(vid)];
    if (!shop || !modal) return;
    activeShop = shop;
    if (mTitle) mTitle.textContent = shop.title || 'Player Shop';
    if (mTag) {
      mTag.textContent = shop.currency_tag || 'ZENY';
      mTag.className = 'ws-shop-tag' + (shop.currency_tag === 'COINS' ? ' coins' : '');
    }
    if (mSub) {
      const cnt = (shop.items || []).length;
      mSub.innerHTML = 'Seller: <strong style="color:#fff;">' + esc(shop.vendor_name) + '</strong> &nbsp; Location: <span style="color:var(--gold-bright);font-weight:700;">' + esc(shop.map) + ' ' + Number(shop.x) + ', ' + Number(shop.y) + '</span> &nbsp; <strong style="color:#fff;">' + cnt + ' ' + (cnt === 1 ? 'item' : 'items') + '</strong>';
    }
    if (mNaviBtn) {
      const navi = '/navi ' + shop.map + ' ' + shop.x + '/' + shop.y;
      mNaviBtn.textContent = 'Copy ' + navi;
      mNaviBtn.onclick = async () => {
        try { await navigator.clipboard.writeText(navi); mNaviBtn.textContent = 'Copied!'; setTimeout(() => { mNaviBtn.textContent = 'Copy ' + navi; }, 1300); } catch (_) {}
      };
    }
    renderModalItems();
    modal.classList.add('open');
  };

  const setBtnBusy = (btn, busy) => {
    if (!btn) return;
    btn.disabled = busy;
    btn.classList.toggle('spin', busy);
    const rt = btn.querySelector('.rt');
    if (rt) rt.textContent = busy ? 'Updating' : 'Refresh';
  };

  const buildUrl = (pageNum) => {
    if (!form) return window.location.href;
    const params = new URLSearchParams(new FormData(form));
    if (pageNum) params.set('p', String(pageNum));
    return form.getAttribute('action') + '?' + params.toString();
  };

  const fetchWsZone = async (url, triggerBtn = refreshBtn) => {
    if (!boardEl) { window.location.href = url; return; }
    if (activeCtrl) activeCtrl.abort();
    activeCtrl = new AbortController();
    setBtnBusy(triggerBtn, true);
    boardEl.style.opacity = '0.65';
    try {
      const res = await fetch(url, { signal: activeCtrl.signal, cache: 'no-store', headers: { 'X-Requested-With': 'fetch' } });
      const html = await res.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const nextBoard = doc.getElementById('wsAjaxBoard');
      const nextMeta = doc.getElementById('wsAjaxMeta');
      const nextStats = doc.getElementById('wsHeroStats');
      if (!nextBoard) { window.location.href = url; return; }
      boardEl.innerHTML = nextBoard.innerHTML;
      if (metaEl && nextMeta) metaEl.innerHTML = nextMeta.innerHTML;
      if (heroStatsEl && nextStats) heroStatsEl.innerHTML = nextStats.innerHTML;
      loadShops();
      history.replaceState(null, '', url);
      if (activeShop && modal && modal.classList.contains('open')) {
        const refreshed = shops[activeShop.id] || shops[String(activeShop.id)];
        if (refreshed) {
          activeShop = refreshed;
          renderModalItems();
        }
      }
      if (typeof window.astraApplyLang === 'function') {
        window.astraApplyLang(document.documentElement.getAttribute('lang') || 'th');
      }
    } catch (err) {
      if (err.name !== 'AbortError') console.error(err);
    } finally {
      boardEl.style.opacity = '1';
      setBtnBusy(triggerBtn, false);
      if (typeof window.astraApplyLang === 'function') {
        window.astraApplyLang(document.documentElement.getAttribute('lang') || 'th');
      }
    }
  };

  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      fetchWsZone(buildUrl(1));
    });
    form.querySelectorAll('select').forEach((sel) => {
      sel.addEventListener('change', () => fetchWsZone(buildUrl(1)));
    });
  }
  if (searchEl && form) {
    let t = null;
    searchEl.addEventListener('input', () => {
      clearTimeout(t);
      t = setTimeout(() => fetchWsZone(buildUrl(1)), 340);
    });
  }
  if (refreshBtn) refreshBtn.addEventListener('click', () => fetchWsZone(window.location.href, refreshBtn));
  if (modalRefreshBtn) modalRefreshBtn.addEventListener('click', () => fetchWsZone(window.location.href, modalRefreshBtn));

  if (boardEl) {
    boardEl.addEventListener('click', (e) => {
      if (e.target.closest('.ws-card-link')) return;
      const navLink = e.target.closest('a.ws-th[href], .pager a.pg[href]');
      if (navLink) {
        e.preventDefault();
        fetchWsZone(navLink.getAttribute('href'));
        return;
      }
      const openBtn = e.target.closest('[data-open-shop]');
      if (openBtn) {
        e.stopPropagation();
        openShop(openBtn.getAttribute('data-open-shop'));
      }
    });
    boardEl.addEventListener('keydown', (e) => {
      const openBtn = e.target.closest('[data-open-shop]');
      if (openBtn && (e.key === 'Enter' || e.key === ' ')) {
        e.preventDefault();
        openShop(openBtn.getAttribute('data-open-shop'));
      }
    });
  }

  if (mSort) mSort.addEventListener('change', renderModalItems);
  if (mClose && modal) mClose.addEventListener('click', () => modal.classList.remove('open'));
  if (modal) modal.addEventListener('click', (e) => { if (e.target === modal) modal.classList.remove('open'); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && modal) modal.classList.remove('open'); });

  // Hover tooltip via api/item (delegated across board & shop modal!)
  const tooltip = document.getElementById('wkItemTooltip');
  const itemCache = new Map();
  let hoverId = null;
  const posTip = (e) => {
    if (!tooltip) return;
    const w = tooltip.offsetWidth || 350;
    const h = tooltip.offsetHeight || 220;
    const x = (e.clientX + 18 + w > window.innerWidth) ? Math.max(12, e.clientX - w - 14) : Math.max(12, e.clientX + 16);
    const y = (e.clientY + 18 + h > window.innerHeight) ? Math.max(12, window.innerHeight - h - 14) : Math.max(12, e.clientY + 16);
    tooltip.style.left = x + 'px';
    tooltip.style.top = y + 'px';
  };
  document.addEventListener('mouseover', async (e) => {
    const el = e.target.closest('.ws-tt-trigger');
    if (!el || !tooltip) return;
    const id = el.getAttribute('data-item-id');
    const img = el.getAttribute('data-item-img') || '';
    if (!id) return;
    hoverId = id;
    posTip(e);
    if (!itemCache.has(id)) {
      try {
        const r = await fetch(apiItemBase + encodeURIComponent(id));
        const j = await r.json();
        if (j && j.ok && j.data) itemCache.set(id, j.data);
      } catch (_) {}
    }
    if (hoverId === id && itemCache.has(id)) {
      const it = itemCache.get(id);
      const artSrc = it.collection_img || it.icon_img || img;
      const fallbackIcon = it.icon_img || img || spriteFallback;
      const descPart = (it.desc_html && it.desc_html.trim() !== '')
        ? '<div class="wk-tt-desc">' + it.desc_html + '</div>'
        : '';
      tooltip.innerHTML =
        '<div class="wk-tt-rich">' +
          '<div class="wk-tt-art"><img src="' + esc(artSrc) + '" alt="" onerror="this.onerror=null;this.src=\'' + esc(fallbackIcon) + '\';"></div>' +
          '<div style="min-width:0;">' +
            '<div class="wk-tt-name">' + esc(it.name) + (it.slots ? ' [' + Number(it.slots) + ']' : '') + '</div>' +
            descPart +
            '<div class="wk-tt-stats-list">' +
              '<div>Database: <strong>' + Number(it.id) + '</strong></div>' +
              '<div>Class: <strong>' + esc(it.type || 'Etc') + '</strong></div>' +
              '<div>Defense: <strong>' + Number(it.def ?? it.defense ?? 0) + '</strong></div>' +
              '<div>Weight: <strong>' + Number(it.weight || 0) + '</strong></div>' +
              '<div>Requires Level: <strong>' + Number(it.elv ?? it.equip_level_min ?? it.req_lv ?? 0) + '</strong></div>' +
            '</div>' +
          '</div>' +
        '</div>';
      tooltip.classList.add('visible');
      posTip(e);
    }
  });
  document.addEventListener('mousemove', (e) => {
    if (hoverId && tooltip && tooltip.classList.contains('visible')) posTip(e);
  });
  document.addEventListener('mouseout', (e) => {
    const el = e.target.closest('.ws-tt-trigger');
    if (el && (!e.relatedTarget || !el.contains(e.relatedTarget))) {
      hoverId = null;
      if (tooltip) tooltip.classList.remove('visible');
    }
  });
})();
</script>
<?php require __DIR__ . '/../partials/footer.php'; ?>
