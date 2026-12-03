<?php
declare(strict_types=1);

use App\Helpers;
use App\ItemMobDb;
use App\ServerData;

$validTabs = ['items', 'mobs', 'maps', 'mvp-cards', 'calculator', 'name-checker'];
$rawTab = (string)($_GET['tab'] ?? 'items');
$tab = in_array($rawTab, $validTabs, true) ? $rawTab : 'items';
$q = trim((string)($_GET['q'] ?? ''));
$filter = trim((string)($_GET['filter'] ?? ''));
$mvpOnly = (string)($_GET['mvp'] ?? '');
$sortBy = (string)($_GET['sort'] ?? ($tab === 'maps' ? 'name' : 'id'));
if (!in_array($sortBy, ['id', 'name', 'lv', 'hp', 'spawns', 'server_count'], true)) {
    $sortBy = $tab === 'maps' ? 'name' : 'id';
}
$page = max(1, (int)($_GET['p'] ?? 1));
$perPage = (int)($_GET['size'] ?? 12);
if (!in_array($perPage, [12, 24, 48, 50, 96], true)) {
    $perPage = 12;
}

$nameCheckResult = null;
$mvpTracker = null;
if ($tab === 'mvp-cards') {
    $allMvpCards = ItemMobDb::mvpBossCards();
    $breakdown = ServerData::mvpCardBreakdown(array_column($allMvpCards, 'id'));
    $catalog = [];
    $cardsArtDir = __DIR__ . '/../assets/img/cards/';
    foreach ($allMvpCards as $mc) {
        $bd = $breakdown[$mc['id']] ?? ['inv' => 0, 'cart' => 0, 'storage' => 0, 'equipped' => 0, 'total' => 0];
        $cid = (int)$mc['id'];
        $artUrl = is_file($cardsArtDir . $cid . '.webp')
            ? Helpers::baseUrl('assets/img/cards/' . $cid . '.webp')
            : Helpers::itemCollectionUrl($cid);
        $catalog[] = [
            'id' => $cid,
            'name' => (string)$mc['name'],
            'mob_name' => (string)$mc['mob_name'],
            'is_mvp' => !empty($mc['is_mvp']),
            'type' => !empty($mc['is_mvp']) ? 'MVP' : 'Mini-Boss',
            'img' => $artUrl,
            'fallback_img' => Helpers::itemCollectionUrl($cid),
            'href' => Helpers::baseUrl('item?id=' . (int)$mc['id']),
            'counts' => [
                'inv' => (int)$bd['inv'],
                'cart' => (int)$bd['cart'],
                'storage' => (int)$bd['storage'],
                'equipped' => (int)$bd['equipped'],
                'total' => (int)$bd['total'],
            ],
        ];
    }

    if (!empty($_GET['ajax'])) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['cards' => $catalog], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $showZero = (($_GET['show_zero'] ?? '0') === '1');
    $mvpType = (string)($_GET['type'] ?? 'all');
    if (!in_array($mvpType, ['all', 'mvp', 'mini'], true)) {
        $mvpType = 'all';
    }
    $mvpSort = (string)($_GET['sort'] ?? 'total');
    if (!in_array($mvpSort, ['total', 'name', 'id'], true)) {
        $mvpSort = 'total';
    }
    $mvpTracker = [
        'catalog' => $catalog,
        'show_zero' => $showZero,
        'type' => $mvpType,
        'sort' => $mvpSort,
        'q' => $q,
    ];
    $result = ['rows' => $catalog, 'total' => count($catalog), 'page' => 1, 'pages' => 1];
} elseif ($tab === 'mobs') {
    $result = ItemMobDb::searchMobs($q, $filter, $mvpOnly, $page, $perPage, $sortBy);
} elseif ($tab === 'items') {
    $result = ItemMobDb::searchItems($q, $filter, $page, $perPage, $sortBy);
} elseif ($tab === 'maps') {
    $result = ItemMobDb::searchMaps($q, $filter ?: 'ALL', $sortBy === 'spawns' ? 'spawns' : 'name', $page, $perPage);
} elseif ($tab === 'name-checker' && $q !== '') {
    $result = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
    $pdo = \App\Database::pdo();
    $stmt = $pdo->prepare('SELECT `name`, `class`, `base_level`, `job_level` FROM `char` WHERE `name` = :exact LIMIT 1');
    $stmt->execute([':exact' => $q]);
    $exact = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    $likeStmt = $pdo->prepare('SELECT `name`, `class`, `base_level`, `job_level` FROM `char` WHERE `name` LIKE :like ORDER BY `base_level` DESC LIMIT 10');
    $likeStmt->execute([':like' => '%' . $q . '%']);
    $nameCheckResult = [
        'query' => $q,
        'taken' => $exact !== null,
        'exact' => $exact,
        'similar' => $likeStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [],
    ];
} else {
    $result = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
}

$rows = $result['rows'];
$itemCounts = [];
$droppedBy = [];
$itemDescs = [];
$mobSpawns = [];
$dropItemsMeta = [];
if ($tab === 'items' && !empty($rows)) {
    $ids = array_map(static fn(array $r): int => (int)$r['id'], $rows);
    $aegisList = array_map(static fn(array $r): string => (string)$r['aegis'], $rows);
    $itemCounts = ServerData::itemCounts($ids);
    $droppedBy = ItemMobDb::droppedByForItems($aegisList);
    $itemDescs = ItemMobDb::itemDescriptions($ids);
} elseif ($tab === 'mobs' && !empty($rows)) {
    $mobIds = array_map(static fn(array $r): int => (int)$r['id'], $rows);
    $mobSpawns = ItemMobDb::mobSpawns($mobIds);
    $dropAegis = [];
    foreach ($rows as $mr) {
        foreach (($mr['drops'] ?? []) as $dr) {
            $dropAegis[] = (string)($dr['item'] ?? '');
        }
    }
    $dropItemsMeta = ItemMobDb::itemsByAegis(array_unique($dropAegis));
    $allItems = ItemMobDb::allItems();
    $dropIds = array_values(array_filter(array_map(static fn($m) => (int)($m['id'] ?? 0), $dropItemsMeta)));
    $dropDescs = ItemMobDb::itemDescriptions($dropIds);
}

$heroMap = [
    'items'        => ['eyebrow' => 'Database · Aggregated Inventory', 'title' => 'Item', 'hl' => 'Database', 'sub' => 'Browse every item on the server, filter by type, search by ID or name, and check the live aggregated count held across all characters.', 'cardEyebrow' => 'Item DB', 'cardTitle' => 'Aggregated', 'cardHl' => 'Inventory', 'cardSub' => 'Explore, filter, and inspect items. The server existing count is queried live from characters and storage.'],
    'mobs'         => ['eyebrow' => 'Database · Monster Bestiary', 'title' => 'Monster', 'hl' => 'Database', 'sub' => 'Explore, filter, and sort monsters by boss type, stats, spawn maps and drops.', 'cardEyebrow' => 'Mob DB', 'cardTitle' => 'Monster', 'cardHl' => 'bestiary', 'cardSub' => 'Explore, filter, and sort monsters by boss type, stats, spawn maps and drops.'],
    'mvp-cards'    => ['eyebrow' => 'Database · Card Encyclopedia', 'title' => 'Card', 'hl' => 'Database', 'sub' => 'Browse cards, check existing server supply, and see which monsters drop them.', 'cardEyebrow' => 'Card DB', 'cardTitle' => 'Card', 'cardHl' => 'Collection', 'cardSub' => 'Search cards by ID or name and inspect live server quantities.'],
    'maps'         => ['eyebrow' => 'Database · Field · Dungeon · Town · Instance', 'title' => 'Map', 'hl' => 'Database', 'sub' => 'Explore every map on the server — spawn counts per monster, searchable by map or mob name and filtered by category.', 'cardEyebrow' => 'Map DB', 'cardTitle' => 'World', 'cardHl' => 'atlas', 'cardSub' => 'Browse maps with per-mob spawn counts. Search, filter by category, and sort by name or spawn volume.'],
    'calculator'   => ['eyebrow' => 'Character workshop', 'title' => 'Build', 'hl' => 'Calculator', 'sub' => 'Plan your stats, equipment, skills and damage in one place.', 'cardEyebrow' => 'Workshop', 'cardTitle' => 'Stat & Build', 'cardHl' => 'Simulator', 'cardSub' => 'Configure Base Level, Job Class, and primary stats to preview derived combat attributes.'],
    'name-checker' => ['eyebrow' => 'Database · Character Lookup', 'title' => 'Name', 'hl' => 'Checker', 'sub' => 'Check if a character name is available or already taken on the server.', 'cardEyebrow' => 'Lookup', 'cardTitle' => 'Name', 'cardHl' => 'Checker', 'cardSub' => 'Verify character name availability directly against the server database.'],
];
$hero = $heroMap[$tab];

