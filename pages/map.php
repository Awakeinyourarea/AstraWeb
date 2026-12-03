<?php
declare(strict_types=1);

use App\Helpers;
use App\ItemMobDb;

$mapName = trim((string)($_GET['name'] ?? $_GET['map'] ?? ''));
$map = $mapName !== '' ? ItemMobDb::findMap($mapName) : null;

$formatRespawn = static function (int $ms): string {
    if ($ms <= 0) return 'Instant';
    $sec = (int)round($ms / 1000);
    if ($sec < 60) return $sec . 's';
    $min = (int)floor($sec / 60);
    $rem = $sec % 60;
    return $rem > 0 ? ($min . 'm ' . $rem . 's') : ($min . 'm');
};

if (!$map) {
    http_response_code(404);
    require __DIR__ . '/../partials/header.php';
    ?>
    <div class="rk-page">
      <div class="rk-videobg" aria-hidden="true">
        <video class="rk-bg-video" autoplay muted loop playsinline>
          <source src="<?= Helpers::e(Helpers::baseUrl('assets/img/main.webm')) ?>" type="video/webm">
        </video>
        <div class="rk-scrim"></div>
      </div>
      <header class="rk-hero rk-hero-slim">
        <div class="mp-hero-inner">
          <a class="mp-back" href="<?= Helpers::e(Helpers::baseUrl('database?tab=maps')) ?>"><span>&larr;</span> All maps</a>
          <div class="eyebrow">Map Database</div>
          <h1 class="mp-hero-title">Map <span class="hl">Not Found</span></h1>
          <p class="mp-hero-sub">No natural monster spawns found for map &ldquo;<?= Helpers::e($mapName) ?>&rdquo;.</p>
        </div>
      </header>
    </div>
    <?php
    require __DIR__ . '/../partials/footer.php';
    return;
}

$pageTitle = $map['name'] . ' Map DB';
$palette = ['#38bdf8', '#f59e0b', '#10b981', '#f43f5e', '#a855f7', '#fb923c', '#14b8a6', '#eab308', '#ec4899', '#6366f1'];
$totalSpawns = max(1, (int)$map['total_spawns']);
$catLower = strtolower((string)$map['category']);

