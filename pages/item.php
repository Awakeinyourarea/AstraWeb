<?php
declare(strict_types=1);

use App\Helpers;
use App\ItemMobDb;
use App\ServerData;

$id = (int)($_GET['id'] ?? 0);
$item = $id > 0 ? ItemMobDb::findItem($id) : null;

if (!$item) {
    http_response_code(404);
    require __DIR__ . '/../partials/header.php';
    echo '<section class="page-hero"><div class="wrap"><div class="eyebrow hero-eyebrow">Database</div><h1>Item <span class="hl">Not Found</span></h1><p>No item exists with ID #' . (int)$id . '.</p></div></section>';
    echo '<div class="page-main"><div class="panel center"><a class="btn btn-gold" href="' . Helpers::e(Helpers::baseUrl('database?tab=items')) . '">← Back to list</a></div></div>';
    require __DIR__ . '/../partials/footer.php';
    return;
}

$pageTitle = $item['name'];
$counts = ServerData::itemCounts([$id]);
$onServer = $counts[$id] ?? 0;
$descs = ItemMobDb::itemDescriptions([$id]);
$descHtml = $descs[$id] ?? '';
$droppedByMap = ItemMobDb::droppedByForItems([(string)$item['aegis']]);
$droppers = $droppedByMap[(string)$item['aegis']] ?? [];
$bestRate = !empty($droppers) ? max(array_column($droppers, 'rate')) : 0;
$commerce = ServerData::itemCommerce($id);

$activeTab = (string)($_GET['view'] ?? 'details');
if (!in_array($activeTab, ['details', 'monsters', 'commerce', 'history'], true)) {
    $activeTab = 'details';
}

