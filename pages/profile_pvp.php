<?php
declare(strict_types=1);

use App\Helpers;
use App\ServerData;

$charName = trim((string)($_GET['name'] ?? ''));
$profile = ServerData::pvpProfile($charName, $_GET);

require __DIR__ . '/../partials/header.php';

if (!$profile):
?>
<div class="rk-page">
  <div class="rk-videobg" aria-hidden="true">
    <video class="rk-bg-video" autoplay muted loop playsinline>
      <source src="<?= Helpers::e(Helpers::baseUrl('assets/img/main.webm')) ?>" type="video/webm">
    </video>
    <div class="rk-scrim"></div>
  </div>
  <header class="rk-hero rk-hero-slim">
    <div class="rk-hero-inner">
      <a class="pvp-back-pill" href="<?= Helpers::e(Helpers::baseUrl('rankings?tab=pvp')) ?>">‹ PvP Rankings</a>
      <div class="eyebrow" style="margin-top:14px;">PvP Profile</div>
      <h1>Character <span class="hl">Not Found</span></h1>
      <p>No active adventurer named “<?= Helpers::e($charName) ?>” was found.</p>
    </div>
  </header>
  <div class="rk-main">
    <section class="panel center" style="padding:36px;">
      <a class="btn-honey" href="<?= Helpers::e(Helpers::baseUrl('rankings?tab=pvp')) ?>">Back to PvP Rankings</a>
    </section>
  </div>
</div>
<?php
require __DIR__ . '/../partials/footer.php';
exit;
endif;

$ch = $profile['char'];
$sum = $profile['summary'];
$tot = $profile['totals'];
$mfSel = $profile['filters']['mapflag'];
$limSel = $profile['filters']['limit'];
$charSpriteUrl = Helpers::baseUrl('chargen/character/' . rawurlencode($ch['name']));
$headBaseUrl = Helpers::baseUrl('chargen/characterhead/');
$profileBaseUrl = Helpers::baseUrl('profile/pvp/');
$gmFallback = Helpers::baseUrl('assets/img/gm_sprite.png');
$emblemUrl = ($ch['guild_id'] > 0 && $ch['has_emblem'])
    ? Helpers::baseUrl('api/guild-emblem?id=' . (int)$ch['guild_id'] . '&v=' . rawurlencode((string)($ch['emblem_ver'] ?? '0')))
    : '';

$resourceDefs = [
    ['key' => 'hp_potions',     'label' => 'HP Potions',     'item' => 522],
    ['key' => 'sp_potions',     'label' => 'SP Potions',     'item' => 505],
    ['key' => 'zeny_spent',     'label' => 'Zeny',           'item' => 676],
    ['key' => 'red_gems',       'label' => 'Red Gems',       'item' => 716],
    ['key' => 'blue_gems',      'label' => 'Blue Gems',      'item' => 717],
    ['key' => 'yellow_gems',    'label' => 'Yellow Gems',    'item' => 715],
    ['key' => 'ammo_used',      'label' => 'Ammo',           'item' => 1750],
    ['key' => 'acid_demo_used', 'label' => 'Acid Demo',      'item' => 7136],
    ['key' => 'poison_bottles', 'label' => 'Poison Bottles', 'item' => 678],
    ['key' => 'sp_used',        'label' => 'SP Used',        'item' => 506],
    ['key' => 'support_skills', 'label' => 'Support Skills', 'item' => 7150],
    ['key' => 'healing_done',   'label' => 'Healing Done',   'item' => 517],
];

$renderSkillIconBox = static function (int $skillId, string $skillName, bool $compact = false, bool $hasIcon = false): string {
    $safeName = Helpers::e($skillName);
    $cls = $compact ? 'pvp-log-sk-box' : 'pvp-sk-box';
    if ($skillId <= 0) {
        return '<span class="' . $cls . ' is-norm" title="' . $safeName . '">⚔</span>';
    }
    if ($hasIcon) {
        return '<span class="' . $cls . '" title="' . $safeName . '"><img src="' . Helpers::e(Helpers::skillSpriteUrl($skillId)) . '" alt=""></span>';
    }
    $words = preg_split('/\s+/', trim($skillName)) ?: ['SK'];
    $abbr = count($words) >= 2
        ? mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1))
        : mb_strtoupper(mb_substr($words[0], 0, 2));
    return '<span class="' . $cls . '" title="' . $safeName . ' (' . $skillId . ')">' . Helpers::e($abbr) . '</span>';
};
?>

