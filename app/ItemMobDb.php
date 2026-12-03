<?php
declare(strict_types=1);

namespace App;

/**
 * Indexes and queries rAthena YAML item_db and mob_db files via a fast JSON cache.
 */
final class ItemMobDb
{
    private const ITEM_CACHE = STORAGE_PATH . '/cache/items.json';
    private const MOB_CACHE  = STORAGE_PATH . '/cache/mobs.json';
    private const DESC_CACHE  = STORAGE_PATH . '/cache/item_desc.json';
    private const RES_CACHE   = STORAGE_PATH . '/cache/item_res.json';
    private const SPAWN_CACHE = STORAGE_PATH . '/cache/mob_spawns.json';
    private const SKILL_CACHE = STORAGE_PATH . '/cache/skills.json';

    private static ?array $descCache = null;
    private static ?array $resCache = null;
    private static ?array $spawnCache = null;
    private static ?array $skillCache = null;

    public static function ensureCache(): void
    {
        if (!is_file(self::ITEM_CACHE)) {
            self::buildItemCache();
        }
        if (!is_file(self::MOB_CACHE)) {
            self::buildMobCache();
        }
    }

    public static function buildItemCache(): int
    {
        $files = [
            RATHENA_DB_PATH . '/item_db_usable.yml',
            RATHENA_DB_PATH . '/item_db_equip.yml',
            RATHENA_DB_PATH . '/item_db_etc.yml',
        ];
        $importFile = dirname(RATHENA_DB_PATH) . '/import/item_db.yml';
        if (is_file($importFile)) {
            $files[] = $importFile;
        }

        $items = [];
        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }
            $handle = fopen($file, 'rb');
            if (!$handle) {
                continue;
            }

