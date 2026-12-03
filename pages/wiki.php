<?php
declare(strict_types=1);

use App\ContentData;
use App\Helpers;

$slug = trim((string)($_GET['doc'] ?? 'summary'));
if ($slug === '') {
    $slug = 'summary';
}

$categories = ContentData::wikiCategories();
$article = ContentData::wikiArticle($slug);
$activeSlug = $article['slug'];
$pageTitle = $article['title'] . ' · Wiki';

// Build flat ordered guide list for Prev/Next pagination
$orderedGuides = [['slug' => 'summary', 'icon' => '💡', 'title' => 'Summary']];
foreach ($categories as $cat) {
    foreach ($cat['items'] as $it) {
        $orderedGuides[] = $it;
    }
}
$prevGuide = null;
$nextGuide = null;
foreach ($orderedGuides as $idx => $g) {
    if ($g['slug'] === $activeSlug) {
        $prevGuide = $idx > 0 ? $orderedGuides[$idx - 1] : null;
        $nextGuide = isset($orderedGuides[$idx + 1]) ? $orderedGuides[$idx + 1] : null;
        break;
    }
}

$renderCell = static function (mixed $cell) use (&$renderCell): string {
    if (is_string($cell) || is_int($cell) || is_float($cell)) {
        return Helpers::e((string)$cell);
    }
    if (!is_array($cell)) {
        return '';
    }
    if (array_is_list($cell)) {
        $buf = '';
        foreach ($cell as $part) {
            $buf .= $renderCell($part);
        }
        return $buf;
    }
    $prefix = isset($cell['code']) ? '<code>' . Helpers::e((string)$cell['code']) . '</code>' : '';
    if (isset($cell['item'])) {
        $itemId = (int)$cell['item'];
        $label = (string)($cell['label'] ?? ('Item #' . $itemId));
        $href = Helpers::baseUrl('item?id=' . $itemId);
        $ico = Helpers::itemSpriteUrl($itemId);
        return $prefix . '<a class="wk-item-link" href="' . Helpers::e($href) . '" data-item-id="' . $itemId . '" data-item-img="' . Helpers::e($ico) . '">'
            . '<img src="' . Helpers::e($ico) . '" alt="" onerror="this.style.display=\'none\'">'
            . '<span>' . Helpers::e($label) . '</span></a>';
    }
    if (isset($cell['pill'])) {
        $tone = (string)($cell['tone'] ?? 'blue');
        $cls = $tone === 'green' ? 'gm-pill on' : 'wk-cat-pill';
        return '<span class="' . $cls . '">' . Helpers::e((string)$cell['pill']) . '</span>';
    }
    return $prefix;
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

  <div class="wk-shell">
    <aside class="panel wk-sidebar" aria-label="Wiki navigation">
      <button type="button" class="wk-mobile-toggle" id="wkMobileToggle" aria-expanded="false">
        <span>📚 Browse Wiki Guides</span>
        <span aria-hidden="true">▾</span>
      </button>

      <div class="wk-search-wrap">
        <svg class="wk-search-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
        </svg>
        <input class="wk-search" id="wkSidebarSearch" type="search" placeholder="Search wiki..." autocomplete="off">
      </div>

      <div class="wk-nav-wrap collapsed-mobile" id="wkNavWrap">
        <nav class="wk-nav-tree" id="wkNavTree">
          <a class="wk-link <?= $activeSlug === 'summary' ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::baseUrl('wiki?doc=summary')) ?>" data-title="summary overview">
            <span class="wk-link-ico" aria-hidden="true">💡</span>
            <span>Summary</span>
          </a>

          <?php foreach ($categories as $catIdx => $cat): ?>
            <div class="wk-cat-group" data-cat-group>
              <button type="button" class="wk-cat-btn" aria-expanded="true" data-cat-btn="<?= $catIdx ?>">
                <span><?= Helpers::e($cat['category']) ?></span>
                <svg class="wk-cat-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                  <path d="m6 9 6 6 6-6"/>
                </svg>
              </button>
              <div class="wk-cat-list" data-cat-list="<?= $catIdx ?>">
                <?php foreach ($cat['items'] as $item): ?>
                  <a class="wk-link <?= $activeSlug === $item['slug'] ? 'active' : '' ?>"
                     href="<?= Helpers::e(Helpers::baseUrl('wiki?doc=' . urlencode($item['slug']))) ?>"
                     data-title="<?= Helpers::e(strtolower($item['title'] . ' ' . $cat['category'])) ?>">
                    <span class="wk-link-ico" aria-hidden="true"><?= Helpers::e($item['icon']) ?></span>
                    <span><?= Helpers::e($item['title']) ?></span>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </nav>
      </div>
    </aside>

    <article class="panel wk-article">
      <header class="wk-art-head">
        <h1 class="wk-art-title">
          <span aria-hidden="true"><?= Helpers::e($article['icon']) ?></span>
          <span><?= Helpers::e($article['title']) ?></span>
        </h1>
        <div class="wk-art-meta">
          <span class="wk-cat-pill"><?= Helpers::e($article['category']) ?></span>
          <span>Updated: <?= Helpers::e($article['updated']) ?></span>
          <button type="button" class="btn btn-ghost btn-sm" id="wkCopyLinkBtn" style="margin-left:auto;padding:4px 10px;font-size:11.5px;">Copy Link</button>
        </div>
        <p class="wk-art-sub"><?= Helpers::e($article['subtitle']) ?></p>
      </header>

      <?php foreach ($article['blocks'] as $blk): ?>
        <?php if ($blk['type'] === 'season_banner'): ?>
          <div class="wk-block">
            <a class="wk-season-banner" href="<?= Helpers::e(Helpers::baseUrl($blk['href'])) ?>">
              <div class="wk-season-top">
                <span class="wk-season-badge"><?= Helpers::e($blk['badge']) ?></span>
                <span class="wk-season-cta">Open Season Guide →</span>
              </div>
              <img class="wk-season-img" src="<?= Helpers::e(Helpers::baseUrl($blk['image'])) ?>" alt="<?= Helpers::e($blk['title']) ?>">
              <div class="wk-season-foot">
                <h3><?= Helpers::e($blk['title']) ?></h3>
                <p><?= Helpers::e($blk['desc']) ?></p>
              </div>
            </a>
          </div>

        <?php elseif ($blk['type'] === 'cards_grid'): ?>
          <section class="wk-block">
            <?php if (!empty($blk['heading'])): ?><h2 class="wk-h2"><?= Helpers::e($blk['heading']) ?></h2><?php endif; ?>
            <div class="wk-cards-grid">
              <?php foreach ($blk['cards'] as $card): ?>
                <a class="wk-info-card" href="<?= Helpers::e(Helpers::baseUrl('wiki?doc=' . urlencode($card['doc']))) ?>">
                  <div class="wk-info-card-top">
                    <span class="wk-cat-pill"><?= Helpers::e($card['badge']) ?></span>
                    <span style="font-size:20px;line-height:1;" aria-hidden="true"><?= Helpers::e($card['icon']) ?></span>
                  </div>
                  <h3><?= Helpers::e($card['title']) ?></h3>
                  <p><?= Helpers::e($card['desc']) ?></p>
                </a>
              <?php endforeach; ?>
            </div>
          </section>

        <?php elseif ($blk['type'] === 'link_pills'): ?>
          <section class="wk-block wk-pills-panel">
            <h2 class="wk-h2" style="margin-bottom:4px;"><?= Helpers::e($blk['heading']) ?></h2>
            <?php if (!empty($blk['sub'])): ?><p style="margin:0;font-size:13.5px;color:var(--ink-soft);"><?= Helpers::e($blk['sub']) ?></p><?php endif; ?>
            <div class="wk-pills-grid">
              <?php foreach ($blk['items'] as $pi): ?>
                <a class="wk-feature-pill" href="<?= Helpers::e(Helpers::baseUrl('wiki?doc=' . urlencode($pi['doc']))) ?>">
                  <span aria-hidden="true"><?= Helpers::e($pi['icon']) ?></span>
                  <span><?= Helpers::e($pi['label']) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </section>

        <?php elseif ($blk['type'] === 'figure'): ?>
          <section class="wk-block">
            <figure class="wk-figure">
              <img src="<?= Helpers::e(Helpers::baseUrl($blk['image'])) ?>" alt="<?= Helpers::e($blk['caption'] ?? $article['title']) ?>">
              <?php if (!empty($blk['caption'])): ?><figcaption><?= Helpers::e($blk['caption']) ?></figcaption><?php endif; ?>
            </figure>
          </section>

        <?php elseif ($blk['type'] === 'prose'): ?>
          <section class="wk-block">
            <?php if (!empty($blk['heading'])): ?><h2 class="wk-h2"><?= Helpers::e($blk['heading']) ?></h2><?php endif; ?>
            <?php foreach ($blk['paragraphs'] ?? [] as $p): ?>
              <p style="margin:0 0 10px;color:var(--ink-soft);line-height:1.65;"><?= Helpers::e($p) ?></p>
            <?php endforeach; ?>
            <?php if (!empty($blk['bullets'])): ?>
              <ul class="wk-bullets">
                <?php foreach ($blk['bullets'] as $b): ?><li><?= Helpers::e($b) ?></li><?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </section>

        <?php elseif ($blk['type'] === 'table'): ?>
          <section class="wk-block">
            <?php if (!empty($blk['heading'])): ?><h2 class="wk-h2"><?= Helpers::e($blk['heading']) ?></h2><?php endif; ?>
            <div class="table-wrap">
              <table class="rk-table">
                <thead>
                  <tr>
                    <?php foreach ($blk['headers'] as $th): ?><th><?= Helpers::e($th) ?></th><?php endforeach; ?>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($blk['rows'] as $row): ?>
                    <tr>
                      <?php foreach ($row as $ci => $cell): ?>
                        <td<?= $ci === 0 ? ' style="font-weight:700;color:var(--ink);"' : '' ?>><?= $renderCell($cell) ?></td>
                      <?php endforeach; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </section>

        <?php elseif ($blk['type'] === 'codequote'): ?>
          <section class="wk-block">
            <blockquote class="wk-codequote">
              <?php if (!empty($blk['title'])): ?><div class="wk-codequote-title"><?= Helpers::e($blk['title']) ?></div><?php endif; ?>
              <pre><?= Helpers::e(implode("\n", $blk['lines'])) ?></pre>
            </blockquote>
          </section>

        <?php elseif ($blk['type'] === 'faq'): ?>
          <section class="wk-block wk-faq-list">
            <?php foreach ($blk['items'] as $fq): ?>
              <div class="wk-faq-item">
                <h3><?= Helpers::e($fq['q']) ?></h3>
                <ul>
                  <?php foreach ($fq['a'] as $ans): ?><li><?= Helpers::e($ans) ?></li><?php endforeach; ?>
                </ul>
              </div>
            <?php endforeach; ?>
          </section>

        <?php elseif ($blk['type'] === 'cta'): ?>
          <section class="wk-block wk-cta">
            <div>
              <h3><?= Helpers::e($blk['title']) ?></h3>
              <p><?= Helpers::e($blk['desc']) ?></p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
              <?php foreach ($blk['buttons'] as $btn): ?>
                <a class="<?= !empty($btn['primary']) ? 'btn-honey btn-honey-sm' : 'btn btn-ghost btn-sm' ?>" href="<?= Helpers::e(Helpers::baseUrl($btn['href'])) ?>">
                  <?= Helpers::e($btn['label']) ?>
                </a>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>
      <?php endforeach; ?>

      <nav class="wk-pager" aria-label="Wiki article pagination">
        <?php if ($prevGuide): ?>
          <a href="<?= Helpers::e(Helpers::baseUrl('wiki?doc=' . urlencode($prevGuide['slug']))) ?>">
            <span>←</span>
            <span><?= Helpers::e($prevGuide['icon'] . ' ' . $prevGuide['title']) ?></span>
          </a>
        <?php else: ?>
          <span></span>
        <?php endif; ?>

        <?php if ($nextGuide): ?>
          <a href="<?= Helpers::e(Helpers::baseUrl('wiki?doc=' . urlencode($nextGuide['slug']))) ?>">
            <span><?= Helpers::e($nextGuide['icon'] . ' ' . $nextGuide['title']) ?></span>
            <span>→</span>
          </a>
        <?php endif; ?>
      </nav>
    </article>
  </div>
</div>

<div id="wkItemTooltip" role="tooltip" aria-hidden="true"></div>

<script>
(() => {
  const searchInput = document.getElementById('wkSidebarSearch');
  const navTree = document.getElementById('wkNavTree');
  const navWrap = document.getElementById('wkNavWrap');
  const mobileToggle = document.getElementById('wkMobileToggle');
  const copyBtn = document.getElementById('wkCopyLinkBtn');

  if (mobileToggle && navWrap) {
    mobileToggle.addEventListener('click', () => {
      const collapsed = navWrap.classList.toggle('collapsed-mobile');
      mobileToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    });
  }

  document.querySelectorAll('[data-cat-btn]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const idx = btn.getAttribute('data-cat-btn');
      const list = document.querySelector('[data-cat-list="' + idx + '"]');
      if (!list) return;
      const expanded = btn.getAttribute('aria-expanded') === 'true';
      btn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
      list.classList.toggle('collapsed', expanded);
    });
  });

  if (searchInput && navTree) {
    searchInput.addEventListener('input', () => {
      const q = searchInput.value.trim().toLowerCase();
      navTree.querySelectorAll('.wk-link').forEach((link) => {
        const hay = (link.getAttribute('data-title') || link.textContent || '').toLowerCase();
        link.style.display = (q === '' || hay.includes(q)) ? 'flex' : 'none';
      });
      navTree.querySelectorAll('[data-cat-group]').forEach((grp) => {
        const list = grp.querySelector('.wk-cat-list');
        const btn = grp.querySelector('.wk-cat-btn');
        const visible = Array.from(grp.querySelectorAll('.wk-link')).some((el) => el.style.display !== 'none');
        grp.style.display = visible ? '' : 'none';
        if (q !== '' && visible && list && btn) {
          list.classList.remove('collapsed');
          btn.setAttribute('aria-expanded', 'true');
        }
      });
    });
  }

  if (copyBtn) {
    copyBtn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(window.location.href);
        copyBtn.textContent = 'Copied!';
        setTimeout(() => { copyBtn.textContent = 'Copy Link'; }, 1400);
      } catch (_) {}
    });
  }

  // HoneyRO-style ItemLinkCard hover tooltip via api/item
  const tooltip = document.getElementById('wkItemTooltip');
  const itemCache = new Map();
  const apiBase = <?= json_encode(Helpers::baseUrl('api/item?id=')) ?>;
  let activeHoverId = null;

  const positionTooltip = (e) => {
    if (!tooltip) return;
    const x = Math.min(window.innerWidth - 306, e.clientX + 16);
    const y = Math.min(window.innerHeight - 200, e.clientY + 16);
    tooltip.style.left = Math.max(12, x) + 'px';
    tooltip.style.top = Math.max(12, y) + 'px';
  };

  const renderTooltip = (item, imgUrl) => {
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    tooltip.innerHTML =
      '<div class="wk-tt-head">' +
        '<div class="wk-tt-ico"><img src="' + esc(imgUrl) + '" alt=""></div>' +
        '<div><div class="wk-tt-name">' + esc(item.name) + (item.slots ? ' [' + Number(item.slots) + ']' : '') + '</div>' +
        '<div class="wk-tt-tag">[ <?= Helpers::e(SITE_NAME) ?> Item DB ]</div></div>' +
      '</div>' +
      '<div class="wk-tt-meta">' +
        '<div>ID: <strong>' + Number(item.id) + '</strong></div>' +
        '<div>Type: <strong>' + esc(item.type || 'Etc') + '</strong></div>' +
        '<div>Weight: <strong>' + Number(item.weight || 0) + '</strong></div>' +
        '<div>Atk/Def: <strong>' + Number(item.atk ?? item.attack ?? 0) + ' / ' + Number(item.def ?? item.defense ?? 0) + '</strong></div>' +
      '</div>';
  };

  document.querySelectorAll('.wk-item-link').forEach((el) => {
    el.addEventListener('mouseenter', async (e) => {
      const id = el.getAttribute('data-item-id');
      const img = el.getAttribute('data-item-img') || '';
      if (!id || !tooltip) return;
      activeHoverId = id;
      positionTooltip(e);
      if (!itemCache.has(id)) {
        try {
          const r = await fetch(apiBase + encodeURIComponent(id));
          const j = await r.json();
          if (j && j.ok && j.data) itemCache.set(id, j.data);
        } catch (_) {}
      }
      if (activeHoverId === id && itemCache.has(id)) {
        renderTooltip(itemCache.get(id), img);
        tooltip.classList.add('visible');
        tooltip.setAttribute('aria-hidden', 'false');
      }
    });
    el.addEventListener('mousemove', positionTooltip);
    el.addEventListener('mouseleave', () => {
      activeHoverId = null;
      if (tooltip) {
        tooltip.classList.remove('visible');
        tooltip.setAttribute('aria-hidden', 'true');
      }
    });
  });
})();
</script>
<?php require __DIR__ . '/../partials/footer.php'; ?>
