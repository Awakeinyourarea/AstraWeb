<?php
declare(strict_types=1);

use App\GmAdmin;
use App\Helpers;
use App\ItemMobDb;
use App\ServerData;

if (!$currentUser) {
    Helpers::setFlash('error', 'Please sign in with a GM account to access the GM Control Panel.');
    header('Location: ' . Helpers::baseUrl('login'));
    exit;
}

if (!GmAdmin::isGm($currentUser)) {
    http_response_code(403);
    require __DIR__ . '/../partials/header.php';
    ?>
    <section class="page-hero">
      <div class="wrap">
        <div class="eyebrow hero-eyebrow">Restricted Area</div>
        <h1>Access <span class="hl">Denied</span></h1>
        <p>GM group level <?= (int)GM_MIN_GROUP_ID ?>+ is required. Your current group level is <?= (int)$currentUser['group_id'] ?>.</p>
      </div>
    </section>
    <div class="page-main">
      <div class="panel center" style="max-width:560px;margin:0 auto;padding:34px;">
        <a class="btn-honey" href="<?= Helpers::e(Helpers::baseUrl('account')) ?>">Return to Account Panel</a>
      </div>
    </div>
    <?php
    require __DIR__ . '/../partials/footer.php';
    exit;
}

$validTabs = ['overview', 'accounts', 'characters', 'rewards', 'npc', 'woe', 'rankings', 'config', 'docs', 'logs'];
$tab = (string)($_GET['tab'] ?? $_POST['tab'] ?? 'overview');
if ($tab === 'guilds') $tab = 'woe';
if (!in_array($tab, $validTabs, true)) {
    $tab = 'overview';
}

$renderCards = static function (array $row): string {
    $parts = [];
    for ($i = 0; $i < 4; $i++) {
        $cid = (int)($row['card' . $i] ?? 0);
        if ($cid > 0) {
            $item = ItemMobDb::findItem($cid);
            $parts[] = '<span class="gm-pill">' . Helpers::e($item['name'] ?? ('#' . $cid)) . '</span>';
        }
    }
    return empty($parts) ? '<span style="color:var(--ink-faint);">—</span>' : '<div style="display:flex;gap:4px;flex-wrap:wrap;">' . implode('', $parts) . '</div>';
};

$msg = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
        $msg = ['type' => 'error', 'text' => 'Invalid CSRF token. Please refresh and try again.'];
    } else {
        $act = (string)($_POST['action'] ?? '');
        switch ($act) {
            case 'server_ctrl':
                $target = (string)($_POST['target'] ?? '');
                $op = (string)($_POST['op'] ?? '');
                $res = GmAdmin::controlServer($target, $op);
                GmAdmin::auditLog($currentUser, 'server_' . $op, "target={$target}");
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'clear_cache':
                $res = GmAdmin::clearWebCache();
                GmAdmin::auditLog($currentUser, 'clear_cache', $res['message'] ?? '');
                $msg = ['type' => 'success', 'text' => $res['message']];
                break;

            case 'create_account':
                $res = GmAdmin::createAccount(
                    (string)($_POST['userid'] ?? ''),
                    (string)($_POST['password'] ?? ''),
                    (string)($_POST['email'] ?? ''),
                    (string)($_POST['sex'] ?? 'M'),
                    (int)($_POST['group_id'] ?? 0),
                    (int)($_POST['character_slots'] ?? 15)
                );
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'create_account', $res['message']);
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'update_account':
                $res = GmAdmin::updateAccount(
                    (int)($_POST['account_id'] ?? 0),
                    (int)($_POST['group_id'] ?? 0),
                    (string)($_POST['email'] ?? ''),
                    (string)($_POST['sex'] ?? 'M'),
                    (int)($_POST['character_slots'] ?? 15),
                    (string)($_POST['new_password'] ?? ''),
                    (string)($_POST['vip_op'] ?? 'keep'),
                    (string)($_POST['birthdate'] ?? ''),
                    (string)($_POST['ban_preset'] ?? 'keep')
                );
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'update_account', $res['message']);
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'delete_account':
                $res = GmAdmin::deleteAccount((int)($_POST['account_id'] ?? 0), (int)$currentUser['account_id']);
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'delete_account', $res['message']);
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'ban_account':
                $res = GmAdmin::banAccount(
                    (int)($_POST['account_id'] ?? 0),
                    (string)($_POST['ban_mode'] ?? 'perm'),
                    (int)($_POST['ban_hours'] ?? 24)
                );
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'ban_account', $res['message']);
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'add_ipban':
                $res = GmAdmin::addIpBan(
                    (string)($_POST['ip_pattern'] ?? ''),
                    (int)($_POST['hours'] ?? 24),
                    (string)($_POST['reason'] ?? '')
                );
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'add_ipban', $res['message']);
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'remove_ipban':
                $res = GmAdmin::removeIpBan((string)($_POST['ip_pattern'] ?? ''), (string)($_POST['btime'] ?? ''));
                GmAdmin::auditLog($currentUser, 'remove_ipban', $res['message']);
                $msg = ['type' => 'success', 'text' => $res['message']];
                break;

            case 'update_char':
                $cid = (int)($_POST['char_id'] ?? 0);
                $res = GmAdmin::updateCharacter($cid, $_POST);
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'update_char', $res['message']);
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'delete_char':
                $res = GmAdmin::deleteCharacter((int)($_POST['char_id'] ?? 0));
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'delete_char', $res['message']);
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'add_direct_item':
                $res = GmAdmin::addDirectItem(
                    (string)($_POST['dest'] ?? 'inventory'),
                    (int)($_POST['target_id'] ?? 0),
                    (int)($_POST['item_id'] ?? 0),
                    (int)($_POST['amount'] ?? 1),
                    (int)($_POST['refine'] ?? 0),
                    (int)($_POST['card0'] ?? 0),
                    (int)($_POST['card1'] ?? 0),
                    (int)($_POST['card2'] ?? 0),
                    (int)($_POST['card3'] ?? 0)
                );
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'add_direct_item', $res['message']);
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'add_acc_item_or_points':
                $accId = (int)($_POST['account_id'] ?? 0);
                $itemId = (int)($_POST['item_id'] ?? 0);
                $cashAdd = (int)($_POST['cash_points'] ?? 0);
                $kafraAdd = (int)($_POST['kafra_points'] ?? 0);
                $notes = [];
                $hasErr = false;
                if ($itemId > 0) {
                    $ir = GmAdmin::addDirectItem(
                        'storage',
                        $accId,
                        $itemId,
                        (int)($_POST['amount'] ?? 1),
                        (int)($_POST['refine'] ?? 0),
                        (int)($_POST['card0'] ?? 0),
                        (int)($_POST['card1'] ?? 0),
                        (int)($_POST['card2'] ?? 0),
                        (int)($_POST['card3'] ?? 0)
                    );
                    if ($ir['ok']) {
                        $notes[] = $ir['message'];
                    } else {
                        $hasErr = true;
                        $notes[] = $ir['error'];
                    }
                }
                if ($cashAdd !== 0 || $kafraAdd !== 0) {
                    $pr = GmAdmin::adjustPoints($accId, 'add', $cashAdd, $kafraAdd);
                    if ($pr['ok']) {
                        $notes[] = $pr['message'];
                    } else {
                        $hasErr = true;
                        $notes[] = $pr['error'];
                    }
                }
                if (empty($notes)) {
                    $msg = ['type' => 'error', 'text' => 'Enter an Item ID or Cash/Kafra Points amount to add.'];
                } else {
                    if (!$hasErr) GmAdmin::auditLog($currentUser, 'add_acc_item_or_points', implode(' | ', $notes));
                    $msg = ['type' => $hasErr ? 'error' : 'success', 'text' => implode(' • ', $notes)];
                }
                break;

            case 'warp_char':
                $cid = (int)($_POST['char_id'] ?? 0);
                $res = GmAdmin::warpCharProntera($cid);
                GmAdmin::auditLog($currentUser, 'warp_char', $res['message']);
                $msg = ['type' => 'success', 'text' => $res['message']];
                break;

            case 'update_inv_item':
                $res = GmAdmin::updateInventoryItem((int)($_POST['inv_id'] ?? 0), (int)($_POST['amount'] ?? 1), (int)($_POST['refine'] ?? 0));
                GmAdmin::auditLog($currentUser, 'update_inv_item', $res['message']);
                $msg = ['type' => 'success', 'text' => $res['message']];
                break;

            case 'delete_inv_item':
                $res = GmAdmin::deleteInventoryItem((int)($_POST['inv_id'] ?? 0));
                GmAdmin::auditLog($currentUser, 'delete_inv_item', $res['message']);
                $msg = ['type' => 'success', 'text' => $res['message']];
                break;

            case 'delete_stor_item':
                $res = GmAdmin::deleteStorageItem((int)($_POST['stor_id'] ?? 0));
                GmAdmin::auditLog($currentUser, 'delete_stor_item', $res['message']);
                $msg = ['type' => 'success', 'text' => $res['message']];
                break;

            case 'adjust_points':
                $res = GmAdmin::adjustPoints(
                    (int)($_POST['account_id'] ?? 0),
                    (string)($_POST['mode'] ?? 'add'),
                    (int)($_POST['cash_points'] ?? 0),
                    (int)($_POST['kafra_points'] ?? 0)
                );
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'adjust_points', $res['message']);
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'send_mail':
                $res = GmAdmin::sendMail(
                    (string)($_POST['target_mode'] ?? 'single'),
                    (string)($_POST['target_input'] ?? ''),
                    (string)($_POST['title'] ?? ''),
                    (string)($_POST['body'] ?? ''),
                    (int)($_POST['zeny'] ?? 0),
                    (int)($_POST['item_id'] ?? 0),
                    (int)($_POST['amount'] ?? 1),
                    (int)($_POST['refine'] ?? 0),
                    (int)($_POST['card0'] ?? 0),
                    (int)($_POST['card1'] ?? 0),
                    (int)($_POST['card2'] ?? 0),
                    (int)($_POST['card3'] ?? 0)
                );
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'send_mail', $res['message']);
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'save_battle':
                $res = GmAdmin::saveBattleConfig($_POST);
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'save_battle_conf', 'Updated conf/import/battle_conf.txt');
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'save_motd':
                $res = GmAdmin::saveMotd((string)($_POST['motd'] ?? ''));
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'save_motd', 'Updated conf/motd.txt');
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'save_webcfg':
                $res = GmAdmin::saveWebConfigValues($_POST);
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'save_web_config', 'Updated config/config.php');
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'update_castle':
                $res = GmAdmin::updateCastle(
                    (int)($_POST['castle_id'] ?? 0),
                    (int)($_POST['guild_id'] ?? 0),
                    (int)($_POST['economy'] ?? 0),
                    (int)($_POST['defense'] ?? 0)
                );
                GmAdmin::auditLog($currentUser, 'update_castle', $res['message']);
                $msg = ['type' => 'success', 'text' => $res['message']];
                break;

            case 'save_root':
                $res = GmAdmin::saveRathenaRoot((string)($_POST['rathena_root'] ?? ''));
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'save_rathena_root', $res['message']);
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'install_bridge':
                $res = GmAdmin::installBridgeNpc();
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'install_bridge_npc', 'Installed astra_gm_bridge.txt');
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'bridge_cmd':
                $cmd = (string)($_POST['bridge_cmd'] ?? '');
                $arg = (string)($_POST['bridge_arg'] ?? '');
                $res = GmAdmin::enqueueBridgeCommand($cmd, $arg, $currentUser);
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'bridge_' . $cmd, $arg);
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'toggle_script':
                $res = GmAdmin::toggleScriptEntry(
                    (string)($_POST['loader_conf'] ?? ''),
                    (int)($_POST['line_idx'] ?? -1),
                    ($_POST['enable'] ?? '0') === '1'
                );
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'toggle_script', $res['message']);
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;

            case 'save_root_file':
                $res = GmAdmin::saveRootFile((string)($_POST['rel_path'] ?? ''), (string)($_POST['file_content'] ?? ''));
                if ($res['ok']) GmAdmin::auditLog($currentUser, 'save_root_file', $res['message']);
                $msg = ['type' => $res['ok'] ? 'success' : 'error', 'text' => $res['message'] ?? $res['error']];
                break;
        }
    }
}

