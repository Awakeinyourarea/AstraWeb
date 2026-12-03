<?php
declare(strict_types=1);

namespace App;

use PDO;

/**
 * Backend operations for the GM / Admin Server Control Panel (/gm).
 */
final class GmAdmin
{
    public static function isGm(?array $user): bool
    {
        $min = defined('GM_MIN_GROUP_ID') ? (int)GM_MIN_GROUP_ID : 99;
        return $user !== null && (int)($user['group_id'] ?? 0) >= $min && (int)($user['state'] ?? 0) === 0;
    }

    public static function auditLog(array $gmUser, string $action, string $detail): void
    {
        $dir = STORAGE_PATH . '/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $entry = [
            'time' => date('Y-m-d H:i:s'),
            'account_id' => (int)($gmUser['account_id'] ?? 0),
            'userid' => (string)($gmUser['userid'] ?? 'unknown'),
            'ip' => (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
            'action' => $action,
            'detail' => $detail,
        ];
        @file_put_contents($dir . '/gm_panel.jsonl', json_encode($entry, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);
    }

    public static function livePortAndProcessStatus(): array
    {
        $ports = [
            'login' => defined('PORT_LOGIN') ? (int)PORT_LOGIN : 6900,
            'char'  => defined('PORT_CHAR') ? (int)PORT_CHAR : 6121,
            'map'   => defined('PORT_MAP') ? (int)PORT_MAP : 5121,
        ];
        $status = [];
        foreach ($ports as $k => $port) {
            $errno = 0;
            $errstr = '';
            $fp = @fsockopen(SERVER_HOST, $port, $errno, $errstr, 0.25);
            if ($fp) {
                fclose($fp);
                $status[$k] = ['port' => $port, 'online' => true, 'pid' => null];
            } else {
                $status[$k] = ['port' => $port, 'online' => false, 'pid' => null];
            }
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $exeMap = ['login' => 'login-server.exe', 'char' => 'char-server.exe', 'map' => 'map-server.exe'];
            $out = [];
            @exec('tasklist /FI "IMAGENAME eq *-server.exe" /FO CSV /NH 2>NUL', $out);
            foreach ($out as $line) {
                $cols = str_getcsv($line);
                if (count($cols) >= 2) {
                    $name = strtolower(trim($cols[0]));
                    $pid = (int)trim($cols[1]);
                    foreach ($exeMap as $k => $exe) {
                        if ($name === $exe) {
                            $status[$k]['pid'] = $pid;
                        }
                    }
                }
            }
        }

        $mysqlOk = false;
        try {
            Database::connection()->query('SELECT 1');
            $mysqlOk = true;
        } catch (\Throwable $e) {
            $mysqlOk = false;
        }
        $status['mysql'] = ['port' => defined('DB_PORT') ? (int)DB_PORT : 3306, 'online' => $mysqlOk, 'pid' => null];
        $status['emulator_root'] = RATHENA_ROOT;
        $status['emulator_exists'] = is_dir(RATHENA_ROOT) && is_file(RATHENA_ROOT . '/login-server.exe');
        return $status;
    }

    public static function controlServer(string $target, string $op): array
    {
        if (!in_array($target, ['all', 'login', 'char', 'map'], true) || !in_array($op, ['start', 'stop', 'restart'], true)) {
            return ['ok' => false, 'error' => 'Invalid server control target or operation.'];
        }
        if (PHP_OS_FAMILY !== 'Windows') {
            return ['ok' => false, 'error' => 'Process control is configured for Windows hosts only.'];
        }
        if (!is_dir(RATHENA_ROOT)) {
            return ['ok' => false, 'error' => 'Emulator directory not found: ' . RATHENA_ROOT];
        }

        $exes = [
            'login' => 'login-server.exe',
            'char'  => 'char-server.exe',
            'map'   => 'map-server.exe',
        ];
        $targets = ($target === 'all') ? ['login', 'char', 'map'] : [$target];

        if ($op === 'stop' || $op === 'restart') {
            foreach (array_reverse($targets) as $t) {
                @exec('taskkill /IM ' . escapeshellarg($exes[$t]) . ' /F 2>NUL');
            }
            if ($op === 'restart') {
                usleep(600000);
            }
        }

        if ($op === 'start' || $op === 'restart') {
            $rootWin = str_replace('/', '\\', RATHENA_ROOT);
            foreach ($targets as $t) {
                $exePath = $rootWin . '\\' . $exes[$t];
                if (!is_file($exePath)) {
                    return ['ok' => false, 'error' => "Executable not found: {$exePath}"];
                }
                $cmd = 'cmd /C start "" /D ' . escapeshellarg($rootWin) . ' /MIN ' . escapeshellarg($exePath);
                @pclose(@popen($cmd, 'r'));
                usleep(250000);
            }
        }

        @unlink(STORAGE_PATH . '/cache/ports_status.json');
        return ['ok' => true, 'message' => strtoupper($op) . ' command issued for ' . strtoupper($target) . ' server(s).'];
    }

    public static function clearWebCache(): array
    {
        $removed = 0;
        $cacheDir = STORAGE_PATH . '/cache';
        foreach (glob($cacheDir . '/*.json') ?: [] as $f) {
            if (@unlink($f)) {
                $removed++;
            }
        }
        foreach (glob($cacheDir . '/sprites/*.png') ?: [] as $f) {
            if (@unlink($f)) {
                $removed++;
            }
        }
        return ['ok' => true, 'message' => "Cleared {$removed} cached file(s). Database caches will regenerate automatically."];
    }

    public static function overviewStats(): array
    {
        $pdo = Database::connection();
        $row = $pdo->query(
            'SELECT
                (SELECT COUNT(*) FROM `char` WHERE online = 1) AS online_players,
                (SELECT COUNT(*) FROM login) AS total_accounts,
                (SELECT COUNT(*) FROM login WHERE state != 0) AS banned_accounts,
                (SELECT COUNT(*) FROM login WHERE group_id >= 10) AS gm_accounts,
                (SELECT COUNT(*) FROM `char` WHERE delete_date = 0) AS total_chars,
                (SELECT COALESCE(SUM(zeny), 0) FROM `char` WHERE delete_date = 0) AS total_zeny,
                (SELECT COUNT(*) FROM vendings) AS active_vendings,
                (SELECT COUNT(*) FROM guild) AS total_guilds,
                (SELECT COUNT(*) FROM guild_castle WHERE guild_id > 0) AS claimed_castles,
                (SELECT COUNT(*) FROM ipbanlist WHERE rtime > NOW()) AS active_ip_bans'
        )->fetch() ?: [];

        return array_map(static fn($v) => (int)$v, $row);
    }

    public static function onlinePlayers(): array
    {
        $pdo = Database::connection();
        return $pdo->query(
            'SELECT c.char_id, c.account_id, c.name, c.class, c.base_level, c.job_level, c.zeny,
                    c.last_map, c.last_x, c.last_y, l.userid, l.group_id, l.last_ip
             FROM `char` c
             INNER JOIN login l ON l.account_id = c.account_id
             WHERE c.online = 1 AND c.delete_date = 0
             ORDER BY c.base_level DESC, c.name ASC
             LIMIT 100'
        )->fetchAll() ?: [];
    }

    public static function searchAccounts(string $q = '', string $filter = 'all', int $limit = 60): array
    {
        $pdo = Database::connection();
        $where = ['1=1'];
        $params = [];
        $q = trim($q);
        if ($q !== '') {
            if (ctype_digit($q)) {
                $where[] = '(l.account_id = ? OR l.userid LIKE ? OR l.last_ip LIKE ?)';
                $params[] = (int)$q;
                $params[] = "%{$q}%";
                $params[] = "%{$q}%";
            } else {
                $where[] = '(l.userid LIKE ? OR l.email LIKE ? OR l.last_ip LIKE ?)';
                $params[] = "%{$q}%";
                $params[] = "%{$q}%";
                $params[] = "%{$q}%";
            }
        }
        if ($filter === 'gm') {
            $where[] = 'l.group_id > 0';
        } elseif ($filter === 'banned') {
            $where[] = '(l.state != 0 OR l.unban_time > UNIX_TIMESTAMP())';
        } elseif ($filter === 'vip') {
            $where[] = 'l.vip_time > UNIX_TIMESTAMP()';
        }
        $sql = "SELECT l.account_id, l.userid, l.sex, l.email, l.birthdate, l.group_id, l.state, l.unban_time,
                       l.logincount, l.lastlogin, l.last_ip, l.character_slots, l.vip_time,
                       (SELECT COUNT(*) FROM `char` c WHERE c.account_id = l.account_id AND c.delete_date = 0) AS char_count,
                       COALESCE((SELECT value FROM acc_reg_num r WHERE r.account_id = l.account_id AND r.`key` = '#CASHPOINTS' AND r.`index` = 0 LIMIT 1), 0) AS cash_points,
                       COALESCE((SELECT value FROM acc_reg_num r WHERE r.account_id = l.account_id AND r.`key` = '#BANKVAULT' AND r.`index` = 0 LIMIT 1), 0) AS bank_zeny
                FROM login l
                WHERE " . implode(' AND ', $where) . '
                ORDER BY l.account_id DESC
                LIMIT ' . max(1, min(150, $limit));
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public static function createAccount(string $userid, string $password, string $email, string $sex, int $groupId, int $slots = 15): array
    {
        $userid = trim($userid);
        $email = trim($email) ?: 'gm@astraro.local';
        $sex = in_array($sex, ['M', 'F'], true) ? $sex : 'M';
        $groupId = max(0, min(99, $groupId));
        $slots = max(1, min(27, $slots));

        if (!preg_match('/^[A-Za-z0-9_]{4,23}$/', $userid)) {
            return ['ok' => false, 'error' => 'Username must be 4–23 characters (A-Z, 0-9, _).'];
        }
        if (strlen($password) < 4 || strlen($password) > 32) {
            return ['ok' => false, 'error' => 'Password must be 4–32 characters.'];
        }
        $pdo = Database::connection();
        $chk = $pdo->prepare('SELECT account_id FROM login WHERE userid = ? LIMIT 1');
        $chk->execute([$userid]);
        if ($chk->fetch()) {
            return ['ok' => false, 'error' => "Account '{$userid}' already exists."];
        }
        $stmt = $pdo->prepare(
            'INSERT INTO login (userid, user_pass, sex, email, group_id, state, last_ip, birthdate, character_slots)
             VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?)'
        );
        $stmt->execute([
            $userid,
            Auth::hashPassword($password),
            $sex,
            substr($email, 0, 39),
            $groupId,
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            '2000-01-01',
            $slots,
        ]);
        return ['ok' => true, 'message' => "Created account '{$userid}' (ID #" . $pdo->lastInsertId() . ", Group {$groupId})."];
    }

    public static function updateAccount(int $accountId, int $groupId, string $email, string $sex, int $slots, string $newPass, string $vipOp, string $birthdate = '', string $banPreset = 'keep'): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT account_id, userid, vip_time, state, unban_time, birthdate FROM login WHERE account_id = ? LIMIT 1');
        $stmt->execute([$accountId]);
        $acc = $stmt->fetch();
        if (!$acc) {
            return ['ok' => false, 'error' => "Account #{$accountId} not found."];
        }

        $groupId = max(0, min(99, $groupId));
        $slots = max(1, min(27, $slots));
        $sex = in_array($sex, ['M', 'F'], true) ? $sex : 'M';
        $email = substr(trim($email) ?: 'a@a.com', 0, 39);
        $bdate = preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($birthdate)) ? trim($birthdate) : (string)($acc['birthdate'] ?? '2000-01-01');