            $current = null;
            $inBody = false;
            $inSubBlock = false;
            while (($line = fgets($handle)) !== false) {
                $trimmed = ltrim($line);
                if ($trimmed === '' || $trimmed[0] === '#') {
                    continue;
                }
                if (str_starts_with($line, 'Body:')) {
                    $inBody = true;
                    continue;
                }
                if (!$inBody) {
                    continue;
                }

                if (preg_match('/^\s{2}-\s+Id:\s*(\d+)/', $line, $m)) {
                    if ($current !== null) {
                        $items[$current['id']] = $current;
                    }
                    $current = [
                        'id'     => (int)$m[1],
                        'aegis'  => '',
                        'name'   => '',
                        'type'   => 'Etc',
                        'sub'    => '',
                        'buy'    => 0,
                        'sell'   => 0,
                        'weight' => 0,
                        'atk'    => 0,
                        'matk'   => 0,
                        'def'    => 0,
                        'slots'  => 0,
                        'elv'    => 0,
                    ];
                    $inSubBlock = false;
                    continue;
                }

                if ($current === null) {
                    continue;
                }

                // Skip deeply nested or multi-line script blocks
                if (preg_match('/^\s{4}([A-Za-z0-9_]+):\s*(.*)$/', $line, $m)) {
                    $key = $m[1];
                    $val = trim($m[2]);
                    $inSubBlock = ($val === '' || $val === '|');
                    if ($inSubBlock) {
                        continue;
                    }
                    $val = trim($val, "\"'");
                    switch ($key) {
                        case 'AegisName': $current['aegis'] = $val; break;
                        case 'Name':      $current['name'] = $val; break;
                        case 'Type':      $current['type'] = $val; break;
                        case 'SubType':   $current['sub'] = $val; break;
                        case 'Buy':       $current['buy'] = (int)$val; break;
                        case 'Sell':      $current['sell'] = (int)$val; break;
                        case 'Weight':    $current['weight'] = (int)$val; break;
                        case 'Attack':    $current['atk'] = (int)$val; break;
                        case 'MagicAttack': $current['matk'] = (int)$val; break;
                        case 'Defense':   $current['def'] = (int)$val; break;
                        case 'Slots':     $current['slots'] = (int)$val; break;
                        case 'EquipLevelMin': $current['elv'] = (int)$val; break;
                    }
                }
            }
            if ($current !== null) {
                $items[$current['id']] = $current;
            }
            fclose($handle);
        }

        ksort($items);
        file_put_contents(self::ITEM_CACHE, json_encode($items, JSON_UNESCAPED_UNICODE));
        return count($items);
    }

    public static function buildMobCache(): int
    {
        $files = [RATHENA_DB_PATH . '/mob_db.yml'];
        $importFile = dirname(RATHENA_DB_PATH) . '/import/mob_db.yml';
        if (is_file($importFile)) {
            $files[] = $importFile;
        }

        $mobs = [];
        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }
            $handle = fopen($file, 'rb');
            if (!$handle) {
                continue;
            }

            $current = null;
            $inBody = false;
            $inDrops = false;
            $inModes = false;
            $dropItem = null;
            while (($line = fgets($handle)) !== false) {
                $trimmed = ltrim($line);
                if ($trimmed === '' || $trimmed[0] === '#') {
                    continue;
                }
                if (str_starts_with($line, 'Body:')) {
                    $inBody = true;
                    continue;
                }
                if (!$inBody) {
                    continue;
                }

                if (preg_match('/^\s{2}-\s+Id:\s*(\d+)/', $line, $m)) {
                    if ($current !== null) {
                        if ($dropItem !== null) {
                            $current['drops'][] = $dropItem;
                            $dropItem = null;
                        }
                        $mobs[$current['id']] = $current;
                    }
                    $current = [
                        'id'          => (int)$m[1],
                        'aegis'       => '',
                        'name'        => '',
                        'lv'          => 1,
                        'hp'          => 1,
                        'sp'          => 0,
                        'atk'         => 0,
                        'atk2'        => 0,
                        'def'         => 0,
                        'mdef'        => 0,
                        'str'         => 0,
                        'agi'         => 0,
                        'vit'         => 0,
                        'int'         => 0,
                        'dex'         => 0,
                        'luk'         => 0,
                        'atk_range'   => 1,
                        'skill_range' => 10,
                        'chase_range' => 12,
                        'walk_speed'  => 200,
                        'atk_delay'   => 0,
                        'atk_motion'  => 0,
                        'dmg_motion'  => 0,
                        'mode'        => 'Normal',
                        'modes'       => [],
                        'bexp'        => 0,
                        'jexp'        => 0,
                        'mvpexp'      => 0,
                        'size'        => 'Small',
                        'race'        => 'Formless',
                        'elem'        => 'Neutral',
                        'elemlv'      => 1,
                        'mvp'         => false,
                        'class'       => 'Normal',
                        'drops'       => [],
                    ];
                    $inDrops = false;
                    $inModes = false;
                    continue;
                }

                if ($current === null) {
                    continue;
                }

                if (preg_match('/^\s{4}([A-Za-z0-9_]+):\s*(.*)$/', $line, $m)) {
                    if ($dropItem !== null) {
                        $current['drops'][] = $dropItem;
                        $dropItem = null;
                    }
                    $key = $m[1];
                    $val = trim($m[2], " \t\r\n\"'");
                    $inDrops = ($key === 'Drops' || $key === 'MvpDrops');
                    $inModes = ($key === 'Modes');
                    if ($key === 'MvpDrops') {
                        $current['mvp'] = true;
                    }
                    if ($val === '') {
                        continue;
                    }
                    switch ($key) {
                        case 'AegisName':    $current['aegis'] = $val; break;
                        case 'Name':         $current['name'] = $val; break;
                        case 'Level':        $current['lv'] = (int)$val; break;
                        case 'Hp':           $current['hp'] = (int)$val; break;
                        case 'Sp':           $current['sp'] = (int)$val; break;
                        case 'Attack':       $current['atk'] = (int)$val; break;
                        case 'Attack2':      $current['atk2'] = (int)$val; break;
                        case 'Defense':      $current['def'] = (int)$val; break;
                        case 'MagicDefense': $current['mdef'] = (int)$val; break;
                        case 'Str':          $current['str'] = (int)$val; break;
                        case 'Agi':          $current['agi'] = (int)$val; break;
                        case 'Vit':          $current['vit'] = (int)$val; break;
                        case 'Int':          $current['int'] = (int)$val; break;
                        case 'Dex':          $current['dex'] = (int)$val; break;
                        case 'Luk':          $current['luk'] = (int)$val; break;
                        case 'AttackRange':  $current['atk_range'] = (int)$val; break;
                        case 'SkillRange':   $current['skill_range'] = (int)$val; break;
                        case 'ChaseRange':   $current['chase_range'] = (int)$val; break;
                        case 'WalkSpeed':    $current['walk_speed'] = (int)$val; break;
                        case 'AttackDelay':  $current['atk_delay'] = (int)$val; break;
                        case 'AttackMotion': $current['atk_motion'] = (int)$val; break;
                        case 'DamageMotion': $current['dmg_motion'] = (int)$val; break;
                        case 'Ai':
                            $aiMap = ['01'=>'Passive','02'=>'Passive','04'=>'Aggressive','05'=>'Passive','06'=>'Normal','08'=>'Passive','09'=>'Assist','17'=>'Passive','21'=>'Aggressive','24'=>'Normal','25'=>'Passive'];
                            $current['mode'] = $aiMap[$val] ?? 'Normal';
                            break;
                        case 'BaseExp':      $current['bexp'] = (int)$val; break;
                        case 'JobExp':       $current['jexp'] = (int)$val; break;
                        case 'MvpExp':
                            $current['mvpexp'] = (int)$val;
                            if ((int)$val > 0) {
                                $current['mvp'] = true;
                            }
                            break;
                        case 'Size':         $current['size'] = $val; break;
                        case 'Race':         $current['race'] = $val; break;
                        case 'Element':      $current['elem'] = $val; break;
                        case 'ElementLevel': $current['elemlv'] = (int)$val; break;
                        case 'Class':        $current['class'] = $val; break;
                    }
                    continue;
                }

                if ($inModes && preg_match('/^\s{6}([A-Za-z0-9_]+):\s*true/i', $line, $m)) {
                    $current['modes'][] = $m[1];
                    continue;
                }

                if ($inDrops) {
                    if (preg_match('/^\s{6}-\s+Item:\s*(.+)$/', $line, $m)) {
                        if ($dropItem !== null) {
                            $current['drops'][] = $dropItem;
                        }
                        $dropItem = ['item' => trim($m[1], " \t\r\n\"'"), 'rate' => 0];
                    } elseif ($dropItem !== null && preg_match('/^\s{8}Rate:\s*(\d+)/', $line, $m)) {
                        $dropItem['rate'] = (int)$m[1];
                    }
                }
            }
            if ($current !== null) {
                if ($dropItem !== null) {
                    $current['drops'][] = $dropItem;
                }
                $mobs[$current['id']] = $current;
            }
            fclose($handle);
        }

        ksort($mobs);
        file_put_contents(self::MOB_CACHE, json_encode($mobs, JSON_UNESCAPED_UNICODE));
        return count($mobs);
    }

    public static function allItems(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        self::ensureCache();
        $data = json_decode((string)file_get_contents(self::ITEM_CACHE), true);
        $cache = is_array($data) ? $data : [];
        return $cache;
    }

    public static function allMobs(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        self::ensureCache();
        $data = json_decode((string)file_get_contents(self::MOB_CACHE), true);
        $cache = is_array($data) ? $data : [];
        return $cache;
    }

    public static function findItem(int $id): ?array
    {
        $items = self::allItems();
        return $items[$id] ?? null;
    }

    public static function findMob(int $id): ?array
    {
        $mobs = self::allMobs();
        return $mobs[$id] ?? null;
    }

    public static function searchItems(string $q = '', string $type = '', int $page = 1, int $perPage = 30, string $sortBy = 'id'): array
    {
        $items = self::allItems();
        $qLower = mb_strtolower(trim($q));
        $filtered = [];

        foreach ($items as $item) {
            if ($type !== '' && strcasecmp($type, 'all') !== 0 && strcasecmp($item['type'], $type) !== 0) {
                continue;
            }
            if ($qLower !== '') {
                $idMatch = (string)$item['id'] === $qLower;
                $nameMatch = str_contains(mb_strtolower($item['name']), $qLower);
                $aegisMatch = str_contains(mb_strtolower($item['aegis']), $qLower);
                if (!$idMatch && !$nameMatch && !$aegisMatch) {
                    continue;
                }
            }
            $filtered[] = $item;
        }

        if ($sortBy === 'name') {
            usort($filtered, static fn(array $a, array $b): int => strcasecmp((string)$a['name'], (string)$b['name']));
        } elseif ($sortBy === 'server_count') {
            $counts = ServerData::itemCounts(array_map(static fn(array $r): int => (int)$r['id'], $filtered));
            usort($filtered, static fn(array $a, array $b): int => ($counts[(int)$b['id']] ?? 0) <=> ($counts[(int)$a['id']] ?? 0) ?: ((int)$a['id'] <=> (int)$b['id']));
        }

        $total = count($filtered);
        $offset = max(0, ($page - 1) * $perPage);
        return [
            'rows'  => array_slice($filtered, $offset, $perPage),
            'total' => $total,
            'page'  => $page,
            'pages' => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public static function searchMobs(string $q = '', string $race = '', string $onlyMvp = '', int $page = 1, int $perPage = 30, string $sortBy = 'id'): array
    {
        $mobs = self::allMobs();
        $qLower = mb_strtolower(trim($q));
        $filtered = [];

        foreach ($mobs as $mob) {
            if (($onlyMvp === '1' || $race === '__mvp') && empty($mob['mvp'])) {
                continue;
            }
            if ($race === '__normal' && !empty($mob['mvp'])) {
                continue;
            }
            if ($race !== '' && $race !== '__mvp' && $race !== '__normal' && strcasecmp($mob['race'], $race) !== 0) {
                continue;
            }
            if ($qLower !== '') {
                $idMatch = (string)$mob['id'] === $qLower;
                $nameMatch = str_contains(mb_strtolower($mob['name']), $qLower);
                $aegisMatch = str_contains(mb_strtolower($mob['aegis']), $qLower);
                if (!$idMatch && !$nameMatch && !$aegisMatch) {
                    continue;
                }
            }
            $filtered[] = $mob;
        }

        if ($sortBy === 'name') {
            usort($filtered, static fn($a, $b) => strcasecmp($a['name'], $b['name']));
        } elseif ($sortBy === 'lv') {
            usort($filtered, static fn($a, $b) => ($b['lv'] <=> $a['lv']) ?: ($a['id'] <=> $b['id']));
        } elseif ($sortBy === 'hp') {
            usort($filtered, static fn($a, $b) => ($b['hp'] <=> $a['hp']) ?: ($a['id'] <=> $b['id']));
        }

        $total = count($filtered);
        $offset = max(0, ($page - 1) * $perPage);
        return [
            'rows'  => array_slice($filtered, $offset, $perPage),
            'total' => $total,
            'page'  => $page,
            'pages' => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public static function itemsByAegis(array $aegisNames): array
    {
        $want = array_flip(array_filter($aegisNames));
        if (empty($want)) {
            return [];
        }
        $out = [];
        foreach (self::allItems() as $it) {
            $aegis = $it['aegis'] ?? '';
            if (isset($want[$aegis])) {
                $out[$aegis] = ['id' => (int)$it['id'], 'name' => (string)$it['name']];
            }
        }
        return $out;
    }

    public static function buildSpawnCache(): int
    {
        $mobNpcDir = RATHENA_ROOT . '/npc/re/mobs';
        if (!is_dir($mobNpcDir)) {
            $mobNpcDir = RATHENA_ROOT . '/npc/pre-re/mobs';
        }
        $spawns = [];
        if (is_dir($mobNpcDir)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($mobNpcDir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($file->getExtension() !== 'txt') {
                    continue;
                }
                $lines = @file($file->getPathname(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                if (!$lines) {
                    continue;
                }
                foreach ($lines as $line) {
                    $trim = ltrim($line);
                    if ($trim === '' || str_starts_with($trim, '//')) {
                        continue;
                    }
                    if (preg_match('/^([a-z0-9_]+),\d+,\d+(?:,\d+,\d+)?\t(?:boss_)?monster\t[^\t]*\t(\d+),(\d+)/i', $trim, $m)) {
                        $map = strtolower($m[1]);
                        $mobId = (int)$m[2];
                        $amt = (int)$m[3];
                        $spawns[$mobId][$map] = ($spawns[$mobId][$map] ?? 0) + $amt;
                    }
                }
            }
        }
        foreach ($spawns as $mid => $maps) {
            arsort($maps);
            $spawns[$mid] = $maps;
        }
        $dir = dirname(self::SPAWN_CACHE);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        file_put_contents(self::SPAWN_CACHE, json_encode($spawns, JSON_UNESCAPED_UNICODE));
        return count($spawns);
    }

    public static function mobSpawns(array $mobIds): array
    {
        if (self::$spawnCache === null) {
            if (!is_file(self::SPAWN_CACHE)) {
                self::buildSpawnCache();
            }
            $json = is_file(self::SPAWN_CACHE) ? file_get_contents(self::SPAWN_CACHE) : false;
            self::$spawnCache = $json ? (json_decode($json, true) ?: []) : [];
        }
        $out = [];
        foreach ($mobIds as $id) {
            $id = (int)$id;
            $out[$id] = self::$spawnCache[(string)$id] ?? self::$spawnCache[$id] ?? [];
        }
        return $out;
    }

    /**
     * Find top monsters dropping each item AegisName in the given list.
     * @param string[] $aegisNames
     * @return array<string, array<int, array{id:int, name:string, rate:int}>>
     */
    public static function droppedByForItems(array $aegisNames): array
    {
        $lookup = [];
        foreach ($aegisNames as $aegis) {
            if ($aegis !== '') {
                $lookup[$aegis] = [];
            }
        }
        if (empty($lookup)) {
            return [];
        }

        foreach (self::allMobs() as $mob) {
            if (empty($mob['drops'])) {
                continue;
            }
            foreach ($mob['drops'] as $drop) {
                $aegis = $drop['item'] ?? '';
                if (isset($lookup[$aegis])) {
                    $lookup[$aegis][] = [
                        'id'   => (int)$mob['id'],
                        'name' => (string)$mob['name'],
                        'rate' => (int)$drop['rate'],
                    ];
                }
            }
        }

        foreach ($lookup as $aegis => $list) {
            usort($list, static fn(array $a, array $b): int => $b['rate'] <=> $a['rate']);
            $lookup[$aegis] = array_slice($list, 0, 5);
        }

        return $lookup;
    }

    public static function buildDescCache(): int
    {
        if (!defined('ITEMINFO_LUA_PATH') || !is_file(ITEMINFO_LUA_PATH)) {
            return 0;
        }
        $handle = fopen(ITEMINFO_LUA_PATH, 'rb');
        if (!$handle) {
            return 0;
        }

        $descs = [];
        $resNames = [];
        $currentId = null;
        $inDesc = false;
        $lines = [];

        while (($line = fgets($handle)) !== false) {
            if (preg_match('/^\s*\[(\d+)\]\s*=\s*\{/', $line, $m)) {
                $currentId = (int)$m[1];
                $inDesc = false;
                $lines = [];
                continue;
            }
            if ($currentId === null) {
                continue;
            }
            if (!$inDesc && preg_match('/identifiedResourceName\s*=\s*"((?:\\\\.|[^"\\\\])*)"/', $line, $rm)) {
                $resNames[$currentId] = stripcslashes($rm[1]);
                continue;
            }
            if (!$inDesc && str_contains($line, 'identifiedDescriptionName')) {
                $inDesc = true;
                if (preg_match('/\{(.*)\}/', $line, $inline)) {
                    preg_match_all('/"((?:\\\\.|[^"\\\\])*)"/', $inline[1], $strs);
                    if (!empty($strs[1])) {
                        $descs[$currentId] = array_map('stripcslashes', $strs[1]);
                    }
                    $inDesc = false;
                }
                continue;
            }
            if ($inDesc) {
                if (preg_match('/^\s*\}/', $line)) {
                    if (!empty($lines)) {
                        $descs[$currentId] = $lines;
                    }
                    $inDesc = false;
                    $lines = [];
                    continue;
                }
                if (preg_match_all('/"((?:\\\\.|[^"\\\\])*)"/', $line, $strs)) {
                    foreach ($strs[1] as $s) {
                        $lines[] = stripcslashes($s);
                    }
                }
            }
        }
        fclose($handle);

        $dir = dirname(self::DESC_CACHE);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        file_put_contents(self::DESC_CACHE, json_encode($descs, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        $utf8Res = [];
        foreach ($resNames as $id => $rawRes) {
            $utf8Res[$id] = mb_check_encoding($rawRes, 'UTF-8') ? $rawRes : mb_convert_encoding($rawRes, 'UTF-8', 'ISO-8859-1');
        }
        file_put_contents(self::RES_CACHE, json_encode($utf8Res, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
        return count($descs);
    }

    public static function itemResourceName(int $itemId): ?string
    {
        if (self::$resCache === null) {
            if (!is_file(self::RES_CACHE)) {
                self::buildDescCache();
            }
            $json = is_file(self::RES_CACHE) ? file_get_contents(self::RES_CACHE) : false;
            self::$resCache = $json ? (json_decode($json, true) ?: []) : [];
        }
        $val = self::$resCache[(string)$itemId] ?? self::$resCache[$itemId] ?? null;
        return is_string($val) && $val !== '' ? $val : null;
    }

    /**
     * @param int[] $itemIds
     * @return array<int, string>
     */
    public static function itemDescriptions(array $itemIds): array
    {
        if (self::$descCache === null) {
            if (!is_file(self::DESC_CACHE)) {
                self::buildDescCache();
            }
            $json = is_file(self::DESC_CACHE) ? file_get_contents(self::DESC_CACHE) : false;
            self::$descCache = $json ? (json_decode($json, true) ?: []) : [];
        }

        $out = [];
        foreach ($itemIds as $id) {
            $id = (int)$id;
            $rawLines = self::$descCache[(string)$id] ?? self::$descCache[$id] ?? null;
            if (is_array($rawLines) && !empty($rawLines)) {
                $out[$id] = self::formatRoDesc($rawLines);
            }
        }
        return $out;
    }

    public static function formatRoDesc(array $lines): string
    {
        $htmlLines = [];
        foreach ($lines as $line) {
            $trim = trim((string)$line);
            if ($trim === '^FFFFFF_^000000' || $trim === '^ffffff_^000000' || preg_match('/^_+$/', $trim)) {
                $htmlLines[] = '<hr class="ro-desc-sep">';
                continue;
            }
            $escaped = htmlspecialchars((string)$line, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $open = false;
            $formatted = preg_replace_callback('/\^([0-9A-Fa-f]{6})/', static function (array $m) use (&$open): string {
                $hex = strtoupper($m[1]);
                $prefix = $open ? '</span>' : '';
                if ($hex === '000000') {
                    $open = false;
                    return $prefix;
                }
                $cls = match ($hex) {
                    '0000FF' => 'ro-c-blue',
                    '008000', '009900', '006600' => 'ro-c-green',
                    'FF0000', 'CC0000' => 'ro-c-red',
                    '777777', '888888' => 'ro-c-muted',
                    default => '',
                };
                $open = true;
                return $cls !== ''
                    ? "{$prefix}<span class=\"{$cls}\">"
                    : "{$prefix}<span style=\"color:#{$hex};\">";
            }, $escaped);
            if ($open) {
                $formatted .= '</span>';
            }
            $htmlLines[] = $formatted;
        }
        return implode('<br>', $htmlLines);
    }

    /**
     * Build map list from cached mob spawns for /database?tab=maps.
     */
    public static function searchMaps(string $query = '', string $category = 'ALL', string $sortBy = 'name', int $page = 1, int $perPage = 12): array
    {
        if (self::$spawnCache === null) {
            if (!is_file(self::SPAWN_CACHE)) {
                self::buildSpawnCache();
            }
            $json = is_file(self::SPAWN_CACHE) ? file_get_contents(self::SPAWN_CACHE) : false;
            self::$spawnCache = $json ? (json_decode($json, true) ?: []) : [];
        }

        $mobsById = [];
        foreach (self::allMobs() as $m) {
            $mobsById[(int)$m['id']] = $m;
        }

        $maps = [];
        foreach (self::$spawnCache as $mobId => $spawns) {
            $mid = (int)$mobId;
            $mob = $mobsById[$mid] ?? null;
            if (!$mob || !is_array($spawns)) {
                continue;
            }
            foreach ($spawns as $mapName => $cnt) {
                $mapName = (string)$mapName;
                $cnt = (int)$cnt;
                if ($mapName === '' || $cnt <= 0) {
                    continue;
                }
                if (!isset($maps[$mapName])) {
                    $maps[$mapName] = [
                        'name' => $mapName,
                        'category' => self::classifyMap($mapName),
                        'total_spawns' => 0,
                        'mobs' => [],
                    ];
                }
                $maps[$mapName]['total_spawns'] += $cnt;
                $maps[$mapName]['mobs'][] = [
                    'id' => $mid,
                    'name' => (string)$mob['name'],
                    'level' => (int)($mob['lv'] ?? 1),
                    'mvp' => !empty($mob['mvp']),
                    'count' => $cnt,
                ];
            }
        }

        $qLower = strtolower(trim($query));
        $catUpper = strtoupper(trim($category));
        $filtered = [];
        foreach ($maps as $m) {
            if ($catUpper !== '' && $catUpper !== 'ALL' && $m['category'] !== $catUpper) {
                continue;
            }
            if ($qLower !== '') {
                $hit = str_contains(strtolower($m['name']), $qLower);
                if (!$hit) {
                    foreach ($m['mobs'] as $mm) {
                        if (str_contains(strtolower($mm['name']), $qLower)) {
                            $hit = true;
                            break;
                        }
                    }
                }
                if (!$hit) {
                    continue;
                }
            }
            usort($m['mobs'], static fn(array $a, array $b): int => $b['count'] <=> $a['count']);
            $filtered[] = $m;
        }

        if ($sortBy === 'spawns') {
            usort($filtered, static fn(array $a, array $b): int => $b['total_spawns'] <=> $a['total_spawns'] ?: strcmp($a['name'], $b['name']));
        } else {
            usort($filtered, static fn(array $a, array $b): int => strcmp($a['name'], $b['name']));
        }

        $total = count($filtered);
        $pages = max(1, (int)ceil($total / max(1, $perPage)));
        $page = max(1, min($page, $pages));
        $rows = array_slice($filtered, ($page - 1) * $perPage, $perPage);

        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public static function findMap(string $mapName): ?array
    {
        $mapKey = strtolower(trim($mapName));
        if ($mapKey === '' || !preg_match('/^[a-z0-9_@-]+$/', $mapKey)) {
            return null;
        }

        $mobsById = [];
        foreach (self::allMobs() as $m) {
            $mobsById[(int)$m['id']] = $m;
        }

        $mobStats = [];
        $mobNpcDir = RATHENA_ROOT . '/npc/re/mobs';
        if (!is_dir($mobNpcDir)) {
            $mobNpcDir = RATHENA_ROOT . '/npc/pre-re/mobs';
        }
        if (is_dir($mobNpcDir)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($mobNpcDir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($file->getExtension() !== 'txt') {
                    continue;
                }
                $lines = @file($file->getPathname(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                if (!$lines) {
                    continue;
                }
                foreach ($lines as $line) {
                    $trim = ltrim($line);
                    if ($trim === '' || str_starts_with($trim, '//')) {
                        continue;
                    }
                    if (preg_match('/^([a-z0-9_@-]+),\d+,\d+(?:,\d+,\d+)?\t(?:boss_)?monster\t[^\t]*\t(\d+),(\d+)(?:,(\d+))?/i', $trim, $m)) {
                        if (strtolower($m[1]) !== $mapKey) {
                            continue;
                        }
                        $mobId = (int)$m[2];
                        $amt = (int)$m[3];
                        $delay = isset($m[4]) ? (int)$m[4] : 0;
                        if (!isset($mobStats[$mobId])) {
                            $mobStats[$mobId] = ['count' => 0, 'spots' => 0, 'delay_sum' => 0];
                        }
                        $mobStats[$mobId]['count'] += $amt;
                        $mobStats[$mobId]['spots'] += 1;
                        $mobStats[$mobId]['delay_sum'] += $delay;
                    }
                }
            }
        }

        if (empty($mobStats)) {
            if (self::$spawnCache === null) {
                if (!is_file(self::SPAWN_CACHE)) {
                    self::buildSpawnCache();
                }
                $json = is_file(self::SPAWN_CACHE) ? file_get_contents(self::SPAWN_CACHE) : false;
                self::$spawnCache = $json ? (json_decode($json, true) ?: []) : [];
            }
            foreach (self::$spawnCache as $mobId => $spawns) {
                if (is_array($spawns) && !empty($spawns[$mapKey])) {
                    $mobStats[(int)$mobId] = ['count' => (int)$spawns[$mapKey], 'spots' => 1, 'delay_sum' => 0];
                }
            }
        }

        if (empty($mobStats)) {
            return null;
        }

        $mobs = [];
        $totalSpawns = 0;
        $minLv = 999;
        $maxLv = 0;
        $totalDelayWeighted = 0;
        foreach ($mobStats as $mobId => $st) {
            $mob = $mobsById[$mobId] ?? null;
            if (!$mob) {
                continue;
            }
            $lv = (int)($mob['lv'] ?? 1);
            $cnt = (int)$st['count'];
            $spots = max(1, (int)$st['spots']);
            $avgMobDelay = (int)round($st['delay_sum'] / $spots);
            $totalSpawns += $cnt;
            $totalDelayWeighted += $avgMobDelay * $spots;
            if ($lv < $minLv) $minLv = $lv;
            if ($lv > $maxLv) $maxLv = $lv;
            $mobs[] = [
                'id'       => $mobId,
                'name'     => (string)$mob['name'],
                'level'    => $lv,
                'hp'       => (int)($mob['hp'] ?? 0),
                'element'  => (string)($mob['element'] ?? 'Neutral'),
                'race'     => (string)($mob['race'] ?? 'Formless'),
                'size'     => (string)($mob['size'] ?? 'Medium'),
                'mvp'      => !empty($mob['mvp']),
                'count'    => $cnt,
                'spots'    => $spots,
                'delay_ms' => $avgMobDelay,
            ];
        }

        if (empty($mobs)) {
            return null;
        }

        usort($mobs, static fn(array $a, array $b): int => $b['count'] <=> $a['count'] ?: strcmp($a['name'], $b['name']));
        $totalSpots = array_sum(array_column($mobs, 'spots'));
        $avgRespawnMs = $totalSpots > 0 ? (int)round($totalDelayWeighted / $totalSpots) : 0;

        return [
            'name'           => $mapKey,
            'category'       => self::classifyMap($mapKey),
            'total_spawns'   => $totalSpawns,
            'min_lv'         => $minLv === 999 ? 1 : $minLv,
            'max_lv'         => max(1, $maxLv),
            'avg_respawn_ms' => $avgRespawnMs,
            'mobs'           => $mobs,
        ];
    }

    private static function classifyMap(string $map): string
    {
        $m = strtolower($map);
        if (preg_match('/^\d+@/', $m)) {
            return 'INSTANCE';
        }
        if (str_contains($m, 'pvp_') || str_contains($m, 'guild_vs') || str_contains($m, '_are')) {
            return 'ARENA';
        }
        if (str_contains($m, '_fild')) {
            return 'FIELD';
        }
        $towns = ['prontera', 'geffen', 'morocc', 'payon', 'alberta', 'aldebaran', 'izlude', 'comodo', 'yuno', 'amatsu', 'gonryun', 'umbala', 'niflheim', 'louyang', 'ayothaya', 'einbroch', 'einbech', 'lighthalzen', 'hugel', 'rachel', 'veins', 'moscovia', 'brasilis', 'dewata', 'malangdo', 'malaya', 'eclage', 'lasagna', 'xmas', 'jawaii', 'mid_camp', 'splendide', 'manuk'];
        foreach ($towns as $t) {
            if ($m === $t || str_starts_with($m, $t . '_in')) {
                return 'TOWN';
            }
        }
        return 'DUNGEON';
    }

    /**
     * Collect all MVP Boss cards with their dropping monster metadata.
     * @return array<int, array{id:int, name:string, aegis:string, mob_id:int, mob_name:string, is_mvp:bool}>
     */
    public static function mvpBossCards(): array
    {
        $itemsByAegis = [];
        foreach (self::allItems() as $it) {
            $itemsByAegis[(string)$it['aegis']] = $it;
        }
        $cards = [];
        foreach (self::allMobs() as $m) {
            $isMvp = !empty($m['mvp']);
            $isMiniBoss = !$isMvp && strcasecmp((string)($m['class'] ?? 'Normal'), 'Boss') === 0;
            if (!$isMvp && !$isMiniBoss) {
                continue;
            }
            $allDrops = array_merge($m['drops'] ?? [], $m['mvp_drops'] ?? []);
            foreach ($allDrops as $d) {
                $aegis = (string)($d['item'] ?? '');
                $it = $itemsByAegis[$aegis] ?? null;
                if ($it && strcasecmp((string)$it['type'], 'Card') === 0) {
                    $cid = (int)$it['id'];
                    if (!isset($cards[$cid]) || ($isMvp && empty($cards[$cid]['is_mvp']))) {
                        $cards[$cid] = [
                            'id' => $cid,
                            'name' => (string)$it['name'],
                            'aegis' => $aegis,
                            'mob_id' => (int)$m['id'],
                            'mob_name' => (string)$m['name'],
                            'is_mvp' => $isMvp,
                            'type' => $isMvp ? 'MVP' : 'Mini-Boss',
                        ];
                    }
                }
            }
        }
        ksort($cards);
        return array_values($cards);
    }

    /**
     * Index skill IDs -> human-readable Description from skill_db.yml.
     * @return array<int, array{id:int, aegis:string, name:string}>
     */
    public static function allSkills(): array
    {
        if (self::$skillCache !== null) {
            return self::$skillCache;
        }
        if (is_file(self::SKILL_CACHE)) {
            $data = json_decode((string)file_get_contents(self::SKILL_CACHE), true);
            if (is_array($data)) {
                return self::$skillCache = $data;
            }
        }

        $files = [RATHENA_DB_PATH . '/skill_db.yml'];
        $imp = dirname(RATHENA_DB_PATH) . '/import/skill_db.yml';
        if (is_file($imp)) {
            $files[] = $imp;
        }

        $skills = [];
        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }
            $h = fopen($file, 'rb');
            if (!$h) {
                continue;
            }
            $cur = null;
            $inBody = false;
            while (($line = fgets($h)) !== false) {
                $t = ltrim($line);
                if ($t === '' || $t[0] === '#') {
                    continue;
                }
                if (str_starts_with($line, 'Body:')) {
                    $inBody = true;
                    continue;
                }
                if (!$inBody) {
                    continue;
                }
                if (preg_match('/^\s{2}-\s+Id:\s*(\d+)/', $line, $m)) {
                    if ($cur !== null) {
                        $skills[$cur['id']] = $cur;
                    }
                    $cur = ['id' => (int)$m[1], 'aegis' => '', 'name' => ''];
                    continue;
                }
                if ($cur === null) {
                    continue;
                }
                if (preg_match('/^\s{4}Name:\s*(.+)$/', $line, $m)) {
                    $cur['aegis'] = trim($m[1], " \t\r\n\"'");
                } elseif (preg_match('/^\s{4}Description:\s*(.+)$/', $line, $m)) {
                    $cur['name'] = trim($m[1], " \t\r\n\"'");
                }
            }
            if ($cur !== null) {
                $skills[$cur['id']] = $cur;
            }
            fclose($h);
        }

        $dir = dirname(self::SKILL_CACHE);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents(self::SKILL_CACHE, json_encode($skills, JSON_UNESCAPED_UNICODE));
        return self::$skillCache = $skills;
    }

    public static function skillName(int $skillId): string
    {
        if ($skillId <= 0) {
            return 'Normal Attack';
        }
        $skills = self::allSkills();
        if (!empty($skills[$skillId]['name'])) {
            return (string)$skills[$skillId]['name'];
        }
        if (!empty($skills[$skillId]['aegis'])) {
            return (string)$skills[$skillId]['aegis'];
        }
        return 'Skill #' . $skillId;
    }

    public static function skillIconFile(int $skillId): ?string
    {
        if ($skillId <= 0) {
            return null;
        }
        $pngOverride = WEB_ROOT . '/assets/img/skill_icons/' . $skillId . '.png';
        if (is_file($pngOverride)) {
            return $pngOverride;
        }
        $skills = self::allSkills();
        $aegis = (string)($skills[$skillId]['aegis'] ?? '');
        if ($aegis === '') {
            return null;
        }
        $texDir = WEB_ROOT . '/chargen/client/data/texture/item/';
        foreach ([strtolower($aegis) . '.bmp', $aegis . '.bmp'] as $fname) {
            $full = $texDir . $fname;
            if (is_file($full)) {
                return $full;
            }
        }
        return null;
    }

    public static function hasSkillIcon(int $skillId): bool
    {
        return self::skillIconFile($skillId) !== null;
    }
}