require __DIR__ . '/../partials/header.php';
?>
<?php if ($tab === 'mvp-cards'): ?>
<link rel="stylesheet" href="<?= Helpers::e(Helpers::baseUrl('assets/css/honey_mvp_cards.css')) ?>?v=<?= @filemtime(WEB_ROOT . '/assets/css/honey_mvp_cards.css') ?: 1 ?>">
<div class="mvp-page db-video-page" data-v-043ff867>
  <div class="db-videobg" aria-hidden="true" data-v-d0a28451>
    <video class="db-bg-video" autoplay muted loop playsinline data-v-d0a28451>
      <source src="<?= Helpers::e(Helpers::baseUrl('assets/img/main.webm')) ?>" type="video/webm" data-v-d0a28451>
    </video>
    <div class="db-scrim" data-v-d0a28451></div>
  </div>

  <header class="mvp-hero">
    <div class="hero-inner">
      <div class="hero-copy">
        <p class="eyebrow">Database Inventory</p>
        <h1>Cards <span>MVP &amp; Boss</span></h1>
        <p class="hero-copy">Explore your collection: search, filter, and sort; view composition by sources.</p>
      </div>
    </div>
    <div class="hero-fade"></div>
  </header>

  <main class="mvp-main">
    <section class="panel intro-panel">
      <div class="panel-head">
        <div>
          <p class="eyebrow">Card Archive</p>
          <h2>MVP <span>Card Collection</span></h2>
          <p class="panel-copy">Track every MVP and Mini-Boss card currently registered across inventories, carts and storages.</p>
        </div>
        <button type="button" class="btn-honey refresh-btn" id="mvpRefreshBtn">
          <span class="refresh-spin">↻</span><span class="rt">Refresh</span>
        </button>
      </div>

      <div class="spot-grid" id="mvpSpotGrid" style="display:none;"></div>

      <form class="mvp-toolbar" onsubmit="return false;">
        <div class="toolbar-tabs" role="tablist" aria-label="Card type">
          <button class="tab-btn <?= $mvpTracker['type'] === 'all' ? 'active' : '' ?>" type="button" role="tab" data-mvp-tab="all" aria-selected="<?= $mvpTracker['type'] === 'all' ? 'true' : 'false' ?>">
            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
            <span>All Cards</span>
          </button>
          <button class="tab-btn <?= $mvpTracker['type'] === 'mvp' ? 'active' : '' ?>" type="button" role="tab" data-mvp-tab="mvp" aria-selected="<?= $mvpTracker['type'] === 'mvp' ? 'true' : 'false' ?>">
            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/></svg>
            <span>MVP</span>
          </button>
          <button class="tab-btn <?= $mvpTracker['type'] === 'mini' ? 'active' : '' ?>" type="button" role="tab" data-mvp-tab="mini" aria-selected="<?= $mvpTracker['type'] === 'mini' ? 'true' : 'false' ?>">
            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>
            <span>Mini-Boss</span>
          </button>
        </div>

        <div class="toolbar-controls">
          <label class="search-field">
            <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="mvpSearchInput" value="<?= Helpers::e($mvpTracker['q']) ?>" placeholder="Search name, ID or type" autocomplete="off">
          </label>
          <label class="select-field">
            <span>Sort</span>
            <select id="mvpSortSelect">
              <option value="total" <?= $mvpTracker['sort'] === 'total' ? 'selected' : '' ?>>Highest Count</option>
              <option value="name" <?= $mvpTracker['sort'] === 'name' ? 'selected' : '' ?>>A to Z</option>
              <option value="id" <?= $mvpTracker['sort'] === 'id' ? 'selected' : '' ?>>Card ID</option>
            </select>
            <svg class="select-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
          </label>
          <label class="zero-toggle">
            <input type="checkbox" id="mvpShowZero" <?= $mvpTracker['show_zero'] ? 'checked' : '' ?>>
            <span class="toggle-box"></span>
            <span>Include zero</span>
          </label>
        </div>

        <div class="toolbar-kpis">
          <div class="kpi-grid">
            <div class="kpi-number tone-emerald">
              <div class="kpi-top">
                <span class="kpi-icon"><svg class="kpi-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg></span>
                <span class="kpi-label">Cards</span>
              </div>
              <div class="kpi-value"><span class="value" id="kpiCardsVal">0</span></div>
            </div>
            <div class="kpi-number tone-sky">
              <div class="kpi-top">
                <span class="kpi-icon"><svg class="kpi-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg></span>
                <span class="kpi-label">Copies</span>
              </div>
              <div class="kpi-value"><span class="value" id="kpiCopiesVal">0</span></div>
            </div>
            <div class="kpi-number tone-amber">
              <div class="kpi-top">
                <span class="kpi-icon"><svg class="kpi-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg></span>
                <span class="kpi-label">Mini-Boss</span>
              </div>
              <div class="kpi-value"><span class="value" id="kpiMiniVal">0</span></div>
            </div>
            <div class="kpi-number tone-fuchsia">
              <div class="kpi-top">
                <span class="kpi-icon"><svg class="kpi-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/></svg></span>
                <span class="kpi-label">MVP</span>
              </div>
              <div class="kpi-value"><span class="value" id="kpiMvpVal">0</span></div>
            </div>
          </div>
        </div>
      </form>
    </section>

    <section class="panel cards-panel">
      <div class="board-head">
        <div>
          <p class="eyebrow">Results</p>
          <h2 id="mvpBoardTitle">All Boss Cards</h2>
        </div>
        <p class="showing" id="mvpShowingText">Showing 0 cards <span>/ 0 copies</span></p>
      </div>
      <div id="mvpCardsContainer"></div>
    </section>
  </main>