        $vipTime = (int)$acc['vip_time'];
        if ($vipOp === 'add7') {
            $vipTime = max(time(), $vipTime) + 7 * 86400;
        } elseif ($vipOp === 'add30') {
            $vipTime = max(time(), $vipTime) + 30 * 86400;
        } elseif ($vipOp === 'clear') {
            $vipTime = 0;
        }

        $state = (int)$acc['state'];
        $unbanTime = (int)$acc['unban_time'];
        if ($banPreset === 'unban') {
            $state = 0;
            $unbanTime = 0;
        } elseif ($banPreset === '24' || $banPreset === '72' || $banPreset === '168') {
            $state = 0;
            $unbanTime = time() + ((int)$banPreset * 3600);
        } elseif ($banPreset === 'perm') {
            $state = 5;
            $unbanTime = 0;
        }

        if ($newPass !== '') {
            if (strlen($newPass) < 4 || strlen($newPass) > 32) {
                return ['ok' => false, 'error' => 'New password must be 4–32 characters.'];
            }
            $upd = $pdo->prepare('UPDATE login SET group_id = ?, email = ?, sex = ?, birthdate = ?, character_slots = ?, vip_time = ?, state = ?, unban_time = ?, user_pass = ? WHERE account_id = ?');
            $upd->execute([$groupId, $email, $sex, $bdate, $slots, $vipTime, $state, $unbanTime, Auth::hashPassword($newPass), $accountId]);
        } else {
            $upd = $pdo->prepare('UPDATE login SET group_id = ?, email = ?, sex = ?, birthdate = ?, character_slots = ?, vip_time = ?, state = ?, unban_time = ? WHERE account_id = ?');
            $upd->execute([$groupId, $email, $sex, $bdate, $slots, $vipTime, $state, $unbanTime, $accountId]);
        }
        return ['ok' => true, 'message' => "Updated account {$acc['userid']} (#{$accountId})."];
    }

    public static function getAccountDetail(int $accountId): ?array
    {
        $pdo = Database::connection();
        $st = $pdo->prepare('SELECT account_id, userid, sex, email, birthdate, group_id, state, unban_time, logincount, lastlogin, last_ip, character_slots, vip_time FROM login WHERE account_id = ? LIMIT 1');
        $st->execute([$accountId]);
        $acc = $st->fetch();
        if (!$acc) return null;

        $chars = $pdo->prepare('SELECT char_id, name, class, base_level, job_level, zeny, last_map, last_x, last_y, online FROM `char` WHERE account_id = ? AND delete_date = 0 ORDER BY char_num ASC, char_id ASC');
        $chars->execute([$accountId]);
        $stor = $pdo->prepare('SELECT id, nameid, amount, refine, card0, card1, card2, card3 FROM storage WHERE account_id = ? ORDER BY id ASC LIMIT 300');
        $stor->execute([$accountId]);

        return [
            'account' => $acc,
            'points' => self::getAccountPoints($accountId),
            'chars' => $chars->fetchAll() ?: [],
            'storage' => $stor->fetchAll() ?: [],
        ];
    }

    public static function deleteAccount(int $accountId, int $selfAccountId): array
    {
        if ($accountId === $selfAccountId) {
            return ['ok' => false, 'error' => 'Cannot delete your currently logged-in GM account.'];
        }
        $pdo = Database::connection();
        $st = $pdo->prepare('SELECT account_id, userid FROM login WHERE account_id = ? LIMIT 1');
        $st->execute([$accountId]);
        $acc = $st->fetch();
        if (!$acc) return ['ok' => false, 'error' => "Account #{$accountId} not found."];

        $pdo->beginTransaction();
        try {
            $cids = $pdo->prepare('SELECT char_id FROM `char` WHERE account_id = ?');
            $cids->execute([$accountId]);
            foreach ($cids->fetchAll(PDO::FETCH_COLUMN) as $cid) {
                $pdo->prepare('DELETE FROM inventory WHERE char_id = ?')->execute([(int)$cid]);
                $pdo->prepare('DELETE FROM skill WHERE char_id = ?')->execute([(int)$cid]);
            }
            $pdo->prepare('DELETE FROM `char` WHERE account_id = ?')->execute([$accountId]);
            $pdo->prepare('DELETE FROM storage WHERE account_id = ?')->execute([$accountId]);
            $pdo->prepare('DELETE FROM acc_reg_num WHERE account_id = ?')->execute([$accountId]);
            $pdo->prepare('DELETE FROM acc_reg_str WHERE account_id = ?')->execute([$accountId]);
            $pdo->prepare('DELETE FROM login WHERE account_id = ? LIMIT 1')->execute([$accountId]);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Delete failed: ' . $e->getMessage()];
        }
        return ['ok' => true, 'message' => "Deleted account {$acc['userid']} (#{$accountId}) and its characters."];
    }

    public static function banAccount(int $accountId, string $mode, int $hours = 0): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT account_id, userid FROM login WHERE account_id = ? LIMIT 1');
        $stmt->execute([$accountId]);
        $acc = $stmt->fetch();
        if (!$acc) {
            return ['ok' => false, 'error' => "Account #{$accountId} not found."];
        }
        if ($mode === 'unban') {
            $pdo->prepare('UPDATE login SET state = 0, unban_time = 0 WHERE account_id = ?')->execute([$accountId]);
            return ['ok' => true, 'message' => "Unbanned account {$acc['userid']} (#{$accountId})."];
        }
        if ($mode === 'temp' && $hours > 0) {
            $unbanTs = time() + ($hours * 3600);
            $pdo->prepare('UPDATE login SET state = 0, unban_time = ? WHERE account_id = ?')->execute([$unbanTs, $accountId]);
            $pdo->prepare('UPDATE `char` SET online = 0 WHERE account_id = ?')->execute([$accountId]);
            return ['ok' => true, 'message' => "Temporarily banned {$acc['userid']} for {$hours}h."];
        }
        $pdo->prepare('UPDATE login SET state = 5, unban_time = 0 WHERE account_id = ?')->execute([$accountId]);
        $pdo->prepare('UPDATE `char` SET online = 0 WHERE account_id = ?')->execute([$accountId]);
        return ['ok' => true, 'message' => "Permanently banned account {$acc['userid']} (#{$accountId})."];
    }

    public static function listIpBans(): array
    {
        $pdo = Database::connection();
        return $pdo->query('SELECT list, btime, rtime, reason FROM ipbanlist ORDER BY btime DESC LIMIT 100')->fetchAll() ?: [];
    }

    public static function addIpBan(string $ipPattern, int $hours, string $reason): array
    {
        $ipPattern = trim($ipPattern);
        if (!preg_match('/^[0-9.*]{3,15}$/', $ipPattern)) {
            return ['ok' => false, 'error' => 'Invalid IP or wildcard pattern (e.g. 192.168.1.*).'];
        }
        $reason = substr(trim($reason) ?: 'GM Panel Ban', 0, 250);
        $hours = max(1, min(87600, $hours));
        $rtime = date('Y-m-d H:i:s', time() + $hours * 3600);
        $pdo = Database::connection();
        $stmt = $pdo->prepare('INSERT INTO ipbanlist (list, btime, rtime, reason) VALUES (?, NOW(), ?, ?)');
        $stmt->execute([$ipPattern, $rtime, $reason]);
        return ['ok' => true, 'message' => "Added IP ban for {$ipPattern} until {$rtime}."];
    }

    public static function removeIpBan(string $ipPattern, string $btime): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('DELETE FROM ipbanlist WHERE list = ? AND btime = ? LIMIT 1');
        $stmt->execute([$ipPattern, $btime]);
        return ['ok' => true, 'message' => "Removed IP ban {$ipPattern}."];
    }

    public static function searchCharacters(string $q = '', int $limit = 60): array
    {
        $pdo = Database::connection();
        $q = trim($q);
        $where = ['c.delete_date = 0'];
        $params = [];
        if ($q !== '') {
            if (ctype_digit($q)) {
                $where[] = '(c.char_id = ? OR c.account_id = ? OR c.name LIKE ?)';
                $params[] = (int)$q;
                $params[] = (int)$q;
                $params[] = "%{$q}%";
            } else {
                $where[] = '(c.name LIKE ? OR l.userid LIKE ?)';
                $params[] = "%{$q}%";
                $params[] = "%{$q}%";
            }
        }
        $sql = 'SELECT c.char_id, c.account_id, c.name, c.class, c.base_level, c.job_level, c.zeny,
                       c.str, c.agi, c.vit, c.`int`, c.dex, c.luk,
                       c.online, c.last_map, c.last_x, c.last_y, c.save_map, c.save_x, c.save_y,
                       l.userid, l.group_id
                FROM `char` c
                INNER JOIN login l ON l.account_id = c.account_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY c.online DESC, c.base_level DESC, c.char_id DESC
                LIMIT ' . max(1, min(150, $limit));
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public static function getCharacterDetail(int $charId): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT c.*, l.userid, l.group_id, l.state, l.last_ip
             FROM `char` c
             INNER JOIN login l ON l.account_id = c.account_id
             WHERE c.char_id = ? AND c.delete_date = 0 LIMIT 1'
        );
        $stmt->execute([$charId]);
        $char = $stmt->fetch();
        if (!$char) {
            return null;
        }

        $invStmt = $pdo->prepare('SELECT id, nameid, amount, equip, refine, card0, card1, card2, card3 FROM inventory WHERE char_id = ? ORDER BY id ASC LIMIT 200');
        $invStmt->execute([$charId]);
        $inventory = $invStmt->fetchAll() ?: [];

        $storStmt = $pdo->prepare('SELECT id, nameid, amount, refine, card0, card1, card2, card3 FROM storage WHERE account_id = ? ORDER BY id ASC LIMIT 200');
        $storStmt->execute([(int)$char['account_id']]);
        $storage = $storStmt->fetchAll() ?: [];

        $points = self::getAccountPoints((int)$char['account_id']);

        return [
            'char' => $char,
            'inventory' => $inventory,
            'storage' => $storage,
            'points' => $points,
        ];
    }

    public static function updateCharacter(int $charId, array $in): array
    {
        $pdo = Database::connection();
        $chk = $pdo->prepare('SELECT char_id, name FROM `char` WHERE char_id = ? AND delete_date = 0 LIMIT 1');
        $chk->execute([$charId]);
        $c = $chk->fetch();
        if (!$c) {
            return ['ok' => false, 'error' => "Character #{$charId} not found."];
        }

        $baseLv = max(1, min(999, (int)($in['base_level'] ?? 1)));
        $jobLv  = max(1, min(255, (int)($in['job_level'] ?? 1)));
        $classId = isset($in['class']) ? max(0, (int)$in['class']) : null;
        $zeny   = max(0, min(2147483647, (int)($in['zeny'] ?? 0)));
        $statPt = max(0, min(99999, (int)($in['status_point'] ?? 0)));
        $sklPt  = max(0, min(9999, (int)($in['skill_point'] ?? 0)));
        $str = max(1, min(999, (int)($in['str'] ?? 1)));
        $agi = max(1, min(999, (int)($in['agi'] ?? 1)));
        $vit = max(1, min(999, (int)($in['vit'] ?? 1)));
        $int = max(1, min(999, (int)($in['int'] ?? 1)));
        $dex = max(1, min(999, (int)($in['dex'] ?? 1)));
        $luk = max(1, min(999, (int)($in['luk'] ?? 1)));
        $lastMap = preg_replace('/[^a-zA-Z0-9_@-]/', '', (string)($in['last_map'] ?? 'prontera')) ?: 'prontera';
        $lastX = max(1, min(512, (int)($in['last_x'] ?? 156)));
        $lastY = max(1, min(512, (int)($in['last_y'] ?? 191)));

        if ($classId !== null) {
            $upd = $pdo->prepare(
                'UPDATE `char`
                 SET class = ?, base_level = ?, job_level = ?, zeny = ?, status_point = ?, skill_point = ?,
                     str = ?, agi = ?, vit = ?, `int` = ?, dex = ?, luk = ?,
                     last_map = ?, last_x = ?, last_y = ?
                 WHERE char_id = ?'
            );
            $upd->execute([$classId, $baseLv, $jobLv, $zeny, $statPt, $sklPt, $str, $agi, $vit, $int, $dex, $luk, $lastMap, $lastX, $lastY, $charId]);
        } else {
            $upd = $pdo->prepare(
                'UPDATE `char`
                 SET base_level = ?, job_level = ?, zeny = ?, status_point = ?, skill_point = ?,
                     str = ?, agi = ?, vit = ?, `int` = ?, dex = ?, luk = ?,
                     last_map = ?, last_x = ?, last_y = ?
                 WHERE char_id = ?'
            );
            $upd->execute([$baseLv, $jobLv, $zeny, $statPt, $sklPt, $str, $agi, $vit, $int, $dex, $luk, $lastMap, $lastX, $lastY, $charId]);
        }
        return ['ok' => true, 'message' => "Saved changes for {$c['name']} (#{$charId})."];
    }

    public static function deleteCharacter(int $charId): array
    {
        $pdo = Database::connection();
        $st = $pdo->prepare('SELECT char_id, name FROM `char` WHERE char_id = ? AND delete_date = 0 LIMIT 1');
        $st->execute([$charId]);
        $c = $st->fetch();
        if (!$c) return ['ok' => false, 'error' => "Character #{$charId} not found."];
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM inventory WHERE char_id = ?')->execute([$charId]);
            $pdo->prepare('DELETE FROM skill WHERE char_id = ?')->execute([$charId]);
            $pdo->prepare('DELETE FROM quest WHERE char_id = ?')->execute([$charId]);
            $pdo->prepare('DELETE FROM `char` WHERE char_id = ? LIMIT 1')->execute([$charId]);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Delete failed: ' . $e->getMessage()];
        }
        return ['ok' => true, 'message' => "Deleted character {$c['name']} (#{$charId})."];
    }

    public static function addDirectItem(string $dest, int $targetId, int $itemId, int $amount, int $refine, int $c0 = 0, int $c1 = 0, int $c2 = 0, int $c3 = 0): array
    {
        if ($itemId <= 0 || !ItemMobDb::findItem($itemId)) {
            return ['ok' => false, 'error' => "Item ID #{$itemId} not found in item_db."];
        }
        $amount = max(1, min(30000, $amount));
        $refine = max(0, min(20, $refine));
        $pdo = Database::connection();
        if ($dest === 'storage') {
            $st = $pdo->prepare('INSERT INTO storage (account_id, nameid, amount, identify, refine, attribute, card0, card1, card2, card3) VALUES (?, ?, ?, 1, ?, 0, ?, ?, ?, ?)');
            $st->execute([$targetId, $itemId, $amount, $refine, $c0, $c1, $c2, $c3]);
            return ['ok' => true, 'message' => "Added Item #{$itemId} x{$amount} (+{$refine}) to Storage of Account #{$targetId}."];
        }
        $st = $pdo->prepare('INSERT INTO inventory (char_id, nameid, amount, identify, refine, attribute, card0, card1, card2, card3) VALUES (?, ?, ?, 1, ?, 0, ?, ?, ?, ?)');
        $st->execute([$targetId, $itemId, $amount, $refine, $c0, $c1, $c2, $c3]);
        return ['ok' => true, 'message' => "Added Item #{$itemId} x{$amount} (+{$refine}) to Inventory of Char #{$targetId}."];
    }

    public static function warpCharProntera(int $charId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("UPDATE `char` SET last_map = 'prontera', last_x = 156, last_y = 191, save_map = 'prontera', save_x = 156, save_y = 191 WHERE char_id = ?");
        $stmt->execute([$charId]);
        return ['ok' => true, 'message' => "Reset position & save point for character #{$charId} to Prontera (156, 191)."];
    }

    public static function updateInventoryItem(int $invId, int $amount, int $refine): array
    {
        $pdo = Database::connection();
        $amount = max(1, min(30000, $amount));
        $refine = max(0, min(20, $refine));
        $pdo->prepare('UPDATE inventory SET amount = ?, refine = ? WHERE id = ?')->execute([$amount, $refine, $invId]);
        return ['ok' => true, 'message' => "Updated inventory slot #{$invId} (Qty {$amount}, +{$refine})."];
    }

    public static function deleteInventoryItem(int $invId): array
    {
        Database::connection()->prepare('DELETE FROM inventory WHERE id = ? LIMIT 1')->execute([$invId]);
        return ['ok' => true, 'message' => "Removed inventory item #{$invId}."];
    }

    public static function deleteStorageItem(int $storId): array
    {
        Database::connection()->prepare('DELETE FROM storage WHERE id = ? LIMIT 1')->execute([$storId]);
        return ['ok' => true, 'message' => "Removed storage item #{$storId}."];
    }

    public static function getAccountPoints(int $accountId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT `key`, value FROM acc_reg_num WHERE account_id = ? AND `key` IN ('#CASHPOINTS', '#KAFRAPOINTS')");
        $stmt->execute([$accountId]);
        $out = ['cash' => 0, 'kafra' => 0];
        foreach ($stmt->fetchAll() as $r) {
            if ($r['key'] === '#CASHPOINTS') $out['cash'] = (int)$r['value'];
            if ($r['key'] === '#KAFRAPOINTS') $out['kafra'] = (int)$r['value'];
        }
        return $out;
    }

    public static function adjustPoints(int $accountId, string $mode, int $cash, int $kafra): array
    {
        $pdo = Database::connection();
        $chk = $pdo->prepare('SELECT account_id, userid FROM login WHERE account_id = ? LIMIT 1');
        $chk->execute([$accountId]);
        $acc = $chk->fetch();
        if (!$acc) {
            return ['ok' => false, 'error' => "Account #{$accountId} not found."];
        }
        $cur = self::getAccountPoints($accountId);
        $newCash = ($mode === 'set') ? max(0, $cash) : max(0, $cur['cash'] + $cash);
        $newKafra = ($mode === 'set') ? max(0, $kafra) : max(0, $cur['kafra'] + $kafra);

        $upsert = $pdo->prepare(
            'INSERT INTO acc_reg_num (account_id, `key`, `index`, value) VALUES (?, ?, 0, ?)
             ON DUPLICATE KEY UPDATE value = VALUES(value)'
        );
        $upsert->execute([$accountId, '#CASHPOINTS', $newCash]);
        $upsert->execute([$accountId, '#KAFRAPOINTS', $newKafra]);
        return ['ok' => true, 'message' => "Updated points for {$acc['userid']}: Cash = {$newCash}, Kafra = {$newKafra}."];
    }

    public static function sendMail(string $targetMode, string $targetInput, string $title, string $body, int $zeny, int $itemId, int $amount, int $refine = 0, int $c0 = 0, int $c1 = 0, int $c2 = 0, int $c3 = 0): array
    {
        $pdo = Database::connection();
        $title = substr(trim($title) ?: 'GM Notice', 0, 39);
        $body = substr(trim($body) ?: 'Sent via AstraRO GM Control Panel.', 0, 499);
        $zeny = max(0, min(1000000000, $zeny));
        $itemId = max(0, $itemId);
        $amount = max(1, min(30000, $amount));
        $refine = max(0, min(20, $refine));

        if ($itemId > 0 && !ItemMobDb::findItem($itemId)) {
            return ['ok' => false, 'error' => "Item ID #{$itemId} does not exist in item_db."];
        }

        $recipients = [];
        if ($targetMode === 'single') {
            $t = trim($targetInput);
            if ($t === '') {
                return ['ok' => false, 'error' => 'Please enter a character name or ID.'];
            }
            if (ctype_digit($t)) {
                $st = $pdo->prepare('SELECT char_id, name FROM `char` WHERE char_id = ? AND delete_date = 0 LIMIT 1');
                $st->execute([(int)$t]);
            } else {
                $st = $pdo->prepare('SELECT char_id, name FROM `char` WHERE name = ? AND delete_date = 0 LIMIT 1');
                $st->execute([$t]);
            }
            $row = $st->fetch();
            if (!$row) {
                return ['ok' => false, 'error' => "Character '{$t}' not found."];
            }
            $recipients[] = $row;
        } elseif ($targetMode === 'all_online') {
            $recipients = $pdo->query('SELECT char_id, name FROM `char` WHERE online = 1 AND delete_date = 0')->fetchAll() ?: [];
            if (empty($recipients)) {
                return ['ok' => false, 'error' => 'No characters are currently online.'];
            }
        } elseif ($targetMode === 'all_chars') {
            $recipients = $pdo->query(
                'SELECT c.char_id, c.name FROM `char` c
                 INNER JOIN (SELECT account_id, MAX(char_id) AS cid FROM `char` WHERE delete_date = 0 GROUP BY account_id) x ON x.cid = c.char_id'
            )->fetchAll() ?: [];
            if (empty($recipients)) {
                return ['ok' => false, 'error' => 'No active characters found on server.'];
            }
        } else {
            return ['ok' => false, 'error' => 'Invalid recipient mode.'];
        }

        $pdo->beginTransaction();
        try {
            $insMail = $pdo->prepare(
                "INSERT INTO mail (send_name, send_id, dest_name, dest_id, title, message, time, status, zeny, type)
                 VALUES ('GM Panel', 0, ?, ?, ?, ?, UNIX_TIMESTAMP(), 0, ?, 0)"
            );
            $insAtt = $pdo->prepare(
                'INSERT INTO mail_attachments (id, `index`, nameid, amount, refine, attribute, identify, card0, card1, card2, card3)
                 VALUES (?, 0, ?, ?, ?, 0, 1, ?, ?, ?, ?)'
            );
            foreach ($recipients as $rc) {
                $insMail->execute([$rc['name'], (int)$rc['char_id'], $title, $body, $zeny]);
                $mailId = (int)$pdo->lastInsertId();
                if ($itemId > 0) {
                    $insAtt->execute([$mailId, $itemId, $amount, $refine, $c0, $c1, $c2, $c3]);
                }
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Mail DB error: ' . $e->getMessage()];
        }

        $cnt = count($recipients);
        return ['ok' => true, 'message' => "Dispatched RODEX mail to {$cnt} recipient(s)."];
    }

    public static function battleConfigSchema(): array
    {
        return [
            ['key' => 'base_exp_rate', 'label' => 'Base EXP Rate (%)', 'file' => 'exp.conf', 'type' => 'int', 'hint' => '100 = 1x, 1000 = 10x'],
            ['key' => 'job_exp_rate', 'label' => 'Job EXP Rate (%)', 'file' => 'exp.conf', 'type' => 'int', 'hint' => '100 = 1x, 1000 = 10x'],
            ['key' => 'mvp_exp_rate', 'label' => 'MVP Bonus EXP (%)', 'file' => 'exp.conf', 'type' => 'int', 'hint' => '100 = 1x'],
            ['key' => 'quest_exp_rate', 'label' => 'Quest EXP Rate (%)', 'file' => 'exp.conf', 'type' => 'int', 'hint' => '100 = 1x'],
            ['key' => 'item_rate_common', 'label' => 'Common Drop Rate (%)', 'file' => 'drops.conf', 'type' => 'int', 'hint' => '100 = 1x, 500 = 5x'],
            ['key' => 'item_rate_heal', 'label' => 'Heal Drop Rate (%)', 'file' => 'drops.conf', 'type' => 'int', 'hint' => '100 = 1x, 300 = 3x'],
            ['key' => 'item_rate_use', 'label' => 'Usable Drop Rate (%)', 'file' => 'drops.conf', 'type' => 'int', 'hint' => '100 = 1x, 300 = 3x'],
            ['key' => 'item_rate_equip', 'label' => 'Equip Drop Rate (%)', 'file' => 'drops.conf', 'type' => 'int', 'hint' => '100 = 1x, 500 = 5x'],
            ['key' => 'item_rate_card', 'label' => 'Normal Card Drop (%)', 'file' => 'drops.conf', 'type' => 'int', 'hint' => '100 = 1x, 1000 = 10x'],
            ['key' => 'item_rate_card_mvp', 'label' => 'MVP Card Drop (%)', 'file' => 'drops.conf', 'type' => 'int', 'hint' => '100 = 1x'],
            ['key' => 'item_rate_common_boss', 'label' => 'Boss Common Drop (%)', 'file' => 'drops.conf', 'type' => 'int', 'hint' => '100 = 1x'],
            ['key' => 'item_rate_equip_boss', 'label' => 'Boss Equip Drop (%)', 'file' => 'drops.conf', 'type' => 'int', 'hint' => '100 = 1x'],
            ['key' => 'max_aspd', 'label' => 'Max ASPD (1st/2nd)', 'file' => 'player.conf', 'type' => 'int', 'hint' => 'Default 190–193, Max 199'],
            ['key' => 'max_third_aspd', 'label' => 'Max ASPD (3rd/4th)', 'file' => 'player.conf', 'type' => 'int', 'hint' => 'Default 193, Max 199'],
            ['key' => 'hp_rate', 'label' => 'Player Max HP (%)', 'file' => 'player.conf', 'type' => 'int', 'hint' => '100 = Normal'],
            ['key' => 'sp_rate', 'label' => 'Player Max SP (%)', 'file' => 'player.conf', 'type' => 'int', 'hint' => '100 = Normal'],
            ['key' => 'max_lv', 'label' => 'Max Aura Level', 'file' => 'client.conf', 'type' => 'int', 'hint' => '99, 175, 200, 250'],
            ['key' => 'pk_mode', 'label' => 'PK Mode (0/1/2)', 'file' => 'misc.conf', 'type' => 'int', 'hint' => '0 = Off, 1 = On, 2 = Timed'],
            ['key' => 'item_auto_get', 'label' => 'Auto-Loot Drops', 'file' => 'drops.conf', 'type' => 'yn', 'hint' => 'yes / no'],
            ['key' => 'zeny_from_mobs', 'label' => 'Zeny From Mobs', 'file' => 'monster.conf', 'type' => 'yn', 'hint' => 'yes / no'],
        ];
    }

    private static function parseConfFile(string $path): array
    {
        $vals = [];
        if (!is_file($path)) {
            return $vals;
        }
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $t = trim($line);
            if ($t === '' || str_starts_with($t, '//') || str_starts_with($t, '#')) {
                continue;
            }
            if (preg_match('/^([a-zA-Z0-9_]+)\s*:\s*([^\/]+?)(?:\s*\/\/.*)?$/', $t, $m)) {
                $vals[trim($m[1])] = trim($m[2]);
            }
        }
        return $vals;
    }

    public static function readEffectiveBattleConfig(): array
    {
        $schema = self::battleConfigSchema();
        $base = [];
        foreach (['exp.conf', 'drops.conf', 'player.conf', 'client.conf', 'misc.conf', 'monster.conf'] as $f) {
            $base = array_merge($base, self::parseConfFile(RATHENA_ROOT . '/conf/battle/' . $f));
        }
        $import = self::parseConfFile(RATHENA_ROOT . '/conf/import/battle_conf.txt');
        $out = [];
        foreach ($schema as $item) {
            $k = $item['key'];
            $out[$k] = $import[$k] ?? ($base[$k] ?? '');
        }
        return $out;
    }

    public static function readBattleImportRaw(): string
    {
        $p = RATHENA_ROOT . '/conf/import/battle_conf.txt';
        return is_file($p) ? (string)file_get_contents($p) : '';
    }

    public static function saveBattleConfig(array $posted): array
    {
        $importPath = RATHENA_ROOT . '/conf/import/battle_conf.txt';
        if (!is_dir(dirname($importPath))) {
            return ['ok' => false, 'error' => 'Emulator conf/import directory not found.'];
        }
        if (is_file($importPath)) {
            @copy($importPath, $importPath . '.bak');
        }
        $lines = [
            '// AstraRO GM Control Panel - Battle Config Overrides',
            '// Updated: ' . date('Y-m-d H:i:s'),
            '',
        ];
        foreach (self::battleConfigSchema() as $field) {
            $k = $field['key'];
            $raw = trim((string)($posted[$k] ?? ''));
            if ($raw === '') {
                continue;
            }
            if ($field['type'] === 'int') {
                $val = (string)max(0, (int)$raw);
            } else {
                $val = in_array(strtolower($raw), ['yes', 'on', '1'], true) ? 'yes' : 'no';
            }
            $lines[] = "{$k}: {$val}";
        }
        $custom = trim((string)($posted['custom_lines'] ?? ''));
        if ($custom !== '') {
            $lines[] = '';
            $lines[] = '// Custom Directives';
            foreach (preg_split('/\r?\n/', $custom) ?: [] as $cl) {
                $cl = trim($cl);
                if ($cl !== '' && !str_starts_with($cl, '// AstraRO') && !str_starts_with($cl, '// Updated:')) {
                    if (preg_match('/^[a-zA-Z0-9_]+\s*:\s*[^;\r\n]+$/', $cl)) {
                        $lines[] = $cl;
                    }
                }
            }
        }
        if (@file_put_contents($importPath, implode("\n", $lines) . "\n") === false) {
            return ['ok' => false, 'error' => 'Failed to write conf/import/battle_conf.txt.'];
        }
        return ['ok' => true, 'message' => 'Saved conf/import/battle_conf.txt. Restart Map Server or run @reloadbattleconf in-game to apply.'];
    }

    public static function readMotd(): string
    {
        $p = RATHENA_ROOT . '/conf/motd.txt';
        if (!is_file($p)) return '';
        $raw = (string)file_get_contents($p);
        if ($raw !== '' && function_exists('mb_check_encoding') && !mb_check_encoding($raw, 'UTF-8')) {
            $conv = @iconv('TIS-620', 'UTF-8//IGNORE', $raw);
            if (is_string($conv) && $conv !== '') {
                return $conv;
            }
        }
        return $raw;
    }

    public static function saveMotd(string $text): array
    {
        $p = RATHENA_ROOT . '/conf/motd.txt';
        if (!is_dir(dirname($p))) {
            return ['ok' => false, 'error' => 'conf/ directory not found.'];
        }
        if (is_file($p)) {
            @copy($p, $p . '.bak');
        }
        if (@file_put_contents($p, str_replace("\r\n", "\n", $text)) === false) {
            return ['ok' => false, 'error' => 'Failed to write conf/motd.txt.'];
        }
        return ['ok' => true, 'message' => 'Updated conf/motd.txt. Players will see the new MOTD on login or @reloadmotd.'];
    }

    public static function readWebConfigValues(): array
    {
        return [
            'SITE_NAME' => defined('SITE_NAME') ? SITE_NAME : 'AstraRO',
            'SITE_TAGLINE' => defined('SITE_TAGLINE') ? SITE_TAGLINE : '',
            'SITE_EPISODE' => defined('SITE_EPISODE') ? SITE_EPISODE : '',
            'SITE_RATES_SHORT' => defined('SITE_RATES_SHORT') ? SITE_RATES_SHORT : '',
            'SITE_MAX_LEVEL' => defined('SITE_MAX_LEVEL') ? SITE_MAX_LEVEL : '',
            'DISCORD_URL' => defined('DISCORD_URL') ? DISCORD_URL : '',
            'DOWNLOAD_FULL_URL' => defined('DOWNLOAD_FULL_URL') ? DOWNLOAD_FULL_URL : '',
            'DOWNLOAD_PATCH_URL' => defined('DOWNLOAD_PATCH_URL') ? DOWNLOAD_PATCH_URL : '',
            'RATHENA_ROOT' => defined('RATHENA_ROOT') ? RATHENA_ROOT : '',
            'ITEMINFO_LUA_PATH' => defined('ITEMINFO_LUA_PATH') ? ITEMINFO_LUA_PATH : '',
            'HIDE_GM_RANKINGS' => (defined('HIDE_GM_RANKINGS') && HIDE_GM_RANKINGS) ? '1' : '0',
            'GM_MIN_GROUP_ID' => defined('GM_MIN_GROUP_ID') ? (string)GM_MIN_GROUP_ID : '99',
        ];
    }

    public static function saveWebConfigValues(array $in): array
    {
        $cfgPath = WEB_ROOT . '/config/config.php';
        $src = (string)file_get_contents($cfgPath);
        if ($src === '') {
            return ['ok' => false, 'error' => 'Could not read config/config.php.'];
        }
        @copy($cfgPath, $cfgPath . '.bak');

        $strKeys = ['SITE_NAME', 'SITE_TAGLINE', 'SITE_EPISODE', 'SITE_RATES_SHORT', 'SITE_MAX_LEVEL', 'DISCORD_URL', 'DOWNLOAD_FULL_URL', 'DOWNLOAD_PATCH_URL', 'RATHENA_ROOT', 'ITEMINFO_LUA_PATH'];
        foreach ($strKeys as $k) {
            if (!isset($in[$k])) continue;
            $rawVal = trim((string)$in[$k]);
            if ($k === 'RATHENA_ROOT' || $k === 'ITEMINFO_LUA_PATH') {
                $rawVal = rtrim(str_replace('\\', '/', $rawVal), '/');
                if ($k === 'RATHENA_ROOT' && $rawVal === '') continue;
            }
            $val = str_replace(["\\", "'", "\r", "\n"], ['', "\\'", '', ' '], $rawVal);
            $src = (string)preg_replace(
                "/define\\('{$k}',\\s*[^;]+\\);/",
                "define('{$k}', '{$val}');",
                $src,
                1
            );
        }
        if (array_key_exists('HIDE_GM_RANKINGS_PRESENT', $in)) {
            $hideGm = !empty($in['HIDE_GM_RANKINGS']) ? 'true' : 'false';
            $src = (string)preg_replace(
                "/define\\('HIDE_GM_RANKINGS',\\s*(?:true|false)\\);/",
                "define('HIDE_GM_RANKINGS', {$hideGm});",
                $src,
                1
            );
        }

        if (@file_put_contents($cfgPath, $src) === false) {
            return ['ok' => false, 'error' => 'Failed to save config/config.php.'];
        }
        $mirrorCfg = 'C:/xampp/htdocs/web/config/config.php';
        if (is_dir(dirname($mirrorCfg)) && str_replace('\\', '/', $cfgPath) !== $mirrorCfg) {
            @copy($cfgPath, $mirrorCfg);
        }
        return ['ok' => true, 'message' => 'Saved configuration to config/config.php. Reloading to apply changes.'];
    }

    public static function saveRathenaRoot(string $newRoot): array
    {
        $clean = rtrim(str_replace('\\', '/', trim($newRoot)), '/');
        if ($clean === '' || !is_dir($clean)) {
            return ['ok' => false, 'error' => "Directory does not exist: {$clean}"];
        }
        $res = self::saveWebConfigValues(['RATHENA_ROOT' => $clean]);
        if ($res['ok']) {
            @unlink(STORAGE_PATH . '/cache/items.json');
            @unlink(STORAGE_PATH . '/cache/mobs.json');
            @unlink(STORAGE_PATH . '/cache/maps.json');
            $res['message'] = "Emulator Root updated to: {$clean}";
        }
        return $res;
    }

    public static function rootHealth(): array
    {
        $root = rtrim(str_replace('\\', '/', RATHENA_ROOT), '/');
        return [
            'root' => $root,
            'exists' => is_dir($root),
            'conf' => is_dir($root . '/conf'),
            'db' => is_dir($root . '/db/re'),
            'npc' => is_dir($root . '/npc'),
            'doc' => is_dir($root . '/doc'),
            'exes' => is_file($root . '/login-server.exe') && is_file($root . '/char-server.exe') && is_file($root . '/map-server.exe'),
        ];
    }

    public static function listGuilds(string $q = ''): array
    {
        $pdo = Database::connection();
        $q = trim($q);
        $params = [];
        $where = '';
        if ($q !== '') {
            $where = 'WHERE g.name LIKE ? OR g.master LIKE ?';
            $params = ["%{$q}%", "%{$q}%"];
        }
        $stmt = $pdo->prepare(
            "SELECT g.guild_id, g.name, g.master, g.guild_lv, g.connect_member, g.max_member, g.average_lv, g.exp,
                    (SELECT COUNT(*) FROM guild_member gm WHERE gm.guild_id = g.guild_id) AS member_count,
                    (SELECT COUNT(*) FROM guild_castle gc WHERE gc.guild_id = g.guild_id) AS castle_count
             FROM guild g {$where}
             ORDER BY g.guild_lv DESC, g.exp DESC LIMIT 80"
        );
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public static function listCastles(): array
    {
        $pdo = Database::connection();
        return $pdo->query(
            'SELECT gc.castle_id, gc.guild_id, gc.economy, gc.defense, g.name AS guild_name, g.master
             FROM guild_castle gc
             LEFT JOIN guild g ON g.guild_id = gc.guild_id
             ORDER BY gc.castle_id ASC'
        )->fetchAll() ?: [];
    }

    public static function updateCastle(int $castleId, int $guildId, int $economy, int $defense): array
    {
        $pdo = Database::connection();
        $guildId = max(0, $guildId);
        $economy = max(0, min(100, $economy));
        $defense = max(0, min(100, $defense));
        $pdo->prepare('UPDATE guild_castle SET guild_id = ?, economy = ?, defense = ? WHERE castle_id = ?')
            ->execute([$guildId, $economy, $defense, $castleId]);
        return ['ok' => true, 'message' => "Updated Castle #{$castleId} (Guild #{$guildId}, Eco {$economy}, Def {$defense})."];
    }

    public static function getLogs(string $type, string $q = '', int $limit = 80): array
    {
        $q = trim($q);
        $limit = max(10, min(150, $limit));

        if ($type === 'gm_panel') {
            $file = STORAGE_PATH . '/logs/gm_panel.jsonl';
            if (!is_file($file)) return [];
            $lines = array_reverse(file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []);
            $rows = [];
            foreach ($lines as $l) {
                $row = json_decode($l, true);
                if (!is_array($row)) continue;
                if ($q !== '' && !str_contains(strtolower($l), strtolower($q))) continue;
                $rows[] = $row;
                if (count($rows) >= $limit) break;
            }
            return $rows;
        }

        $pdo = Database::connection();
        $like = "%{$q}%";
        switch ($type) {
            case 'atcommand':
                $st = $pdo->prepare(
                    $q !== ''
                        ? 'SELECT atcommand_date AS t, char_name AS who, map, command AS detail, account_id FROM atcommandlog WHERE char_name LIKE ? OR command LIKE ? ORDER BY atcommand_id DESC LIMIT ' . $limit
                        : 'SELECT atcommand_date AS t, char_name AS who, map, command AS detail, account_id FROM atcommandlog ORDER BY atcommand_id DESC LIMIT ' . $limit
                );
                $st->execute($q !== '' ? [$like, $like] : []);
                return $st->fetchAll() ?: [];

            case 'pick':
                $st = $pdo->prepare(
                    $q !== ''
                        ? 'SELECT p.time AS t, COALESCE(c.name, CONCAT("Char#", p.char_id)) AS who, p.map, CONCAT(p.type, " | Item #", p.nameid, " x", p.amount, IF(p.refine>0, CONCAT(" +",p.refine), "")) AS detail FROM picklog p LEFT JOIN `char` c ON c.char_id = p.char_id WHERE c.name LIKE ? OR p.nameid = ? ORDER BY p.id DESC LIMIT ' . $limit
                        : 'SELECT p.time AS t, COALESCE(c.name, CONCAT("Char#", p.char_id)) AS who, p.map, CONCAT(p.type, " | Item #", p.nameid, " x", p.amount, IF(p.refine>0, CONCAT(" +",p.refine), "")) AS detail FROM picklog p LEFT JOIN `char` c ON c.char_id = p.char_id ORDER BY p.id DESC LIMIT ' . $limit
                );
                $st->execute($q !== '' ? [$like, ctype_digit($q) ? (int)$q : -1] : []);
                return $st->fetchAll() ?: [];

            case 'zeny':
                $st = $pdo->prepare(
                    $q !== ''
                        ? 'SELECT z.time AS t, COALESCE(c.name, CONCAT("Char#", z.char_id)) AS who, z.map, CONCAT(z.type, " | ", FORMAT(z.amount, 0), "z (Src ", z.src_id, ")") AS detail FROM zenylog z LEFT JOIN `char` c ON c.char_id = z.char_id WHERE c.name LIKE ? ORDER BY z.id DESC LIMIT ' . $limit
                        : 'SELECT z.time AS t, COALESCE(c.name, CONCAT("Char#", z.char_id)) AS who, z.map, CONCAT(z.type, " | ", FORMAT(z.amount, 0), "z (Src ", z.src_id, ")") AS detail FROM zenylog z LEFT JOIN `char` c ON c.char_id = z.char_id ORDER BY z.id DESC LIMIT ' . $limit
                );
                $st->execute($q !== '' ? [$like] : []);
                return $st->fetchAll() ?: [];

            case 'mvp':
                $st = $pdo->prepare(
                    'SELECT m.mvp_date AS t, COALESCE(c.name, CONCAT("Char#", m.kill_char_id)) AS who, m.map, CONCAT("Mob #", m.monster_id, " | Prize #", m.prize, " | EXP ", FORMAT(m.mvpexp, 0)) AS detail
                     FROM mvplog m LEFT JOIN `char` c ON c.char_id = m.kill_char_id ORDER BY m.mvp_id DESC LIMIT ' . $limit
                );
                $st->execute();
                return $st->fetchAll() ?: [];

            case 'login':
                $st = $pdo->prepare(
                    $q !== ''
                        ? 'SELECT time AS t, user AS who, ip AS map, CONCAT("Code ", rcode, ": ", log) AS detail FROM loginlog WHERE user LIKE ? OR ip LIKE ? ORDER BY time DESC LIMIT ' . $limit
                        : 'SELECT time AS t, user AS who, ip AS map, CONCAT("Code ", rcode, ": ", log) AS detail FROM loginlog ORDER BY time DESC LIMIT ' . $limit
                );
                $st->execute($q !== '' ? [$like, $like] : []);
                return $st->fetchAll() ?: [];

            case 'chat':
                $st = $pdo->prepare(
                    $q !== ''
                        ? 'SELECT time AS t, CONCAT("Char#", src_charid) AS who, src_map AS map, CONCAT("[", type, "] ", message) AS detail FROM chatlog WHERE message LIKE ? ORDER BY id DESC LIMIT ' . $limit
                        : 'SELECT time AS t, CONCAT("Char#", src_charid) AS who, src_map AS map, CONCAT("[", type, "] ", message) AS detail FROM chatlog ORDER BY id DESC LIMIT ' . $limit
                );
                $st->execute($q !== '' ? [$like] : []);
                return $st->fetchAll() ?: [];

            case 'cash':
                $st = $pdo->prepare(
                    $q !== ''
                        ? 'SELECT cl.time AS t, COALESCE(c.name, CONCAT("Char#", cl.char_id)) AS who, cl.map, CONCAT(cl.type, " | ", cl.cash_type, " | ", FORMAT(cl.amount, 0), " pts") AS detail FROM cashlog cl LEFT JOIN `char` c ON c.char_id = cl.char_id WHERE c.name LIKE ? ORDER BY cl.id DESC LIMIT ' . $limit
                        : 'SELECT cl.time AS t, COALESCE(c.name, CONCAT("Char#", cl.char_id)) AS who, cl.map, CONCAT(cl.type, " | ", cl.cash_type, " | ", FORMAT(cl.amount, 0), " pts") AS detail FROM cashlog cl LEFT JOIN `char` c ON c.char_id = cl.char_id ORDER BY cl.id DESC LIMIT ' . $limit
                );
                $st->execute($q !== '' ? [$like] : []);
                return $st->fetchAll() ?: [];

            case 'bridge_queue':
                self::ensureQueueTable();
                $st = $pdo->prepare('SELECT created_at AS t, created_by AS who, status AS map, CONCAT(command, IF(arg<>"", CONCAT(" ", arg), ""), IF(executed_at IS NOT NULL, CONCAT(" (exec ", executed_at, ")"), "")) AS detail FROM gm_web_queue ORDER BY id DESC LIMIT ' . $limit);
                $st->execute();
                return $st->fetchAll() ?: [];

            default:
                return [];
        }
    }

    // ==================== Live In-Game Bridge (gm_web_queue + NPC) ====================

    public static function ensureQueueTable(): void
    {
        $pdo = Database::connection();
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `gm_web_queue` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `command` VARCHAR(48) NOT NULL,
                `arg` VARCHAR(255) NOT NULL DEFAULT '',
                `status` ENUM('pending','done','error') NOT NULL DEFAULT 'pending',
                `created_by` VARCHAR(32) NOT NULL DEFAULT '',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `executed_at` DATETIME NULL DEFAULT NULL,
                KEY `idx_status_id` (`status`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    public static function bridgeStatus(): array
    {
        self::ensureQueueTable();
        $npcFile = RATHENA_ROOT . '/npc/custom/astra_gm_bridge.txt';
        $confFile = RATHENA_ROOT . '/npc/scripts_custom.conf';
        $installed = is_file($npcFile);
        $enabled = false;
        if (is_file($confFile)) {
            $lines = file($confFile, FILE_IGNORE_NEW_LINES) ?: [];
            foreach ($lines as $l) {
                if (preg_match('/^\s*npc\s*:\s*npc\/custom\/astra_gm_bridge\.txt/i', $l)) {
                    $enabled = true;
                    break;
                }
            }
        }
        $pdo = Database::connection();
        $recent = $pdo->query('SELECT id, command, arg, status, created_by, created_at, executed_at FROM gm_web_queue ORDER BY id DESC LIMIT 12')->fetchAll() ?: [];
        $pending = (int)$pdo->query("SELECT COUNT(*) FROM gm_web_queue WHERE status = 'pending'")->fetchColumn();
        return [
            'installed' => $installed,
            'enabled' => $enabled,
            'pending' => $pending,
            'recent' => $recent,
        ];
    }

    public static function installBridgeNpc(): array
    {
        self::ensureQueueTable();
        $npcDir = RATHENA_ROOT . '/npc/custom';
        $npcFile = $npcDir . '/astra_gm_bridge.txt';
        $confFile = RATHENA_ROOT . '/npc/scripts_custom.conf';
        if (!is_dir($npcDir) || !is_file($confFile)) {
            return ['ok' => false, 'error' => 'Emulator npc/custom or scripts_custom.conf not found at ' . RATHENA_ROOT];
        }

        $script = <<<'RATHENA'
//===== AstraRO Web GM Bridge NPC ============================
//= Polls `gm_web_queue` every 3 seconds and executes live
//= GM reloads, announcements, WoE triggers, and kicks.
//============================================================
-	script	Astra_GM_WebBridge	-1,{
	end;

OnInit:
	initnpctimer;
	end;

OnTimer3000:
	stopnpctimer;
	.@nb = query_sql("SELECT id, command, arg FROM gm_web_queue WHERE status = 'pending' ORDER BY id ASC LIMIT 5", .@qid, .@qcmd$, .@qarg$);
	for (.@i = 0; .@i < .@nb; .@i++) {
		query_sql("UPDATE gm_web_queue SET status = 'done', executed_at = NOW() WHERE id = " + .@qid[.@i]);
		.@c$ = .@qcmd$[.@i];
		.@a$ = .@qarg$[.@i];
		if (.@c$ == "announce") {
			announce .@a$, bc_all;
		} else if (.@c$ == "agitstart") {
			agitstart;
		} else if (.@c$ == "agitend") {
			agitend;
		} else if (.@c$ == "agitstart2") {
			agitstart2;
		} else if (.@c$ == "agitend2") {
			agitend2;
		} else if (.@c$ == "agitstart3") {
			agitstart3;
		} else if (.@c$ == "agitend3") {
			agitend3;
		} else if (.@c$ == "reloadscript") {
			atcommand "@reloadscript";
			end;
		} else if (.@c$ == "reloadnpcfile" && .@a$ != "") {
			atcommand "@reloadnpcfile " + .@a$;
		} else if (.@c$ == "unloadnpc" && .@a$ != "") {
			atcommand "@unloadnpc " + .@a$;
		} else if (.@c$ == "kick" && .@a$ != "") {
			atcommand "@kick " + .@a$;
		} else if (.@c$ == "reloadbattleconf" || .@c$ == "reloaditemdb" || .@c$ == "reloadmobdb" || .@c$ == "reloadmotd" || .@c$ == "reloadatcommand" || .@c$ == "reloadstatusdb" || .@c$ == "reloadpcdb" || .@c$ == "reloadquestdb" || .@c$ == "reloadskilldb" || .@c$ == "reloadbarterdb" || .@c$ == "reloadinstancedb") {
			atcommand "@" + .@c$;
		}
	}
	initnpctimer;
	end;
}
RATHENA;

        if (@file_put_contents($npcFile, str_replace("\r\n", "\n", $script) . "\n") === false) {
            return ['ok' => false, 'error' => 'Failed to write ' . $npcFile];
        }

        $confRaw = (string)file_get_contents($confFile);
        if (!preg_match('/^\s*npc\s*:\s*npc\/custom\/astra_gm_bridge\.txt/mi', $confRaw)) {
            @copy($confFile, $confFile . '.bak');
            if (preg_match('/^\s*\/\/\s*npc\s*:\s*npc\/custom\/astra_gm_bridge\.txt/mi', $confRaw)) {
                $confRaw = (string)preg_replace('/^\s*\/\/\s*(npc\s*:\s*npc\/custom\/astra_gm_bridge\.txt)/mi', '$1', $confRaw);
            } else {
                $confRaw = rtrim($confRaw) . "\n\n// AstraRO Web GM Live Bridge\nnpc: npc/custom/astra_gm_bridge.txt\n";
            }
            @file_put_contents($confFile, $confRaw);
        }
        return ['ok' => true, 'message' => 'Installed & enabled npc/custom/astra_gm_bridge.txt! Run @reloadscript once in-game or restart Map Server to activate live polling.'];
    }

    public static function enqueueBridgeCommand(string $cmd, string $arg, array $gmUser): array
    {
        $allowed = [
            'reloadscript', 'reloadbattleconf', 'reloaditemdb', 'reloadmobdb', 'reloadmotd',
            'reloadatcommand', 'reloadstatusdb', 'reloadpcdb', 'reloadquestdb', 'reloadskilldb',
            'reloadbarterdb', 'reloadinstancedb', 'reloadnpcfile', 'unloadnpc', 'reloadall',
            'agitstart', 'agitend', 'agitstart2', 'agitend2', 'agitstart3', 'agitend3',
            'announce', 'kick',
        ];
        if (!in_array($cmd, $allowed, true)) {
            return ['ok' => false, 'error' => "Unsupported command '{$cmd}'."];
        }
        $arg = trim(str_replace(["\r", "\n"], ' ', $arg));
        if ($cmd === 'reloadnpcfile' || $cmd === 'unloadnpc') {
            $arg = ltrim(str_replace('\\', '/', $arg), '/');
            if ($arg === '' || str_contains($arg, '..') || !str_starts_with($arg, 'npc/')) {
                return ['ok' => false, 'error' => 'NPC path must start with npc/ (e.g. npc/custom/warper.txt).'];
            }
        }
        if (($cmd === 'announce' || $cmd === 'kick') && $arg === '') {
            return ['ok' => false, 'error' => "Please enter an argument for {$cmd}."];
        }

        self::ensureQueueTable();
        $pdo = Database::connection();
        if ($cmd === 'reloadall') {
            $st = $pdo->prepare("INSERT INTO gm_web_queue (command, arg, status, created_by) VALUES (?, '', 'pending', ?)");
            foreach (['reloadbattleconf', 'reloaditemdb', 'reloadmobdb', 'reloadskilldb', 'reloadmotd', 'reloadscript'] as $sub) {
                $st->execute([$sub, (string)($gmUser['userid'] ?? 'GM')]);
            }
            return ['ok' => true, 'message' => 'Queued full server reload (battleconf, itemdb, mobdb, skilldb, motd, script) — executes within 3s.'];
        }
        $st = $pdo->prepare("INSERT INTO gm_web_queue (command, arg, status, created_by) VALUES (?, ?, 'pending', ?)");
        $st->execute([$cmd, substr($arg, 0, 250), (string)($gmUser['userid'] ?? 'GM')]);
        return ['ok' => true, 'message' => "Queued live command: {$cmd}" . ($arg !== '' ? " ({$arg})" : '') . " — Map Server Bridge executes within 3s."];
    }

    public static function castleName(int $castleId): string
    {
        static $names = [
            0 => 'Neuschwanstein (aldeg_cas01)', 1 => 'Hohenschwangau (aldeg_cas02)', 2 => 'Nuenberg (aldeg_cas03)',
            3 => 'Wuerzburg (aldeg_cas04)', 4 => 'Rothenburg (aldeg_cas05)',
            5 => 'Repherion (gefg_cas01)', 6 => 'Eeyolbriggar (gefg_cas02)', 7 => 'Yesnelph (gefg_cas03)',
            8 => 'Bergel (gefg_cas04)', 9 => 'Mersetzdeitz (gefg_cas05)',
            10 => 'Bright Arbor (payg_cas01)', 11 => 'Scarlet Palace (payg_cas02)', 12 => 'Holy Shadow (payg_cas03)',
            13 => 'Sacred Altar (payg_cas04)', 14 => 'Bamboo Grove Hill (payg_cas05)',
            15 => 'Kriemhild (prtg_cas01)', 16 => 'Swanhild (prtg_cas02)', 17 => 'Fadhgridh (prtg_cas03)',
            18 => 'Skoegul (prtg_cas04)', 19 => 'Gondul (prtg_cas05)',
            24 => 'Himinn (schg_cas01)', 25 => 'Andlangr (schg_cas02)', 26 => 'Viblainn (schg_cas03)',
            27 => 'Hljod (schg_cas04)', 28 => 'Skidbladnir (schg_cas05)',
            29 => 'Mardol (arug_cas01)', 30 => 'Syr (arug_cas02)', 31 => 'Horn (arug_cas03)',
            32 => 'Gefn (arug_cas04)', 33 => 'Banadis (arug_cas05)',
        ];
        return $names[$castleId] ?? "Castle #{$castleId}";
    }

    // ==================== NPC & Script Loaders ====================

    public static function listScriptLoaders(): array
    {
        return [
            'npc/scripts_custom.conf' => 'Custom NPCs & Events (scripts_custom.conf)',
            'npc/scripts_athena.conf' => 'Core Town / Quest / Kafra (scripts_athena.conf)',
            'npc/scripts_guild.conf' => 'War of Emperium Castles (scripts_guild.conf)',
            'npc/scripts_warps.conf' => 'World Warps (scripts_warps.conf)',
            'npc/scripts_monsters.conf' => 'Monster Spawns (scripts_monsters.conf)',
            'npc/scripts_jobs.conf' => 'Job Quests (scripts_jobs.conf)',
            'npc/scripts_mapflags.conf' => 'Mapflags (scripts_mapflags.conf)',
        ];
    }

    public static function readScriptLoader(string $confRel): array
    {
        $loaders = self::listScriptLoaders();
        if (!isset($loaders[$confRel])) {
            return [];
        }
        $path = RATHENA_ROOT . '/' . $confRel;
        if (!is_file($path)) {
            return [];
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES) ?: [];
        $entries = [];
        foreach ($lines as $idx => $line) {
            if (preg_match('/^\s*(\/\/\s*)?npc\s*:\s*([^\s#]+)\s*(?:#(.*))?$/i', $line, $m)) {
                $scriptPath = trim($m[2]);
                if ($scriptPath === 'npc/location/to/script.txt') continue;
                $entries[] = [
                    'line' => $idx,
                    'enabled' => trim($m[1] ?? '') === '',
                    'path' => $scriptPath,
                    'exists' => is_file(RATHENA_ROOT . '/' . $scriptPath),
                ];
            }
        }
        return $entries;
    }

    public static function toggleScriptEntry(string $confRel, int $lineIdx, bool $enable): array
    {
        $loaders = self::listScriptLoaders();
        if (!isset($loaders[$confRel])) {
            return ['ok' => false, 'error' => 'Invalid script loader config.'];
        }
        $path = RATHENA_ROOT . '/' . $confRel;
        if (!is_file($path)) {
            return ['ok' => false, 'error' => 'Config file not found.'];
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if (!is_array($lines) || !isset($lines[$lineIdx])) {
            return ['ok' => false, 'error' => 'Line index not found.'];
        }
        $line = $lines[$lineIdx];
        if (!preg_match('/^(\s*)(\/\/\s*)?(npc\s*:\s*[^\s#]+.*)$/i', $line, $m)) {
            return ['ok' => false, 'error' => 'Target line is not an npc: directive.'];
        }
        @copy($path, $path . '.bak');
        $lines[$lineIdx] = $enable ? ($m[1] . $m[3]) : ($m[1] . '//' . $m[3]);
        file_put_contents($path, implode("\n", $lines) . "\n");
        return ['ok' => true, 'message' => ($enable ? 'Enabled ' : 'Disabled ') . trim($m[3]) . ' — click @reloadscript to apply live.'];
    }

    // ==================== Safe Emulator File Browser & Editor (conf / npc / db) ====================

    public static function listEditableFiles(string $scope, string $q = ''): array
    {
        $allowedDirs = [
            'conf' => ['conf'],
            'npc'  => ['npc/custom', 'npc/guild', 'npc/guild2', 'npc/mapflag'],
            'db'   => ['db/import', 'db/re'],
        ];
        if (!isset($allowedDirs[$scope])) {
            return [];
        }
        $root = rtrim(str_replace('\\', '/', RATHENA_ROOT), '/');
        $q = strtolower(trim($q));
        $out = [];
        foreach ($allowedDirs[$scope] as $sub) {
            $dir = $root . '/' . $sub;
            if (!is_dir($dir)) continue;
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $fileInfo) {
                if (!$fileInfo->isFile()) continue;
                $ext = strtolower($fileInfo->getExtension());
                if (!in_array($ext, ['conf', 'txt', 'yml', 'yaml'], true)) continue;
                $full = str_replace('\\', '/', $fileInfo->getPathname());
                $rel = ltrim(substr($full, strlen($root)), '/');
                if ($q !== '' && !str_contains(strtolower($rel), $q)) continue;
                $out[$rel] = ['rel' => $rel, 'size' => $fileInfo->getSize()];
                if (count($out) >= 200) break 2;
            }
        }
        $vals = array_values($out);
        usort($vals, static fn($a, $b) => strcmp($a['rel'], $b['rel']));
        return $vals;
    }

    private static function resolveSafeEmulatorPath(string $relPath, array $allowedPrefixes): ?string
    {
        $rel = ltrim(str_replace('\\', '/', trim($relPath)), '/');
        if ($rel === '' || str_contains($rel, '..')) {
            return null;
        }
        $okPrefix = false;
        foreach ($allowedPrefixes as $p) {
            if (str_starts_with($rel, $p)) {
                $okPrefix = true;
                break;
            }
        }
        if (!$okPrefix) return null;
        $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
        if (!in_array($ext, ['conf', 'txt', 'yml', 'yaml', 'md'], true)) {
            return null;
        }
        $root = rtrim(str_replace('\\', '/', RATHENA_ROOT), '/');
        return $root . '/' . $rel;
    }

    public static function readRootFile(string $relPath): array
    {
        $full = self::resolveSafeEmulatorPath($relPath, ['conf/', 'npc/', 'db/']);
        if ($full === null || !is_file($full)) {
            return ['ok' => false, 'error' => 'File not found or path restricted.'];
        }
        $size = filesize($full) ?: 0;
        if ($size > 1500000) {
            return ['ok' => false, 'error' => 'File is too large for inline editor (' . round($size / 1024) . ' KB).'];
        }
        return ['ok' => true, 'rel' => ltrim(str_replace('\\', '/', $relPath), '/'), 'content' => (string)file_get_contents($full)];
    }

    public static function saveRootFile(string $relPath, string $content): array
    {
        $full = self::resolveSafeEmulatorPath($relPath, ['conf/', 'npc/', 'db/']);
        if ($full === null || !is_file($full)) {
            return ['ok' => false, 'error' => 'Target file not found or restricted.'];
        }
        @copy($full, $full . '.bak');
        if (@file_put_contents($full, str_replace("\r\n", "\n", $content)) === false) {
            return ['ok' => false, 'error' => 'Failed to write file.'];
        }
        return ['ok' => true, 'message' => 'Saved ' . ltrim(str_replace('\\', '/', $relPath), '/') . ' (backup created as .bak).'];
    }

    // ==================== Emulator Documentation Library (doc/) ====================

    public static function listDocFiles(): array
    {
        $root = rtrim(str_replace('\\', '/', RATHENA_ROOT), '/');
        $dir = $root . '/doc';
        if (!is_dir($dir)) return [];
        $out = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $fileInfo) {
            if (!$fileInfo->isFile()) continue;
            $ext = strtolower($fileInfo->getExtension());
            if (!in_array($ext, ['txt', 'md', 'yml'], true)) continue;
            $full = str_replace('\\', '/', $fileInfo->getPathname());
            $rel = ltrim(substr($full, strlen($root)), '/');
            $out[] = ['rel' => $rel, 'size' => $fileInfo->getSize()];
        }
        usort($out, static fn($a, $b) => strcmp($a['rel'], $b['rel']));
        return $out;
    }

    public static function readDocFile(string $relPath, string $q = '', int $maxLines = 350): array
    {
        $full = self::resolveSafeEmulatorPath($relPath, ['doc/']);
        if ($full === null || !is_file($full)) {
            return ['ok' => false, 'error' => 'Doc file not found.'];
        }
        $q = trim($q);
        $lines = file($full, FILE_IGNORE_NEW_LINES) ?: [];
        $totalLines = count($lines);
        if ($q !== '') {
            $ql = strtolower($q);
            $matched = [];
            foreach ($lines as $i => $l) {
                if (str_contains(strtolower($l), $ql)) {
                    $start = max(0, $i - 2);
                    $end = min($totalLines - 1, $i + 4);
                    for ($j = $start; $j <= $end; $j++) {
                        $matched[$j] = ($j + 1) . ': ' . $lines[$j];
                    }
                    $matched['sep_' . $i] = '---';
                    if (count($matched) >= $maxLines) break;
                }
            }
            return ['ok' => true, 'total_lines' => $totalLines, 'text' => empty($matched) ? "No matches for '{$q}'." : implode("\n", $matched)];
        }
        $slice = array_slice($lines, 0, $maxLines);
        return ['ok' => true, 'total_lines' => $totalLines, 'text' => implode("\n", $slice)];
    }

    public static function topPvp(string $search = '', int $limit = 50): array
    {
        $pdo = Database::connection();
        $q = trim($search);
        $where = ['c.delete_date = 0', 'l.group_id < 20'];
        $params = [];
        if ($q !== '') {
            $where[] = 'c.name LIKE ?';
            $params[] = "%{$q}%";
        }
        $sql = 'SELECT c.char_id, c.name, c.class, c.base_level, c.job_level, c.fame, c.zeny, c.online, g.name AS guild_name
                FROM `char` c
                INNER JOIN login l ON l.account_id = c.account_id
                LEFT JOIN guild g ON g.guild_id = c.guild_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY c.fame DESC, c.base_level DESC, c.job_level DESC
                LIMIT ' . max(1, min(100, $limit));
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll() ?: [];
    }
}
