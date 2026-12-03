<?php
declare(strict_types=1);

use App\Helpers;
use App\ItemMobDb;

$id = (int)($_GET['id'] ?? 0);
$mob = $id > 0 ? ItemMobDb::findMob($id) : null;

if (!$mob) {
    http_response_code(404);
    require __DIR__ . '/../partials/header.php';
    echo '<section class="page-hero"><div class="wrap"><div class="eyebrow hero-eyebrow">Database</div><h1>Monster <span class="hl">Not Found</span></h1><p>No monster exists with ID #' . (int)$id . '.</p></div></section>';
    echo '<div class="page-main"><div class="panel center"><a class="btn btn-gold" href="' . Helpers::e(Helpers::baseUrl('database?tab=mobs')) . '">← All mobs</a></div></div>';
    require __DIR__ . '/../partials/footer.php';
    return;
}

$pageTitle = $mob['name'];
$spawnsMap = ItemMobDb::mobSpawns([$id]);
$spawns = $spawnsMap[$id] ?? [];
$drops = $mob['drops'] ?? [];
$mvpDrops = $mob['mvp_drops'] ?? [];
$totalSpawns = array_sum(array_map('intval', $spawns));
$allDropRows = array_merge($drops, $mvpDrops);
$bestDropRate = !empty($allDropRows) ? max(array_map(static fn($d) => (int)($d['rate'] ?? 0), $allDropRows)) : 0;

$dropAegis = array_unique(array_map(static fn($d) => (string)($d['item'] ?? ''), $allDropRows));
$dropItems = ItemMobDb::itemsByAegis($dropAegis);
$allItems = ItemMobDb::allItems();
$dropIds = array_values(array_filter(array_map(static fn($m) => (int)($m['id'] ?? 0), $dropItems)));
$dropDescs = ItemMobDb::itemDescriptions($dropIds);

$atkVal = (int)($mob['atk'] ?? 0);
$atk2Val = (int)($mob['atk2'] ?? 0);
$atkStr = $atkVal > 0 ? ($atk2Val > $atkVal ? "{$atkVal}–{$atk2Val}" : (string)$atkVal) : '—';
$defVal = (int)($mob['def'] ?? 0);
$mdefVal = (int)($mob['mdef'] ?? 0);