</div>
<script>
(() => {
  let catalog = <?= json_encode($mvpTracker['catalog'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  let activeType = <?= json_encode($mvpTracker['type']) ?>;
  const searchEl = document.getElementById('mvpSearchInput');
  const sortEl = document.getElementById('mvpSortSelect');
  const zeroEl = document.getElementById('mvpShowZero');
  const refreshBtn = document.getElementById('mvpRefreshBtn');
  const spotEl = document.getElementById('mvpSpotGrid');
  const containerEl = document.getElementById('mvpCardsContainer');
  const boardTitleEl = document.getElementById('mvpBoardTitle');
  const showingEl = document.getElementById('mvpShowingText');
  const kpiCardsEl = document.getElementById('kpiCardsVal');
  const kpiCopiesEl = document.getElementById('kpiCopiesVal');
  const kpiMiniEl = document.getElementById('kpiMiniVal');
  const kpiMvpEl = document.getElementById('kpiMvpVal');
  const tabBtns = document.querySelectorAll('[data-mvp-tab]');

  function esc(s) {
    return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
  }
  function fmt(n) {
    return Number(n || 0).toLocaleString();
  }

  function syncUrl() {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', 'mvp-cards');
    if (activeType !== 'all') url.searchParams.set('type', activeType); else url.searchParams.delete('type');
    const q = searchEl.value.trim();
    if (q) url.searchParams.set('q', q); else url.searchParams.delete('q');
    if (sortEl.value !== 'total') url.searchParams.set('sort', sortEl.value); else url.searchParams.delete('sort');
    if (zeroEl.checked) url.searchParams.set('show_zero', '1'); else url.searchParams.delete('show_zero');
    history.replaceState(null, '', url.toString());
  }

  function render() {
    const q = searchEl.value.trim().toLowerCase();
    const showZero = zeroEl.checked;
    const sortBy = sortEl.value;

    const topOwned = catalog
      .filter(c => c.counts.total > 0 && (activeType === 'all' || (activeType === 'mvp' ? c.is_mvp : !c.is_mvp)))
      .sort((a, b) => b.counts.total - a.counts.total || a.id - b.id)
      .slice(0, 3);

    if (topOwned.length > 0) {
      spotEl.style.display = '';
      spotEl.innerHTML = topOwned.map(c => `
        <article class="spot-card${c.is_mvp ? '' : ' mini'}">
          <div class="spot-art">
            <img src="${esc(c.img)}" alt="${esc(c.name)}" onerror="this.src='${esc(c.fallback_img)}'">
          </div>
          <div class="spot-info">
            <span class="spot-badge">${esc(c.type)}</span>
            <h3 title="${esc(c.name)}">${esc(c.name)}</h3>
            <p>Total copies <b>${fmt(c.counts.total)}</b></p>
          </div>
        </article>`).join('');
    } else {
      spotEl.style.display = 'none';
      spotEl.innerHTML = '';
    }

    const filtered = catalog.filter(c => {
      if (activeType === 'mvp' && !c.is_mvp) return false;
      if (activeType === 'mini' && c.is_mvp) return false;
      if (!showZero && c.counts.total <= 0) return false;
      if (q) {
        const hit = String(c.id) === q
          || c.name.toLowerCase().includes(q)
          || c.mob_name.toLowerCase().includes(q)
          || c.type.toLowerCase().includes(q);
        if (!hit) return false;
      }
      return true;
    });

    filtered.sort((a, b) => {
      if (sortBy === 'name') return a.name.localeCompare(b.name);
      if (sortBy === 'id') return a.id - b.id;
      return (b.counts.total - a.counts.total) || (a.id - b.id);
    });

    let copies = 0, mvpCount = 0, miniCount = 0;
    for (const c of filtered) {
      copies += c.counts.total;
      if (c.is_mvp) mvpCount++; else miniCount++;
    }

    kpiCardsEl.textContent = fmt(filtered.length);
    kpiCopiesEl.textContent = fmt(copies);
    kpiMiniEl.textContent = fmt(miniCount);
    kpiMvpEl.textContent = fmt(mvpCount);

    boardTitleEl.textContent = activeType === 'mvp' ? 'MVP Cards' : (activeType === 'mini' ? 'Mini-Boss Cards' : 'All Boss Cards');
    showingEl.innerHTML = `Showing ${fmt(filtered.length)} cards <span>/ ${fmt(copies)} copies</span>`;

    if (filtered.length === 0) {
      containerEl.innerHTML = `
        <div class="state-box">
          <svg class="state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
          <p class="state-title">${showZero ? 'No matching cards found' : 'No owned boss cards on server yet'}</p>
          <p>${showZero ? 'Try a different search term or card category.' : 'Cards will appear here automatically once players obtain them in-game, or toggle Include zero.'}</p>
        </div>`;
      return;
    }

    containerEl.innerHTML = `<div class="cards-grid">${filtered.map(c => {
      const bd = c.counts;
      const tot = Math.max(1, bd.total);
      const wInv = bd.total > 0 ? Math.round((bd.inv / tot) * 100) : 0;
      const wCart = bd.total > 0 ? Math.round((bd.cart / tot) * 100) : 0;
      const wStor = bd.total > 0 ? Math.round((bd.storage / tot) * 100) : 0;
      const wEq = bd.total > 0 ? Math.round((bd.equipped / tot) * 100) : 0;
      return `
        <article class="mvp-card${c.is_mvp ? '' : ' mini'}">
          <a class="card-link" href="${esc(c.href)}">
            <div class="card-art">
              <img src="${esc(c.img)}" alt="${esc(c.name)}" loading="lazy" onerror="this.src='${esc(c.fallback_img)}'">
              <span class="type-chip">${esc(c.type)}</span>
              <span class="id-chip">#${c.id}</span>
            </div>
            <div class="card-body">
              <header class="card-head">
                <div>
                  <p class="eyebrow">${c.is_mvp ? 'Boss card' : 'Mini-Boss card'}</p>
                  <h3 title="${esc(c.name)}">${esc(c.name)}</h3>
                </div>
                <div class="total-box"><span>Total</span><b>${fmt(bd.total)}</b></div>
              </header>
              <div class="bars" aria-label="Card copies by storage">
                <div class="bar-row" style="--w: ${wInv}%; --tone: #1f9e8c;"><span class="bar-label">Inv</span><span class="bar-track"><span class="bar-fill"></span></span><span class="bar-value">${bd.inv}</span></div>
                <div class="bar-row" style="--w: ${wCart}%; --tone: #2f6fd6;"><span class="bar-label">Cart</span><span class="bar-track"><span class="bar-fill"></span></span><span class="bar-value">${bd.cart}</span></div>
                <div class="bar-row" style="--w: ${wStor}%; --tone: #e29a12;"><span class="bar-label">Stor</span><span class="bar-track"><span class="bar-fill"></span></span><span class="bar-value">${bd.storage}</span></div>
                <div class="bar-row" style="--w: ${wEq}%; --tone: #d6356a;"><span class="bar-label">Comp</span><span class="bar-track"><span class="bar-fill"></span></span><span class="bar-value">${bd.equipped}</span></div>
              </div>
            </div>
          </a>
        </article>`;
    }).join('')}</div>`;
  }

  tabBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      activeType = btn.dataset.mvpTab;
      tabBtns.forEach(b => {
        const on = b === btn;
        b.classList.toggle('active', on);
        b.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      syncUrl();
      render();
    });
  });

  searchEl.addEventListener('input', () => { syncUrl(); render(); });
  sortEl.addEventListener('change', () => { syncUrl(); render(); });
  zeroEl.addEventListener('change', () => { syncUrl(); render(); });

  async function refreshCards(showBusy = true) {
    if (refreshBtn.classList.contains('is-loading')) return;
    const rt = refreshBtn.querySelector('.rt');
    if (showBusy) {
      refreshBtn.classList.add('is-loading');
      refreshBtn.disabled = true;
      if (rt) rt.textContent = 'Updating';
    }
    try {
      const res = await fetch(<?= json_encode(Helpers::baseUrl('database?tab=mvp-cards&ajax=1')) ?>, { cache: 'no-store' });
      if (res.ok) {
        const data = await res.json();
        if (Array.isArray(data.cards)) {
          catalog = data.cards;
          render();
          if (typeof window.astraApplyLang === 'function') {
            window.astraApplyLang(document.documentElement.getAttribute('lang') || 'th');
          }
        }
      }
    } catch (_) {
    } finally {
      if (showBusy) {
        refreshBtn.classList.remove('is-loading');
        refreshBtn.disabled = false;
        if (rt) rt.textContent = 'Refresh';
        if (typeof window.astraApplyLang === 'function') {
          window.astraApplyLang(document.documentElement.getAttribute('lang') || 'th');
        }
      }
    }
  }

  refreshBtn.addEventListener('click', () => refreshCards(true));
  setInterval(() => {
    if (document.visibilityState === 'visible') {
      refreshCards(false);
    }
  }, 15000);

  render();
})();
</script>
<?php elseif ($tab === 'items'): ?>
<link rel="stylesheet" href="<?= Helpers::e(Helpers::baseUrl('assets/css/honey_items.css')) ?>?v=<?= @filemtime(WEB_ROOT . '/assets/css/honey_items.css') ?: 1 ?>">
<div class="db-video-page" data-v-1d5629b0>
  <div class="db-videobg" aria-hidden="true" data-v-1d5629b0 data-v-d0a28451>
    <video class="db-bg-video" autoplay muted loop playsinline data-v-d0a28451>
      <source src="<?= Helpers::e(Helpers::baseUrl('assets/img/main.webm')) ?>" type="video/webm" data-v-d0a28451>
    </video>
    <div class="db-scrim" data-v-d0a28451></div>
  </div>

  <header class="rk-hero" data-v-1d5629b0>
    <div class="rk-hero-inner" data-v-1d5629b0>
      <div class="eyebrow" data-v-1d5629b0><?= Helpers::e($hero['eyebrow']) ?></div>
      <h1 data-v-1d5629b0><?= Helpers::e($hero['title']) ?> <span class="hl" data-v-1d5629b0><?= Helpers::e($hero['hl']) ?></span></h1>
      <p data-v-1d5629b0><?= Helpers::e($hero['sub']) ?></p>
    </div>
    <div class="rk-hero-fade" data-v-1d5629b0></div>
  </header>

  <main class="rk-main" data-v-1d5629b0>
    <section class="panel rk-block rk-top reveal in" data-v-1d5629b0>
      <div class="rk-phead" data-v-1d5629b0>
        <div data-v-1d5629b0>
          <div class="eyebrow" data-v-1d5629b0><?= Helpers::e($hero['cardEyebrow']) ?></div>
          <div class="rk-title" data-v-1d5629b0><?= Helpers::e($hero['cardTitle']) ?> <span class="hl" data-v-1d5629b0><?= Helpers::e($hero['cardHl']) ?></span></div>
          <p class="rk-sub" data-v-1d5629b0><?= Helpers::e($hero['cardSub']) ?></p>
        </div>
        <button class="rk-refresh" type="button" id="idbRefreshBtn" data-v-1d5629b0>
          <span class="ri" data-v-1d5629b0>↻</span> <span class="rt" data-v-1d5629b0>Refresh</span>
        </button>
      </div>

      <form class="idb-tools" id="idbFilterForm" method="get" action="<?= Helpers::e(Helpers::baseUrl('database')) ?>" data-v-1d5629b0>
        <input type="hidden" name="tab" value="<?= Helpers::e($tab) ?>">
        <div class="idb-field" data-v-1d5629b0>
          <label class="idb-label" for="idb-search" data-v-1d5629b0>Search</label>
          <div class="rk-field" data-v-1d5629b0>
            <input id="idb-search" name="q" value="<?= Helpers::e($q) ?>" class="rk-search" type="search" placeholder="ID or name..." aria-label="Search items" data-v-1d5629b0>
            <span class="fi" data-v-1d5629b0>⌕</span>
          </div>
        </div>
        <div class="idb-field" data-v-1d5629b0>
          <label class="idb-label" for="idb-type" data-v-1d5629b0>Type</label>
          <div class="rk-field" data-v-1d5629b0>
            <select id="idb-type" name="filter" class="rk-select" aria-label="Filter by type" data-v-1d5629b0>
              <option value="all" <?= ($filter === '' || strtolower($filter) === 'all') ? 'selected' : '' ?> data-v-1d5629b0>All</option>
              <?php foreach (['Healing', 'Usable', 'Etc', 'Weapon', 'Armor', 'Card', 'Ammo', 'ShadowGear'] as $opt): ?>
                <option value="<?= $opt ?>" <?= ($tab === 'mvp-cards' && $opt === 'Card') || $filter === $opt ? 'selected' : '' ?> data-v-1d5629b0><?= $opt ?></option>
              <?php endforeach; ?>
            </select>
            <span class="fi" data-v-1d5629b0>▾</span>
          </div>
        </div>
        <div class="idb-field" data-v-1d5629b0>
          <label class="idb-label" for="idb-sort" data-v-1d5629b0>Sort by</label>
          <div class="rk-field" data-v-1d5629b0>
            <select id="idb-sort" name="sort" class="rk-select" aria-label="Sort by" data-v-1d5629b0>
              <option value="id" <?= $sortBy === 'id' ? 'selected' : '' ?> data-v-1d5629b0>ID</option>
              <option value="name" <?= $sortBy === 'name' ? 'selected' : '' ?> data-v-1d5629b0>Name</option>
              <option value="server_count" <?= $sortBy === 'server_count' ? 'selected' : '' ?> data-v-1d5629b0>Existing</option>
            </select>
            <span class="fi" data-v-1d5629b0>▾</span>
          </div>
        </div>
        <div class="idb-field" data-v-1d5629b0>
          <label class="idb-label" for="idb-size" data-v-1d5629b0>Size</label>
          <div class="rk-field" data-v-1d5629b0>
            <select id="idb-size" name="size" class="rk-select" aria-label="Page size" data-v-1d5629b0>
              <?php foreach ([12, 24, 48, 96] as $sz): ?>
                <option value="<?= $sz ?>" <?= $perPage === $sz ? 'selected' : '' ?> data-v-1d5629b0><?= $sz ?></option>
              <?php endforeach; ?>
            </select>
            <span class="fi" data-v-1d5629b0>▾</span>
          </div>
        </div>
      </form>

      <div id="idbAjaxZone">

      <div class="idb-meta" data-v-1d5629b0>
        Showing <b data-v-1d5629b0><?= number_format(count($rows)) ?></b> of <b data-v-1d5629b0><?= number_format($result['total']) ?></b> results
      </div>

      <div class="item-grid" data-v-1d5629b0>
        <?php if (empty($rows)): ?>
          <div class="idb-empty" data-v-1d5629b0>
            <div class="ie-ico" data-v-1d5629b0>⌕</div>
            <div class="ie-t" data-v-1d5629b0>No items found</div>
            <div class="ie-s" data-v-1d5629b0>Try adjusting your search or type filter.</div>
          </div>
        <?php else: foreach ($rows as $it):
          $id = (int)$it['id'];
          $existing = $itemCounts[$id] ?? 0;
          $droppers = $droppedBy[$it['aegis']] ?? [];
          $stats = [];
          if ($it['atk'] > 0) $stats[] = 'ATK: ' . $it['atk'];
          if ($it['matk'] > 0) $stats[] = 'MATK: ' . $it['matk'];
          if ($it['def'] > 0) $stats[] = 'DEF: ' . $it['def'];
          if ($it['slots'] > 0) $stats[] = 'Slots: ' . $it['slots'];
          if ($it['elv'] > 0) $stats[] = 'Req Lv: ' . $it['elv'];
          $itemUrl = Helpers::baseUrl('item?id=' . $id);
        ?>
          <article class="item-card reveal in" data-v-1d5629b0>
            <div class="ic-head" data-v-1d5629b0>
              <a class="ic-icon" href="<?= Helpers::e($itemUrl) ?>" aria-label="View <?= Helpers::e($it['name']) ?>" data-v-1d5629b0>
                <img src="<?= Helpers::e(Helpers::itemSpriteUrl($id)) ?>" alt="<?= Helpers::e($it['name']) ?>" loading="lazy" onerror="if(!this.dataset.fb){this.dataset.fb='1';this.src='<?= Helpers::e(Helpers::itemSpriteFallbackUrl($id)) ?>';}else{this.style.display='none';}" data-v-1d5629b0>
              </a>
              <div class="ic-id-wrap" data-v-1d5629b0>
                <a class="ic-name" href="<?= Helpers::e($itemUrl) ?>" data-v-1d5629b0><?= Helpers::e($it['name']) ?><?= $it['slots'] > 0 ? ' [' . (int)$it['slots'] . ']' : '' ?></a>
                <div class="ic-sub" data-v-1d5629b0><?= Helpers::e($it['aegis'] ?: '—') ?></div>
              </div>
              <a class="ic-id" href="<?= Helpers::e($itemUrl) ?>" data-v-1d5629b0> Item ID# <?= $id ?></a>
            </div>
            <div class="ic-body" data-v-1d5629b0>
              <div class="ic-row top" data-v-1d5629b0>
                <div class="ic-k" data-v-1d5629b0>Type</div>
                <div class="ic-topgrid" data-v-1d5629b0>
                  <span class="ic-type" data-v-1d5629b0><?= Helpers::e($it['type']) ?></span>
                  <span class="ic-mini" data-v-1d5629b0><span class="mk" data-v-1d5629b0>Class</span><span class="mv" data-v-1d5629b0><?= Helpers::e($it['sub'] ?: 'n/a') ?></span></span>
                  <span class="ic-mini" data-v-1d5629b0><span class="mk" data-v-1d5629b0>Buy</span><span class="mv box" data-v-1d5629b0><?= number_format((int)$it['buy']) ?></span></span>
                  <span class="ic-mini" data-v-1d5629b0><span class="mk" data-v-1d5629b0>Sell</span><span class="mv box" data-v-1d5629b0><?= number_format((int)$it['sell']) ?></span></span>
                </div>
              </div>
              <div class="ic-row" data-v-1d5629b0>
                <div class="ic-k" data-v-1d5629b0>Weight</div>
                <div class="ic-v" data-v-1d5629b0><?= number_format((int)$it['weight']) ?></div>
              </div>
              <div class="ic-row" data-v-1d5629b0>
                <div class="ic-k" data-v-1d5629b0>Existing</div>
                <div class="ic-v ic-existing" data-v-1d5629b0><?= number_format($existing) ?></div>
              </div>
              <div class="ic-row" data-v-1d5629b0>
                <div class="ic-k" data-v-1d5629b0>Description</div>
                <div class="ic-v" data-v-1d5629b0>
                  <div class="ic-desc ro-desc" data-v-1d5629b0>
                    <?php if (!empty($itemDescs[$id])): ?>
                      <?= $itemDescs[$id] ?>
                    <?php else: ?>
                      <?= $stats ? Helpers::e(implode(' · ', $stats)) : 'Standard ' . Helpers::e($it['type']) . ' item.' ?>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <div class="ic-row" data-v-1d5629b0>
                <div class="ic-k" data-v-1d5629b0>Dropped by</div>
                <div class="ic-v" data-v-1d5629b0>
                  <div class="drops" data-v-1d5629b0>
                    <?php if (empty($droppers)): ?>
                      <a href="<?= Helpers::e($itemUrl) ?>" class="drop-none" data-v-1d5629b0> No Result </a>
                    <?php else:
                      $dropTotal = count($droppers);
                      foreach ($droppers as $di => $dr):
                        $hidden = $di >= 6;
                    ?>
                      <a class="drop<?= $hidden ? ' drop-extra' : '' ?>" <?= $hidden ? 'style="display:none;"' : '' ?> href="<?= Helpers::e(Helpers::baseUrl('mob?id=' . (int)$dr['id'])) ?>" data-v-1d5629b0>
                        <span class="dn" data-v-1d5629b0><?= Helpers::e($dr['name']) ?></span>
                        <span class="dp" data-v-1d5629b0>(<?= number_format($dr['rate'] / 100, 2) ?>%)</span>
                      </a>
                    <?php endforeach; endif; ?>
                  </div>
                  <?php if (!empty($droppers) && count($droppers) > 6): $extraCnt = count($droppers) - 6; ?>
                    <button class="see-more" type="button" data-extra="<?= $extraCnt ?>" data-v-1d5629b0>
                      <span class="st" data-v-1d5629b0>See <?= $extraCnt ?> more</span><span class="sc" data-v-1d5629b0>▾</span>
                    </button>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </article>
        <?php endforeach; endif; ?>
      </div>

      <div class="idb-foot" data-v-1d5629b0>
        <div class="idb-cap" data-v-1d5629b0>
          Showing <b data-v-1d5629b0><?= number_format(count($rows)) ?></b> of <b data-v-1d5629b0><?= number_format($result['total']) ?></b> items
        </div>
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
          <?php if ($page < $result['pages']): ?>
            <a class="btn-honey idb-loadmore" style="text-decoration:none;" href="<?= Helpers::e(Helpers::baseUrl("database?tab={$tab}&q=" . urlencode($q) . "&filter=" . urlencode($filter) . "&sort=" . urlencode($sortBy) . "&size={$perPage}&p=" . ($page + 1))) ?>" data-v-1d5629b0>
              <span data-v-1d5629b0>Load <?= $perPage ?> more</span><span class="ld-i" data-v-1d5629b0>↓</span>
            </a>
          <?php endif; ?>
          <?php if ($result['pages'] > 1): ?>
            <div class="pager" style="margin:0;">
              <?php
                $start = max(1, $page - 3);
                $end = min($result['pages'], $start + 8);
                for ($p = $start; $p <= $end; $p++):
              ?>
                <a class="pg <?= $p === $page ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::baseUrl("database?tab={$tab}&q=" . urlencode($q) . "&filter=" . urlencode($filter) . "&sort=" . urlencode($sortBy) . "&size={$perPage}&p={$p}")) ?>"><?= $p ?></a>
              <?php endfor; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
      </div><!-- /#idbAjaxZone -->
    </section>
  </main>