<div class="rk-page pvp-profile-page" id="pvpProfileApp"
     data-char-name="<?= Helpers::e($ch['name']) ?>"
     data-api-url="<?= Helpers::e(Helpers::baseUrl('api/pvp-profile')) ?>"
     data-profile-base="<?= Helpers::e($profileBaseUrl) ?>"
     data-head-base="<?= Helpers::e($headBaseUrl) ?>"
     data-skill-sprite-base="<?= Helpers::e(Helpers::baseUrl('api/sprite?type=skill&id=')) ?>"
     data-guild-emblem-base="<?= Helpers::e(Helpers::baseUrl('api/guild-emblem?id=')) ?>"
     data-char-sprite-base="<?= Helpers::e($charSpriteUrl) ?>"
     data-gm-fallback="<?= Helpers::e($gmFallback) ?>">
  <div class="rk-videobg" aria-hidden="true">
    <video class="rk-bg-video" autoplay muted loop playsinline>
      <source src="<?= Helpers::e(Helpers::baseUrl('assets/img/main.webm')) ?>" type="video/webm">
    </video>
    <div class="rk-scrim"></div>
  </div>

  <header class="rk-hero rk-hero-slim pvp-hero">
    <div class="rk-hero-inner pvp-hero-inner">
      <a class="pvp-back-pill" href="<?= Helpers::e(Helpers::baseUrl('rankings?tab=pvp')) ?>">‹ PvP Rankings</a>
      <div class="eyebrow">PvP Profile</div>
      <h1><?= Helpers::e($ch['name']) ?></h1>
      <div class="pvp-chips">
        <span class="pvp-chip"><i class="pvp-dot-pink"></i><?= Helpers::e($ch['job_name']) ?></span>
        <?php if ($ch['guild_name'] !== ''): ?>
          <span class="pvp-chip">Guild <b><?= Helpers::e($ch['guild_name']) ?></b></span>
        <?php endif; ?>
        <span class="pvp-chip">K/D <b id="pvpHeroKd"><?= number_format($tot['kills']) ?> / <?= number_format($tot['deaths']) ?></b></span>
      </div>
    </div>
  </header>

  <div class="rk-main pvp-main">
    <!-- 1. Combat summary filter panel -->
    <section class="panel pvp-block pvp-filters">
      <div class="pvp-phead">
        <div>
          <div class="rk-eyebrow-acc">PvP Profile</div>
          <h2 class="pvp-title-lg">Combat <span class="hl">summary</span></h2>
          <p class="rk-sub">Kills, deaths, mapflag rankings, skills, resources and combat logs.</p>
        </div>
        <button type="button" id="pvpRefreshBtn" class="pvp-refresh-btn">
          <span class="ri">R</span> Refresh
        </button>
      </div>

      <div class="pvp-ftools">
        <label class="pvp-field">
          <span>Mapflag</span>
          <div class="pvp-select-wrap">
            <select id="pvpMapflagSel" class="pvp-select">
              <option value="all" <?= $mfSel === 'all' ? 'selected' : '' ?>>All</option>
              <option value="0" <?= $mfSel === '0' ? 'selected' : '' ?>>PvP Arena</option>
              <option value="4" <?= $mfSel === '4' ? 'selected' : '' ?>>Mapflag 4</option>
            </select>
            <span class="fi" aria-hidden="true">▾</span>
          </div>
        </label>

        <label class="pvp-field">
          <span>Page size</span>
          <div class="pvp-select-wrap">
            <select id="pvpLimitSel" class="pvp-select">
              <option value="10" <?= $limSel === 10 ? 'selected' : '' ?>>10</option>
              <option value="20" <?= $limSel === 20 ? 'selected' : '' ?>>20</option>
              <option value="50" <?= $limSel === 50 ? 'selected' : '' ?>>50</option>
            </select>
            <span class="fi" aria-hidden="true">▾</span>
          </div>
        </label>

        <div class="pvp-selday">
          Kill logs <b id="pvpTopKillCnt"><?= number_format($profile['kill_log']['total']) ?></b>
          <span class="pvp-sep"></span>
          Death logs <b id="pvpTopDeathCnt"><?= number_format($profile['death_log']['total']) ?></b>
        </div>
        <div class="pvp-fspacer"></div>
        <div class="pvp-fnote">Filtered logs and archive are kept in the URL</div>
      </div>
    </section>

    <!-- 2. Character Overview + Core 6 Stats -->
    <section class="panel pvp-block pvp-id-panel">
      <div class="pvp-id-row">
        <div class="pvp-idfacts">
          <div class="pvp-class"><i class="pvp-dot-lg"></i><?= Helpers::e($ch['job_name']) ?></div>
          <div class="pvp-when">Player versus Player / <b id="pvpActiveMfLabel"><?= $mfSel === 'all' ? 'Mapflag 0' : ($mfSel === '0' ? 'PvP Arena' : 'Mapflag 4') ?></b></div>
          <div class="pvp-when">Total points <b id="pvpTotalPts"><?= number_format($sum['points']) ?></b></div>
        </div>

        <div class="pvp-sprite-stage">
          <img id="pvpCharSprite" src="<?= Helpers::e($charSpriteUrl) ?>" alt="<?= Helpers::e($ch['name']) ?>" class="pvp-char-sprite" onerror="this.src='<?= Helpers::e($gmFallback) ?>'">
        </div>

        <div class="pvp-guild-col">
          <div id="pvpGuildBadge" class="pvp-guild-badge<?= $emblemUrl === '' ? ' is-empty' : '' ?>">
            <?php if ($emblemUrl !== ''): ?>
              <img src="<?= Helpers::e($emblemUrl) ?>" alt="<?= Helpers::e($ch['guild_name']) ?>" class="pvp-guild-emblem" onerror="this.parentElement.classList.add('is-empty');this.replaceWith(Object.assign(document.createElement('span'),{className:'pvp-guild-emblem-empty',textContent:'--'}));">
            <?php else: ?>
              <span class="pvp-guild-emblem-empty">--</span>
            <?php endif; ?>
          </div>
          <div class="pvp-gk">Guild</div>
          <div id="pvpGuildName" class="pvp-gn"><?= $ch['guild_name'] !== '' ? Helpers::e($ch['guild_name']) : 'No guild' ?></div>
        </div>
      </div>

      <div class="pvp-tiles">
        <div class="pvp-tile">
          <span class="tl">Kills</span>
          <strong class="tv is-green" id="pvpStatKills"><?= number_format($sum['kills']) ?></strong>
        </div>
        <div class="pvp-tile">
          <span class="tl">Deaths</span>
          <strong class="tv is-pink" id="pvpStatDeaths"><?= number_format($sum['deaths']) ?></strong>
        </div>
        <div class="pvp-tile">
          <span class="tl">Points</span>
          <strong class="tv is-gold" id="pvpStatPoints"><?= number_format($sum['points']) ?></strong>
        </div>
        <div class="pvp-tile">
          <span class="tl">K/D</span>
          <strong class="tv is-blue" id="pvpStatKd"><?= Helpers::e($sum['kd']) ?></strong>
        </div>
        <div class="pvp-tile">
          <span class="tl">Max HP</span>
          <strong class="tv"><?= number_format($ch['max_hp']) ?></strong>
        </div>
        <div class="pvp-tile">
          <span class="tl">Max SP</span>
          <strong class="tv"><?= number_format($ch['max_sp']) ?></strong>
        </div>
      </div>
    </section>

    <!-- 3. Damage Section -->
    <section class="panel pvp-block pvp-sec-panel">
      <h2 class="pvp-sec-h2">Damage</h2>
      <div class="pvp-dmg-grid">
        <div class="pvp-dmg-card is-top">
          <div class="dl"><span class="di">^</span>Top single hit</div>
          <strong class="dv" id="pvpTopHit"><?= number_format($sum['top_single_hit']) ?></strong>
          <div class="ds">Highest burst</div>
        </div>
        <div class="pvp-dmg-card is-done">
          <div class="dl"><span class="di">DMG</span>Damage done</div>
          <strong class="dv" id="pvpDmgDone"><?= number_format($sum['damage_done']) ?></strong>
          <div class="ds">Total dealt</div>
        </div>
        <div class="pvp-dmg-card is-rcv">
          <div class="dl"><span class="di">RCV</span>Damage received</div>
          <strong class="dv" id="pvpDmgRcv"><?= number_format($sum['damage_received']) ?></strong>
          <div class="ds">Total taken</div>
        </div>
      </div>

      <div class="pvp-dmg-balance">
        <div class="pvp-dmg-bh">
          <span class="k">Done vs Received</span>
          <span class="v"><b id="pvpDmgRatio"><?= Helpers::e($sum['dmg_ratio']) ?></b> damage dealt vs taken</span>
        </div>
        <div class="pvp-dmg-bar">
          <i class="b-done" id="pvpDmgDoneSeg" style="flex:<?= max(1, (int)$sum['damage_done']) ?> 1 0%;"></i>
          <i class="b-recv" id="pvpDmgRecvSeg" style="flex:<?= max(1, (int)$sum['damage_received']) ?> 1 0%;"></i>
        </div>
      </div>
    </section>

    <!-- 4. Resources Section (3 cols x 4 rows) -->
    <section class="panel pvp-block pvp-sec-panel">
      <h2 class="pvp-sec-h2">Resources</h2>
      <div class="pvp-res-grid">
        <?php foreach ($resourceDefs as $rd): ?>
          <div class="pvp-res-item">
            <span class="pvp-sk-box">
              <img src="<?= Helpers::e(Helpers::itemSpriteUrl($rd['item'])) ?>" alt="">
            </span>
            <span class="pvp-res-nm"><?= Helpers::e($rd['label']) ?></span>
            <b class="pvp-res-val" data-res-key="<?= Helpers::e($rd['key']) ?>"><?= number_format((int)$sum[$rd['key']]) ?></b>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- 5. Ranks by mapflag (3-col grid with 2 cards) -->
    <section class="panel pvp-block pvp-sec-panel">
      <h2 class="pvp-sec-h2">Ranks by mapflag</h2>
      <div class="pvp-mf-grid" id="pvpRanksByMf">
        <?php foreach ($profile['ranks_by_mapflag'] as $mfRow): ?>
          <article class="pvp-mf-card">
            <div class="mf-name"><?= Helpers::e($mfRow['label']) ?></div>
            <div class="mf-row"><span>Kills</span><b><?= number_format($mfRow['kills']) ?></b></div>
            <div class="mf-row"><span>Deaths</span><b><?= number_format($mfRow['deaths']) ?></b></div>
            <div class="mf-row"><span>Points</span><b><?= number_format($mfRow['points']) ?></b></div>
            <div class="mf-row"><span>K/D</span><b><?= Helpers::e($mfRow['kd']) ?></b></div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- 6. Top 10 Casted Skills -->
    <section class="panel pvp-block pvp-sec-panel" data-collapsible>
      <div class="pvp-shead">
        <h2 class="pvp-sec-h2">Top 10 Casted Skills</h2>
        <span class="sp"></span>
        <button type="button" class="pvp-hide-btn" data-toggle-collapse aria-expanded="true">Hide ^</button>
      </div>
      <div class="pvp-sec-body" id="pvpSkillsBody">
        <?php if (empty($profile['top_skills'])): ?>
          <div class="pvp-empty">No skill usage recorded in PvP yet.</div>
        <?php else:
          $maxCasts = max(1, (int)$profile['top_skills'][0]['casts']);
        ?>
          <div class="pvp-table-shell pvp-skill-table">
            <div class="pvp-skill-row head">
              <div>Skill</div>
              <div>Count</div>
              <div style="text-align:center;">Rank</div>
            </div>
            <?php foreach ($profile['top_skills'] as $sk):
              $pct = round(($sk['casts'] / $maxCasts) * 100, 1);
            ?>
              <div class="pvp-skill-row">
                <div class="pvp-skill-name">
                  <?= $renderSkillIconBox((int)$sk['skill_id'], $sk['name'], false, !empty($sk['has_icon'])) ?>
                  <span class="sk-nm"><?= Helpers::e($sk['name']) ?></span>
                </div>
                <div class="pvp-skill-count">
                  <div class="pvp-skill-bar"><i style="width:<?= $pct ?>%;"></i></div>
                  <span class="cv"><?= number_format($sk['casts']) ?></span>
                </div>
                <div class="pvp-skill-cmp">
                  <a class="pvp-act add" href="<?= Helpers::e(Helpers::baseUrl('rankings?tab=pvp')) ?>" title="Rank <?= Helpers::e($sk['name']) ?>">+</a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- 7. Kill Log -- PvP -->
    <section class="panel pvp-block pvp-sec-panel" data-collapsible>
      <div class="pvp-shead">
        <h2 class="pvp-sec-h2">Kill Log <span class="ct">-- PvP</span></h2>
        <span class="sp"></span>
        <div class="pvp-search-wrap">
          <svg class="si" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
          <input type="search" id="pvpKillSearch" class="pvp-log-search" placeholder="Search victim or map..." value="<?= Helpers::e($profile['filters']['kill_q']) ?>">
        </div>
        <button type="button" class="pvp-hide-btn" data-toggle-collapse aria-expanded="true">Hide ^</button>
      </div>
      <div class="pvp-sec-body">
        <div class="pvp-table-shell pvp-log-table">
          <div class="pvp-log-row head">
            <div>Date/Time</div>
            <div style="text-align:center;">P</div>
            <div style="text-align:center;">C</div>
            <div>Victim</div>
            <div>Map</div>
            <div style="text-align:center;">Skill</div>
          </div>
          <div id="pvpKillRows">
            <?php if (empty($profile['kill_log']['rows'])): ?>
              <div class="pvp-empty">No PvP kills logged yet.</div>
            <?php else: foreach ($profile['kill_log']['rows'] as $row): ?>
              <div class="pvp-log-row">
                <div class="pvp-dt"><?= Helpers::e($row['created_at']) ?></div>
                <div style="text-align:center;"><a class="pvp-act info" href="<?= Helpers::e($profileBaseUrl . rawurlencode($row['target'])) ?>" title="Profile">i</a></div>
                <div style="text-align:center;"><button type="button" class="pvp-act add" data-compare="<?= Helpers::e($row['target']) ?>" title="Compare with <?= Helpers::e($row['target']) ?>">+</button></div>
                <div class="pvp-who-cell">
                  <img class="pvp-log-head" src="<?= Helpers::e($headBaseUrl . rawurlencode($row['target'])) ?>" alt="" loading="lazy">
                  <a class="pvp-log-who" href="<?= Helpers::e($profileBaseUrl . rawurlencode($row['target'])) ?>"><?= Helpers::e($row['target']) ?></a>
                </div>
                <div class="pvp-log-map"><?= Helpers::e($row['map']) ?></div>
                <div style="display:flex;justify-content:center;"><?= $renderSkillIconBox((int)$row['skill_id'], $row['skill_name'], true, !empty($row['has_icon'])) ?></div>
              </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
        <div class="pvp-log-foot" id="pvpKillPager"></div>
      </div>
    </section>

    <!-- 8. Death Log -- PvP -->
    <section class="panel pvp-block pvp-sec-panel" data-collapsible>
      <div class="pvp-shead">
        <h2 class="pvp-sec-h2">Death Log <span class="ct">-- PvP</span></h2>
        <span class="sp"></span>
        <div class="pvp-search-wrap">
          <svg class="si" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
          <input type="search" id="pvpDeathSearch" class="pvp-log-search" placeholder="Search killer or map..." value="<?= Helpers::e($profile['filters']['death_q']) ?>">
        </div>
        <button type="button" class="pvp-hide-btn" data-toggle-collapse aria-expanded="true">Hide ^</button>
      </div>
      <div class="pvp-sec-body">
        <div class="pvp-table-shell pvp-log-table">
          <div class="pvp-log-row head">
            <div>Date/Time</div>
            <div style="text-align:center;">P</div>
            <div style="text-align:center;">C</div>
            <div>Killer</div>
            <div>Map</div>
            <div style="text-align:center;">Skill</div>
          </div>
          <div id="pvpDeathRows">
            <?php if (empty($profile['death_log']['rows'])): ?>
              <div class="pvp-empty">No PvP deaths logged yet.</div>
            <?php else: foreach ($profile['death_log']['rows'] as $row): ?>
              <div class="pvp-log-row">
                <div class="pvp-dt"><?= Helpers::e($row['created_at']) ?></div>
                <div style="text-align:center;"><a class="pvp-act info" href="<?= Helpers::e($profileBaseUrl . rawurlencode($row['target'])) ?>" title="Profile">i</a></div>
                <div style="text-align:center;"><button type="button" class="pvp-act add" data-compare="<?= Helpers::e($row['target']) ?>" title="Compare with <?= Helpers::e($row['target']) ?>">+</button></div>
                <div class="pvp-who-cell">
                  <img class="pvp-log-head" src="<?= Helpers::e($headBaseUrl . rawurlencode($row['target'])) ?>" alt="" loading="lazy">
                  <a class="pvp-log-who" href="<?= Helpers::e($profileBaseUrl . rawurlencode($row['target'])) ?>"><?= Helpers::e($row['target']) ?></a>
                </div>
                <div class="pvp-log-map"><?= Helpers::e($row['map']) ?></div>
                <div style="display:flex;justify-content:center;"><?= $renderSkillIconBox((int)$row['skill_id'], $row['skill_name'], true, !empty($row['has_icon'])) ?></div>
              </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
        <div class="pvp-log-foot" id="pvpDeathPager"></div>
      </div>
    </section>

    <!-- 9. Archive -->
    <section class="panel pvp-block pvp-sec-panel" data-collapsible>
      <div class="pvp-shead">
        <h2 class="pvp-sec-h2">Archive</h2>
        <span class="sp"></span>
        <button type="button" class="pvp-hide-btn" data-toggle-collapse aria-expanded="true">Hide ^</button>
      </div>
      <div class="pvp-sec-body">
        <div class="pvp-table-shell pvp-archive-table">
          <div class="pvp-archive-row head">
            <div>Date</div>
            <div>Mapflag</div>
            <div>Kills</div>
            <div>Deaths</div>
            <div>Points</div>
          </div>
          <div id="pvpArchiveRows">
            <?php if (empty($profile['archive']['rows'])): ?>
              <div class="pvp-empty">No archived weekly records yet.</div>
            <?php else: foreach ($profile['archive']['rows'] as $ar): ?>
              <div class="pvp-archive-row">
                <div class="pvp-dt"><?= Helpers::e($ar['week_start']) ?></div>
                <div><?= Helpers::e($ar['mapflag_label']) ?></div>
                <div><?= number_format($ar['kills']) ?></div>
                <div><?= number_format($ar['deaths']) ?></div>
                <div><?= number_format($ar['points']) ?></div>
              </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
        <div class="pvp-log-foot" id="pvpArchivePager"></div>
      </div>
    </section>
  </div>
