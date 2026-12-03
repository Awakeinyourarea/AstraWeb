<?php
declare(strict_types=1);

use App\Helpers;
use App\ServerData;

$validTabs = ['level', 'guild', 'zeny', 'mvp', 'castles', 'mvp-log', 'battleground', 'hunting', 'playtime', 'pvp'];
$rawTab = (string)($_GET['tab'] ?? 'level');
$tab = in_array($rawTab, $validTabs, true) ? $rawTab : 'level';
$search = trim((string)($_GET['q'] ?? ''));
$rawClass = trim((string)($_GET['class'] ?? ''));
$classFilter = ($rawClass !== '' && is_numeric($rawClass)) ? (int)$rawClass : null;
$page = max(1, (int)($_GET['p'] ?? 1));

$queryTab = match ($tab) {
    'mvp-log' => 'mvp',
    'battleground', 'hunting', 'playtime' => 'level',
    default => $tab,
};
$result = ServerData::rankings($queryTab, $search, $page, 25, $classFilter);
$rows = $result['rows'];

$tabTitles = [
    'level'        => ['Level', 'Explore the leaderboard, filter by mode and class, search players, and sort by any column.'],
    'guild'        => ['Guilds', 'Top guilds ranked by guild level, experience, and controlled WoE castles.'],
    'zeny'         => ['Zeny', 'Wealthiest adventurers across the realm, updated live from character data.'],
    'mvp'          => ['MvP', 'Explore the leaderboard, filter by mode and class, search players, and sort by any column.'],
    'mvp-log'      => ['MvP', 'Explore the leaderboard, filter by mode and class, search players, and sort by any column.'],
    'castles'      => ['WoE Castles', 'Live War of Emperium castle ownership, economy, and defense stats.'],
    'battleground' => ['Battlegrounds', 'Top warriors competing in seasonal Battlegrounds.'],
    'hunting'      => ['Hunting', 'Top hunters completing daily and weekend hunting missions.'],
    'playtime'     => ['Playtime', 'Most dedicated adventurers active across the server.'],
    'pvp'          => ['PvP', 'Top arena fighters competing for the Champion of PvP crown.'],
];
[$tabLabel, $tabSub] = $tabTitles[$tab] ?? ['Level', 'Live server leaderboards.'];

$classOptions = [
    0 => 'Novice', 1 => 'Swordman', 2 => 'Mage', 3 => 'Archer', 4 => 'Acolyte', 5 => 'Merchant', 6 => 'Thief',
    7 => 'Knight', 8 => 'Priest', 9 => 'Wizard', 10 => 'Blacksmith', 11 => 'Hunter', 12 => 'Assassin',
    14 => 'Crusader', 15 => 'Monk', 16 => 'Sage', 17 => 'Rogue', 18 => 'Alchemist', 19 => 'Bard', 20 => 'Dancer',
    4008 => 'Lord Knight', 4009 => 'High Priest', 4010 => 'High Wizard', 4011 => 'Whitesmith',
    4012 => 'Sniper', 4013 => 'Assassin Cross', 4015 => 'Paladin', 4016 => 'Champion',
    4017 => 'Professor', 4018 => 'Stalker', 4019 => 'Creator', 4020 => 'Clown', 4021 => 'Gypsy',
    4047 => 'Star Gladiator', 4049 => 'Soul Linker', 24 => 'Gunslinger', 25 => 'Ninja', 23 => 'Super Novice',
];