$csrf = Helpers::csrfToken();
$serverStatus = GmAdmin::livePortAndProcessStatus();
$rootHealth = GmAdmin::rootHealth();
$stats = GmAdmin::overviewStats();

require __DIR__ . '/../partials/header.php';
?>
<main class="rk-page">
  <div class="rk-videobg" aria-hidden="true">
    <video class="rk-bg-video" autoplay muted loop playsinline>
      <source src="<?= Helpers::baseUrl('assets/img/main.webm') ?>" type="video/webm">
    </video>
    <div class="rk-scrim"></div>
  </div>

  <section class="rk-hero">
    <div class="rk-hero-inner">
      <div class="eyebrow">Administrator Console · Group <?= (int)$currentUser['group_id'] ?></div>
      <h1>GM <span class="hl">Control Panel</span></h1>
      <p>Full server operations, live accounts &amp; characters, RODEX mailer, battle rates, configs, guilds, and audit logs.</p>
    </div>
  </section>

  <section class="rk-main gm-main">
    <div class="panel gm-nav-panel">
      <div class="gm-tabs" role="tablist">
        <?php
          $navItems = [
              'overview'   => 'Overview & Engine',
              'accounts'   => 'Accounts & Bans',
              'characters' => 'Characters & Items',
              'rewards'    => 'RODEX & Points',
              'npc'        => 'NPC & Scripts',
              'woe'        => 'Guilds & WoE',
              'rankings'   => 'PvP / MVP / Zeny',
              'config'     => 'Rates & All Conf',
              'docs'       => 'Emulator Docs',
              'logs'       => 'Logs & Audit',
          ];
          foreach ($navItems as $k => $lbl):
        ?>
          <a class="gm-tab <?= $tab === $k ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=' . $k)) ?>"><?= Helpers::e($lbl) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if ($msg): ?>
      <div class="alert <?= $msg['type'] === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-bottom:18px;">
        <?= Helpers::e($msg['text']) ?>
      </div>
    <?php endif; ?>

    <?php if ($tab === 'overview'):
      $onlineChars = GmAdmin::onlinePlayers();
      $bridge = GmAdmin::bridgeStatus();
    ?>
      <div class="panel" style="margin-bottom:20px;">
        <div class="gm-head-row">
          <div>
            <div class="rk-eyebrow">Emulator Processes &amp; Root Path</div>
            <h2 class="gm-h2">Server Engine Control</h2>
            <form method="post" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:8px;">
              <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
              <input type="hidden" name="tab" value="overview">
              <input type="hidden" name="action" value="save_root">
              <label style="font-size:12px;font-weight:800;color:var(--ink-soft);">RATHENA_ROOT:</label>
              <input class="input" style="width:360px;padding:6px 10px;font-size:13px;" type="text" name="rathena_root" value="<?= Helpers::e($rootHealth['root']) ?>" required>
              <button class="btn btn-ghost btn-sm" type="submit">Save Path</button>
              <span class="gm-pill <?= $rootHealth['conf'] ? 'on' : 'off' ?>">conf</span>
              <span class="gm-pill <?= $rootHealth['db'] ? 'on' : 'off' ?>">db</span>
              <span class="gm-pill <?= $rootHealth['npc'] ? 'on' : 'off' ?>">npc</span>
              <span class="gm-pill <?= $rootHealth['doc'] ? 'on' : 'off' ?>">doc</span>
              <span class="gm-pill <?= $rootHealth['exes'] ? 'on' : 'off' ?>">exe</span>
            </form>
          </div>
          <div class="gm-btn-row">
            <form method="post" class="inline-form">
              <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
              <input type="hidden" name="tab" value="overview">
              <input type="hidden" name="action" value="server_ctrl">
              <input type="hidden" name="target" value="all">
              <button class="btn-honey btn-honey-sm" type="submit" name="op" value="start">Start All</button>
              <button class="btn btn-ghost btn-sm" type="submit" name="op" value="restart" onclick="return confirm('Restart all rAthena servers?')">Restart All</button>
              <button class="btn btn-ghost btn-sm gm-danger-btn" type="submit" name="op" value="stop" onclick="return confirm('Stop Login, Char, and Map servers?')">Stop All</button>
            </form>
            <form method="post" class="inline-form">
              <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
              <input type="hidden" name="tab" value="overview">
              <input type="hidden" name="action" value="clear_cache">
              <button class="btn btn-ghost btn-sm" type="submit">Clear Web Cache</button>
            </form>
          </div>
        </div>

        <div class="grid-4" style="margin-top:18px;">
          <?php foreach (['login' => 'Login Server', 'char' => 'Char Server', 'map' => 'Map Server', 'mysql' => 'MySQL DB'] as $srvKey => $srvTitle):
            $st = $serverStatus[$srvKey];
          ?>
            <div class="fcard gm-srv-card">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <span class="fcard-badge">Port <?= (int)$st['port'] ?></span>
                <span class="gm-pill <?= $st['online'] ? 'on' : 'off' ?>"><?= $st['online'] ? 'ONLINE' : 'OFFLINE' ?></span>
              </div>
              <h3 style="margin-top:10px;"><?= Helpers::e($srvTitle) ?></h3>
              <p><?= $st['pid'] ? ('PID #' . (int)$st['pid']) : ($st['online'] ? 'Port Responding' : 'Not Running') ?></p>
              <?php if ($srvKey !== 'mysql'): ?>
                <form method="post" style="display:flex;gap:6px;margin-top:12px;">
                  <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                  <input type="hidden" name="tab" value="overview">
                  <input type="hidden" name="action" value="server_ctrl">
                  <input type="hidden" name="target" value="<?= Helpers::e($srvKey) ?>">
                  <button class="btn btn-ghost btn-sm" type="submit" name="op" value="start">Start</button>
                  <button class="btn btn-ghost btn-sm" type="submit" name="op" value="restart">Restart</button>
                  <button class="btn btn-ghost btn-sm gm-danger-btn" type="submit" name="op" value="stop">Stop</button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="panel" style="margin-bottom:20px;">
        <div class="gm-head-row" style="margin-bottom:14px;">
          <div>
            <div class="rk-eyebrow">In-Game Live Bridge · npc/custom/astra_gm_bridge.txt</div>
            <h2 class="gm-h2">Live Reloads &amp; Global Broadcast</h2>
            <p class="gm-sub">
              NPC Bridge: <span class="gm-pill <?= $bridge['enabled'] ? 'on' : 'off' ?>"><?= $bridge['enabled'] ? 'ENABLED IN scripts_custom.conf' : ($bridge['installed'] ? 'INSTALLED (DISABLED)' : 'NOT INSTALLED') ?></span>
              &bull; Pending Queue: <strong><?= (int)$bridge['pending'] ?></strong>
            </p>
          </div>
          <form method="post">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
            <input type="hidden" name="tab" value="overview">
            <input type="hidden" name="action" value="install_bridge">
            <button class="btn-honey btn-honey-sm" type="submit"><?= $bridge['enabled'] ? 'Reinstall / Repair Bridge NPC' : 'Install &amp; Enable Bridge NPC' ?></button>
          </form>
        </div>

        <form method="post" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
          <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
          <input type="hidden" name="tab" value="overview">
          <input type="hidden" name="action" value="bridge_cmd">
          <?php foreach ([
            'reloadall' => 'Reset Reload All',
            'reloadscript' => '@reloadscript (NPCs)',
            'reloadbattleconf' => '@reloadbattleconf',
            'reloaditemdb' => '@reloaditemdb',
            'reloadmobdb' => '@reloadmobdb',
            'reloadmotd' => '@reloadmotd',
            'reloadatcommand' => '@reloadatcommand',
            'reloadskilldb' => '@reloadskilldb',
            'reloadquestdb' => '@reloadquestdb',
            'reloadbarterdb' => '@reloadbarterdb',
          ] as $rc => $rlbl): ?>
            <button class="btn <?= $rc === 'reloadall' ? 'btn-honey btn-honey-sm' : 'btn-ghost btn-sm' ?>" type="submit" name="bridge_cmd" value="<?= Helpers::e($rc) ?>"><?= Helpers::e($rlbl) ?></button>
          <?php endforeach; ?>
        </form>

        <form method="post" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:14px;">
          <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
          <input type="hidden" name="tab" value="overview">
          <input type="hidden" name="action" value="bridge_cmd">
          <label style="font-size:12px;font-weight:800;color:var(--ink-soft);">Path NPC:</label>
          <input class="input" style="flex:1;min-width:240px;" type="text" name="bridge_arg" placeholder="e.g. npc/custom/warper.txt" required>
          <button class="btn btn-ghost btn-sm" type="submit" name="bridge_cmd" value="reloadnpcfile">Reload NPC (@reloadnpcfile)</button>
          <button class="btn btn-ghost btn-sm gm-danger-btn" type="submit" name="bridge_cmd" value="unloadnpc" onclick="return confirm('Unload this NPC script from map-server?')">Unload NPC (@unloadnpc)</button>
        </form>

        <form method="post" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
          <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
          <input type="hidden" name="tab" value="overview">
          <input type="hidden" name="action" value="bridge_cmd">
          <input type="hidden" name="bridge_cmd" value="announce">
          <input class="input" style="flex:1;min-width:260px;" type="text" name="bridge_arg" placeholder="Broadcast global announcement to all online players in-game...">
          <button class="btn-honey btn-honey-sm" type="submit">Send Global Announce</button>
        </form>
      </div>

      <div class="grid-4" style="margin-bottom:20px;">
        <div class="fcard"><span class="fcard-badge">Live</span><h3><?= number_format($stats['online_players']) ?></h3><p>Online Players</p></div>
        <div class="fcard"><span class="fcard-badge">Accounts</span><h3><?= number_format($stats['total_accounts']) ?></h3><p><?= number_format($stats['gm_accounts']) ?> GM &bull; <?= number_format($stats['banned_accounts']) ?> Banned</p></div>
        <div class="fcard"><span class="fcard-badge">Characters</span><h3><?= number_format($stats['total_chars']) ?></h3><p><?= number_format($stats['active_vendings']) ?> Active Vendings</p></div>
        <div class="fcard"><span class="fcard-badge">Economy</span><h3><?= Helpers::formatZeny($stats['total_zeny']) ?>z</h3><p><?= number_format($stats['total_guilds']) ?> Guilds &bull; <?= number_format($stats['claimed_castles']) ?> Castles</p></div>
      </div>

      <div class="panel">
        <div class="rk-eyebrow">Live Roster</div>
        <h2 class="gm-h2" style="margin-bottom:14px;">Online Characters (<?= count($onlineChars) ?>)</h2>
        <div class="table-wrap">
          <table class="rk-table">
            <thead><tr><th>Character</th><th>Account (Group)</th><th>Class</th><th>Level</th><th>Zeny</th><th>Map</th><th>Quick Actions</th></tr></thead>
            <tbody>
              <?php if (empty($onlineChars)): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--ink-faint);padding:28px;">No players currently online.</td></tr>
              <?php else: foreach ($onlineChars as $oc): ?>
                <tr>
                  <td><strong><?= Helpers::e($oc['name']) ?></strong> <span style="color:var(--ink-faint);font-size:12px;">#<?= (int)$oc['char_id'] ?></span></td>
                  <td><?= Helpers::e($oc['userid']) ?> <span style="color:var(--ink-faint);">(Grp <?= (int)$oc['group_id'] ?>)</span></td>
                  <td><?= Helpers::e(Helpers::jobName((int)$oc['class'])) ?></td>
                  <td><?= (int)$oc['base_level'] ?> / <?= (int)$oc['job_level'] ?></td>
                  <td><?= number_format((int)$oc['zeny']) ?>z</td>
                  <td><code><?= Helpers::e($oc['last_map']) ?></code> (<?= (int)$oc['last_x'] ?>, <?= (int)$oc['last_y'] ?>)</td>
                  <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                      <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=characters&char_id=' . (int)$oc['char_id'])) ?>">Inspect</a>
                      <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=rewards&char=' . urlencode($oc['name']))) ?>">Mail</a>
                      <form method="post" style="display:inline;">
                        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="overview"><input type="hidden" name="action" value="warp_char"><input type="hidden" name="char_id" value="<?= (int)$oc['char_id'] ?>">
                        <button class="btn btn-ghost btn-sm" type="submit">Warp</button>
                      </form>
                      <form method="post" style="display:inline;">
                        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="overview"><input type="hidden" name="action" value="bridge_cmd"><input type="hidden" name="bridge_cmd" value="kick"><input type="hidden" name="bridge_arg" value="<?= Helpers::e($oc['name']) ?>">
                        <button class="btn btn-ghost btn-sm gm-danger-btn" type="submit" onclick="return confirm('Kick <?= Helpers::e($oc['name']) ?>?')">Kick</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($tab === 'accounts'):
      $aq = trim((string)($_GET['aq'] ?? ''));
      $af = (string)($_GET['af'] ?? 'all');
      $accounts = GmAdmin::searchAccounts($aq, $af);
      $ipBans = GmAdmin::listIpBans();
      $viewAccId = (int)($_GET['view_acc'] ?? 0);
      $viewAcc = $viewAccId > 0 ? GmAdmin::getAccountDetail($viewAccId) : null;
      $editAccId = (int)($_GET['edit_acc'] ?? 0);
      $editAcc = null;
      if ($editAccId > 0) {
          foreach ($accounts as $a) {
              if ((int)$a['account_id'] === $editAccId) { $editAcc = $a; break; }
          }
          if (!$editAcc) {
              $res = GmAdmin::searchAccounts((string)$editAccId, 'all', 5);
              foreach ($res as $a) if ((int)$a['account_id'] === $editAccId) { $editAcc = $a; break; }
          }
      }
    ?>
      <?php if ($viewAcc):
        $va = $viewAcc['account'];
        $vp = $viewAcc['points'];
        $vaBanned = ((int)$va['state'] !== 0 || (int)$va['unban_time'] > time());
      ?>
        <div class="panel" style="margin-bottom:20px;border-color:var(--accent);">
          <div class="gm-head-row" style="margin-bottom:14px;">
            <div>
              <div class="rk-eyebrow">Account Detail #<?= (int)$va['account_id'] ?> &bull; Group <?= (int)$va['group_id'] ?> &bull; <?= $vaBanned ? 'BANNED' : 'ACTIVE' ?></div>
              <h2 class="gm-h2"><?= Helpers::e($va['userid']) ?> <span style="font-size:14px;color:var(--ink-soft);">— <?= Helpers::e($va['email']) ?> &bull; Sex <?= Helpers::e($va['sex']) ?> &bull; Born <?= Helpers::e($va['birthdate'] ?? '—') ?></span></h2>
              <p class="gm-sub">Cash Points: <strong><?= number_format((int)$vp['cash']) ?></strong> &bull; Kafra Points: <strong><?= number_format((int)$vp['kafra']) ?></strong> &bull; Logins: <?= (int)$va['logincount'] ?> &bull; Last IP: <code><?= Helpers::e($va['last_ip'] ?: '—') ?></code></p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=accounts&edit_acc=' . (int)$va['account_id'])) ?>">Edit Account</a>
              <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=accounts')) ?>">Close</a>
            </div>
          </div>

          <div class="panel" style="background:var(--paper-3);margin-bottom:18px;padding:16px;">
            <div class="rk-eyebrow" style="margin-bottom:6px;">Quick Add Item to Storage / Cash / Kafra Points</div>
            <form method="post" class="gm-form-grid">
              <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
              <input type="hidden" name="tab" value="accounts">
              <input type="hidden" name="action" value="add_acc_item_or_points">
              <input type="hidden" name="account_id" value="<?= (int)$va['account_id'] ?>">
              <div class="field"><label class="rk-field-label">Storage Item ID (0 = Skip)</label><input class="input" type="number" name="item_id" min="0" value="0" placeholder="e.g. 501"></div>
              <div class="field"><label class="rk-field-label">Amount</label><input class="input" type="number" name="amount" min="1" max="30000" value="1"></div>
              <div class="field"><label class="rk-field-label">Refine (+0–20)</label><input class="input" type="number" name="refine" min="0" max="20" value="0"></div>
              <div class="field"><label class="rk-field-label">Card 1 (card0)</label><input class="input" type="number" name="card0" min="0" value="0"></div>
              <div class="field"><label class="rk-field-label">Card 2 (card1)</label><input class="input" type="number" name="card1" min="0" value="0"></div>
              <div class="field"><label class="rk-field-label">Card 3 (card2)</label><input class="input" type="number" name="card2" min="0" value="0"></div>
              <div class="field"><label class="rk-field-label">Card 4 (card3)</label><input class="input" type="number" name="card3" min="0" value="0"></div>
              <div class="field"><label class="rk-field-label">+Cash Points (#CASHPOINTS)</label><input class="input" type="number" name="cash_points" value="0"></div>
              <div class="field"><label class="rk-field-label">+Kafra Points (#KAFRAPOINTS)</label><input class="input" type="number" name="kafra_points" value="0"></div>
              <div style="grid-column:1/-1;"><button class="btn-honey btn-honey-sm" type="submit">Add to Account</button></div>
            </form>
          </div>

          <div class="grid-2" style="align-items:start;">
            <div>
              <h3 style="margin:0 0 10px;">Characters on Account (<?= count($viewAcc['chars']) ?>)</h3>
              <div class="table-wrap" style="max-height:320px;overflow:auto;">
                <table class="rk-table">
                  <thead><tr><th>Character</th><th>Class</th><th>Level</th><th>Zeny</th><th>Status</th><th></th></tr></thead>
                  <tbody>
                    <?php if (empty($viewAcc['chars'])): ?>
                      <tr><td colspan="6" style="text-align:center;color:var(--ink-faint);">No characters on this account.</td></tr>
                    <?php else: foreach ($viewAcc['chars'] as $vc): ?>
                      <tr>
                        <td><strong><?= Helpers::e($vc['name']) ?></strong> <span style="font-size:11px;color:var(--ink-faint);">#<?= (int)$vc['char_id'] ?></span></td>
                        <td><?= Helpers::e(Helpers::jobName((int)$vc['class'])) ?></td>
                        <td><?= (int)$vc['base_level'] ?> / <?= (int)$vc['job_level'] ?></td>
                        <td><?= number_format((int)$vc['zeny']) ?>z</td>
                        <td><span class="gm-pill <?= (int)$vc['online'] === 1 ? 'on' : '' ?>"><?= (int)$vc['online'] === 1 ? 'ONLINE' : 'OFF' ?></span></td>
                        <td><a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=characters&char_id=' . (int)$vc['char_id'])) ?>">Inspect</a></td>
                      </tr>
                    <?php endforeach; endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <div>
              <h3 style="margin:0 0 10px;">Account Storage Data (<?= count($viewAcc['storage']) ?>)</h3>
              <div class="table-wrap" style="max-height:320px;overflow:auto;">
                <table class="rk-table">
                  <thead><tr><th>Item</th><th>Qty</th><th>+Ref</th><th>Cards [1–4]</th><th>Del</th></tr></thead>
                  <tbody>
                    <?php if (empty($viewAcc['storage'])): ?>
                      <tr><td colspan="5" style="text-align:center;color:var(--ink-faint);">Empty storage.</td></tr>
                    <?php else: foreach ($viewAcc['storage'] as $vs):
                      $it = ItemMobDb::findItem((int)$vs['nameid']);
                    ?>
                      <tr>
                        <td>
                          <div style="display:flex;align-items:center;gap:8px;">
                            <img src="<?= Helpers::e(Helpers::itemSpriteUrl((int)$vs['nameid'])) ?>" alt="" style="width:24px;height:24px;image-rendering:pixelated;" onerror="this.style.display='none'">
                            <div><strong><?= Helpers::e($it['name'] ?? ('Item #' . $vs['nameid'])) ?></strong><div style="font-size:11px;color:var(--ink-faint);">#<?= (int)$vs['nameid'] ?></div></div>
                          </div>
                        </td>
                        <td><?= number_format((int)$vs['amount']) ?></td>
                        <td>+<?= (int)$vs['refine'] ?></td>
                        <td><?= $renderCards($vs) ?></td>
                        <td>
                          <form method="post" style="display:inline;">
                            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="accounts"><input type="hidden" name="action" value="delete_stor_item"><input type="hidden" name="stor_id" value="<?= (int)$vs['id'] ?>">
                            <button class="btn btn-ghost btn-sm gm-danger-btn" type="submit" onclick="return confirm('Delete from storage?')">Del</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($editAcc):
        $pts = GmAdmin::getAccountPoints((int)$editAcc['account_id']);
      ?>
        <div class="panel" style="margin-bottom:20px;border-color:var(--accent);">
          <div class="gm-head-row" style="margin-bottom:14px;">
            <div>
              <div class="rk-eyebrow">Editing Account #<?= (int)$editAcc['account_id'] ?></div>
              <h2 class="gm-h2"><?= Helpers::e($editAcc['userid']) ?></h2>
            </div>
            <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=accounts')) ?>">Close</a>
          </div>
          <form method="post" class="gm-form-grid">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
            <input type="hidden" name="tab" value="accounts">
            <input type="hidden" name="action" value="update_account">
            <input type="hidden" name="account_id" value="<?= (int)$editAcc['account_id'] ?>">
            <div class="field"><label class="rk-field-label">GM Group ID (0–99)</label><input class="input" type="number" name="group_id" min="0" max="99" value="<?= (int)$editAcc['group_id'] ?>"></div>
            <div class="field"><label class="rk-field-label">Email</label><input class="input" type="text" name="email" maxlength="39" value="<?= Helpers::e($editAcc['email']) ?>"></div>
            <div class="field"><label class="rk-field-label">Sex</label><select class="select" name="sex"><option value="M" <?= $editAcc['sex'] === 'M' ? 'selected' : '' ?>>Male (M)</option><option value="F" <?= $editAcc['sex'] === 'F' ? 'selected' : '' ?>>Female (F)</option></select></div>
            <div class="field"><label class="rk-field-label">Birthdate</label><input class="input" type="date" name="birthdate" value="<?= Helpers::e($editAcc['birthdate'] ?? '2000-01-01') ?>"></div>
            <div class="field"><label class="rk-field-label">Char Slots</label><input class="input" type="number" name="character_slots" min="1" max="27" value="<?= (int)$editAcc['character_slots'] ?>"></div>
            <div class="field"><label class="rk-field-label">VIP Action (Exp: <?= $editAcc['vip_time'] > time() ? date('Y-m-d', (int)$editAcc['vip_time']) : 'None' ?>)</label><select class="select" name="vip_op"><option value="keep">Keep Current</option><option value="add7">+7 Days VIP</option><option value="add30">+30 Days VIP</option><option value="clear">Clear VIP</option></select></div>
            <div class="field"><label class="rk-field-label">Banned ID</label><select class="select" name="ban_preset"><option value="keep">Keep Current</option><option value="unban">Normal / Unban</option><option value="24">1 Day (24h)</option><option value="72">3 Days (72h)</option><option value="168">7 Days (168h)</option><option value="perm">Permanent Ban</option></select></div>
            <div class="field"><label class="rk-field-label">Reset Password (Optional)</label><input class="input" type="password" name="new_password" placeholder="Leave blank to keep"></div>
            <div style="grid-column:1/-1;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
              <button class="btn-honey" type="submit">Save Account Changes</button>
              <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=accounts&view_acc=' . (int)$editAcc['account_id'])) ?>">View Detail &amp; Storage</a>
              <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=rewards&acc_id=' . (int)$editAcc['account_id'])) ?>">Points (Cash: <?= number_format($pts['cash']) ?> / Kafra: <?= number_format($pts['kafra']) ?>)</a>
            </div>
          </form>
        </div>
      <?php endif; ?>

      <div class="grid-2" style="margin-bottom:20px;align-items:start;">
        <div class="panel">
          <div class="rk-eyebrow">Create User</div>
          <h2 class="gm-h2" style="margin-bottom:14px;">New Account</h2>
          <form method="post" class="gm-form-grid">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
            <input type="hidden" name="tab" value="accounts">
            <input type="hidden" name="action" value="create_account">
            <div class="field"><label class="rk-field-label">Username</label><input class="input" type="text" name="userid" required minlength="4" maxlength="23"></div>
            <div class="field"><label class="rk-field-label">Password</label><input class="input" type="password" name="password" required minlength="4" maxlength="32"></div>
            <div class="field"><label class="rk-field-label">Email</label><input class="input" type="email" name="email" value="player@astraro.local"></div>
            <div class="field"><label class="rk-field-label">Group ID</label><input class="input" type="number" name="group_id" min="0" max="99" value="0"></div>
            <div class="field"><label class="rk-field-label">Sex</label><select class="select" name="sex"><option value="M">M</option><option value="F">F</option></select></div>
            <div class="field"><label class="rk-field-label">Slots</label><input class="input" type="number" name="character_slots" min="1" max="27" value="15"></div>
            <div style="grid-column:1/-1;"><button class="btn-honey btn-honey-sm" type="submit">Create Account</button></div>
          </form>
        </div>

        <div class="panel">
          <div class="rk-eyebrow">Firewall / IP Banlist</div>
          <h2 class="gm-h2" style="margin-bottom:14px;">IP Ban Control</h2>
          <form method="post" class="gm-form-grid" style="margin-bottom:14px;">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
            <input type="hidden" name="tab" value="accounts">
            <input type="hidden" name="action" value="add_ipban">
            <div class="field"><label class="rk-field-label">IP Pattern</label><input class="input" type="text" name="ip_pattern" placeholder="192.168.1.*" required></div>
            <div class="field"><label class="rk-field-label">Duration (Hours)</label><input class="input" type="number" name="hours" min="1" max="87600" value="24"></div>
            <div class="field" style="grid-column:1/-1;"><label class="rk-field-label">Reason</label><input class="input" type="text" name="reason" placeholder="Reason for IP ban"></div>
            <div style="grid-column:1/-1;"><button class="btn btn-ghost btn-sm gm-danger-btn" type="submit">Add IP Ban</button></div>
          </form>
          <div class="table-wrap" style="max-height:190px;overflow:auto;">
            <table class="rk-table">
              <thead><tr><th>IP Pattern</th><th>Expires</th><th>Reason</th><th></th></tr></thead>
              <tbody>
                <?php if (empty($ipBans)): ?>
                  <tr><td colspan="4" style="text-align:center;color:var(--ink-faint);">No active IP bans.</td></tr>
                <?php else: foreach ($ipBans as $ib): ?>
                  <tr>
                    <td><code><?= Helpers::e($ib['list']) ?></code></td>
                    <td style="font-size:12px;"><?= Helpers::e($ib['rtime']) ?></td>
                    <td style="font-size:12px;"><?= Helpers::e($ib['reason']) ?></td>
                    <td>
                      <form method="post"><input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="accounts"><input type="hidden" name="action" value="remove_ipban"><input type="hidden" name="ip_pattern" value="<?= Helpers::e($ib['list']) ?>"><input type="hidden" name="btime" value="<?= Helpers::e($ib['btime']) ?>"><button class="btn btn-ghost btn-sm" type="submit">Unban</button></form>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="panel">
        <div class="gm-head-row" style="margin-bottom:14px;">
          <div>
            <div class="rk-eyebrow">Directory</div>
            <h2 class="gm-h2">Accounts (<?= count($accounts) ?>)</h2>
          </div>
          <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <input type="hidden" name="tab" value="accounts">
            <input class="rk-search" style="width:230px;" type="search" name="aq" value="<?= Helpers::e($aq) ?>" placeholder="ID, username, email, IP...">
            <select class="rk-select" style="width:140px;" name="af" onchange="this.form.submit()">
              <option value="all" <?= $af === 'all' ? 'selected' : '' ?>>All</option>
              <option value="gm" <?= $af === 'gm' ? 'selected' : '' ?>>GM Only</option>
              <option value="banned" <?= $af === 'banned' ? 'selected' : '' ?>>Banned</option>
              <option value="vip" <?= $af === 'vip' ? 'selected' : '' ?>>VIP</option>
            </select>
            <button class="btn-honey btn-honey-sm" type="submit">Search</button>
          </form>
        </div>
        <div class="table-wrap">
          <table class="rk-table">
            <thead><tr><th>ID</th><th>Username</th><th>Group</th><th>Chars</th><th>Cash / Bank</th><th>Last IP / Login</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($accounts as $acc):
                $isBanned = ((int)$acc['state'] !== 0 || (int)$acc['unban_time'] > time());
              ?>
                <tr>
                  <td>#<?= (int)$acc['account_id'] ?></td>
                  <td><strong><?= Helpers::e($acc['userid']) ?></strong><div style="font-size:11.5px;color:var(--ink-faint);"><?= Helpers::e($acc['email']) ?> &bull; Born <?= Helpers::e($acc['birthdate'] ?? '—') ?></div></td>
                  <td><span class="gm-pill <?= (int)$acc['group_id'] >= 10 ? 'on' : '' ?>">Grp <?= (int)$acc['group_id'] ?></span></td>
                  <td><?= (int)$acc['char_count'] ?> / <?= (int)$acc['character_slots'] ?></td>
                  <td style="font-size:12px;"><strong><?= number_format((int)($acc['cash_points'] ?? 0)) ?></strong> Cash<div style="color:var(--ink-faint);"><?= number_format((int)($acc['bank_zeny'] ?? 0)) ?>z Bank</div></td>
                  <td style="font-size:12px;"><code><?= Helpers::e($acc['last_ip'] ?: '—') ?></code><div style="color:var(--ink-faint);"><?= Helpers::e($acc['lastlogin'] ?: 'Never') ?></div></td>
                  <td><span class="gm-pill <?= $isBanned ? 'off' : 'on' ?>"><?= $isBanned ? 'BANNED' : 'ACTIVE' ?></span></td>
                  <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                      <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=accounts&view_acc=' . (int)$acc['account_id'])) ?>">View</a>
                      <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=accounts&edit_acc=' . (int)$acc['account_id'])) ?>">Edit</a>
                      <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=characters&cq=' . (int)$acc['account_id'])) ?>">Chars</a>
                      <form method="post" style="display:inline;">
                        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                        <input type="hidden" name="tab" value="accounts">
                        <input type="hidden" name="action" value="ban_account">
                        <input type="hidden" name="account_id" value="<?= (int)$acc['account_id'] ?>">
                        <?php if ($isBanned): ?>
                          <input type="hidden" name="ban_mode" value="unban">
                          <button class="btn btn-ghost btn-sm" type="submit">Unban</button>
                        <?php else: ?>
                          <input type="hidden" name="ban_mode" value="perm">
                          <button class="btn btn-ghost btn-sm gm-danger-btn" type="submit" onclick="return confirm('Ban account <?= Helpers::e($acc['userid']) ?>?')">Ban</button>
                        <?php endif; ?>
                      </form>
                      <?php if ((int)$acc['account_id'] !== (int)$currentUser['account_id']): ?>
                        <form method="post" style="display:inline;">
                          <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                          <input type="hidden" name="tab" value="accounts">
                          <input type="hidden" name="action" value="delete_account">
                          <input type="hidden" name="account_id" value="<?= (int)$acc['account_id'] ?>">
                          <button class="btn btn-ghost btn-sm gm-danger-btn" type="submit" onclick="return confirm('PERMANENTLY delete account <?= Helpers::e($acc['userid']) ?> and all its characters?')">Delete</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($tab === 'characters'):
      $cq = trim((string)($_GET['cq'] ?? ''));
      $selCharId = (int)($_GET['char_id'] ?? 0);
      $charDetail = $selCharId > 0 ? GmAdmin::getCharacterDetail($selCharId) : null;
      $chars = GmAdmin::searchCharacters($cq);
      $jobList = Helpers::jobList();
    ?>
      <?php if ($charDetail):
        $ch = $charDetail['char'];
      ?>
        <div class="panel" style="margin-bottom:20px;border-color:var(--accent);">
          <div class="gm-head-row" style="margin-bottom:16px;">
            <div style="display:flex;align-items:center;gap:14px;">
              <img src="<?= Helpers::e(Helpers::baseUrl('chargen/character/' . rawurlencode($ch['name']))) ?>" alt="" style="width:52px;height:62px;object-fit:contain;image-rendering:pixelated;" onerror="this.style.display='none'">
              <div>
                <div class="rk-eyebrow">Character #<?= (int)$ch['char_id'] ?> · Account <?= Helpers::e($ch['userid']) ?> (#<?= (int)$ch['account_id'] ?>)</div>
                <h2 class="gm-h2"><?= Helpers::e($ch['name']) ?> <span style="font-size:15px;color:var(--accent-deep);">— <?= Helpers::e(Helpers::jobName((int)$ch['class'])) ?></span></h2>
              </div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=accounts&view_acc=' . (int)$ch['account_id'])) ?>">View Account</a>
              <form method="post" style="display:inline;">
                <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                <input type="hidden" name="tab" value="characters">
                <input type="hidden" name="action" value="warp_char">
                <input type="hidden" name="char_id" value="<?= (int)$ch['char_id'] ?>">
                <button class="btn btn-ghost btn-sm" type="submit">Warp Prontera</button>
              </form>
              <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=characters')) ?>">Close</a>
            </div>
          </div>

          <form method="post" class="gm-form-grid" style="margin-bottom:22px;">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
            <input type="hidden" name="tab" value="characters">
            <input type="hidden" name="action" value="update_char">
            <input type="hidden" name="char_id" value="<?= (int)$ch['char_id'] ?>">
            <div class="field">
              <label class="rk-field-label">Job Class</label>
              <select class="select" name="class">
                <?php if (!isset($jobList[(int)$ch['class']])): ?>
                  <option value="<?= (int)$ch['class'] ?>" selected>Job #<?= (int)$ch['class'] ?></option>
                <?php endif; ?>
                <?php foreach ($jobList as $jid => $jname): ?>
                  <option value="<?= (int)$jid ?>" <?= (int)$ch['class'] === (int)$jid ? 'selected' : '' ?>><?= Helpers::e($jname) ?> (<?= (int)$jid ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field"><label class="rk-field-label">Base Level</label><input class="input" type="number" name="base_level" value="<?= (int)$ch['base_level'] ?>"></div>
            <div class="field"><label class="rk-field-label">Job Level</label><input class="input" type="number" name="job_level" value="<?= (int)$ch['job_level'] ?>"></div>
            <div class="field"><label class="rk-field-label">Zeny</label><input class="input" type="number" name="zeny" value="<?= (int)$ch['zeny'] ?>"></div>
            <div class="field"><label class="rk-field-label">Status Pts</label><input class="input" type="number" name="status_point" value="<?= (int)$ch['status_point'] ?>"></div>
            <div class="field"><label class="rk-field-label">Skill Pts</label><input class="input" type="number" name="skill_point" value="<?= (int)$ch['skill_point'] ?>"></div>
            <div class="field"><label class="rk-field-label">STR</label><input class="input" type="number" name="str" value="<?= (int)$ch['str'] ?>"></div>
            <div class="field"><label class="rk-field-label">AGI</label><input class="input" type="number" name="agi" value="<?= (int)$ch['agi'] ?>"></div>
            <div class="field"><label class="rk-field-label">VIT</label><input class="input" type="number" name="vit" value="<?= (int)$ch['vit'] ?>"></div>
            <div class="field"><label class="rk-field-label">INT</label><input class="input" type="number" name="int" value="<?= (int)$ch['int'] ?>"></div>
            <div class="field"><label class="rk-field-label">DEX</label><input class="input" type="number" name="dex" value="<?= (int)$ch['dex'] ?>"></div>
            <div class="field"><label class="rk-field-label">LUK</label><input class="input" type="number" name="luk" value="<?= (int)$ch['luk'] ?>"></div>
            <div class="field"><label class="rk-field-label">Last Map</label><input class="input" type="text" name="last_map" value="<?= Helpers::e($ch['last_map']) ?>"></div>
            <div class="field"><label class="rk-field-label">Last X</label><input class="input" type="number" name="last_x" value="<?= (int)$ch['last_x'] ?>"></div>
            <div class="field"><label class="rk-field-label">Last Y</label><input class="input" type="number" name="last_y" value="<?= (int)$ch['last_y'] ?>"></div>
            <div style="grid-column:1/-1;"><button class="btn-honey" type="submit">Save Character Stats</button></div>
          </form>

          <div class="panel" style="background:var(--paper-3);margin-bottom:20px;padding:16px;">
            <div class="rk-eyebrow" style="margin-bottom:6px;">Direct Item Injection (Inventory / Account Storage)</div>
            <form method="post" class="gm-form-grid">
              <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
              <input type="hidden" name="tab" value="characters">
              <input type="hidden" name="char_id" value="<?= (int)$ch['char_id'] ?>">
              <input type="hidden" name="action" value="add_direct_item">
              <div class="field">
                <label class="rk-field-label">Destination</label>
                <select class="select" name="dest" onchange="this.form.target_id.value = this.value === 'storage' ? '<?= (int)$ch['account_id'] ?>' : '<?= (int)$ch['char_id'] ?>'">
                  <option value="inventory">Character Inventory (#<?= (int)$ch['char_id'] ?>)</option>
                  <option value="storage">Account Storage (#<?= (int)$ch['account_id'] ?>)</option>
                </select>
              </div>
              <input type="hidden" name="target_id" value="<?= (int)$ch['char_id'] ?>">
              <div class="field"><label class="rk-field-label">Item ID</label><input class="input" type="number" name="item_id" min="1" required placeholder="e.g. 501 or 1201"></div>
              <div class="field"><label class="rk-field-label">Amount</label><input class="input" type="number" name="amount" min="1" max="30000" value="1"></div>
              <div class="field"><label class="rk-field-label">Refine (+0–20)</label><input class="input" type="number" name="refine" min="0" max="20" value="0"></div>
              <div class="field"><label class="rk-field-label">Card 1 (card0)</label><input class="input" type="number" name="card0" min="0" value="0"></div>
              <div class="field"><label class="rk-field-label">Card 2 (card1)</label><input class="input" type="number" name="card1" min="0" value="0"></div>
              <div class="field"><label class="rk-field-label">Card 3 (card2)</label><input class="input" type="number" name="card2" min="0" value="0"></div>
              <div class="field"><label class="rk-field-label">Card 4 (card3)</label><input class="input" type="number" name="card3" min="0" value="0"></div>
              <div style="grid-column:1/-1;"><button class="btn-honey btn-honey-sm" type="submit">Add Item</button></div>
            </form>
          </div>

          <div class="grid-2" style="align-items:start;">
            <div>
              <h3 style="margin:0 0 10px;">Inventory (<?= count($charDetail['inventory']) ?>)</h3>
              <div class="table-wrap" style="max-height:360px;overflow:auto;">
                <table class="rk-table">
                  <thead><tr><th>Item</th><th>Qty</th><th>+Ref</th><th>Cards [1–4]</th><th>Del</th></tr></thead>
                  <tbody>
                    <?php if (empty($charDetail['inventory'])): ?>
                      <tr><td colspan="5" style="text-align:center;color:var(--ink-faint);">Empty inventory.</td></tr>
                    <?php else: foreach ($charDetail['inventory'] as $iv):
                      $it = ItemMobDb::findItem((int)$iv['nameid']);
                    ?>
                      <tr>
                        <td>
                          <div style="display:flex;align-items:center;gap:8px;">
                            <img src="<?= Helpers::e(Helpers::itemSpriteUrl((int)$iv['nameid'])) ?>" alt="" style="width:24px;height:24px;image-rendering:pixelated;" onerror="this.style.display='none'">
                            <div><strong><?= Helpers::e($it['name'] ?? ('Item #' . $iv['nameid'])) ?></strong><div style="font-size:11px;color:var(--ink-faint);">#<?= (int)$iv['nameid'] ?></div></div>
                          </div>
                        </td>
                        <td colspan="2">
                          <form method="post" style="display:flex;gap:4px;align-items:center;">
                            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="characters"><input type="hidden" name="char_id" value="<?= (int)$ch['char_id'] ?>"><input type="hidden" name="action" value="update_inv_item"><input type="hidden" name="inv_id" value="<?= (int)$iv['id'] ?>">
                            <input class="input" style="width:68px;padding:4px 6px;font-size:12px;" type="number" name="amount" value="<?= (int)$iv['amount'] ?>" min="1" max="30000">
                            <input class="input" style="width:48px;padding:4px 6px;font-size:12px;" type="number" name="refine" value="<?= (int)$iv['refine'] ?>" min="0" max="20">
                            <button class="btn btn-ghost btn-sm" type="submit">Save</button>
                          </form>
                        </td>
                        <td><?= $renderCards($iv) ?></td>
                        <td>
                          <form method="post" style="display:inline;">
                            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="characters"><input type="hidden" name="char_id" value="<?= (int)$ch['char_id'] ?>"><input type="hidden" name="action" value="delete_inv_item"><input type="hidden" name="inv_id" value="<?= (int)$iv['id'] ?>">
                            <button class="btn btn-ghost btn-sm gm-danger-btn" type="submit" onclick="return confirm('Delete this item?')">Del</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <div>
              <h3 style="margin:0 0 10px;">Account Storage (<?= count($charDetail['storage']) ?>)</h3>
              <div class="table-wrap" style="max-height:360px;overflow:auto;">
                <table class="rk-table">
                  <thead><tr><th>Item</th><th>Qty</th><th>+Ref</th><th>Cards [1–4]</th><th>Action</th></tr></thead>
                  <tbody>
                    <?php if (empty($charDetail['storage'])): ?>
                      <tr><td colspan="5" style="text-align:center;color:var(--ink-faint);">Empty storage.</td></tr>
                    <?php else: foreach ($charDetail['storage'] as $st):
                      $it = ItemMobDb::findItem((int)$st['nameid']);
                    ?>
                      <tr>
                        <td>
                          <div style="display:flex;align-items:center;gap:8px;">
                            <img src="<?= Helpers::e(Helpers::itemSpriteUrl((int)$st['nameid'])) ?>" alt="" style="width:24px;height:24px;image-rendering:pixelated;" onerror="this.style.display='none'">
                            <div><strong><?= Helpers::e($it['name'] ?? ('Item #' . $st['nameid'])) ?></strong><div style="font-size:11px;color:var(--ink-faint);">#<?= (int)$st['nameid'] ?></div></div>
                          </div>
                        </td>
                        <td><?= number_format((int)$st['amount']) ?></td>
                        <td>+<?= (int)$st['refine'] ?></td>
                        <td><?= $renderCards($st) ?></td>
                        <td>
                          <form method="post" style="display:inline;">
                            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="characters"><input type="hidden" name="char_id" value="<?= (int)$ch['char_id'] ?>"><input type="hidden" name="action" value="delete_stor_item"><input type="hidden" name="stor_id" value="<?= (int)$st['id'] ?>">
                            <button class="btn btn-ghost btn-sm gm-danger-btn" type="submit" onclick="return confirm('Delete from storage?')">Del</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="panel">
        <div class="gm-head-row" style="margin-bottom:14px;">
          <div>
            <div class="rk-eyebrow">Character Database</div>
            <h2 class="gm-h2">Characters (<?= count($chars) ?>)</h2>
          </div>
          <form method="get" style="display:flex;gap:8px;">
            <input type="hidden" name="tab" value="characters">
            <input class="rk-search" style="width:260px;" type="search" name="cq" value="<?= Helpers::e($cq) ?>" placeholder="Char name, ID, Account ID...">
            <button class="btn-honey btn-honey-sm" type="submit">Search</button>
          </form>
        </div>
        <div class="table-wrap">
          <table class="rk-table">
            <thead><tr><th>Character</th><th>Account</th><th>Class</th><th>Base / Job</th><th>Stats (S/A/V/I/D/L)</th><th>Zeny</th><th>Map</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($chars as $c): ?>
                <tr>
                  <td><strong><?= Helpers::e($c['name']) ?></strong> <span style="color:var(--ink-faint);font-size:12px;">#<?= (int)$c['char_id'] ?></span></td>
                  <td><?= Helpers::e($c['userid']) ?> <span style="color:var(--ink-faint);">#<?= (int)$c['account_id'] ?></span></td>
                  <td><?= Helpers::e(Helpers::jobName((int)$c['class'])) ?></td>
                  <td><?= (int)$c['base_level'] ?> / <?= (int)$c['job_level'] ?></td>
                  <td style="font-size:12px;white-space:nowrap;"><code><?= (int)$c['str'] ?>/<?= (int)$c['agi'] ?>/<?= (int)$c['vit'] ?>/<?= (int)$c['int'] ?>/<?= (int)$c['dex'] ?>/<?= (int)$c['luk'] ?></code></td>
                  <td><?= number_format((int)$c['zeny']) ?>z</td>
                  <td><code><?= Helpers::e($c['last_map']) ?></code> (<?= (int)$c['last_x'] ?>, <?= (int)$c['last_y'] ?>)</td>
                  <td><span class="gm-pill <?= (int)$c['online'] === 1 ? 'on' : '' ?>"><?= (int)$c['online'] === 1 ? 'ONLINE' : 'OFFLINE' ?></span></td>
                  <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                      <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=characters&char_id=' . (int)$c['char_id'])) ?>">Inspect &amp; Edit</a>
                      <form method="post" style="display:inline;">
                        <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
                        <input type="hidden" name="tab" value="characters">
                        <input type="hidden" name="action" value="delete_char">
                        <input type="hidden" name="char_id" value="<?= (int)$c['char_id'] ?>">
                        <button class="btn btn-ghost btn-sm gm-danger-btn" type="submit" onclick="return confirm('PERMANENTLY delete character <?= Helpers::e($c['name']) ?>?')">Delete</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($tab === 'rewards'):
      $prefChar = trim((string)($_GET['char'] ?? ''));
      $prefAcc = (int)($_GET['acc_id'] ?? 0);
      $curPts = $prefAcc > 0 ? GmAdmin::getAccountPoints($prefAcc) : ['cash' => 0, 'kafra' => 0];
    ?>
      <div class="grid-2" style="align-items:start;">
        <div class="panel">
          <div class="rk-eyebrow">RODEX Mailer &amp; Item Spawner</div>
          <h2 class="gm-h2" style="margin-bottom:14px;">Send In-Game Mail / Item / Zeny</h2>
          <form method="post" class="gm-form-grid">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
            <input type="hidden" name="tab" value="rewards">
            <input type="hidden" name="action" value="send_mail">
            <div class="field"><label class="rk-field-label">Recipient Mode</label><select class="select" name="target_mode"><option value="single">Single Character</option><option value="all_online">Broadcast All Online</option><option value="all_chars">Broadcast All Accounts</option></select></div>
            <div class="field"><label class="rk-field-label">Character Name / ID (for Single)</label><input class="input" type="text" name="target_input" value="<?= Helpers::e($prefChar) ?>" placeholder="Exact character name or ID"></div>
            <div class="field" style="grid-column:1/-1;"><label class="rk-field-label">Mail Title</label><input class="input" type="text" name="title" value="GM Gift" maxlength="39" required></div>
            <div class="field" style="grid-column:1/-1;"><label class="rk-field-label">Message</label><textarea class="input" name="body" rows="3" maxlength="499">Delivered via AstraRO GM Control Panel.</textarea></div>
            <div class="field"><label class="rk-field-label">Attach Zeny</label><input class="input" type="number" name="zeny" min="0" value="0"></div>
            <div class="field"><label class="rk-field-label">Attach Item ID (0 = None)</label><input class="input" type="number" name="item_id" min="0" value="0" placeholder="e.g. 501 or 4236"></div>
            <div class="field"><label class="rk-field-label">Item Amount</label><input class="input" type="number" name="amount" min="1" max="30000" value="1"></div>
            <div class="field"><label class="rk-field-label">Refine Level (+0–20)</label><input class="input" type="number" name="refine" min="0" max="20" value="0"></div>
            <div class="field"><label class="rk-field-label">Card 1 (card0)</label><input class="input" type="number" name="card0" min="0" value="0"></div>
            <div class="field"><label class="rk-field-label">Card 2 (card1)</label><input class="input" type="number" name="card1" min="0" value="0"></div>
            <div class="field"><label class="rk-field-label">Card 3 (card2)</label><input class="input" type="number" name="card2" min="0" value="0"></div>
            <div class="field"><label class="rk-field-label">Card 4 (card3)</label><input class="input" type="number" name="card3" min="0" value="0"></div>
            <div style="grid-column:1/-1;"><button class="btn-honey" type="submit" onclick="return confirm('Send RODEX mail now?')">Send RODEX Mail</button></div>
          </form>
        </div>

        <div class="panel">
          <div class="rk-eyebrow">Currency Variables (acc_reg_num)</div>
          <h2 class="gm-h2" style="margin-bottom:14px;">Cash Points &amp; Kafra Points</h2>
          <form method="post" class="gm-form-grid">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
            <input type="hidden" name="tab" value="rewards">
            <input type="hidden" name="action" value="adjust_points">
            <div class="field"><label class="rk-field-label">Account ID</label><input class="input" type="number" name="account_id" min="1" value="<?= $prefAcc > 0 ? $prefAcc : '' ?>" placeholder="e.g. 2000000" required></div>
            <div class="field"><label class="rk-field-label">Mode</label><select class="select" name="mode"><option value="add">Add (+) to Current</option><option value="set">Set Exact Value</option></select></div>
            <div class="field"><label class="rk-field-label">#CASHPOINTS (Current: <?= number_format($curPts['cash']) ?>)</label><input class="input" type="number" name="cash_points" value="0"></div>
            <div class="field"><label class="rk-field-label">#KAFRAPOINTS (Current: <?= number_format($curPts['kafra']) ?>)</label><input class="input" type="number" name="kafra_points" value="0"></div>
            <div style="grid-column:1/-1;"><button class="btn-honey" type="submit">Update Account Points</button></div>
          </form>
        </div>
      </div>

    <?php elseif ($tab === 'npc'):
      $loaders = GmAdmin::listScriptLoaders();
      $curLoader = (string)($_GET['loader'] ?? 'npc/scripts_custom.conf');
      if (!isset($loaders[$curLoader])) $curLoader = 'npc/scripts_custom.conf';
      $loaderEntries = GmAdmin::readScriptLoader($curLoader);
      $fileScope = (string)($_GET['fscope'] ?? 'npc');
      if (!in_array($fileScope, ['npc', 'db', 'conf'], true)) $fileScope = 'npc';
      $fq = trim((string)($_GET['fq'] ?? ''));
      $filesList = GmAdmin::listEditableFiles($fileScope, $fq);
      $editFileRel = (string)($_GET['file'] ?? $_POST['rel_path'] ?? '');
      $loadedFile = $editFileRel !== '' ? GmAdmin::readRootFile($editFileRel) : null;
    ?>
      <?php if ($loadedFile && $loadedFile['ok']): ?>
        <div class="panel" style="margin-bottom:20px;border-color:var(--accent);">
          <div class="gm-head-row" style="margin-bottom:12px;">
            <div>
              <div class="rk-eyebrow">Live Script &amp; DB Editor (.bak auto-backup)</div>
              <h2 class="gm-h2"><?= Helpers::e($loadedFile['rel']) ?></h2>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <?php if (str_starts_with($loadedFile['rel'], 'npc/')): ?>
                <form method="post" style="display:inline;">
                  <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="npc"><input type="hidden" name="action" value="bridge_cmd"><input type="hidden" name="bridge_cmd" value="reloadnpcfile"><input type="hidden" name="bridge_arg" value="<?= Helpers::e($loadedFile['rel']) ?>">
                  <button class="btn btn-ghost btn-sm" type="submit">@reloadnpcfile</button>
                </form>
              <?php endif; ?>
              <form method="post" style="display:inline;">
                <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="npc"><input type="hidden" name="action" value="bridge_cmd"><input type="hidden" name="bridge_cmd" value="reloadscript">
                <button class="btn btn-ghost btn-sm" type="submit">@reloadscript</button>
              </form>
              <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=npc&fscope=' . $fileScope . '&loader=' . urlencode($curLoader))) ?>">Close</a>
            </div>
          </div>
          <form method="post" class="gm-editor-form">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
            <input type="hidden" name="tab" value="npc">
            <input type="hidden" name="action" value="save_root_file">
            <input type="hidden" name="rel_path" value="<?= Helpers::e($loadedFile['rel']) ?>">
            <div class="field" style="width:100%;margin-bottom:12px;">
              <textarea class="input" name="file_content" rows="18" style="width:100%;font-family:monospace;font-size:12.5px;line-height:1.5;"><?= Helpers::e($loadedFile['content']) ?></textarea>
            </div>
            <button class="btn-honey" type="submit">Save File Changes</button>
          </form>
        </div>
      <?php endif; ?>

      <div class="grid-2" style="align-items:start;">
        <div class="panel">
          <div class="gm-head-row" style="margin-bottom:12px;">
            <div>
              <div class="rk-eyebrow">Script Registry</div>
              <h2 class="gm-h2">Toggle NPCs (<?= count($loaderEntries) ?>)</h2>
            </div>
            <form method="get" style="display:flex;gap:8px;">
              <input type="hidden" name="tab" value="npc">
              <select class="rk-select" style="width:240px;" name="loader" onchange="this.form.submit()">
                <?php foreach ($loaders as $lk => $ll): ?>
                  <option value="<?= Helpers::e($lk) ?>" <?= $curLoader === $lk ? 'selected' : '' ?>><?= Helpers::e($ll) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </div>
          <div class="table-wrap" style="max-height:460px;overflow:auto;">
            <table class="rk-table">
              <thead><tr><th>Script Path</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                <?php foreach ($loaderEntries as $le): ?>
                  <tr>
                    <td style="font-size:12.5px;"><code><?= Helpers::e($le['path']) ?></code></td>
                    <td><span class="gm-pill <?= $le['enabled'] ? 'on' : '' ?>"><?= $le['enabled'] ? 'ACTIVE' : 'DISABLED' ?></span></td>
                    <td>
                      <div style="display:flex;gap:6px;">
                        <form method="post" style="display:inline;">
                          <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="npc"><input type="hidden" name="action" value="toggle_script"><input type="hidden" name="loader_conf" value="<?= Helpers::e($curLoader) ?>"><input type="hidden" name="line_idx" value="<?= (int)$le['line'] ?>"><input type="hidden" name="enable" value="<?= $le['enabled'] ? '0' : '1' ?>">
                          <button class="btn btn-ghost btn-sm" type="submit"><?= $le['enabled'] ? 'Disable' : 'Enable' ?></button>
                        </form>
                        <?php if ($le['exists']): ?>
                          <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=npc&loader=' . urlencode($curLoader) . '&file=' . urlencode($le['path']))) ?>">Edit</a>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="panel">
          <div class="gm-head-row" style="margin-bottom:12px;">
            <div>
              <div class="rk-eyebrow">Emulator Explorer</div>
              <h2 class="gm-h2">Edit npc / db / conf Files</h2>
            </div>
            <form method="get" style="display:flex;gap:6px;flex-wrap:wrap;">
              <input type="hidden" name="tab" value="npc">
              <select class="rk-select" style="width:110px;" name="fscope" onchange="this.form.submit()">
                <option value="npc" <?= $fileScope === 'npc' ? 'selected' : '' ?>>npc/</option>
                <option value="db" <?= $fileScope === 'db' ? 'selected' : '' ?>>db/</option>
                <option value="conf" <?= $fileScope === 'conf' ? 'selected' : '' ?>>conf/</option>
              </select>
              <input class="rk-search" style="width:165px;" type="search" name="fq" value="<?= Helpers::e($fq) ?>" placeholder="Filter filename...">
              <button class="btn-honey btn-honey-sm" type="submit">Go</button>
            </form>
          </div>
          <div class="table-wrap" style="max-height:460px;overflow:auto;">
            <table class="rk-table">
              <thead><tr><th>File</th><th>Size</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($filesList as $fi): ?>
                  <tr>
                    <td style="font-size:12.5px;"><code><?= Helpers::e($fi['rel']) ?></code></td>
                    <td style="font-size:12px;color:var(--ink-faint);"><?= number_format($fi['size']) ?> B</td>
                    <td><a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=npc&fscope=' . $fileScope . '&fq=' . urlencode($fq) . '&file=' . urlencode($fi['rel']))) ?>">Edit</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    <?php elseif ($tab === 'config'):
      $battleSchema = GmAdmin::battleConfigSchema();
      $battleVals = GmAdmin::readEffectiveBattleConfig();
      $motdText = GmAdmin::readMotd();
      $webCfg = GmAdmin::readWebConfigValues();
      $confFiles = GmAdmin::listEditableFiles('conf');
      $selConf = (string)($_GET['cfile'] ?? $_POST['rel_path'] ?? 'conf/import/battle_conf.txt');
      $loadedConf = GmAdmin::readRootFile($selConf);
    ?>
      <div class="panel" style="margin-bottom:20px;">
        <div class="gm-head-row" style="margin-bottom:16px;">
          <div>
            <div class="rk-eyebrow">rAthena Emulator Overrides · conf/import/battle_conf.txt</div>
            <h2 class="gm-h2">Server Battle Rates &amp; Gameplay Rules</h2>
          </div>
          <form method="post">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="config"><input type="hidden" name="action" value="bridge_cmd"><input type="hidden" name="bridge_cmd" value="reloadbattleconf">
            <button class="btn btn-ghost btn-sm" type="submit">Apply Live (@reloadbattleconf)</button>
          </form>
        </div>
        <form method="post">
          <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
          <input type="hidden" name="tab" value="config">
          <input type="hidden" name="action" value="save_battle">
          <div class="gm-form-grid" style="grid-template-columns:repeat(4,minmax(0,1fr));margin-bottom:16px;">
            <?php foreach ($battleSchema as $f):
              $k = $f['key'];
              $v = (string)($battleVals[$k] ?? '');
            ?>
              <div class="field">
                <label class="rk-field-label" title="<?= Helpers::e($f['file'] . ' · ' . $f['hint']) ?>"><?= Helpers::e($f['label']) ?></label>
                <?php if ($f['type'] === 'yn'): ?>
                  <select class="select" name="<?= Helpers::e($k) ?>">
                    <option value="yes" <?= strtolower($v) === 'yes' ? 'selected' : '' ?>>yes</option>
                    <option value="no" <?= strtolower($v) !== 'yes' ? 'selected' : '' ?>>no</option>
                  </select>
                <?php else: ?>
                  <input class="input" type="number" name="<?= Helpers::e($k) ?>" value="<?= Helpers::e($v) ?>">
                <?php endif; ?>
                <span style="font-size:11px;color:var(--ink-faint);"><?= Helpers::e($f['hint']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="field" style="margin-bottom:16px;">
            <label class="rk-field-label">Extra Custom Battle Directives (key: value per line)</label>
            <textarea class="input" name="custom_lines" rows="3" placeholder="e.g. max_zeny: 1000000000"></textarea>
          </div>
          <button class="btn-honey" type="submit">Save conf/import/battle_conf.txt</button>
        </form>
      </div>

      <div class="panel" style="margin-bottom:20px;">
        <div class="gm-head-row" style="margin-bottom:14px;">
          <div>
            <div class="rk-eyebrow">All Server Configs (conf/ &bull; conf/import/ &bull; conf/battle/)</div>
            <h2 class="gm-h2">Raw Config Editor</h2>
          </div>
          <form method="get" style="display:flex;gap:8px;align-items:center;">
            <input type="hidden" name="tab" value="config">
            <select class="rk-select" style="width:320px;" name="cfile" onchange="this.form.submit()">
              <?php foreach ($confFiles as $cf): ?>
                <option value="<?= Helpers::e($cf['rel']) ?>" <?= $selConf === $cf['rel'] ? 'selected' : '' ?>><?= Helpers::e($cf['rel']) ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>
        <?php if ($loadedConf['ok']): ?>
          <form method="post" class="gm-editor-form">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="config"><input type="hidden" name="action" value="save_root_file"><input type="hidden" name="rel_path" value="<?= Helpers::e($loadedConf['rel']) ?>">
            <div class="field" style="width:100%;margin-bottom:12px;">
              <textarea class="input" name="file_content" rows="12" style="width:100%;font-family:monospace;font-size:12.5px;line-height:1.5;"><?= Helpers::e($loadedConf['content']) ?></textarea>
            </div>
            <button class="btn-honey btn-honey-sm" type="submit">Save <?= Helpers::e($loadedConf['rel']) ?></button>
          </form>
        <?php else: ?>
          <p style="color:var(--ink-faint);"><?= Helpers::e($loadedConf['error'] ?? 'Select a file.') ?></p>
        <?php endif; ?>
      </div>

      <div class="grid-2" style="align-items:start;">
        <div class="panel">
          <div class="gm-head-row" style="margin-bottom:14px;">
            <div>
              <div class="rk-eyebrow">In-Game Announcement · conf/motd.txt</div>
              <h2 class="gm-h2">Message of the Day (MOTD)</h2>
            </div>
            <form method="post">
              <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="config"><input type="hidden" name="action" value="bridge_cmd"><input type="hidden" name="bridge_cmd" value="reloadmotd">
              <button class="btn btn-ghost btn-sm" type="submit">@reloadmotd</button>
            </form>
          </div>
          <form method="post">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
            <input type="hidden" name="tab" value="config">
            <input type="hidden" name="action" value="save_motd">
            <div class="field" style="margin-bottom:14px;">
              <textarea class="input" name="motd" rows="9" style="font-family:monospace;"><?= Helpers::e($motdText) ?></textarea>
            </div>
            <button class="btn-honey" type="submit">Save MOTD</button>
          </form>
        </div>

        <div class="panel">
          <div class="rk-eyebrow">Web Portal &amp; Paths · config/config.php</div>
          <h2 class="gm-h2" style="margin-bottom:14px;">Website &amp; Emulator Path Settings</h2>
          <form method="post" class="gm-form-grid">
            <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>">
            <input type="hidden" name="tab" value="config">
            <input type="hidden" name="action" value="save_webcfg">
            <input type="hidden" name="HIDE_GM_RANKINGS_PRESENT" value="1">
            <div class="field" style="grid-column:1/-1;"><label class="rk-field-label">Emulator Root Path (RATHENA_ROOT)</label><input class="input" type="text" name="RATHENA_ROOT" value="<?= Helpers::e($webCfg['RATHENA_ROOT']) ?>" required></div>
            <div class="field" style="grid-column:1/-1;"><label class="rk-field-label">Client itemInfo.lua Path</label><input class="input" type="text" name="ITEMINFO_LUA_PATH" value="<?= Helpers::e($webCfg['ITEMINFO_LUA_PATH']) ?>"></div>
            <div class="field"><label class="rk-field-label">Site Name</label><input class="input" type="text" name="SITE_NAME" value="<?= Helpers::e($webCfg['SITE_NAME']) ?>"></div>
            <div class="field"><label class="rk-field-label">Episode Label</label><input class="input" type="text" name="SITE_EPISODE" value="<?= Helpers::e($webCfg['SITE_EPISODE']) ?>"></div>
            <div class="field"><label class="rk-field-label">Short Rates</label><input class="input" type="text" name="SITE_RATES_SHORT" value="<?= Helpers::e($webCfg['SITE_RATES_SHORT']) ?>"></div>
            <div class="field"><label class="rk-field-label">Max Level Label</label><input class="input" type="text" name="SITE_MAX_LEVEL" value="<?= Helpers::e($webCfg['SITE_MAX_LEVEL']) ?>"></div>
            <div class="field" style="grid-column:1/-1;"><label class="rk-field-label">Tagline</label><input class="input" type="text" name="SITE_TAGLINE" value="<?= Helpers::e($webCfg['SITE_TAGLINE']) ?>"></div>
            <div class="field" style="grid-column:1/-1;"><label class="rk-field-label">Discord URL</label><input class="input" type="text" name="DISCORD_URL" value="<?= Helpers::e($webCfg['DISCORD_URL']) ?>"></div>
            <div class="field"><label class="rk-field-label">Full Client URL</label><input class="input" type="text" name="DOWNLOAD_FULL_URL" value="<?= Helpers::e($webCfg['DOWNLOAD_FULL_URL']) ?>"></div>
            <div class="field"><label class="rk-field-label">Patch URL</label><input class="input" type="text" name="DOWNLOAD_PATCH_URL" value="<?= Helpers::e($webCfg['DOWNLOAD_PATCH_URL']) ?>"></div>
            <div class="field" style="grid-column:1/-1;">
              <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                <input type="checkbox" name="HIDE_GM_RANKINGS" value="1" <?= $webCfg['HIDE_GM_RANKINGS'] === '1' ? 'checked' : '' ?>>
                <span>Hide GM accounts (Group &ge; 10) from public Rankings &amp; Champions</span>
              </label>
            </div>
            <div style="grid-column:1/-1;"><button class="btn-honey" type="submit">Save Portal Config</button></div>
          </form>
        </div>
      </div>

    <?php elseif ($tab === 'woe'):
      $gq = trim((string)($_GET['gq'] ?? ''));
      $guilds = GmAdmin::listGuilds($gq);
      $castles = GmAdmin::listCastles();
    ?>
      <div class="panel" style="margin-bottom:20px;">
        <div class="gm-head-row" style="margin-bottom:14px;">
          <div>
            <div class="rk-eyebrow">War of Emperium Live &amp; Schedule</div>
            <h2 class="gm-h2">Live WoE Triggers &amp; Schedules</h2>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=npc&file=' . urlencode('npc/guild/agit_controller.txt'))) ?>">Edit FE Schedule</a>
            <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=npc&file=' . urlencode('npc/guild2/agit_start_se.txt'))) ?>">Edit SE Schedule</a>
            <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=npc&file=' . urlencode('npc/custom/woe_controller.txt'))) ?>">Edit Custom WoE Controller</a>
          </div>
        </div>
        <form method="post" style="display:flex;gap:8px;flex-wrap:wrap;">
          <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="woe"><input type="hidden" name="action" value="bridge_cmd">
          <button class="btn-honey btn-honey-sm" type="submit" name="bridge_cmd" value="agitstart">Start WoE FE (@agitstart)</button>
          <button class="btn btn-ghost btn-sm gm-danger-btn" type="submit" name="bridge_cmd" value="agitend">End WoE FE (@agitend)</button>
          <button class="btn-honey btn-honey-sm" type="submit" name="bridge_cmd" value="agitstart2">Start WoE SE (@agitstart2)</button>
          <button class="btn btn-ghost btn-sm gm-danger-btn" type="submit" name="bridge_cmd" value="agitend2">End WoE SE (@agitend2)</button>
          <button class="btn-honey btn-honey-sm" type="submit" name="bridge_cmd" value="agitstart3">Start WoE TE (@agitstart3)</button>
          <button class="btn btn-ghost btn-sm gm-danger-btn" type="submit" name="bridge_cmd" value="agitend3">End WoE TE (@agitend3)</button>
        </form>
      </div>

      <div class="panel" style="margin-bottom:20px;">
        <div class="rk-eyebrow">War of Emperium</div>
        <h2 class="gm-h2" style="margin-bottom:14px;">Castle Ownership &amp; Defense (<?= count($castles) ?>)</h2>
        <div class="table-wrap">
          <table class="rk-table">
            <thead><tr><th>Castle ID</th><th>Owner Guild</th><th>Guild ID</th><th>Economy</th><th>Defense</th><th>Save</th></tr></thead>
            <tbody>
              <?php if (empty($castles)): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--ink-faint);padding:26px;">No castle records in guild_castle yet.</td></tr>
              <?php else: foreach ($castles as $ca): ?>
                <tr>
                  <td><strong><?= Helpers::e(GmAdmin::castleName((int)$ca['castle_id'])) ?></strong> <span style="font-size:11.5px;color:var(--ink-faint);">#<?= (int)$ca['castle_id'] ?></span></td>
                  <td><?= $ca['guild_name'] ? Helpers::e($ca['guild_name']) . ' (' . Helpers::e($ca['master']) . ')' : '<span style="color:var(--ink-faint);">Unclaimed</span>' ?></td>
                  <td colspan="4">
                    <form method="post" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                      <input type="hidden" name="_csrf" value="<?= Helpers::e($csrf) ?>"><input type="hidden" name="tab" value="woe"><input type="hidden" name="action" value="update_castle"><input type="hidden" name="castle_id" value="<?= (int)$ca['castle_id'] ?>">
                      <input class="input" style="width:90px;padding:6px 8px;" type="number" name="guild_id" value="<?= (int)$ca['guild_id'] ?>" min="0" title="Guild ID (0 = clear)">
                      <input class="input" style="width:80px;padding:6px 8px;" type="number" name="economy" value="<?= (int)$ca['economy'] ?>" min="0" max="100" title="Economy">
                      <input class="input" style="width:80px;padding:6px 8px;" type="number" name="defense" value="<?= (int)$ca['defense'] ?>" min="0" max="100" title="Defense">
                      <button class="btn btn-ghost btn-sm" type="submit">Update</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="panel">
        <div class="gm-head-row" style="margin-bottom:14px;">
          <div><div class="rk-eyebrow">Guild Directory</div><h2 class="gm-h2">Guilds (<?= count($guilds) ?>)</h2></div>
          <form method="get" style="display:flex;gap:8px;">
            <input type="hidden" name="tab" value="woe">
            <input class="rk-search" style="width:230px;" type="search" name="gq" value="<?= Helpers::e($gq) ?>" placeholder="Guild name or master...">
            <button class="btn-honey btn-honey-sm" type="submit">Search</button>
          </form>
        </div>
        <div class="table-wrap">
          <table class="rk-table">
            <thead><tr><th>ID</th><th>Guild Name</th><th>Master</th><th>Level</th><th>Members</th><th>Castles</th><th>EXP</th></tr></thead>
            <tbody>
              <?php if (empty($guilds)): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--ink-faint);padding:26px;">No guilds found.</td></tr>
              <?php else: foreach ($guilds as $g): ?>
                <tr>
                  <td>#<?= (int)$g['guild_id'] ?></td>
                  <td><strong><?= Helpers::e($g['name']) ?></strong></td>
                  <td><?= Helpers::e($g['master']) ?></td>
                  <td>Lv. <?= (int)$g['guild_lv'] ?></td>
                  <td><?= (int)$g['member_count'] ?> / <?= (int)$g['max_member'] ?></td>
                  <td><?= (int)$g['castle_count'] ?></td>
                  <td><?= number_format((int)$g['exp']) ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($tab === 'rankings'):
      $rview = (string)($_GET['rview'] ?? 'pvp');
      if (!in_array($rview, ['pvp', 'mvp', 'zeny'], true)) $rview = 'pvp';
      $rq = trim((string)($_GET['rq'] ?? ''));
      if ($rview === 'pvp') {
          $rRows = GmAdmin::topPvp($rq, 50);
      } elseif ($rview === 'mvp') {
          $rRows = ServerData::rankings('mvp', $rq, 1, 50)['rows'];
      } else {
          $rRows = ServerData::rankings('zeny', $rq, 1, 50)['rows'];
      }
    ?>
      <div class="panel">
        <div class="gm-head-row" style="margin-bottom:14px;">
          <div>
            <div class="rk-eyebrow">Server Leaderboards &amp; Quick GM Inspection</div>
            <h2 class="gm-h2"><?= $rview === 'pvp' ? 'Top PvP / Fame Ladder' : ($rview === 'mvp' ? 'Top MVP Hunters' : 'Top Zeny Holders') ?></h2>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <a class="btn <?= $rview === 'pvp' ? 'btn-honey btn-honey-sm' : 'btn-ghost btn-sm' ?>" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=rankings&rview=pvp')) ?>">Top PvP / Fame</a>
            <a class="btn <?= $rview === 'mvp' ? 'btn-honey btn-honey-sm' : 'btn-ghost btn-sm' ?>" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=rankings&rview=mvp')) ?>">Top MVP</a>
            <a class="btn <?= $rview === 'zeny' ? 'btn-honey btn-honey-sm' : 'btn-ghost btn-sm' ?>" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=rankings&rview=zeny')) ?>">Top Zeny</a>
            <form method="get" style="display:flex;gap:8px;">
              <input type="hidden" name="tab" value="rankings">
              <input type="hidden" name="rview" value="<?= Helpers::e($rview) ?>">
              <input class="rk-search" style="width:200px;" type="search" name="rq" value="<?= Helpers::e($rq) ?>" placeholder="Character name...">
              <button class="btn-honey btn-honey-sm" type="submit">Filter</button>
            </form>
          </div>
        </div>
        <div class="table-wrap">
          <table class="rk-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Character</th>
                <th>Class</th>
                <th>Level</th>
                <th>Guild</th>
                <th><?= $rview === 'pvp' ? 'Fame / Points' : ($rview === 'mvp' ? 'MVP Kills / Last Kill' : 'Zeny') ?></th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($rRows)): ?>
                <tr><td colspan="8" style="text-align:center;color:var(--ink-faint);padding:26px;">No ranking records found.</td></tr>
              <?php else: foreach ($rRows as $idx => $rr): ?>
                <tr>
                  <td><strong>#<?= $idx + 1 ?></strong></td>
                  <td><strong><?= Helpers::e($rr['name']) ?></strong> <span style="color:var(--ink-faint);font-size:12px;">#<?= (int)$rr['char_id'] ?></span></td>
                  <td><?= Helpers::e(Helpers::jobName((int)$rr['class'])) ?></td>
                  <td><?= (int)$rr['base_level'] ?><?= isset($rr['job_level']) ? ' / ' . (int)$rr['job_level'] : '' ?></td>
                  <td><?= !empty($rr['guild_name']) ? Helpers::e($rr['guild_name']) : '<span style="color:var(--ink-faint);">—</span>' ?></td>
                  <td>
                    <?php if ($rview === 'pvp'): ?>
                      <strong><?= number_format((int)($rr['fame'] ?? 0)) ?></strong> <span style="font-size:11.5px;color:var(--ink-faint);">Fame</span>
                    <?php elseif ($rview === 'mvp'): ?>
                      <strong><?= number_format((int)($rr['mvp_kills'] ?? 0)) ?></strong> <span style="font-size:11.5px;color:var(--ink-faint);">kills (<?= Helpers::e($rr['last_mvp'] ?? '—') ?>)</span>
                    <?php else: ?>
                      <strong><?= number_format((int)($rr['zeny'] ?? 0)) ?>z</strong>
                    <?php endif; ?>
                  </td>
                  <td><span class="gm-pill <?= (int)$rr['online'] === 1 ? 'on' : '' ?>"><?= (int)$rr['online'] === 1 ? 'ONLINE' : 'OFFLINE' ?></span></td>
                  <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                      <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=characters&char_id=' . (int)$rr['char_id'])) ?>">Inspect</a>
                      <a class="btn btn-ghost btn-sm" href="<?= Helpers::e(Helpers::baseUrl('gm?tab=rewards&char=' . urlencode($rr['name']))) ?>">Mail</a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($tab === 'docs'):
      $docFiles = GmAdmin::listDocFiles();
      $curDoc = (string)($_GET['dfile'] ?? 'doc/atcommands.txt');
      $dq = trim((string)($_GET['dq'] ?? ''));
      $docData = GmAdmin::readDocFile($curDoc, $dq);
    ?>
      <div class="panel">
        <div class="gm-head-row" style="margin-bottom:14px;">
          <div>
            <div class="rk-eyebrow">rAthena Reference Library · <?= Helpers::e(RATHENA_ROOT . '/doc') ?></div>
            <h2 class="gm-h2">Emulator Documentation (<?= count($docFiles) ?> files)</h2>
          </div>
          <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <input type="hidden" name="tab" value="docs">
            <select class="rk-select" style="width:260px;" name="dfile" onchange="this.form.submit()">
              <?php foreach ($docFiles as $df): ?>
                <option value="<?= Helpers::e($df['rel']) ?>" <?= $curDoc === $df['rel'] ? 'selected' : '' ?>><?= Helpers::e($df['rel']) ?> (<?= round($df['size'] / 1024) ?> KB)</option>
              <?php endforeach; ?>
            </select>
            <input class="rk-search" style="width:230px;" type="search" name="dq" value="<?= Helpers::e($dq) ?>" placeholder="Search keyword inside doc...">
            <button class="btn-honey btn-honey-sm" type="submit">Search Doc</button>
          </form>
        </div>
        <?php if ($docData['ok']): ?>
          <p class="gm-sub" style="margin-bottom:10px;">Showing <?= $dq !== '' ? ('matches for "' . Helpers::e($dq) . '"') : 'first 350 lines' ?> of <?= number_format($docData['total_lines']) ?> total lines in <code><?= Helpers::e($curDoc) ?></code></p>
          <pre style="background:var(--paper-3);border:1px solid var(--line-strong);border-radius:12px;padding:16px;max-height:580px;overflow:auto;font-size:12.5px;line-height:1.5;color:var(--ink);white-space:pre-wrap;"><?= Helpers::e($docData['text']) ?></pre>
        <?php else: ?>
          <p style="color:var(--ink-faint);"><?= Helpers::e($docData['error'] ?? 'Could not load documentation.') ?></p>
        <?php endif; ?>
      </div>

    <?php elseif ($tab === 'logs'):
      $logType = (string)($_GET['ltype'] ?? 'gm_panel');
      $lq = trim((string)($_GET['lq'] ?? ''));
      $logRows = GmAdmin::getLogs($logType, $lq);
    ?>
      <div class="panel">
        <div class="gm-head-row" style="margin-bottom:16px;">
          <div>
            <div class="rk-eyebrow">Telemetry &amp; Security</div>
            <h2 class="gm-h2">Server &amp; GM Logs</h2>
          </div>
          <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <input type="hidden" name="tab" value="logs">
            <select class="rk-select" style="width:185px;" name="ltype" onchange="this.form.submit()">
              <option value="gm_panel" <?= $logType === 'gm_panel' ? 'selected' : '' ?>>Web GM Audit</option>
              <option value="bridge_queue" <?= $logType === 'bridge_queue' ? 'selected' : '' ?>>Live Bridge Queue</option>
              <option value="atcommand" <?= $logType === 'atcommand' ? 'selected' : '' ?>>@atcommand Log</option>
              <option value="pick" <?= $logType === 'pick' ? 'selected' : '' ?>>Item Pick Log</option>
              <option value="zeny" <?= $logType === 'zeny' ? 'selected' : '' ?>>Zeny Flow Log</option>
              <option value="cash" <?= $logType === 'cash' ? 'selected' : '' ?>>Cash Points Log</option>
              <option value="mvp" <?= $logType === 'mvp' ? 'selected' : '' ?>>MVP Kill Log</option>
              <option value="login" <?= $logType === 'login' ? 'selected' : '' ?>>Login Log</option>
              <option value="chat" <?= $logType === 'chat' ? 'selected' : '' ?>>Chat Log</option>
            </select>
            <input class="rk-search" style="width:220px;" type="search" name="lq" value="<?= Helpers::e($lq) ?>" placeholder="Filter keyword...">
            <button class="btn-honey btn-honey-sm" type="submit">Filter</button>
          </form>
        </div>
        <div class="table-wrap">
          <table class="rk-table">
            <thead>
              <?php if ($logType === 'gm_panel'): ?>
                <tr><th>Time</th><th>GM User</th><th>Action</th><th>Details</th><th>IP</th></tr>
              <?php else: ?>
                <tr><th>Time</th><th>Character / User</th><th>Map / IP</th><th>Details</th></tr>
              <?php endif; ?>
            </thead>
            <tbody>
              <?php if (empty($logRows)): ?>
                <tr><td colspan="5" style="text-align:center;color:var(--ink-faint);padding:28px;">No log entries found.</td></tr>
              <?php elseif ($logType === 'gm_panel'): ?>
                <?php foreach ($logRows as $lr): ?>
                <tr>
                  <td style="font-size:12px;white-space:nowrap;"><?= Helpers::e($lr['time'] ?? '') ?></td>
                  <td><strong><?= Helpers::e($lr['userid'] ?? '') ?></strong></td>
                  <td><span class="gm-pill on"><?= Helpers::e($lr['action'] ?? '') ?></span></td>
                  <td><?= Helpers::e($lr['detail'] ?? '') ?></td>
                  <td><code><?= Helpers::e($lr['ip'] ?? '') ?></code></td>
                </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <?php foreach ($logRows as $lr): ?>
                <tr>
                  <td style="font-size:12px;white-space:nowrap;"><?= Helpers::e($lr['t'] ?? '') ?></td>
                  <td><strong><?= Helpers::e($lr['who'] ?? '') ?></strong></td>
                  <td><code><?= Helpers::e($lr['map'] ?? '') ?></code></td>
                  <td><?= Helpers::e($lr['detail'] ?? '') ?></td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
  </section>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