$activeTab = (string)($_GET['view'] ?? 'stats');
if (!in_array($activeTab, ['stats', 'spawns', 'drops'], true)) {
    $activeTab = 'stats';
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

  <header class="rk-hero" style="padding-bottom:100px;">
    <div class="rk-hero-inner">
      <a class="item-back-link" href="<?= Helpers::e(Helpers::baseUrl('database?tab=mobs')) ?>">← All mobs</a>
      <div class="mob-hero-stage">
        <img src="<?= Helpers::e(Helpers::mobSpriteUrl($id)) ?>" alt="<?= Helpers::e($mob['name']) ?>" onerror="this.style.display='none'">
      </div>
      <div class="eyebrow"><?= Helpers::e($mob['race']) ?> / <?= Helpers::e($mob['size']) ?> / <?= Helpers::e($mob['elem']) ?> Lv<?= (int)$mob['elemlv'] ?></div>
      <h1><?= Helpers::e($mob['name']) ?></h1>
      <p style="font-size:13.5px;opacity:0.8;margin-top:6px;"><?= Helpers::e($mob['aegis']) ?></p>
      <div class="item-meta-pills">
        <span class="item-meta-pill">&bull; <?= !empty($mob['mvp']) ? 'MVP' : 'Normal' ?></span>
        <span class="item-meta-pill"><span class="mob-tag-dot" style="display:inline-block;margin-right:4px;"></span><?= Helpers::e($mob['elem']) ?> Lv<?= (int)$mob['elemlv'] ?></span>
        <span class="item-meta-pill">ID <b><?= $id ?></b></span>
        <span class="item-meta-pill">Aegis <b><?= Helpers::e($mob['aegis']) ?></b></span>
        <span class="item-meta-pill">Level <b><?= (int)$mob['lv'] ?></b></span>
        <span class="item-meta-pill">HP <b><?= number_format((int)$mob['hp']) ?></b></span>
      </div>
    </div>
  </header>

  <div class="rk-main">
    <section class="panel" style="padding:22px clamp(16px,2.5vw,28px);">
      <div class="mob-tabs-grid" role="tablist">
        <button type="button" class="item-tab-card <?= $activeTab === 'stats' ? 'active' : '' ?>" data-item-tab="stats">
          <div class="item-tab-title">
            <span class="item-tab-head-left">
              <span class="item-ico-badge" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg></span>
              <span>Stats</span>
            </span>
          </div>
          <div class="item-tab-sub">Ratemyserver-style monster sheet</div>
        </button>
        <button type="button" class="item-tab-card <?= $activeTab === 'spawns' ? 'active' : '' ?>" data-item-tab="spawns">
          <div class="item-tab-title">
            <span class="item-tab-head-left">
              <span class="item-ico-badge" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.106 5.553a2 2 0 0 0 1.788 0l3.659-1.83A1 1 0 0 1 21 4.619v12.764a1 1 0 0 1-.553.894l-4.553 2.277a2 2 0 0 1-1.788 0l-4.212-2.106a2 2 0 0 0-1.788 0l-3.659 1.83A1 1 0 0 1 3 19.381V6.618a1 1 0 0 1 .553-.894l4.553-2.277a2 2 0 0 1 1.788 0z"/><path d="M15 5.764v15"/><path d="M9 3.236v15"/></svg></span>
              <span>Spawns</span>
            </span>
            <span class="item-tab-badge"><?= count($spawns) ?></span>
          </div>
          <div class="item-tab-sub">Maps and respawn timing</div>
        </button>
        <button type="button" class="item-tab-card <?= $activeTab === 'drops' ? 'active' : '' ?>" data-item-tab="drops">
          <div class="item-tab-title">
            <span class="item-tab-head-left">
              <span class="item-ico-badge" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg></span>
              <span>Drops</span>
            </span>
            <span class="item-tab-badge"><?= count($drops) ?></span>
          </div>
          <div class="item-tab-sub">Normal and MVP loot tables</div>
        </button>
      </div>

      <!-- Tab 1: Stats -->
      <div data-item-pane="stats" style="<?= $activeTab !== 'stats' ? 'display:none;' : '' ?>">
        <div class="item-box mob-profile-head">
          <div style="display:flex;align-items:center;gap:16px;">
            <div class="mob-sprite-stage" style="min-height:84px;width:84px;padding:8px;">
              <img src="<?= Helpers::e(Helpers::mobSpriteUrl($id)) ?>" alt="<?= Helpers::e($mob['name']) ?>" style="max-width:68px;max-height:68px;" onerror="this.style.display='none'">
            </div>
            <div>
              <div class="rk-eyebrow-acc">Monster Profile</div>
              <div style="font-family:var(--font-display);font-size:26px;font-weight:800;line-height:1.1;margin-top:2px;"><?= Helpers::e($mob['name']) ?></div>
              <div style="font-size:12px;color:var(--ink-faint);margin-top:4px;"><?= Helpers::e($mob['aegis']) ?> &nbsp; ID <?= $id ?></div>
            </div>
          </div>
          <div class="mob-bestiary-badges" style="margin-top:0;">
            <span class="mob-tag-pill"><span class="mob-tag-dot"></span><?= Helpers::e($mob['elem']) ?> Lv<?= (int)$mob['elemlv'] ?></span>
            <span class="mob-tag-pill">&bull; <?= Helpers::e($mob['race']) ?></span>
            <span class="mob-tag-pill">&bull; <?= Helpers::e($mob['size']) ?></span>
          </div>
        </div>

        <div class="mob-kpi-grid">
          <div class="mob-kpi-box">
            <span class="item-ico-badge" style="color:var(--m-green);background:rgba(90,162,58,0.14);border-color:rgba(90,162,58,0.3);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg></span>
            <div><div class="mob-stat-k">HP</div><div class="mob-stat-v"><?= number_format((int)$mob['hp']) ?></div></div>
          </div>
          <div class="mob-kpi-box">
            <span class="item-ico-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></span>
            <div><div class="mob-stat-k">Level</div><div class="mob-stat-v"><?= (int)$mob['lv'] ?></div></div>
          </div>
          <div class="mob-kpi-box">
            <span class="item-ico-badge" style="color:var(--m-crimson);background:rgba(214,53,106,0.14);border-color:rgba(214,53,106,0.3);"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="14.5 17.5 3 6 3 3 6 3 17.5 14.5"/><line x1="13" y1="19" x2="19" y2="13"/></svg></span>
            <div><div class="mob-stat-k">ATK</div><div class="mob-stat-v"><?= $atkStr ?></div></div>
          </div>
          <div class="mob-kpi-box">
            <span class="item-ico-badge blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></span>
            <div><div class="mob-stat-k">DEF / MDEF</div><div class="mob-stat-v"><?= $defVal ?> / <?= $mdefVal > 0 ? $mdefVal : '—' ?></div></div>
          </div>
          <div class="mob-kpi-box">
            <span class="item-ico-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg></span>
            <div><div class="mob-stat-k">Drops</div><div class="mob-stat-v"><?= count($drops) ?></div></div>
          </div>
          <div class="mob-kpi-box">
            <span class="item-ico-badge blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.106 5.553a2 2 0 0 0 1.788 0l3.659-1.83A1 1 0 0 1 21 4.619v12.764a1 1 0 0 1-.553.894l-4.553 2.277a2 2 0 0 1-1.788 0l-4.212-2.106a2 2 0 0 0-1.788 0l-3.659 1.83A1 1 0 0 1 3 19.381V6.618a1 1 0 0 1 .553-.894l4.553-2.277a2 2 0 0 1 1.788 0z"/></svg></span>
            <div><div class="mob-stat-k">Maps</div><div class="mob-stat-v"><?= count($spawns) ?></div></div>
          </div>
        </div>

        <div class="mob-sheet-grid">
          <div class="item-box" style="margin-top:0;">
            <div class="item-box-head">Identity</div>
            <div class="item-stat-row"><span class="item-stat-k">ID</span><span class="item-stat-v"><?= $id ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">Name</span><span class="item-stat-v"><?= Helpers::e($mob['name']) ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">Aegis</span><span class="item-stat-v"><?= Helpers::e($mob['aegis']) ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">Level</span><span class="item-stat-v"><?= (int)$mob['lv'] ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">Race</span><span class="item-stat-v"><?= Helpers::e($mob['race']) ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">Element</span><span class="item-stat-v"><?= Helpers::e($mob['elem']) ?> Lv<?= (int)$mob['elemlv'] ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">Size</span><span class="item-stat-v"><?= Helpers::e($mob['size']) ?></span></div>
          </div>

          <div class="item-box" style="margin-top:0;">
            <div class="item-box-head">Core Stats</div>
            <div class="item-stat-row"><span class="item-stat-k">HP</span><span class="item-stat-v"><?= number_format((int)$mob['hp']) ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">SP</span><span class="item-stat-v"><?= (int)($mob['sp'] ?? 0) > 0 ? number_format((int)$mob['sp']) : '—' ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">ATK</span><span class="item-stat-v"><?= $atkStr ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">DEF</span><span class="item-stat-v"><?= $defVal > 0 ? $defVal : '—' ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">MDEF</span><span class="item-stat-v"><?= $mdefVal > 0 ? $mdefVal : '—' ?></span></div>
          </div>

          <div class="item-box" style="margin-top:0;">
            <div class="item-box-head">Experience</div>
            <div class="item-stat-row"><span class="item-stat-k">Base EXP</span><span class="item-stat-v"><?= number_format((int)$mob['bexp']) ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">Job EXP</span><span class="item-stat-v"><?= number_format((int)$mob['jexp']) ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">MVP EXP</span><span class="item-stat-v"><?= (int)$mob['mvpexp'] > 0 ? number_format((int)$mob['mvpexp']) : '—' ?></span></div>
          </div>

          <div class="item-box" style="margin-top:0;">
            <div class="item-box-head">Attributes</div>
            <div class="item-stat-row"><span class="item-stat-k">STR</span><span class="item-stat-v"><?= (int)($mob['str'] ?? 0) > 0 ? (int)$mob['str'] : '—' ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">AGI</span><span class="item-stat-v"><?= (int)($mob['agi'] ?? 0) > 0 ? (int)$mob['agi'] : '—' ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">VIT</span><span class="item-stat-v"><?= (int)($mob['vit'] ?? 0) > 0 ? (int)$mob['vit'] : '—' ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">INT</span><span class="item-stat-v"><?= (int)($mob['int'] ?? 0) > 0 ? (int)$mob['int'] : '—' ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">DEX</span><span class="item-stat-v"><?= (int)($mob['dex'] ?? 0) > 0 ? (int)$mob['dex'] : '—' ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">LUK</span><span class="item-stat-v"><?= (int)($mob['luk'] ?? 0) > 0 ? (int)$mob['luk'] : '—' ?></span></div>
          </div>

          <div class="item-box" style="margin-top:0;">
            <div class="item-box-head">Ranges</div>
            <div class="item-stat-row"><span class="item-stat-k">Attack Range</span><span class="item-stat-v"><?= (int)($mob['atk_range'] ?? 1) ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">Skill Range</span><span class="item-stat-v"><?= (int)($mob['skill_range'] ?? 10) ?></span></div>
            <div class="item-stat-row"><span class="item-stat-k">Chase Range</span><span class="item-stat-v"><?= (int)($mob['chase_range'] ?? 12) ?></span></div>
          </div>

          <div class="item-box" style="margin-top:0;">
            <div class="item-box-head">Speed / Motion</div>
            <div class="item-stat-row"><span class="item-stat-k">Walk Speed</span><span class="item-stat-v"><?= (int)($mob['walk_speed'] ?? 200) ?> ms</span></div>
            <div class="item-stat-row"><span class="item-stat-k">Attack Delay</span><span class="item-stat-v"><?= number_format((int)($mob['atk_delay'] ?? 0)) ?> ms</span></div>
            <div class="item-stat-row"><span class="item-stat-k">Attack Motion</span><span class="item-stat-v"><?= number_format((int)($mob['atk_motion'] ?? 0)) ?> ms</span></div>
            <div class="item-stat-row"><span class="item-stat-k">Damage Motion</span><span class="item-stat-v"><?= number_format((int)($mob['dmg_motion'] ?? 0)) ?> ms</span></div>
          </div>
        </div>

        <div class="item-box" style="margin-top:16px;">
          <div class="item-box-head">Active Modes</div>
          <div class="db-drops-wrap">
            <?php $modes = !empty($mob['modes']) ? $mob['modes'] : [$mob['mode'] ?? 'Normal']; ?>
            <?php foreach ($modes as $md): ?>
              <span class="mob-tag-pill mvp"><?= Helpers::e($md) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Tab 2: Spawns -->
      <div data-item-pane="spawns" style="<?= $activeTab !== 'spawns' ? 'display:none;' : '' ?>">
        <div class="md-pane-head">
          <div>
            <div class="md-pane-title">Spawn Maps <span class="hl"><?= count($spawns) ?></span></div>
            <p class="rk-sub" style="margin-top:2px;"><?= number_format($totalSpawns) ?> total spawns registered for this monster.</p>
          </div>
          <span class="md-count-pill"><?= count($spawns) ?> maps</span>
        </div>

        <?php if (empty($spawns)): ?>
          <div class="md-empty-box">Instance / Event / Summon only — no natural map spawns.</div>
        <?php else: ?>
          <div class="md-spawn-grid">
            <?php foreach ($spawns as $map => $cnt):
              $mLower = strtolower((string)$map);
              $cat = str_contains($mLower, '_fild') ? 'Field' : (preg_match('/^\d+@/', $mLower) ? 'Instance' : 'Dungeon');
            ?>
              <a class="md-spawn-card" href="<?= Helpers::e(Helpers::baseUrl('map?name=' . urlencode((string)$map))) ?>">
                <div class="md-spawn-map-box" aria-hidden="true">
                  <img src="<?= Helpers::e(Helpers::mapImageUrl((string)$map)) ?>" alt="<?= Helpers::e($map) ?>" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                  <div class="md-spawn-fb" style="display:none;flex-direction:column;align-items:center;gap:4px;">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/></svg>
                    <span><?= Helpers::e(substr((string)$map, 0, 10)) ?></span>
                  </div>
                </div>
                <div class="md-spawn-info">
                  <div class="md-spawn-name"><?= Helpers::e($map) ?></div>
                  <div class="md-spawn-chips">
                    <span class="md-spawn-chip"><?= Helpers::e($cat) ?></span>
                    <span class="md-spawn-chip"><?= (int)$cnt ?> spawns</span>
                  </div>
                </div>
                <span class="md-spawn-arrow" aria-hidden="true">↗</span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Tab 3: Drops -->
      <div data-item-pane="drops" style="<?= $activeTab !== 'drops' ? 'display:none;' : '' ?>">
        <div class="md-drop-kpis">
          <div class="md-drop-kpi">
            <span class="md-kpi-ico gold" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
            </span>
            <div>
              <div class="md-kpi-k">NORMAL DROPS</div>
              <div class="md-kpi-v"><?= count($drops) ?></div>
            </div>
          </div>
          <div class="md-drop-kpi">
            <span class="md-kpi-ico pink" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
            </span>
            <div>
              <div class="md-kpi-k">MVP DROPS</div>
              <div class="md-kpi-v"><?= count($mvpDrops) ?></div>
            </div>
          </div>
          <div class="md-drop-kpi">
            <span class="md-kpi-ico blue" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="5" x2="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>
            </span>
            <div>
              <div class="md-kpi-k">BEST RATE</div>
              <div class="md-kpi-v"><?= $bestDropRate > 0 ? number_format($bestDropRate / 100, 2) . '%' : '0.00%' ?></div>
            </div>
          </div>
        </div>

        <div class="md-drop-cols">
          <div class="md-drop-panel">
            <div class="md-drop-panel-head">
              <div class="md-drop-panel-title">
                <span class="md-kpi-ico gold sm" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/></svg></span>
                <span>Normal Drops</span>
              </div>
              <span class="md-count-badge"><?= count($drops) ?></span>
            </div>
            <?php if (empty($drops)): ?>
              <div class="md-empty-box">No normal drops</div>
            <?php else: ?>
              <div class="md-drop-list">
                <?php foreach ($drops as $d):
                  $dAegis = (string)$d['item'];
                  $dMeta = $dropItems[$dAegis] ?? null;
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
                  $pct = (int)$d['rate'] / 100;
                ?>
                  <a class="md-drop-row" href="<?= Helpers::e($dHref) ?>" <?= $tipData ? 'data-bp-item="' . Helpers::e(json_encode($tipData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '"' : '' ?>>
                    <div class="md-drop-left">
                      <span class="md-drop-ico">
                        <?php if ($dId > 0): ?>
                          <img src="<?= Helpers::e(Helpers::itemSpriteUrl($dId)) ?>" alt="<?= Helpers::e($dName) ?>" loading="lazy" onerror="this.style.display='none'">
                        <?php endif; ?>
                      </span>
                      <div>
                        <div class="md-drop-name"><?= Helpers::e($dName) ?></div>
                        <?php if ($dId > 0): ?><div class="md-drop-id">ID <?= $dId ?></div><?php endif; ?>
                      </div>
                    </div>
                    <span class="md-rate-pill <?= $pct >= 1 ? 'hi' : '' ?>"><?= number_format($pct, 2) ?>%</span>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="md-drop-panel">
            <div class="md-drop-panel-head">
              <div class="md-drop-panel-title">
                <span class="md-kpi-ico pink sm" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg></span>
                <span>MVP Drops</span>
              </div>
              <span class="md-count-badge"><?= count($mvpDrops) ?></span>
            </div>
            <?php if (empty($mvpDrops)): ?>
              <div class="md-empty-box">No MVP drops</div>
            <?php else: ?>
              <div class="md-drop-list">
                <?php foreach ($mvpDrops as $d):
                  $dAegis = (string)$d['item'];
                  $dMeta = $dropItems[$dAegis] ?? null;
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
                  $pct = (int)$d['rate'] / 100;
                ?>
                  <a class="md-drop-row" href="<?= Helpers::e($dHref) ?>" <?= $tipData ? 'data-bp-item="' . Helpers::e(json_encode($tipData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '"' : '' ?>>
                    <div class="md-drop-left">
                      <span class="md-drop-ico">
                        <?php if ($dId > 0): ?>
                          <img src="<?= Helpers::e(Helpers::itemSpriteUrl($dId)) ?>" alt="<?= Helpers::e($dName) ?>" loading="lazy" onerror="this.style.display='none'">
                        <?php endif; ?>
                      </span>
                      <div>
                        <div class="md-drop-name"><?= Helpers::e($dName) ?></div>
                        <?php if ($dId > 0): ?><div class="md-drop-id">ID <?= $dId ?></div><?php endif; ?>
                      </div>
                    </div>
                    <span class="md-rate-pill <?= $pct >= 1 ? 'hi' : '' ?>"><?= number_format($pct, 2) ?>%</span>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>
  </div>
</div>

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