</div>
<script>
(function(){
  const form = document.getElementById('idbFilterForm');
  const zone = document.getElementById('idbAjaxZone');
  const refreshBtn = document.getElementById('idbRefreshBtn');
  const searchEl = document.getElementById('idb-search');
  let activeCtrl = null;

  function buildUrl(pageNum) {
    const params = new URLSearchParams(new FormData(form));
    if (pageNum) params.set('p', String(pageNum));
    return form.getAttribute('action') + '?' + params.toString();
  }

  async function fetchZone(url, appendMode) {
    if (!zone) { window.location.href = url; return; }
    if (activeCtrl) activeCtrl.abort();
    activeCtrl = new AbortController();
    if (refreshBtn) {
      refreshBtn.classList.add('spin');
      refreshBtn.disabled = true;
      const rt = refreshBtn.querySelector('.rt');
      if (rt) rt.textContent = 'Updating';
    }
    zone.style.opacity = appendMode ? '1' : '0.65';
    try {
      const res = await fetch(url, { signal: activeCtrl.signal, headers: { 'X-Requested-With': 'fetch' } });
      const html = await res.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const nextZone = doc.getElementById('idbAjaxZone');
      if (!nextZone) { window.location.href = url; return; }

      if (appendMode) {
        const curGrid = zone.querySelector('.item-grid');
        const nextGrid = nextZone.querySelector('.item-grid');
        if (curGrid && nextGrid) {
          Array.from(nextGrid.children).forEach(ch => curGrid.appendChild(ch));
        }
        const curFoot = zone.querySelector('.idb-foot');
        const nextFoot = nextZone.querySelector('.idb-foot');
        if (curFoot && nextFoot) curFoot.innerHTML = nextFoot.innerHTML;
        const shownCount = zone.querySelectorAll('.item-card').length;
        const capB = zone.querySelector('.idb-cap b');
        const metaB = zone.querySelector('.idb-meta b');
        if (capB) capB.textContent = shownCount.toLocaleString();
        if (metaB) metaB.textContent = shownCount.toLocaleString();
      } else {
        zone.innerHTML = nextZone.innerHTML;
      }
      history.replaceState(null, '', url);
      if (typeof window.astraApplyLang === 'function') {
        window.astraApplyLang(document.documentElement.getAttribute('lang') || 'th');
      }
    } catch (err) {
      if (err.name !== 'AbortError') console.error(err);
    } finally {
      zone.style.opacity = '1';
      if (refreshBtn) {
        refreshBtn.classList.remove('spin');
        refreshBtn.disabled = false;
        const rt = refreshBtn.querySelector('.rt');
        if (rt) rt.textContent = 'Refresh';
      }
    }
  }

  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      fetchZone(buildUrl(1), false);
    });
    form.querySelectorAll('select').forEach(sel => {
      sel.addEventListener('change', () => fetchZone(buildUrl(1), false));
    });
  }
  if (searchEl && form) {
    let t = null;
    searchEl.addEventListener('input', () => {
      clearTimeout(t);
      t = setTimeout(() => fetchZone(buildUrl(1), false), 340);
    });
  }
  if (refreshBtn) {
    refreshBtn.addEventListener('click', () => fetchZone(window.location.href, false));
  }
  if (zone) {
    zone.addEventListener('click', (e) => {
      const more = e.target.closest('a.idb-loadmore');
      if (more) {
        e.preventDefault();
        fetchZone(more.href, true);
        return;
      }
      const pg = e.target.closest('.pager a.pg');
      if (pg) {
        e.preventDefault();
        fetchZone(pg.href, false);
        return;
      }
    });
  }
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.see-more');
    if (!btn) return;
    const isOpen = btn.classList.toggle('open');
    const wrap = btn.parentElement;
    if (wrap) {
      wrap.querySelectorAll('.drop-extra').forEach(el => {
        el.style.display = isOpen ? '' : 'none';
      });
    }
    const label = btn.querySelector('.st');
    if (label) {
      label.textContent = isOpen ? 'See less' : ('See ' + (btn.dataset.extra || '') + ' more');
    }
  });
})();
</script>
<?php else: ?>
<link rel="stylesheet" href="<?= Helpers::e(Helpers::baseUrl('assets/css/honey_items.css')) ?>?v=<?= @filemtime(WEB_ROOT . '/assets/css/honey_items.css') ?: 1 ?>">
<div class="rk-page">
  <div class="rk-videobg" aria-hidden="true">
    <video class="rk-bg-video" autoplay muted loop playsinline>
      <source src="<?= Helpers::e(Helpers::baseUrl('assets/img/main.webm')) ?>" type="video/webm">
    </video>
    <div class="rk-scrim"></div>
  </div>

  <header class="rk-hero">
    <div class="rk-hero-inner">
      <div class="eyebrow"><?= Helpers::e($hero['eyebrow']) ?></div>
      <h1><?= Helpers::e($hero['title']) ?> <span class="hl"><?= Helpers::e($hero['hl']) ?></span></h1>
      <p><?= Helpers::e($hero['sub']) ?></p>
    </div>
  </header>

  <div class="rk-main" data-v-1d5629b0>
    <section class="panel rk-block rk-top reveal in" data-v-1d5629b0>
      <div class="rk-phead" data-v-1d5629b0>
        <div data-v-1d5629b0>
          <div class="eyebrow" data-v-1d5629b0><?= Helpers::e($hero['cardEyebrow']) ?></div>
          <div class="rk-title" data-v-1d5629b0><?= Helpers::e($hero['cardTitle']) ?> <span class="hl" data-v-1d5629b0><?= Helpers::e($hero['cardHl']) ?></span></div>
          <p class="rk-sub" data-v-1d5629b0><?= Helpers::e($hero['cardSub']) ?></p>
        </div>
        <button type="button" class="rk-refresh" id="rkRefreshBtn" data-v-1d5629b0><span class="ri" data-v-1d5629b0>↻</span> <span class="rt" data-v-1d5629b0>Refresh</span></button>
      </div>

      <?php if (in_array($tab, ['items', 'mobs', 'mvp-cards'], true)): ?>
        <div>
          <?php if ($tab === 'mobs'): ?>
            <form class="idb-tools" id="rkFilterForm" method="get" action="<?= Helpers::e(Helpers::baseUrl('database')) ?>" data-v-1d5629b0>
              <input type="hidden" name="tab" value="mobs">
              <div class="idb-field" data-v-1d5629b0>
                <label class="idb-label" for="dbSearch" data-v-1d5629b0>Search</label>
                <div class="rk-field" data-v-1d5629b0>
                  <input id="dbSearch" class="rk-search" type="search" name="q" value="<?= Helpers::e($q) ?>" placeholder="ID or name..." data-v-1d5629b0>
                  <span class="fi" data-v-1d5629b0>⌕</span>
                </div>
              </div>
              <div class="idb-field" data-v-1d5629b0>
                <label class="idb-label" for="dbFilter" data-v-1d5629b0>Type</label>
                <div class="rk-field" data-v-1d5629b0>
                  <select id="dbFilter" class="rk-select" name="filter" data-v-1d5629b0>
                    <option value="">All</option>
                    <option value="__normal" <?= $filter === '__normal' ? 'selected' : '' ?>>Normal</option>
                    <option value="__mvp" <?= $filter === '__mvp' ? 'selected' : '' ?>>MVP Boss</option>
                    <?php foreach (['Angel', 'Brute', 'DemiHuman', 'Demon', 'Dragon', 'Fish', 'Formless', 'Insect', 'Plant', 'Undead'] as $opt): ?>
                      <option value="<?= $opt ?>" <?= $filter === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class="fi" data-v-1d5629b0>▾</span>
                </div>
              </div>
              <div class="idb-field" data-v-1d5629b0>
                <label class="idb-label" for="dbSort" data-v-1d5629b0>Sort by</label>
                <div class="rk-field" data-v-1d5629b0>
                  <select id="dbSort" class="rk-select" name="sort" data-v-1d5629b0>
                    <option value="id" <?= $sortBy === 'id' ? 'selected' : '' ?>>ID</option>
                    <option value="name" <?= $sortBy === 'name' ? 'selected' : '' ?>>Name</option>
                    <option value="lv" <?= $sortBy === 'lv' ? 'selected' : '' ?>>Level</option>
                    <option value="hp" <?= $sortBy === 'hp' ? 'selected' : '' ?>>HP</option>
                  </select>
                  <span class="fi" data-v-1d5629b0>▾</span>
                </div>
              </div>
              <div class="idb-field" data-v-1d5629b0>
                <label class="idb-label" for="dbSize" data-v-1d5629b0>Per page</label>
                <div class="rk-field" data-v-1d5629b0>
                  <select id="dbSize" class="rk-select" name="size" data-v-1d5629b0>
                    <?php foreach ([12, 24, 50] as $sz): ?>
                      <option value="<?= $sz ?>" <?= $perPage === $sz ? 'selected' : '' ?>><?= $sz ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class="fi" data-v-1d5629b0>▾</span>
                </div>
              </div>
            </form>
            <div id="rkAjaxZone">
          <?php else: ?>
            <form class="rk-filter-grid" method="get" action="<?= Helpers::e(Helpers::baseUrl('database')) ?>">
              <input type="hidden" name="tab" value="<?= Helpers::e($tab) ?>">
              <div>
                <label class="rk-field-label" for="dbSearch">Search</label>
                <input id="dbSearch" class="input" style="width:100%;" type="text" name="q" value="<?= Helpers::e($q) ?>" placeholder="ID or name...">
              </div>
              <div>
                <label class="rk-field-label" for="dbFilter">Type</label>
                <select id="dbFilter" class="select" style="width:100%;" name="filter">
                  <option value="">All</option>
                  <?php foreach (['Weapon', 'Armor', 'Card', 'Healing', 'Usable', 'Ammo', 'ShadowGear', 'Etc'] as $opt): ?>
                    <option value="<?= $opt ?>" <?= $filter === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="rk-field-label" for="dbSize">Size</label>
                <select id="dbSize" class="select" style="width:100%;" name="size">
                  <?php foreach ([12, 24, 50] as $sz): ?>
                    <option value="<?= $sz ?>" <?= $perPage === $sz ? 'selected' : '' ?>><?= $sz ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <button class="btn btn-gold" type="submit">Search</button>
              </div>
            </form>
          <?php endif; ?>

          <div style="margin-top:16px;color:var(--ink-soft);font-size:13px;font-weight:700;">
            Showing <strong><?= number_format(count($rows)) ?></strong> of <strong><?= number_format($result['total']) ?></strong> results
          </div>

          <?php if ($tab === 'mobs'): ?>
            <div class="mob-bestiary-list">
              <?php if (empty($rows)): ?>
                <div style="text-align:center;color:var(--ink-faint);padding:34px;">No monsters match your search.</div>
              <?php else: foreach ($rows as $m):
                $mid = (int)$m['id'];
                $spawns = $mobSpawns[$mid] ?? [];
                $atkVal = (int)($m['atk'] ?? 0);
                $atk2Val = (int)($m['atk2'] ?? 0);
                $atkStr = $atkVal > 0 ? ($atk2Val > $atkVal ? "{$atkVal}–{$atk2Val}" : (string)$atkVal) : '—';
                $defVal = (int)($m['def'] ?? 0);
                $mdefVal = (int)($m['mdef'] ?? 0);
              ?>
                <article class="mob-bestiary-card">
                  <div class="db-card-head">
                    <div>
                      <div class="db-card-name" style="color:var(--gold-bright);font-size:18px;"><?= Helpers::e($m['name']) ?></div>
                      <div class="mob-bestiary-badges">
                        <span class="mob-tag-pill <?= !empty($m['mvp']) ? 'mvp' : '' ?>">&bull; <?= !empty($m['mvp']) ? 'MVP' : 'Normal' ?></span>
                        <span class="mob-tag-pill"><span class="mob-tag-dot"></span><?= Helpers::e($m['elem']) ?> Lv<?= (int)$m['elemlv'] ?></span>
                      </div>
                    </div>
                    <span class="db-id-pill">&bull; Mob ID# <?= $mid ?></span>
                  </div>

                  <div class="mob-bestiary-mid">
                    <div class="mob-sprite-stage">
                      <img src="<?= Helpers::e(Helpers::mobSpriteUrl($mid)) ?>" alt="<?= Helpers::e($m['name']) ?>" loading="lazy" onerror="this.style.display='none'">
                    </div>

                    <div class="mob-stats-panel">
                      <div class="mob-class-bar">
                        <div style="display:flex;align-items:center;gap:14px;">
                          <span class="db-kv-k">Class</span>
                          <strong style="font-size:14.5px;"><?= Helpers::e($m['race']) ?></strong>
                        </div>
                        <div style="display:flex;align-items:center;gap:10px;">
                          <span class="sub-kv" style="font-size:11px;color:var(--ink-faint);text-transform:uppercase;">Size <b style="color:var(--ink);background:var(--paper-3);border:1px solid var(--line);border-radius:6px;padding:2px 8px;margin-left:4px;"><?= Helpers::e($m['size']) ?></b></span>
                          <span class="sub-kv" style="font-size:11px;color:var(--ink-faint);text-transform:uppercase;">Element <b style="color:var(--ink);background:var(--paper-3);border:1px solid var(--line);border-radius:6px;padding:2px 8px;margin-left:4px;"><?= Helpers::e($m['elem']) ?></b></span>
                        </div>
                      </div>

                      <div style="display:grid;grid-template-columns:72px 1fr;gap:10px;align-items:start;">
                        <span class="db-kv-k" style="padding-top:10px;">Stats</span>
                        <div class="mob-stat-grid">
                          <div class="mob-stat-cell"><div class="mob-stat-k">HP</div><div class="mob-stat-v hp"><?= number_format((int)$m['hp']) ?></div></div>
                          <div class="mob-stat-cell"><div class="mob-stat-k">Base Lv</div><div class="mob-stat-v"><?= (int)$m['lv'] ?></div></div>
                          <div class="mob-stat-cell"><div class="mob-stat-k">ATK</div><div class="mob-stat-v"><?= $atkStr ?></div></div>
                          <div class="mob-stat-cell"><div class="mob-stat-k">DEF</div><div class="mob-stat-v"><?= $defVal > 0 ? $defVal : '—' ?></div></div>
                          <div class="mob-stat-cell"><div class="mob-stat-k">MDEF</div><div class="mob-stat-v"><?= $mdefVal > 0 ? $mdefVal : '—' ?></div></div>
                          <div class="mob-stat-cell"><div class="mob-stat-k">Mode</div><div class="mob-stat-v"><?= Helpers::e($m['mode'] ?? 'Normal') ?></div></div>
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="db-kv-row">
                    <div class="db-kv-k">Spawns</div>
                    <div class="db-drops-wrap">
                      <?php if (empty($spawns)): ?>
                        <span style="font-size:12px;color:var(--ink-faint);">Instance / Event / Summon only</span>
                      <?php else: foreach (array_slice($spawns, 0, 8, true) as $mapName => $cnt): ?>
                        <a class="db-drop-chip db-spawn-link" href="<?= Helpers::e(Helpers::baseUrl('map?name=' . urlencode((string)$mapName))) ?>"><?= Helpers::e($mapName) ?> <span>&times;<?= (int)$cnt ?></span></a>
                      <?php endforeach; endif; ?>
                    </div>
                  </div>

                  <div class="db-kv-row">
                    <div class="db-kv-k">Drops</div>
                    <div class="db-drops-wrap">
                      <?php if (empty($m['drops'])): ?>
                        <span style="font-size:12px;color:var(--ink-faint);">No drops</span>
                      <?php else: foreach (array_slice($m['drops'], 0, 10) as $d):
                        $dAegis = (string)$d['item'];
                        $dMeta = $dropItemsMeta[$dAegis] ?? null;
                        $dId = $dMeta ? (int)$dMeta['id'] : 0;
                        $dName = $dMeta ? $dMeta['name'] : $dAegis;
                        $dHref = $dId > 0 ? Helpers::baseUrl('item?id=' . $dId) : Helpers::baseUrl('database?tab=items&q=' . urlencode($dAegis));
                        $itFull = $dId > 0 ? ($allItems[$dId] ?? null) : null;
                        $tipData = $dId > 0 ? [
                            'id' => $dId,
                            'name' => $dName,
                            'img' => Helpers::itemCollectionUrl($dId),
                            'desc' => $dropDescs[$dId] ?? ($itFull ? 'Standard ' . ($itFull['type'] ?? 'Item') . ' item.' : ''),
                            'class' => $itFull['type'] ?? 'Item',
                            'defense' => (string)($itFull['def'] ?? 0),
                            'weight' => (string)($itFull['weight'] ?? 0),
                            'reqLevel' => (string)($itFull['elv'] ?? 0),
                        ] : null;
                      ?>
                        <a class="mob-drop-item" href="<?= Helpers::e($dHref) ?>" <?= $tipData ? 'data-bp-item="' . Helpers::e(json_encode($tipData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '"' : '' ?>>
                          <?php if ($dId > 0): ?>
                            <img src="<?= Helpers::e(Helpers::itemSpriteUrl($dId)) ?>" alt="<?= Helpers::e($dName) ?>" loading="lazy" onerror="this.style.display='none'">
                          <?php endif; ?>
                          <div>
                            <div class="mob-drop-name"><?= Helpers::e($dName) ?></div>
                            <div class="mob-drop-rate"><?= number_format($d['rate'] / 100, 2) ?>%</div>
                          </div>
                        </a>
                      <?php endforeach; endif; ?>
                    </div>
                  </div>

                  <div class="db-kv-row">
                    <div class="db-kv-k">Profile</div>
                    <div>
                      <a href="<?= Helpers::e(Helpers::baseUrl('mob?id=' . $mid)) ?>" style="color:var(--accent-deep);font-weight:700;font-size:13px;text-decoration:none;">View monster profile &rarr;</a>
                    </div>
                  </div>
                </article>
              <?php endforeach; endif; ?>
            </div>
          <?php else: ?>
            <div class="db-card-grid">
              <?php if (empty($rows)): ?>
                <div style="grid-column:1/-1;text-align:center;color:var(--ink-faint);padding:34px;">No items match your search.</div>
              <?php else: foreach ($rows as $it):
                $id = (int)$it['id'];
                $existing = $itemCounts[$id] ?? 0;
                $droppers = $droppedBy[$it['aegis']] ?? [];
                $stats = [];
                if ($it['atk'] > 0) $stats[] = 'ATK: ' . $it['atk'];
                if ($it['matk'] > 0) $stats[] = 'MATK: ' . $it['matk'];
                if ($it['def'] > 0) $stats[] = 'DEF: ' . $it['def'];
                if ($it['slots'] > 0) $stats[] = 'Slots: ' . $it['slots'];
                if ($it['elv'] > 0) $stats[] = 'Req Lv: ' . $it['elv'];
              ?>
                <article class="db-item-card" onclick="window.location='<?= Helpers::e(Helpers::baseUrl('item?id=' . $id)) ?>'" style="cursor:pointer;">
                  <div class="db-card-head">
                    <div class="db-card-ident">
                      <div class="db-card-icon">
                        <img class="item-sprite" src="<?= Helpers::e(Helpers::itemSpriteUrl($id)) ?>" alt="<?= Helpers::e($it['name']) ?>" loading="lazy" onerror="if(!this.dataset.fb){this.dataset.fb='1';this.src='<?= Helpers::e(Helpers::itemSpriteFallbackUrl($id)) ?>';}else{this.style.display='none';}">
                      </div>
                      <div>
                        <a href="<?= Helpers::e(Helpers::baseUrl('item?id=' . $id)) ?>" class="db-card-name" style="text-decoration:none;"><?= Helpers::e($it['name']) ?><?= $it['slots'] > 0 ? ' [' . (int)$it['slots'] . ']' : '' ?></a>
                        <div class="db-card-aegis"><?= Helpers::e($it['aegis']) ?></div>
                      </div>
                    </div>
                    <span class="db-id-pill">&bull; Item ID# <?= $id ?></span>
                  </div>

                  <div class="db-kv-row">
                    <div class="db-kv-k">Type</div>
                    <div class="db-kv-v">
                      <span><?= Helpers::e($it['type']) ?></span>
                      <span class="sub-kv">Class <b><?= Helpers::e($it['sub'] ?: 'n/a') ?></b></span>
                      <span class="sub-kv">Buy <b><?= number_format((int)$it['buy']) ?></b></span>
                      <span class="sub-kv">Sell <b><?= number_format((int)$it['sell']) ?></b></span>
                    </div>
                  </div>
                  <div class="db-kv-row">
                    <div class="db-kv-k">Weight</div>
                    <div class="db-kv-v"><?= number_format((int)$it['weight']) ?></div>
                  </div>
                  <div class="db-kv-row">
                    <div class="db-kv-k">Existing</div>
                    <div class="db-kv-v" style="color:var(--accent-deep);"><?= number_format($existing) ?></div>
                  </div>
                  <div class="db-kv-row">
                    <div class="db-kv-k">Description</div>
                    <div class="db-kv-v ro-desc">
                      <?php if (!empty($itemDescs[$id])): ?>
                        <div><?= $itemDescs[$id] ?></div>
                      <?php else: ?>
                        <span><?= $stats ? Helpers::e(implode(' · ', $stats)) : 'Standard ' . Helpers::e($it['type']) . ' item.' ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                  <div class="db-kv-row">
                    <div class="db-kv-k">Dropped By</div>
                    <div class="db-drops-wrap">
                      <?php if (empty($droppers)): ?>
                        <span style="font-size:12px;color:var(--ink-faint);">No Result</span>
                      <?php else: foreach ($droppers as $dr): ?>
                        <a class="db-drop-chip" href="<?= Helpers::e(Helpers::baseUrl('database?tab=mobs&q=' . urlencode((string)$dr['id']))) ?>">
                          <?= Helpers::e($dr['name']) ?> <span>(<?= number_format($dr['rate'] / 100, 2) ?>%)</span>
                        </a>
                      <?php endforeach; endif; ?>
                    </div>
                  </div>
                </article>
              <?php endforeach; endif; ?>
            </div>
          <?php endif; ?>

          <?php if ($result['pages'] > 1): ?>
            <div class="pager">
              <?php
                $start = max(1, $page - 3);
                $end = min($result['pages'], $start + 8);
                for ($p = $start; $p <= $end; $p++):
              ?>
                <a class="pg <?= $p === $page ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::baseUrl("database?tab={$tab}&q=" . urlencode($q) . "&filter=" . urlencode($filter) . "&mvp={$mvpOnly}&size={$perPage}&p={$p}")) ?>"><?= $p ?></a>
              <?php endfor; ?>
            </div>
          <?php endif; ?>
          <?php if ($tab === 'mobs'): ?></div><!-- /#rkAjaxZone --><?php endif; ?>
        </div>
      <?php elseif ($tab === 'maps'): ?>
        <div>
          <form class="idb-tools" id="rkFilterForm" method="get" action="<?= Helpers::e(Helpers::baseUrl('database')) ?>" data-v-1d5629b0>
            <input type="hidden" name="tab" value="maps">
            <div class="idb-field" data-v-1d5629b0>
              <label class="idb-label" for="dbSearch" data-v-1d5629b0>Search</label>
              <div class="rk-field" data-v-1d5629b0>
                <input id="dbSearch" class="rk-search" type="search" name="q" value="<?= Helpers::e($q) ?>" placeholder="e.g. prontera, amatsu, anubis…" data-v-1d5629b0>
                <span class="fi" data-v-1d5629b0>⌕</span>
              </div>
            </div>
            <div class="idb-field" data-v-1d5629b0>
              <label class="idb-label" for="dbFilter" data-v-1d5629b0>Category</label>
              <div class="rk-field" data-v-1d5629b0>
                <select id="dbFilter" class="rk-select" name="filter" data-v-1d5629b0>
                  <?php foreach (['ALL' => 'All', 'FIELD' => 'Field', 'DUNGEON' => 'Dungeon', 'TOWN' => 'Town', 'INSTANCE' => 'Instance', 'ARENA' => 'Arena'] as $ck => $cl): ?>
                    <option value="<?= $ck ?>" <?= strtoupper($filter ?: 'ALL') === $ck ? 'selected' : '' ?>><?= $cl ?></option>
                  <?php endforeach; ?>
                </select>
                <span class="fi" data-v-1d5629b0>▾</span>
              </div>
            </div>
            <div class="idb-field" data-v-1d5629b0>
              <label class="idb-label" for="dbSort" data-v-1d5629b0>Sort by</label>
              <div class="rk-field" data-v-1d5629b0>
                <select id="dbSort" class="rk-select" name="sort" data-v-1d5629b0>
                  <option value="name" <?= $sortBy !== 'spawns' ? 'selected' : '' ?>>Map Name</option>
                  <option value="spawns" <?= $sortBy === 'spawns' ? 'selected' : '' ?>>Spawns</option>
                </select>
                <span class="fi" data-v-1d5629b0>▾</span>
              </div>
            </div>
            <div class="idb-field" data-v-1d5629b0>
              <label class="idb-label" for="dbSize" data-v-1d5629b0>Per page</label>
              <div class="rk-field" data-v-1d5629b0>
                <select id="dbSize" class="rk-select" name="size" data-v-1d5629b0>
                  <?php foreach ([12, 24, 48, 96] as $sz): ?>
                    <option value="<?= $sz ?>" <?= $perPage === $sz ? 'selected' : '' ?>><?= $sz ?></option>
                  <?php endforeach; ?>
                </select>
                <span class="fi" data-v-1d5629b0>▾</span>
              </div>
            </div>
          </form>

          <div id="rkAjaxZone">
          <div class="rk-meta">
            Showing <strong><?= number_format(count($rows)) ?></strong> of <strong><?= number_format($result['total']) ?></strong> maps
          </div>

          <div class="map-grid">
            <?php if (empty($rows)): ?>
              <div class="map-empty">
                <div class="me-ico" aria-hidden="true">
                  <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
                </div>
                <div class="me-t">No maps found</div>
                <div class="me-s">Try a different name or category.</div>
              </div>
            <?php else: foreach ($rows as $mp):
              $catClass = 'cat-' . strtolower((string)$mp['category']);
            ?>
              <article class="map-card">
                <div class="map-thumb">
                  <img src="<?= Helpers::e(Helpers::mapImageUrl($mp['name'])) ?>" alt="<?= Helpers::e($mp['name']) ?>" loading="lazy" onerror="this.style.opacity='0'">
                  <span class="map-cat-badge <?= Helpers::e($catClass) ?>">&bull; <?= Helpers::e($mp['category']) ?></span>
                </div>
                <div class="map-card-body">
                  <div class="map-card-title"><?= Helpers::e($mp['name']) ?></div>
                  <div class="map-card-counts">
                    <span><b><?= number_format((int)$mp['total_spawns']) ?></b> spawns</span>
                    <span><b><?= count($mp['mobs']) ?></b> mobs</span>
                  </div>
                  <div class="map-top-label">TOP MOBS</div>
                  <div class="map-top-list">
                    <?php foreach (array_slice($mp['mobs'], 0, 3) as $idx => $mm): ?>
                      <a class="map-top-row" href="<?= Helpers::e(Helpers::baseUrl('mob?id=' . (int)$mm['id'])) ?>">
                        <span class="map-top-idx"><?= $idx + 1 ?></span>
                        <span class="map-top-name"><?= Helpers::e($mm['name']) ?></span>
                        <span class="map-top-cnt"><?= (int)$mm['count'] ?></span>
                      </a>
                    <?php endforeach; ?>
                  </div>
                  <a class="map-view-link" href="<?= Helpers::e(Helpers::baseUrl('map?name=' . urlencode((string)$mp['name']))) ?>">View details &rarr;</a>
                </div>
              </article>
            <?php endforeach; endif; ?>
          </div>

          <?php if ($result['pages'] > 1): ?>
            <div class="pager">
              <?php
                $start = max(1, $page - 3);
                $end = min($result['pages'], $start + 8);
                for ($p = $start; $p <= $end; $p++):
              ?>
                <a class="pg <?= $p === $page ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::baseUrl("database?tab=maps&q=" . urlencode($q) . "&filter=" . urlencode($filter ?: 'ALL') . "&sort=" . urlencode($sortBy) . "&size={$perPage}&p={$p}")) ?>"><?= $p ?></a>
              <?php endfor; ?>
            </div>
          <?php endif; ?>
          <div class="map-foot">
            Showing <strong><?= number_format(count($rows)) ?></strong> of <strong><?= number_format($result['total']) ?></strong> maps
          </div>
          </div><!-- /#rkAjaxZone -->
        </div>

      <?php elseif ($tab === 'calculator'): ?>
        <div class="rk-controls-wrap">
          <div class="calc-grid" id="calcRoot">
            <div class="calc-panel">
              <div class="calc-row-2">
                <div>
                  <label class="rk-field-label" for="calcJob">JOB CLASS</label>
                  <div class="rk-select-box">
                    <select id="calcJob">
                      <option value="knight" data-hp="1.5" data-sp="0.6" data-aspd="156">Lord Knight / Knight</option>
                      <option value="wizard" data-hp="0.9" data-sp="1.8" data-aspd="144">High Wizard / Wizard</option>
                      <option value="sniper" data-hp="1.1" data-sp="1.0" data-aspd="158">Sniper / Hunter</option>
                      <option value="assassin" data-hp="1.2" data-sp="0.8" data-aspd="162">Assassin Cross / Assassin</option>
                      <option value="priest" data-hp="1.0" data-sp="1.6" data-aspd="148">High Priest / Priest</option>
                      <option value="champion" data-hp="1.3" data-sp="1.1" data-aspd="157">Champion / Monk</option>
                      <option value="paladin" data-hp="1.6" data-sp="0.8" data-aspd="152">Paladin / Crusader</option>
                      <option value="creator" data-hp="1.15" data-sp="1.3" data-aspd="150">Creator / Alchemist</option>
                    </select>
                    <span class="rk-select-ico">▾</span>
                  </div>
                </div>
                <div>
                  <label class="rk-field-label" for="calcBaseLv">BASE LEVEL (1–99)</label>
                  <div class="rk-input-box">
                    <input type="number" id="calcBaseLv" min="1" max="99" value="99">
                  </div>
                </div>
              </div>

              <div class="calc-pts-bar">
                <span>Remaining Stat Points</span>
                <strong id="calcPtsLeft">0</strong>
              </div>

              <div class="calc-stats-list" id="calcStatsList"></div>

              <div style="margin-top:16px;display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="btn btn-ghost btn-sm" id="calcResetBtn">Reset Stats</button>
              </div>
            </div>

            <div class="calc-panel">
              <div class="rk-eyebrow" style="margin-bottom:10px;">Derived Combat Stats</div>
              <div class="calc-derived-grid" id="calcDerived">
                <div class="calc-stat-box"><span>Max HP</span><strong id="outHp">0</strong></div>
                <div class="calc-stat-box"><span>Max SP</span><strong id="outSp">0</strong></div>
                <div class="calc-stat-box"><span>Status ATK</span><strong id="outAtk">0</strong></div>
                <div class="calc-stat-box"><span>Status MATK</span><strong id="outMatk">0</strong></div>
                <div class="calc-stat-box"><span>Soft DEF</span><strong id="outDef">0</strong></div>
                <div class="calc-stat-box"><span>Soft MDEF</span><strong id="outMdef">0</strong></div>
                <div class="calc-stat-box"><span>HIT</span><strong id="outHit">0</strong></div>
                <div class="calc-stat-box"><span>FLEE</span><strong id="outFlee">0</strong></div>
                <div class="calc-stat-box"><span>ASPD</span><strong id="outAspd">0</strong></div>
                <div class="calc-stat-box"><span>CRIT</span><strong id="outCrit">0</strong></div>
                <div class="calc-stat-box"><span>Cast Time Mod</span><strong id="outCast">100%</strong></div>
                <div class="calc-stat-box"><span>Weight Limit</span><strong id="outWeight">0</strong></div>
              </div>
            </div>
          </div>
        </div>
        <script>
        (function(){
          const KEYS = ['STR','AGI','VIT','INT','DEX','LUK'];
          const state = { STR: 1, AGI: 1, VIT: 1, INT: 1, DEX: 1, LUK: 1 };
          const listEl = document.getElementById('calcStatsList');
          const lvEl = document.getElementById('calcBaseLv');
          const jobEl = document.getElementById('calcJob');
          const ptsEl = document.getElementById('calcPtsLeft');

          function statCost(v){ return v >= 99 ? 999 : Math.floor((v - 1) / 10) + 2; }
          function totalPointsForLevel(lv){
            let pts = 48;
            for (let i = 2; i <= lv; i++) pts += Math.floor(i / 5) + 3;
            return pts;
          }
          function spentPoints(){
            let s = 0;
            KEYS.forEach(k => { for (let v = 1; v < state[k]; v++) s += statCost(v); });
            return s;
          }
          function render(){
            const lv = Math.max(1, Math.min(99, parseInt(lvEl.value || '99', 10)));
            const left = totalPointsForLevel(lv) - spentPoints();
            ptsEl.textContent = left;
            ptsEl.style.color = left < 0 ? '#f87171' : 'var(--accent)';

            listEl.innerHTML = '';
            KEYS.forEach(k => {
              const row = document.createElement('div');
              row.className = 'calc-stat-row';
              row.innerHTML = `<span class="calc-stat-name">${k}</span>
                <div class="calc-stat-ctrl">
                  <button type="button" data-k="${k}" data-d="-10">-10</button>
                  <button type="button" data-k="${k}" data-d="-1">-</button>
                  <strong class="calc-stat-val">${state[k]}</strong>
                  <button type="button" data-k="${k}" data-d="1">+</button>
                  <button type="button" data-k="${k}" data-d="10">+10</button>
                </div>
                <span class="calc-stat-cost">Cost: ${state[k] >= 99 ? 'MAX' : statCost(state[k])}</span>`;
              listEl.appendChild(row);
            });

            const opt = jobEl.options[jobEl.selectedIndex];
            const hpMod = parseFloat(opt.dataset.hp || '1');
            const spMod = parseFloat(opt.dataset.sp || '1');
            const baseAspd = parseFloat(opt.dataset.aspd || '150');

            const maxHp = Math.round((35 + lv * 32 + lv * lv * 0.6) * hpMod * (1 + state.VIT * 0.01));
            const maxSp = Math.round((15 + lv * 5.2) * spMod * (1 + state.INT * 0.01));
            const atk = state.STR + Math.floor(state.STR / 10) ** 2 + Math.floor(state.DEX / 5) + Math.floor(state.LUK / 5);
            const matk = state.INT + Math.floor(state.INT / 7) ** 2;
            const def = state.VIT + Math.floor(state.VIT / 20) ** 2;
            const mdef = state.INT + Math.floor(state.VIT / 5);
            const hit = 175 + lv + state.DEX;
            const flee = 100 + lv + state.AGI;
            const aspd = Math.min(190, (baseAspd + (200 - baseAspd) * ((state.AGI * 0.4 + state.DEX * 0.1) / 100)).toFixed(1));
            const crit = (1 + state.LUK * 0.3).toFixed(1);
            const cast = Math.max(0, 100 - Math.round(state.DEX / 1.5));
            const weight = 2000 + state.STR * 30;

            document.getElementById('outHp').textContent = maxHp.toLocaleString();
            document.getElementById('outSp').textContent = maxSp.toLocaleString();
            document.getElementById('outAtk').textContent = atk;
            document.getElementById('outMatk').textContent = matk;
            document.getElementById('outDef').textContent = def;
            document.getElementById('outMdef').textContent = mdef;
            document.getElementById('outHit').textContent = hit;
            document.getElementById('outFlee').textContent = flee;
            document.getElementById('outAspd').textContent = aspd;
            document.getElementById('outCrit').textContent = crit;
            document.getElementById('outCast').textContent = cast + '%';
            document.getElementById('outWeight').textContent = weight.toLocaleString();
          }

          listEl.addEventListener('click', e => {
            const btn = e.target.closest('button[data-k]');
            if (!btn) return;
            const k = btn.dataset.k;
            const d = parseInt(btn.dataset.d, 10);
            state[k] = Math.max(1, Math.min(99, state[k] + d));
            render();
          });
          lvEl.addEventListener('input', render);
          jobEl.addEventListener('change', render);
          document.getElementById('calcResetBtn').addEventListener('click', () => {
            KEYS.forEach(k => state[k] = 1);
            render();
          });
          render();
        })();
        </script>

      <?php else: ?>
        <div class="rk-controls-wrap">
          <form method="get" action="<?= Helpers::e(Helpers::baseUrl('database')) ?>" style="max-width:540px;margin:0 auto 24px;display:flex;gap:10px;">
            <input type="hidden" name="tab" value="name-checker">
            <div class="rk-input-box" style="flex:1;">
              <input type="search" name="q" value="<?= Helpers::e($q) ?>" placeholder="Enter character name to check..." required>
              <span class="rk-input-ico">⌕</span>
            </div>
            <button type="submit" class="btn btn-gold">Check Name</button>
          </form>

          <?php if ($nameCheckResult !== null): ?>
            <div style="max-width:640px;margin:0 auto;">
              <?php if (!$nameCheckResult['taken']): ?>
                <div class="alert alert-success" style="text-align:center;">
                  <strong><?= Helpers::e($nameCheckResult['query']) ?></strong> is available! No character currently uses this exact name.
                </div>
              <?php else: ?>
                <div class="alert alert-error" style="text-align:center;">
                  <strong><?= Helpers::e($nameCheckResult['query']) ?></strong> is already taken (Lv.<?= (int)$nameCheckResult['exact']['base_level'] ?> <?= Helpers::e(Helpers::jobName((int)$nameCheckResult['exact']['class'])) ?>).
                </div>
              <?php endif; ?>

              <?php if (!empty($nameCheckResult['similar'])): ?>
                <div style="margin-top:20px;">
                  <div class="rk-eyebrow" style="margin-bottom:10px;">Similar Existing Names</div>
                  <div class="table-wrap">
                    <table class="rk-table">
                      <thead><tr><th>Name</th><th>Class</th><th>Level</th></tr></thead>
                      <tbody>
                        <?php foreach ($nameCheckResult['similar'] as $sim): ?>
                          <tr>
                            <td><strong><?= Helpers::e($sim['name']) ?></strong></td>
                            <td><?= Helpers::e(Helpers::jobName((int)$sim['class'])) ?></td>
                            <td><?= (int)$sim['base_level'] ?> / <?= (int)$sim['job_level'] ?></td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          <?php else: ?>
            <div style="text-align:center;color:var(--ink-soft);padding:16px;">
              Type any character name above to verify availability directly against the live server database.
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>
<script>
(function(){
  const form = document.getElementById('rkFilterForm');
  const zone = document.getElementById('rkAjaxZone');
  const refreshBtn = document.getElementById('rkRefreshBtn');
  const searchEl = document.getElementById('dbSearch');
  let activeCtrl = null;

  function buildUrl(pageNum) {
    if (!form) return window.location.href;
    const params = new URLSearchParams(new FormData(form));
    if (pageNum) params.set('p', String(pageNum));
    return form.getAttribute('action') + '?' + params.toString();
  }

  async function fetchRkZone(url) {
    if (!zone) { window.location.href = url; return; }
    if (activeCtrl) activeCtrl.abort();
    activeCtrl = new AbortController();
    if (refreshBtn) {
      refreshBtn.disabled = true;
      refreshBtn.classList.add('spin');
      const rt = refreshBtn.querySelector('.rt');
      if (rt) rt.textContent = 'Updating';
    }
    zone.style.opacity = '0.65';
    try {
      const res = await fetch(url, { signal: activeCtrl.signal, headers: { 'X-Requested-With': 'fetch' } });
      const html = await res.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const nextZone = doc.getElementById('rkAjaxZone');
      if (!nextZone) { window.location.href = url; return; }
      zone.innerHTML = nextZone.innerHTML;
      history.replaceState(null, '', url);
      if (typeof window.astraApplyLang === 'function') {
        window.astraApplyLang(document.documentElement.getAttribute('lang') || 'th');
      }
    } catch (err) {
      if (err.name !== 'AbortError') console.error(err);
    } finally {
      zone.style.opacity = '1';
      if (refreshBtn) {
        refreshBtn.disabled = false;
        refreshBtn.classList.remove('spin');
        const rt = refreshBtn.querySelector('.rt');
        if (rt) rt.textContent = 'Refresh';
      }
    }
  }

  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      fetchRkZone(buildUrl(1));
    });
    form.querySelectorAll('select').forEach(sel => {
      sel.addEventListener('change', () => fetchRkZone(buildUrl(1)));
    });
  }
  if (searchEl && form) {
    let t = null;
    searchEl.addEventListener('input', () => {
      clearTimeout(t);
      t = setTimeout(() => fetchRkZone(buildUrl(1)), 340);
    });
  }
  if (refreshBtn) {
    refreshBtn.addEventListener('click', () => fetchRkZone(window.location.href));
  }
  if (zone) {
    zone.addEventListener('click', (e) => {
      const pg = e.target.closest('.pager a.pg');
      if (pg) {
        e.preventDefault();
        fetchRkZone(pg.href);
      }
    });
  }
})();
</script>
<?php endif; ?>

<!-- Floating RO Item Tooltip -->
<div id="bpTooltip" class="bp-tooltip" role="tooltip" aria-hidden="true">
  <div class="bp-tip-icon"><img id="bpTipImg" src="" alt=""></div>
  <div class="bp-tip-body">
    <div id="bpTipName" class="bp-tip-name"></div>
    <div id="bpTipDesc" class="bp-tip-desc"></div>
    <div id="bpTipDb" class="bp-tip-db"></div>
    <div class="bp-tip-div"></div>
    <div id="bpTipStats" class="bp-tip-stats"></div>
  </div>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