require __DIR__ . '/../partials/header.php';
?>
<div class="rk-page">
  <div class="rk-videobg" aria-hidden="true">
    <video class="rk-bg-video" autoplay muted loop playsinline>
      <source src="<?= Helpers::e(Helpers::baseUrl('assets/img/main.webm')) ?>" type="video/webm">
    </video>
    <div class="rk-scrim"></div>
  </div>

  <header class="rk-hero rk-hero-slim">
    <div class="mp-hero-inner">
      <a class="mp-back" href="<?= Helpers::e(Helpers::baseUrl('database?tab=maps')) ?>"><span>&larr;</span> All maps</a>
      <div class="eyebrow">Map Database</div>
      <h1 class="mp-hero-title"><?= Helpers::e($map['name']) ?></h1>
      <p class="mp-hero-sub"><?= Helpers::e($map['name']) ?> &mdash; spawns, mobs &amp; respawn timers</p>
      <div class="mp-hero-badges">
        <span class="mp-cat-pill cat-<?= Helpers::e($catLower) ?>"><span class="mp-cat-dot"></span> <?= Helpers::e(ucfirst($catLower)) ?></span>
        <span class="mp-lv-pill">Lv <b><?= (int)$map['min_lv'] ?>-<?= (int)$map['max_lv'] ?></b></span>
      </div>
    </div>
  </header>

  <main class="mp-main">
    <section class="panel mp-panel-top">
      <div class="mp-overview-grid">
        <div class="mp-map-box">
          <img src="<?= Helpers::e(Helpers::mapImageUrl($map['name'])) ?>" alt="<?= Helpers::e($map['name']) ?>" onerror="this.style.opacity='0.25'">
          <span class="mp-map-id"><?= Helpers::e($map['name']) ?></span>
        </div>

        <div class="mp-info">
          <div class="rk-eyebrow-acc">Overview</div>
          <div class="mp-kpis">
            <div class="mp-kpi s1">
              <div class="mp-kpi-v"><?= number_format(count($map['mobs'])) ?></div>
              <div class="mp-kpi-k">Monster Types</div>
            </div>
            <div class="mp-kpi s2">
              <div class="mp-kpi-v"><?= number_format((int)$map['total_spawns']) ?></div>
              <div class="mp-kpi-k">Total Spawns</div>
            </div>
            <div class="mp-kpi s3">
              <div class="mp-kpi-v"><?= Helpers::e($formatRespawn((int)$map['avg_respawn_ms'])) ?></div>
              <div class="mp-kpi-k">Avg Respawn</div>
            </div>
          </div>

          <div class="mp-dist">
            <div class="mp-dist-h">
              <span>Spawn Distribution</span>
              <span><?= number_format((int)$map['total_spawns']) ?> spawns across <?= count($map['mobs']) ?> mobs</span>
            </div>
            <div class="mp-dist-bar" role="img" aria-label="Monster spawn distribution">
              <?php foreach ($map['mobs'] as $idx => $mm):
                $col = $palette[$idx % count($palette)];
              ?>
                <span class="mp-dist-seg"
                      style="flex:<?= (int)$mm['count'] ?> 1 0%;background:<?= $col ?>;"
                      title="<?= Helpers::e($mm['name'] . ' ' . $mm['count']) ?>"></span>
              <?php endforeach; ?>
            </div>
            <div class="mp-dist-legend">
              <?php foreach (array_slice($map['mobs'], 0, 6) as $idx => $mm):
                $col = $palette[$idx % count($palette)];
              ?>
                <a class="mp-leg-item" href="<?= Helpers::e(Helpers::baseUrl('mob?id=' . (int)$mm['id'])) ?>">
                  <span class="mp-leg-dot" style="background:<?= $col ?>;"></span>
                  <span><?= Helpers::e($mm['name']) ?></span>
                  <strong><?= (int)$mm['count'] ?></strong>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="panel mp-panel-mobs">
      <div class="mp-mobs-head">
        <span class="mp-mobs-ico" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px;"><path d="M12 2l3 7h7l-5.5 4.2 2 6.8L12 16l-6.5 4 2-6.8L2 9h7z"/></svg>
        </span>
        <h2>Monsters <span class="ct">(<?= count($map['mobs']) ?>)</span></h2>
        <span class="mp-mobs-note">Sorted by spawn count</span>
      </div>

      <div class="mp-mob-grid">
        <?php foreach ($map['mobs'] as $mm):
          $share = round(($mm['count'] / $totalSpawns) * 100, 1);
        ?>
          <article class="mp-mob-card">
            <div class="mp-mob-top">
              <div>
                <div class="mp-mob-name">
                  <?= Helpers::e($mm['name']) ?>
                  <?php if ($mm['mvp']): ?><span class="gm-pill on" style="font-size:9px;margin-left:4px;">MVP</span><?php endif; ?>
                </div>
                <div class="mp-mob-meta">ID <?= (int)$mm['id'] ?> &middot; Lv <?= (int)$mm['level'] ?></div>
              </div>
              <span class="mp-spawn-cnt"><b><?= (int)$mm['count'] ?></b> <?= (int)$mm['count'] === 1 ? 'spawn' : 'spawns' ?></span>
            </div>

            <div class="mp-share-track" title="<?= $share ?>% of this map's spawns">
              <div class="mp-share-fill" style="width:<?= min(100, max(2, $share)) ?>%;"></div>
            </div>

            <div class="mp-mob-stats">
              <div class="mp-mob-stat">
                <div class="mp-mm-k">Respawn</div>
                <div class="mp-mm-v"><?= Helpers::e($formatRespawn((int)$mm['delay_ms'])) ?></div>
              </div>
              <div class="mp-mob-stat">
                <div class="mp-mm-k">Spawn ID</div>
                <div class="mp-mm-v"><?= (int)$mm['id'] ?></div>
              </div>
            </div>

            <div class="mp-mob-foot">
              <a class="mp-mob-link" href="<?= Helpers::e(Helpers::baseUrl('mob?id=' . (int)$mm['id'])) ?>">View mob <span>&rarr;</span></a>
              <span class="mp-mob-spots"><?= (int)$mm['spots'] ?> <?= (int)$mm['spots'] === 1 ? 'spot' : 'spots' ?></span>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  </main>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