require __DIR__ . '/../partials/header.php';
?>
<link rel="stylesheet" href="<?= Helpers::e(Helpers::baseUrl('assets/css/honey_item_detail.css')) ?>">
<div class="idt-page db-video-page" data-v-6e8e026b>
  <div class="db-videobg" aria-hidden="true" data-v-d0a28451 data-v-6e8e026b>
    <video class="db-bg-video" autoplay muted loop playsinline data-v-d0a28451>
      <source src="<?= Helpers::e(Helpers::baseUrl('assets/img/main.webm')) ?>" type="video/webm" data-v-d0a28451>
    </video>
    <div class="db-scrim" data-v-d0a28451></div>
  </div>

  <header class="rk-hero rk-hero-slim idt-hero" data-screen-label="Item Detail - <?= Helpers::e($item['name']) ?>" data-v-6e8e026b>
    <div class="rk-hero-inner idt-hero-inner" data-v-6e8e026b>
      <a href="<?= Helpers::e(Helpers::baseUrl('database?tab=items')) ?>" class="md-back" data-v-6e8e026b>
        <span aria-hidden="true" data-v-6e8e026b>←</span>
        <span data-v-6e8e026b>Back to list</span>
      </a>
      <span class="idt-hero-icon" data-v-6e8e026b>
        <img src="<?= Helpers::e(Helpers::itemCollectionUrl($id)) ?>" alt="<?= Helpers::e($item['name']) ?>" onerror="if(!this.dataset.fb){this.dataset.fb='1';this.src='<?= Helpers::e(Helpers::itemSpriteUrl($id)) ?>';}else{this.style.display='none';}" data-v-6e8e026b>
      </span>
      <div class="eyebrow" data-v-6e8e026b><?= Helpers::e($item['type']) ?></div>
      <h1 data-v-6e8e026b><?= Helpers::e($item['name']) ?><?= $item['slots'] > 0 ? ' [' . (int)$item['slots'] . ']' : '' ?></h1>
      <p class="idt-hero-aka" data-v-6e8e026b><?= Helpers::e($item['aegis']) ?></p>
      <div class="md-hero-badges" data-v-6e8e026b>
        <span class="md-lvchip" data-v-6e8e026b>ID <b data-v-6e8e026b><?= $id ?></b></span>
        <span class="md-lvchip" data-v-6e8e026b>Weight <b data-v-6e8e026b><?= number_format((int)$item['weight']) ?></b></span>
        <?php if ((int)$item['elv'] > 0): ?>
          <span class="md-lvchip" data-v-6e8e026b>Min Level <b data-v-6e8e026b><?= (int)$item['elv'] ?></b></span>
        <?php endif; ?>
        <span class="md-lvchip" data-v-6e8e026b>On Server <b data-v-6e8e026b><?= number_format($onServer) ?></b></span>
      </div>
    </div>
    <div class="rk-hero-fade" data-v-6e8e026b></div>
  </header>

  <main class="rk-main idt-wrap" data-v-6e8e026b>
    <div class="idt-shell" data-v-6e8e026b>
      <nav class="idt-tabs" aria-label="Item Details" data-v-6e8e026b>
        <button class="idt-tab <?= $activeTab === 'details' ? 'active' : '' ?>" type="button" data-item-tab="details" data-v-6e8e026b>
          <span class="tt-ico" data-v-6e8e026b><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></span>
          <span class="tt-txt" data-v-6e8e026b>
            <span class="tt-title" data-v-6e8e026b>Item Details</span>
            <span class="tt-sub" data-v-6e8e026b>Stats, classes, NPC prices and requirements</span>
          </span>
        </button>
        <button class="idt-tab <?= $activeTab === 'monsters' ? 'active' : '' ?>" type="button" data-item-tab="monsters" data-v-6e8e026b>
          <?php if (count($droppers) > 0): ?><span class="tt-count" data-v-6e8e026b><?= count($droppers) ?></span><?php endif; ?>
          <span class="tt-ico" data-v-6e8e026b><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="14.5 17.5 3 6 3 3 6 3 17.5 14.5"/><line x1="13" y1="19" x2="19" y2="13"/><line x1="16" y1="16" x2="20" y2="20"/><line x1="19" y1="21" x2="21" y2="19"/><polyline points="14.5 6.5 18 3 21 3 21 6 17.5 9.5"/><line x1="5" y1="14" x2="9" y2="18"/><line x1="7" y1="17" x2="4" y2="20"/><line x1="3" y1="19" x2="5" y2="21"/></svg></span>
          <span class="tt-txt" data-v-6e8e026b>
            <span class="tt-title" data-v-6e8e026b>Monsters</span>
            <span class="tt-sub" data-v-6e8e026b>Where this item drops and at what rate</span>
          </span>
        </button>
        <button class="idt-tab <?= $activeTab === 'commerce' ? 'active' : '' ?>" type="button" data-item-tab="commerce" data-v-6e8e026b>
          <?php if ($commerce['active_shops'] > 0): ?><span class="tt-count" data-v-6e8e026b><?= (int)$commerce['active_shops'] ?></span><?php endif; ?>
          <span class="tt-ico" data-v-6e8e026b><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l2-5h14l2 5"/><path d="M3 9v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V9"/><path d="M9 21V12h6v9"/></svg></span>
          <span class="tt-txt" data-v-6e8e026b>
            <span class="tt-title" data-v-6e8e026b>Commerce</span>
            <span class="tt-sub" data-v-6e8e026b>Market and shop information for this item</span>
          </span>
        </button>
        <button class="idt-tab <?= $activeTab === 'history' ? 'active' : '' ?>" type="button" data-item-tab="history" data-v-6e8e026b>
          <span class="tt-ico" data-v-6e8e026b><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg></span>
          <span class="tt-txt" data-v-6e8e026b>
            <span class="tt-title" data-v-6e8e026b>Price History</span>
            <span class="tt-sub" data-v-6e8e026b>Recent price behavior and server trends</span>
          </span>
        </button>
      </nav>

      <div class="idt-panels" data-v-6e8e026b>
        <!-- Tab 1: Item Details -->
        <section class="idt-panel" data-panel="details" data-item-pane="details" style="<?= $activeTab !== 'details' ? 'display:none;' : '' ?>" data-v-6e8e026b>
          <div class="idt-grid" data-v-6e8e026b>
            <div class="idt-col main" data-v-6e8e026b>
              <section class="idt-sec" data-v-6e8e026b>
                <div class="idt-sec-head" data-v-6e8e026b>
                  <span class="idt-sec-ico" data-v-6e8e026b><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><line x1="9" y1="9" x2="15" y2="9"/><line x1="9" y1="13" x2="15" y2="13"/><line x1="9" y1="17" x2="13" y2="17"/></svg></span>
                  <span class="idt-sec-title" data-v-6e8e026b>In-Game Description</span>
                </div>
                <div class="idt-sec-body ro-desc" data-v-6e8e026b>
                  <?php if ($descHtml !== ''): ?>
                    <div class="idt-desc" data-v-6e8e026b><?= $descHtml ?></div>
                  <?php else: ?>
                    <p class="idt-desc" data-v-6e8e026b>Standard <?= Helpers::e($item['type']) ?> item. Database ID: <?= $id ?>.</p>
                  <?php endif; ?>
                </div>
              </section>

              <section class="idt-sec" data-v-6e8e026b>
                <div class="idt-sec-head" data-v-6e8e026b>
                  <span class="idt-sec-ico" data-v-6e8e026b><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
                  <span class="idt-sec-title" data-v-6e8e026b>Allowed Classes</span>
                </div>
                <div class="idt-chip-body" data-v-6e8e026b>
                  <span class="idt-chip" data-v-6e8e026b><?= Helpers::e($item['sub'] ?: 'All Classes') ?></span>
                </div>
              </section>
            </div>

            <div class="idt-col side" data-v-6e8e026b>
              <section class="idt-sec" data-v-6e8e026b>
                <div class="idt-sec-head" data-v-6e8e026b>
                  <span class="idt-sec-ico" data-v-6e8e026b><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg></span>
                  <span class="idt-sec-title" data-v-6e8e026b>Attributes</span>
                </div>
                <?php if ((int)$item['atk'] > 0): ?>
                  <div class="idt-kv" data-v-6e8e026b><span class="idt-k" data-v-6e8e026b>Attack</span><span class="idt-v" data-v-6e8e026b><?= (int)$item['atk'] ?></span></div>
                <?php endif; ?>
                <?php if ((int)$item['matk'] > 0): ?>
                  <div class="idt-kv" data-v-6e8e026b><span class="idt-k" data-v-6e8e026b>Magic Attack</span><span class="idt-v" data-v-6e8e026b><?= (int)$item['matk'] ?></span></div>
                <?php endif; ?>
                <?php if ((int)$item['def'] > 0): ?>
                  <div class="idt-kv" data-v-6e8e026b><span class="idt-k" data-v-6e8e026b>Defense</span><span class="idt-v" data-v-6e8e026b><?= (int)$item['def'] ?></span></div>
                <?php endif; ?>
                <?php if ((int)$item['slots'] > 0): ?>
                  <div class="idt-kv" data-v-6e8e026b><span class="idt-k" data-v-6e8e026b>Slots</span><span class="idt-v" data-v-6e8e026b><?= (int)$item['slots'] ?></span></div>
                <?php endif; ?>
                <div class="idt-kv" data-v-6e8e026b><span class="idt-k" data-v-6e8e026b>Weight</span><span class="idt-v" data-v-6e8e026b><?= number_format((int)$item['weight']) ?></span></div>
              </section>

              <section class="idt-sec" data-v-6e8e026b>
                <div class="idt-sec-head" data-v-6e8e026b>
                  <span class="idt-sec-ico" data-v-6e8e026b><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="12" r="6"/><path d="M15 6.3a6 6 0 0 1 0 11.4"/></svg></span>
                  <span class="idt-sec-title" data-v-6e8e026b>NPC Prices</span>
                </div>
                <div class="idt-kv" data-v-6e8e026b><span class="idt-k" data-v-6e8e026b>Buy</span><span class="idt-v gold" data-v-6e8e026b><?= number_format((int)$item['buy']) ?><span class="z" data-v-6e8e026b>z</span></span></div>
                <div class="idt-kv" data-v-6e8e026b><span class="idt-k" data-v-6e8e026b>Sell</span><span class="idt-v gold" data-v-6e8e026b><?= number_format((int)$item['sell']) ?><span class="z" data-v-6e8e026b>z</span></span></div>
              </section>

              <section class="idt-sec" data-v-6e8e026b>
                <div class="idt-sec-head" data-v-6e8e026b>
                  <span class="idt-sec-ico blue" data-v-6e8e026b><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/></svg></span>
                  <span class="idt-sec-title" data-v-6e8e026b>Information</span>
                </div>
                <div class="idt-kv" data-v-6e8e026b><span class="idt-k" data-v-6e8e026b>Type</span><span class="idt-v" data-v-6e8e026b><?= Helpers::e($item['type']) ?></span></div>
                <div class="idt-kv" data-v-6e8e026b><span class="idt-k" data-v-6e8e026b>On Server</span><span class="idt-v" data-v-6e8e026b><?= number_format($onServer) ?></span></div>
              </section>

              <section class="idt-sec" data-v-6e8e026b>
                <div class="idt-sec-head" data-v-6e8e026b>
                  <span class="idt-sec-ico" data-v-6e8e026b><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></span>
                  <span class="idt-sec-title" data-v-6e8e026b>Requirements</span>
                </div>
                <div class="idt-kv" data-v-6e8e026b><span class="idt-k" data-v-6e8e026b>Min Level</span><span class="idt-v" data-v-6e8e026b><?= (int)$item['elv'] ?></span></div>
              </section>
            </div>
          </div>
        </section>

        <!-- Tab 2: Monsters -->
        <section class="idt-panel" data-panel="monsters" data-item-pane="monsters" style="<?= $activeTab !== 'monsters' ? 'display:none;' : '' ?>" data-v-6e8e026b>
          <div class="idt-phead" data-v-6e8e026b>
            <span class="idt-sec-ico" data-v-6e8e026b><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="14.5 17.5 3 6 3 3 6 3 17.5 14.5"/><line x1="13" y1="19" x2="19" y2="13"/><line x1="16" y1="16" x2="20" y2="20"/><line x1="19" y1="21" x2="21" y2="19"/><polyline points="14.5 6.5 18 3 21 3 21 6 17.5 9.5"/><line x1="5" y1="14" x2="9" y2="18"/><line x1="7" y1="17" x2="4" y2="20"/><line x1="3" y1="19" x2="5" y2="21"/></svg></span>
            <div class="idt-phead-txt" data-v-6e8e026b>
              <h2 class="idt-ph-title" data-v-6e8e026b>Dropped by <span data-v-6e8e026b><?= count($droppers) ?></span></h2>
              <p class="idt-ph-sub" data-v-6e8e026b>Where this item drops and at what rate</p>
            </div>
            <div class="idt-ph-stats" data-v-6e8e026b>
              <span class="idt-ph-chip" data-v-6e8e026b>
                <span class="v" data-v-6e8e026b><?= $bestRate > 0 ? number_format($bestRate / 100, 2) . '%' : '0%' ?></span>
                <span class="k" data-v-6e8e026b>Best rate</span>
              </span>
            </div>
          </div>

          <?php if (empty($droppers)): ?>
            <div class="idt-empty" data-v-6e8e026b>No monsters drop this item in the database.</div>
          <?php else: ?>
            <div class="idt-mob-grid" data-v-6e8e026b>
              <?php foreach ($droppers as $dr): ?>
                <a class="idt-mob" href="<?= Helpers::e(Helpers::baseUrl('mob?id=' . (int)$dr['id'])) ?>" data-v-6e8e026b>
                  <div class="idt-mob-img" data-v-6e8e026b>
                    <img src="<?= Helpers::e(Helpers::mobSpriteUrl((int)$dr['id'])) ?>" alt="<?= Helpers::e($dr['name']) ?>" loading="lazy" onerror="this.style.display='none'" data-v-6e8e026b>
                  </div>
                  <div class="idt-mob-main" data-v-6e8e026b>
                    <div class="idt-mob-top" data-v-6e8e026b>
                      <div data-v-6e8e026b>
                        <div class="idt-mob-name" data-v-6e8e026b><?= Helpers::e($dr['name']) ?></div>
                        <div class="idt-mob-meta" data-v-6e8e026b>ID <?= (int)$dr['id'] ?></div>
                      </div>
                      <span class="idt-mob-rate" data-v-6e8e026b><?= number_format($dr['rate'] / 100, 2) ?>%</span>
                    </div>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>

        <!-- Tab 3: Commerce -->
        <section class="idt-panel" data-panel="commerce" data-item-pane="commerce" style="<?= $activeTab !== 'commerce' ? 'display:none;' : '' ?>" data-v-6e8e026b>
          <div class="idt-phead" data-v-6e8e026b>
            <span class="idt-sec-ico" data-v-6e8e026b><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l2-5h14l2 5"/><path d="M3 9v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V9"/><path d="M9 21V12h6v9"/></svg></span>
            <div class="idt-phead-txt" data-v-6e8e026b>
              <h2 class="idt-ph-title" data-v-6e8e026b>Commerce</h2>
              <p class="idt-ph-sub" data-v-6e8e026b>Market and shop information for this item</p>
            </div>
          </div>

          <div class="idt-stat-row" data-v-6e8e026b>
            <div class="idt-stat lo" data-v-6e8e026b>
              <div class="v" data-v-6e8e026b><?= $commerce['cheapest'] !== null ? number_format((int)$commerce['cheapest']) . '<span class="z" data-v-6e8e026b>z</span>' : '—' ?></div>
              <div class="k" data-v-6e8e026b>Cheapest now</div>
            </div>
            <div class="idt-stat" data-v-6e8e026b>
              <div class="v" data-v-6e8e026b><?= $commerce['average'] !== null ? number_format((int)$commerce['average']) . '<span class="z" data-v-6e8e026b>z</span>' : '—' ?></div>
              <div class="k" data-v-6e8e026b>Average price</div>
            </div>
            <div class="idt-stat" data-v-6e8e026b>
              <div class="v" data-v-6e8e026b><?= number_format($commerce['total_stock']) ?></div>
              <div class="k" data-v-6e8e026b>Total in stock</div>
            </div>
            <div class="idt-stat" data-v-6e8e026b>
              <div class="v" data-v-6e8e026b><?= number_format($commerce['active_shops']) ?></div>
              <div class="k" data-v-6e8e026b>Active shops</div>
            </div>
          </div>

          <div class="idt-board" data-v-6e8e026b>
            <div class="table-wrap">
              <table class="rk-table">
                <thead><tr><th>Seller / Shop</th><th>Amount</th><th>Unit Price</th><th>Location</th><th></th></tr></thead>
                <tbody>
                  <?php if (empty($commerce['rows'])): ?>
                    <tr><td colspan="5" style="text-align:center;color:var(--ink-faint);padding:34px;">No active vending shops are selling this item right now.</td></tr>
                  <?php else: foreach ($commerce['rows'] as $vr):
                    $navi = '/navi ' . $vr['map'] . ' ' . (int)$vr['x'] . '/' . (int)$vr['y'];
                  ?>
                    <tr>
                      <td>
                        <strong><?= Helpers::e($vr['vendor_name']) ?></strong>
                        <div style="font-size:12px;color:var(--ink-soft);"><?= Helpers::e($vr['title']) ?></div>
                      </td>
                      <td><?= number_format((int)$vr['amount']) ?></td>
                      <td><strong style="color:var(--accent-deep);"><?= Helpers::e(Helpers::formatZeny($vr['price'])) ?></strong></td>
                      <td><code><?= Helpers::e($vr['map']) ?> <?= (int)$vr['x'] ?>, <?= (int)$vr['y'] ?></code></td>
                      <td><button type="button" class="btn btn-sm btn-gold" onclick="copyText('<?= Helpers::e($navi) ?>')">Visit →</button></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- Tab 4: Price History -->
        <section class="idt-panel" data-panel="history" data-item-pane="history" style="<?= $activeTab !== 'history' ? 'display:none;' : '' ?>" data-v-6e8e026b>
          <div class="idt-phead" data-v-6e8e026b>
            <span class="idt-sec-ico blue" data-v-6e8e026b><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg></span>
            <div class="idt-phead-txt" data-v-6e8e026b>
              <h2 class="idt-ph-title" data-v-6e8e026b>Price History</h2>
              <p class="idt-ph-sub" data-v-6e8e026b>Recent price behavior and server trends</p>
            </div>
          </div>

          <div class="idt-stat-row history" data-v-6e8e026b>
            <div class="idt-stat hot" data-v-6e8e026b>
              <div class="v" data-v-6e8e026b><?= $commerce['average'] !== null ? number_format((int)$commerce['average']) . '<span class="z" data-v-6e8e026b>z</span>' : '—' ?></div>
              <div class="k" data-v-6e8e026b>Average</div>
            </div>
            <div class="idt-stat lo" data-v-6e8e026b>
              <div class="v" data-v-6e8e026b><?= $commerce['cheapest'] !== null ? number_format((int)$commerce['cheapest']) . '<span class="z" data-v-6e8e026b>z</span>' : '—' ?></div>
              <div class="k" data-v-6e8e026b>Low</div>
            </div>
            <div class="idt-stat" data-v-6e8e026b>
              <div class="v" data-v-6e8e026b><?= $commerce['high'] !== null ? number_format((int)$commerce['high']) . '<span class="z" data-v-6e8e026b>z</span>' : '—' ?></div>
              <div class="k" data-v-6e8e026b>High</div>
            </div>
            <div class="idt-stat" data-v-6e8e026b>
              <div class="v" data-v-6e8e026b><?= count($commerce['rows']) ?></div>
              <div class="k" data-v-6e8e026b>Active listings</div>
            </div>
          </div>

          <div class="idt-empty" data-v-6e8e026b>
            <?php if (empty($commerce['rows'])): ?>
              No recent vending price history recorded for this item yet.
            <?php else: ?>
              Live market trend tracked across <?= count($commerce['rows']) ?> active listing(s) in <code>astra_main</code>.
            <?php endif; ?>
          </div>
        </section>
      </div>
    </div>
  </main>
</div>

<script>
(() => {
  const tabs = document.querySelectorAll('[data-item-tab]');
  const panes = document.querySelectorAll('[data-item-pane]');
  tabs.forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.getAttribute('data-item-tab');
      tabs.forEach((t) => t.classList.toggle('active', t === btn));
      panes.forEach((p) => {
        p.style.display = p.getAttribute('data-item-pane') === target ? '' : 'none';
      });
    });
  });
})();
</script>
<?php require __DIR__ . '/../partials/footer.php'; ?>