require __DIR__ . '/../partials/header.php';
?>
<div class="rk-page">
  <div class="rk-videobg" aria-hidden="true">
    <video class="rk-bg-video" autoplay muted loop playsinline>
      <source src="<?= Helpers::e(Helpers::baseUrl('assets/img/main.webm')) ?>" type="video/webm">
    </video>
    <div class="rk-scrim"></div>
  </div>

  <header class="rk-hero">
    <div class="rk-hero-inner">
      <div class="eyebrow">Rankings · Season Ladder</div>
      <h1>Ranking <span class="hl"><?= Helpers::e($tabLabel) ?></span></h1>
      <p><?= Helpers::e($tabSub) ?></p>
    </div>
  </header>

  <div class="rk-main">
    <section class="panel rk-top">
      <div class="rk-phead">
        <div>
          <div class="rk-eyebrow-acc">Leaderboard</div>
          <div class="rk-title">Ranking <span class="hl"><?= Helpers::e($tabLabel) ?></span></div>
          <p class="rk-sub"><?= Helpers::e($tabSub) ?></p>
        </div>
        <a class="rk-refresh-btn" href="<?= Helpers::e(Helpers::baseUrl("rankings?tab={$tab}&q=" . urlencode($search) . ($classFilter !== null ? "&class={$classFilter}" : '') . "&p={$page}")) ?>">Refresh</a>
      </div>

      <?php if ($queryTab !== 'castles'): ?>
        <div class="rk-controls-wrap">
          <form class="rk-controls" method="get" action="<?= Helpers::e(Helpers::baseUrl('rankings')) ?>">
            <input type="hidden" name="tab" value="<?= Helpers::e($tab) ?>">
            <?php if ($queryTab !== 'guild'): ?>
              <div class="rk-field">
                <select class="rk-select" name="class" onchange="this.form.submit()">
                  <option value="">All classes</option>
                  <?php foreach ($classOptions as $cid => $cname): ?>
                    <option value="<?= $cid ?>" <?= $classFilter === $cid ? 'selected' : '' ?>><?= Helpers::e($cname) ?></option>
                  <?php endforeach; ?>
                </select>
                <span class="fi">▾</span>
              </div>
            <?php endif; ?>
            <div class="rk-field grow">
              <input class="rk-search" type="text" name="q" value="<?= Helpers::e($search) ?>" placeholder="<?= $queryTab === 'guild' ? 'Search guild or master...' : 'Search player...' ?>">
              <span class="fi">⌕</span>
            </div>
          </form>
        </div>
      <?php endif; ?>
    </section>

    <div class="rk-content">
      <section class="panel rk-board">
        <div class="rk-scroll">
          <?php if ($queryTab === 'guild'): ?>
            <div class="rk-thead rk-grid-guild">
              <div class="rk-th active">Pos ▾</div>
              <div class="rk-th">Guild</div>
              <div class="rk-th">Master</div>
              <div class="rk-th">Level</div>
              <div class="rk-th">Members</div>
              <div class="rk-th">Avg Lv</div>
              <div class="rk-th">Castles</div>
            </div>
            <?php if (empty($rows)): ?>
              <div style="text-align:center;color:var(--ink-faint);padding:48px 20px;">No guilds found yet.</div>
            <?php else: foreach ($rows as $i => $r): $rank = (($page - 1) * 25) + $i + 1; ?>
              <div class="rk-row rk-grid-guild">
                <div><span class="rk-rank-num <?= $rank <= 3 ? 'top-' . $rank : '' ?>"><?= $rank ?></span></div>
                <div><strong><?= Helpers::e($r['name']) ?></strong></div>
                <div class="rk-player-cell">
                  <div class="rk-avatar-ring">
                    <img src="<?= Helpers::e(Helpers::baseUrl('chargen/character/' . rawurlencode($r['master']))) ?>" alt="<?= Helpers::e($r['master']) ?>" loading="lazy" onerror="this.style.display='none'">
                  </div>
                  <span class="pl-name"><?= Helpers::e($r['master']) ?></span>
                </div>
                <div class="rk-num">Lv. <?= (int)$r['guild_lv'] ?></div>
                <div class="rk-num"><?= (int)$r['member_count'] ?> / <?= (int)$r['max_member'] ?></div>
                <div class="rk-num"><?= (int)$r['average_lv'] ?></div>
                <div class="rk-num"><?= (int)$r['castle_count'] ?></div>
              </div>
            <?php endforeach; endif; ?>
          <?php elseif ($queryTab === 'castles'): ?>
            <div class="rk-thead rk-grid-castle">
              <div class="rk-th active">Castle</div>
              <div class="rk-th">Controlling Guild</div>
              <div class="rk-th">Guild Master</div>
              <div class="rk-th">Economy</div>
              <div class="rk-th">Defense</div>
            </div>
            <?php if (empty($rows)): ?>
              <div style="text-align:center;color:var(--ink-faint);padding:48px 20px;">No castle ownership records yet.</div>
            <?php else: foreach ($rows as $r): ?>
              <div class="rk-row rk-grid-castle">
                <div><strong><?= Helpers::e(Helpers::castleName((int)$r['castle_id'])) ?></strong></div>
                <div><?= $r['guild_name'] ? '<strong>' . Helpers::e($r['guild_name']) . '</strong>' : '<span style="color:var(--ink-faint);">Unclaimed</span>' ?></div>
                <div><?= $r['master'] ? Helpers::e($r['master']) : '—' ?></div>
                <div class="rk-num"><?= (int)$r['economy'] ?></div>
                <div class="rk-num"><?= (int)$r['defense'] ?></div>
              </div>
            <?php endforeach; endif; ?>
          <?php else: ?>
            <div class="rk-thead rk-grid-cols">
              <div class="rk-th active">Pos ▾</div>
              <div class="rk-th">Player</div>
              <div class="rk-th">Guild</div>
              <div class="rk-th">Level</div>
              <div class="rk-th"><?= $queryTab === 'zeny' ? 'Zeny' : ($queryTab === 'mvp' ? 'Kills' : ($queryTab === 'pvp' ? 'PvP Score' : 'Map')) ?></div>
              <div class="rk-th">Status</div>
            </div>
            <?php if (empty($rows)): ?>
              <div style="text-align:center;color:var(--ink-faint);padding:48px 20px;">
                <?= $queryTab === 'mvp' ? 'No MVP kills recorded yet.' : ($queryTab === 'pvp' ? 'No PvP combat recorded yet.' : 'No characters found.') ?>
              </div>
            <?php else: foreach ($rows as $i => $r): $rank = (($page - 1) * 25) + $i + 1; ?>
              <div class="rk-row rk-grid-cols">
                <div><span class="rk-rank-num <?= $rank <= 3 ? 'top-' . $rank : '' ?>"><?= $rank ?></span></div>
                <div class="rk-player-cell">
                  <div class="rk-avatar-ring">
                    <img src="<?= Helpers::e(Helpers::baseUrl('chargen/character/' . rawurlencode($r['name']))) ?>" alt="<?= Helpers::e($r['name']) ?>" loading="lazy" onerror="this.style.display='none'">
                  </div>
                  <div style="min-width:0;">
                    <a class="pl-name pl-name-link" href="<?= Helpers::e(Helpers::baseUrl('profile/pvp/' . rawurlencode($r['name']))) ?>" style="color:inherit;text-decoration:none;"><?= Helpers::e($r['name']) ?></a>
                    <div class="rk-job-sub"><span class="rk-job-dot"></span><?= Helpers::e(Helpers::jobName((int)$r['class'])) ?></div>
                  </div>
                </div>
                <div style="color:var(--ink-soft);font-size:14px;"><?= !empty($r['guild_name']) ? Helpers::e($r['guild_name']) : '—' ?></div>
                <div class="rk-num"><?= (int)$r['base_level'] ?><?= isset($r['job_level']) ? '/' . (int)$r['job_level'] : '' ?></div>
                <div>
                  <?php if ($queryTab === 'zeny'): ?>
                    <span class="rk-num" style="color:var(--accent-deep);"><?= Helpers::e(Helpers::formatZeny($r['zeny'])) ?></span>
                  <?php elseif ($queryTab === 'mvp'): ?>
                    <span class="rk-num kills"><?= number_format((int)$r['mvp_kills']) ?></span>
                  <?php elseif ($queryTab === 'pvp'): ?>
                    <span class="rk-num" style="color:var(--gold-bright);"><?= number_format((int)$r['pvp_points']) ?> pts</span>
                    <div style="font-size:11.5px;color:var(--ink-faint);"><?= number_format((int)$r['pvp_kills']) ?>K / <?= number_format((int)$r['pvp_deaths']) ?>D</div>
                  <?php else: ?>
                    <code><?= Helpers::e($r['last_map']) ?></code>
                  <?php endif; ?>
                </div>
                <div>
                  <span class="online-pill <?= (int)$r['online'] === 1 ? 'on' : '' ?>"><?= (int)$r['online'] === 1 ? 'Online' : 'Offline' ?></span>
                </div>
              </div>
            <?php endforeach; endif; ?>
          <?php endif; ?>
        </div>

        <div class="rk-foot">
          <div class="rk-count">Showing <b><?= number_format(count($rows)) ?></b> of <b><?= number_format($result['total']) ?></b> entries</div>
          <?php if ($result['pages'] > 1): ?>
            <div class="pager" style="margin-top:0;">
              <?php for ($p = 1; $p <= min(10, $result['pages']); $p++): ?>
                <a class="pg <?= $p === $page ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::baseUrl("rankings?tab={$tab}&q=" . urlencode($search) . ($classFilter !== null ? "&class={$classFilter}" : '') . "&p={$p}")) ?>"><?= $p ?></a>
              <?php endfor; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