</div>

<!-- Compare Player Modal -->
<div class="ws-modal" id="pvpCmpModal" aria-hidden="true">
  <div class="ws-modal-card" style="max-width:680px;">
    <div class="ws-mhead">
      <div>
        <div class="rk-eyebrow-acc">PvP Compare</div>
        <h3 id="pvpCmpTitle" style="margin:4px 0 0;font-size:20px;font-weight:800;color:#fff;">Head to Head</h3>
      </div>
      <button type="button" class="ws-mclose" id="pvpCmpClose" aria-label="Close">×</button>
    </div>
    <div class="ws-mbody" id="pvpCmpBody"></div>
  </div>
</div>

<script>
(function () {
  const app = document.getElementById('pvpProfileApp');
  if (!app) return;

  const charName = app.dataset.charName;
  const apiUrl = app.dataset.apiUrl;
  const profileBase = app.dataset.profileBase;
  const headBase = app.dataset.headBase;
  const skillSpriteBase = app.dataset.skillSpriteBase;
  const guildEmblemBase = app.dataset.guildEmblemBase;
  const charSpriteBase = app.dataset.charSpriteBase;

  const state = {
    mapflag: document.getElementById('pvpMapflagSel').value,
    limit: parseInt(document.getElementById('pvpLimitSel').value, 10) || 10,
    kill_q: document.getElementById('pvpKillSearch').value.trim(),
    kill_p: <?= (int)$profile['kill_log']['page'] ?>,
    death_q: document.getElementById('pvpDeathSearch').value.trim(),
    death_p: <?= (int)$profile['death_log']['page'] ?>,
    archive_p: <?= (int)$profile['archive']['page'] ?>,
  };

  let latestProfileData = <?= json_encode($profile, JSON_UNESCAPED_UNICODE) ?>;

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }
  function fmt(n) {
    return Number(n || 0).toLocaleString('en-US');
  }
  function skillBoxHtml(skillId, skillName, compact, hasIcon) {
    const id = parseInt(skillId, 10) || 0;
    const nm = String(skillName || 'Skill');
    const cls = compact ? 'pvp-log-sk-box' : 'pvp-sk-box';
    if (id <= 0) {
      return '<span class="' + cls + ' is-norm" title="' + esc(nm) + '">⚔</span>';
    }
    if (hasIcon && skillSpriteBase) {
      return '<span class="' + cls + '" title="' + esc(nm) + '"><img src="' + esc(skillSpriteBase + id) + '" alt=""></span>';
    }
    const words = nm.trim().split(/\s+/);
    const abbr = words.length >= 2 ? (words[0][0] + words[1][0]).toUpperCase() : nm.slice(0, 2).toUpperCase();
    return '<span class="' + cls + '" title="' + esc(nm + ' (' + id + ')') + '">' + esc(abbr) + '</span>';
  }

  function renderPager(el, page, pages, total, onPage) {
    if (!el) return;
    if (total <= 0) {
      el.innerHTML = '<div class="pvp-log-cap">Page 1 of 1 · Total: 0</div><div class="pvp-rk-pager"></div>';
      return;
    }
    const start = Math.max(1, page - 2);
    const end = Math.min(pages, start + 4);
    let btns = '';
    const addBtn = (lbl, target, disabled, active) => {
      btns += '<button type="button" class="pg' + (active ? ' active' : '') + '"' +
        (disabled ? ' disabled' : ' data-pg="' + target + '"') + '>' + esc(lbl) + '</button>';
    };
    addBtn('<<', 1, page <= 1, false);
    addBtn('<', Math.max(1, page - 1), page <= 1, false);
    for (let i = start; i <= end; i++) addBtn(String(i), i, false, i === page);
    addBtn('>', Math.min(pages, page + 1), page >= pages, false);
    addBtn('>>', pages, page >= pages, false);
    el.innerHTML = '<div class="pvp-log-cap">Page ' + page + ' of ' + pages + ' · Total: ' + fmt(total) + '</div>' +
      '<div class="pvp-rk-pager">' + btns + '</div>';
    el.querySelectorAll('[data-pg]').forEach(b => {
      b.addEventListener('click', () => onPage(parseInt(b.dataset.pg, 10)));
    });
  }

  function renderLogRows(container, rows, emptyMsg) {
    if (!container) return;
    if (!rows || rows.length === 0) {
      container.innerHTML = '<div class="pvp-empty">' + esc(emptyMsg) + '</div>';
      return;
    }
    container.innerHTML = rows.map(r => {
      const enc = encodeURIComponent(r.target);
      return '<div class="pvp-log-row">' +
        '<div class="pvp-dt">' + esc(r.created_at) + '</div>' +
        '<div style="text-align:center;"><a class="pvp-act info" href="' + esc(profileBase + enc) + '" title="Profile">i</a></div>' +
        '<div style="text-align:center;"><button type="button" class="pvp-act add" data-compare="' + esc(r.target) + '" title="Compare with ' + esc(r.target) + '">+</button></div>' +
        '<div class="pvp-who-cell">' +
          '<img class="pvp-log-head" src="' + esc(headBase + enc) + '" alt="" loading="lazy">' +
          '<a class="pvp-log-who" href="' + esc(profileBase + enc) + '">' + esc(r.target) + '</a>' +
        '</div>' +
        '<div class="pvp-log-map">' + esc(r.map) + '</div>' +
        '<div style="display:flex;justify-content:center;">' + skillBoxHtml(r.skill_id, r.skill_name, true, !!r.has_icon) + '</div>' +
      '</div>';
    }).join('');
    bindCompareButtons(container);
  }

  function renderArchiveRows(container, rows) {
    if (!container) return;
    if (!rows || rows.length === 0) {
      container.innerHTML = '<div class="pvp-empty">No archived weekly records yet.</div>';
      return;
    }
    container.innerHTML = rows.map(ar =>
      '<div class="pvp-archive-row">' +
        '<div class="pvp-dt">' + esc(ar.week_start) + '</div>' +
        '<div>' + esc(ar.mapflag_label) + '</div>' +
        '<div>' + fmt(ar.kills) + '</div>' +
        '<div>' + fmt(ar.deaths) + '</div>' +
        '<div>' + fmt(ar.points) + '</div>' +
      '</div>'
    ).join('');
  }

  function syncUrl() {
    const qs = new URLSearchParams();
    if (state.mapflag !== 'all') qs.set('mapflag', state.mapflag);
    if (state.limit !== 10) qs.set('limit', String(state.limit));
    if (state.kill_q) qs.set('kill_q', state.kill_q);
    if (state.kill_p > 1) qs.set('kill_p', String(state.kill_p));
    if (state.death_q) qs.set('death_q', state.death_q);
    if (state.death_p > 1) qs.set('death_p', String(state.death_p));
    if (state.archive_p > 1) qs.set('archive_p', String(state.archive_p));
    const qStr = qs.toString();
    window.history.replaceState(null, '', window.location.pathname + (qStr ? '?' + qStr : ''));
  }

  let fetchSeq = 0;
  async function reloadProfile(forceFreshSprites = false) {
    const seq = ++fetchSeq;
    syncUrl();
    const refreshBtn = document.getElementById('pvpRefreshBtn');
    if (refreshBtn) refreshBtn.classList.add('is-loading');

    const params = new URLSearchParams({
      name: charName,
      mapflag: state.mapflag,
      limit: String(state.limit),
      kill_q: state.kill_q,
      kill_p: String(state.kill_p),
      death_q: state.death_q,
      death_p: String(state.death_p),
      archive_p: String(state.archive_p),
      _t: String(Date.now()),
    });

    try {
      const res = await fetch(apiUrl + '?' + params.toString(), { cache: 'no-store', headers: { Accept: 'application/json' } });
      const json = await res.json();
      if (seq !== fetchSeq || !json || !json.ok || !json.data) return;
      const d = json.data;
      latestProfileData = d;
      const sum = d.summary;
      const ch = d.char || {};

      const badgeEl = document.getElementById('pvpGuildBadge');
      const guildNameEl = document.getElementById('pvpGuildName');
      if (guildNameEl) guildNameEl.textContent = ch.guild_name ? ch.guild_name : 'No guild';
      if (badgeEl) {
        if (ch.guild_id > 0 && ch.has_emblem && guildEmblemBase) {
          badgeEl.classList.remove('is-empty');
          const ver = encodeURIComponent(String(ch.emblem_ver || '0'));
          const nextSrc = guildEmblemBase + ch.guild_id + '&v=' + ver;
          let img = badgeEl.querySelector('img.pvp-guild-emblem');
          if (!img) {
            badgeEl.innerHTML = '<img class="pvp-guild-emblem" alt="">';
            img = badgeEl.querySelector('img.pvp-guild-emblem');
          }
          if (img && img.getAttribute('src') !== nextSrc) {
            img.src = nextSrc;
            img.alt = ch.guild_name || '';
          }
        } else {
          badgeEl.classList.add('is-empty');
          badgeEl.innerHTML = '<span class="pvp-guild-emblem-empty">--</span>';
        }
      }
      if (forceFreshSprites && charSpriteBase) {
        const spr = document.getElementById('pvpCharSprite');
        if (spr) spr.src = charSpriteBase + '?v=' + Date.now();
      }

      document.getElementById('pvpHeroKd').textContent = fmt(d.totals.kills) + ' / ' + fmt(d.totals.deaths);
      document.getElementById('pvpTopKillCnt').textContent = fmt(d.kill_log.total);
      document.getElementById('pvpTopDeathCnt').textContent = fmt(d.death_log.total);
      document.getElementById('pvpActiveMfLabel').textContent = state.mapflag === 'all' ? 'Mapflag 0' : (state.mapflag === '0' ? 'PvP Arena' : 'Mapflag 4');
      document.getElementById('pvpTotalPts').textContent = fmt(sum.points);
      document.getElementById('pvpStatKills').textContent = fmt(sum.kills);
      document.getElementById('pvpStatDeaths').textContent = fmt(sum.deaths);
      document.getElementById('pvpStatPoints').textContent = fmt(sum.points);
      document.getElementById('pvpStatKd').textContent = sum.kd;
      document.getElementById('pvpTopHit').textContent = fmt(sum.top_single_hit);
      document.getElementById('pvpDmgDone').textContent = fmt(sum.damage_done);
      document.getElementById('pvpDmgRcv').textContent = fmt(sum.damage_received);
      document.getElementById('pvpDmgRatio').textContent = sum.dmg_ratio;
      document.getElementById('pvpDmgDoneSeg').style.flex = Math.max(1, Number(sum.damage_done || 0)) + ' 1 0%';
      document.getElementById('pvpDmgRecvSeg').style.flex = Math.max(1, Number(sum.damage_received || 0)) + ' 1 0%';

      app.querySelectorAll('[data-res-key]').forEach(el => {
        el.textContent = fmt(sum[el.dataset.resKey]);
      });

      const skillsBody = document.getElementById('pvpSkillsBody');
      if (skillsBody) {
        if (!d.top_skills || d.top_skills.length === 0) {
          skillsBody.innerHTML = '<div class="pvp-empty">No skill usage recorded in PvP yet.</div>';
        } else {
          const maxC = Math.max(1, d.top_skills[0].casts);
          skillsBody.innerHTML = '<div class="pvp-table-shell pvp-skill-table">' +
            '<div class="pvp-skill-row head"><div>Skill</div><div>Count</div><div style="text-align:center;">Rank</div></div>' +
            d.top_skills.map(sk => {
              const pct = ((sk.casts / maxC) * 100).toFixed(1);
              return '<div class="pvp-skill-row">' +
                '<div class="pvp-skill-name">' + skillBoxHtml(sk.skill_id, sk.name, false, !!sk.has_icon) + '<span class="sk-nm">' + esc(sk.name) + '</span></div>' +
                '<div class="pvp-skill-count"><div class="pvp-skill-bar"><i style="width:' + pct + '%;"></i></div><span class="cv">' + fmt(sk.casts) + '</span></div>' +
                '<div class="pvp-skill-cmp"><a class="pvp-act add" href="' + esc('<?= Helpers::e(Helpers::baseUrl('rankings?tab=pvp')) ?>') + '" title="Rank ' + esc(sk.name) + '">+</a></div></div>';
            }).join('') + '</div>';
        }
      }

      renderLogRows(document.getElementById('pvpKillRows'), d.kill_log.rows, 'No PvP kills logged yet.');
      renderPager(document.getElementById('pvpKillPager'), d.kill_log.page, d.kill_log.pages, d.kill_log.total, p => { state.kill_p = p; reloadProfile(); });

      renderLogRows(document.getElementById('pvpDeathRows'), d.death_log.rows, 'No PvP deaths logged yet.');
      renderPager(document.getElementById('pvpDeathPager'), d.death_log.page, d.death_log.pages, d.death_log.total, p => { state.death_p = p; reloadProfile(); });

      renderArchiveRows(document.getElementById('pvpArchiveRows'), d.archive.rows);
      renderPager(document.getElementById('pvpArchivePager'), d.archive.page, d.archive.pages, d.archive.total, p => { state.archive_p = p; reloadProfile(); });
    } catch (e) {
      console.error(e);
    } finally {
      if (refreshBtn) refreshBtn.classList.remove('is-loading');
    }
  }

  const cmpModal = document.getElementById('pvpCmpModal');
  const cmpBody = document.getElementById('pvpCmpBody');
  const cmpTitle = document.getElementById('pvpCmpTitle');
  function closeCmp() { cmpModal.classList.remove('open'); cmpModal.setAttribute('aria-hidden', 'true'); }
  document.getElementById('pvpCmpClose').addEventListener('click', closeCmp);
  cmpModal.addEventListener('click', e => { if (e.target === cmpModal) closeCmp(); });

  async function openCompare(otherName) {
    cmpTitle.textContent = charName + ' vs ' + otherName;
    cmpBody.innerHTML = '<div class="pvp-empty">Loading comparison...</div>';
    cmpModal.classList.add('open');
    cmpModal.setAttribute('aria-hidden', 'false');
    try {
      const res = await fetch(apiUrl + '?name=' + encodeURIComponent(otherName) + '&mapflag=' + encodeURIComponent(state.mapflag));
      const j = await res.json();
      if (!j || !j.ok || !j.data) {
        cmpBody.innerHTML = '<div class="pvp-empty">Profile not found for ' + esc(otherName) + '</div>';
        return;
      }
      const a = latestProfileData.summary;
      const b = j.data.summary;
      const rows = [
        ['Kills', fmt(a.kills), fmt(b.kills)],
        ['Deaths', fmt(a.deaths), fmt(b.deaths)],
        ['Points', fmt(a.points), fmt(b.points)],
        ['K/D', a.kd, b.kd],
        ['Top Single Hit', fmt(a.top_single_hit), fmt(b.top_single_hit)],
        ['Damage Done', fmt(a.damage_done), fmt(b.damage_done)],
        ['Damage Received', fmt(a.damage_received), fmt(b.damage_received)],
        ['Healing Done', fmt(a.healing_done), fmt(b.healing_done)],
      ];
      cmpBody.innerHTML = '<div class="pvp-table-shell pvp-cmp-table">' +
        '<div class="pvp-cmp-row head"><div>Metric</div><div>' + esc(charName) + '</div><div>' + esc(otherName) + '</div></div>' +
        rows.map(([k, v1, v2]) => '<div class="pvp-cmp-row"><div>' + esc(k) + '</div><div><b>' + esc(v1) + '</b></div><div><b>' + esc(v2) + '</b></div></div>').join('') +
        '</div>';
    } catch (err) {
      cmpBody.innerHTML = '<div class="pvp-empty">Failed to load comparison.</div>';
    }
  }

  function bindCompareButtons(scope) {
    scope.querySelectorAll('[data-compare]').forEach(btn => {
      btn.addEventListener('click', () => openCompare(btn.dataset.compare));
    });
  }
  bindCompareButtons(app);

  renderPager(document.getElementById('pvpKillPager'), latestProfileData.kill_log.page, latestProfileData.kill_log.pages, latestProfileData.kill_log.total, p => { state.kill_p = p; reloadProfile(); });
  renderPager(document.getElementById('pvpDeathPager'), latestProfileData.death_log.page, latestProfileData.death_log.pages, latestProfileData.death_log.total, p => { state.death_p = p; reloadProfile(); });
  renderPager(document.getElementById('pvpArchivePager'), latestProfileData.archive.page, latestProfileData.archive.pages, latestProfileData.archive.total, p => { state.archive_p = p; reloadProfile(); });

  document.getElementById('pvpRefreshBtn').addEventListener('click', () => reloadProfile(true));
  document.getElementById('pvpMapflagSel').addEventListener('change', (e) => {
    state.mapflag = e.target.value;
    state.kill_p = state.death_p = state.archive_p = 1;
    reloadProfile();
  });
  document.getElementById('pvpLimitSel').addEventListener('change', (e) => {
    state.limit = parseInt(e.target.value, 10) || 10;
    state.kill_p = state.death_p = state.archive_p = 1;
    reloadProfile();
  });

  let kTimer = null;
  document.getElementById('pvpKillSearch').addEventListener('input', (e) => {
    clearTimeout(kTimer);
    kTimer = setTimeout(() => { state.kill_q = e.target.value.trim(); state.kill_p = 1; reloadProfile(); }, 220);
  });
  let dTimer = null;
  document.getElementById('pvpDeathSearch').addEventListener('input', (e) => {
    clearTimeout(dTimer);
    dTimer = setTimeout(() => { state.death_q = e.target.value.trim(); state.death_p = 1; reloadProfile(); }, 220);
  });

  app.querySelectorAll('[data-toggle-collapse]').forEach(btn => {
    btn.addEventListener('click', () => {
      const panel = btn.closest('[data-collapsible]');
      const body = panel ? panel.querySelector('.pvp-sec-body') : null;
      if (!body) return;
      const open = btn.getAttribute('aria-expanded') !== 'false';
      btn.setAttribute('aria-expanded', open ? 'false' : 'true');
      btn.textContent = open ? 'Show v' : 'Hide ^';
      body.style.display = open ? 'none' : '';
    });
  });
})();
</script>

<?php require __DIR__ . '/../partials/footer.php'; ?>
