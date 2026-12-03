<?php
declare(strict_types=1);

namespace App;

/**
 * Live SQL queries against rAthena (astra_main) for status, rankings, and vending.
 */
final class ServerData
{
    public static function summary(): array
    {
        $pdo = Database::connection();
        $counts = $pdo->query(
            'SELECT
                (SELECT COUNT(*) FROM `char` WHERE online = 1) AS online_players,
                (SELECT COUNT(*) FROM login WHERE state = 0) AS total_accounts,
                (SELECT COUNT(*) FROM `char` WHERE delete_date = 0) AS total_chars,
                (SELECT COUNT(*) FROM guild) AS total_guilds,
                (SELECT COUNT(*) FROM vendings) AS active_vendings'
        )->fetch() ?: [];

        $autotrade = 0;
        try {
            $autotrade = (int)$pdo->query('SELECT COUNT(*) FROM vendings WHERE autotrade = 1')->fetchColumn();
        } catch (\Throwable $e) {
            $autotrade = 0;
        }

        $ports = Helpers::serverPortsStatus();

        return [
            'online_players'    => (int)($counts['online_players'] ?? 0),
            'autotrade_players' => $autotrade,
            'total_accounts'    => (int)($counts['total_accounts'] ?? 0),
            'total_chars'       => (int)($counts['total_chars'] ?? 0),
            'total_guilds'      => (int)($counts['total_guilds'] ?? 0),
            'active_vendings'   => (int)($counts['active_vendings'] ?? 0),
            'ports'             => $ports,
            'server_online'     => ($ports['login'] && $ports['char'] && $ports['map']),
        ];
    }

    private static function gmFilter(): string
    {
        return (defined('HIDE_GM_RANKINGS') && HIDE_GM_RANKINGS) ? ' AND l.group_id < 10' : '';
    }

    public static function champions(): array
    {
        $pdo = Database::connection();
        $gmFilter = self::gmFilter();

        $mvp = false;
        try {
            $mvp = $pdo->query(
                "SELECT c.name, COUNT(m.mvp_id) AS kills
                 FROM mvplog m
                 INNER JOIN `char` c ON c.char_id = m.kill_char_id
                 INNER JOIN login l ON l.account_id = c.account_id
                 WHERE c.delete_date = 0{$gmFilter}
                 GROUP BY c.char_id, c.name
                 ORDER BY kills DESC
                 LIMIT 1"
            )->fetch();
        } catch (\Throwable $e) {
            $mvp = false;
        }

        $woe = $pdo->query(
            'SELECT g.name, g.master, COUNT(gc.castle_id) AS castles
             FROM guild_castle gc
             INNER JOIN guild g ON g.guild_id = gc.guild_id
             GROUP BY g.guild_id, g.name, g.master
             ORDER BY castles DESC
             LIMIT 1'
        )->fetch();
        if (!$woe) {
            $woe = $pdo->query(
                'SELECT g.name, g.master
                 FROM guild g
                 ORDER BY g.guild_lv DESC, g.exp DESC
                 LIMIT 1'
            )->fetch();
        }

        $pvpChamp = false;
        try {
            $pvpChamp = $pdo->query(
                "SELECT c.name, SUM(ps.points) AS total_points, SUM(ps.kills) AS total_kills
                 FROM pvp_stats ps
                 INNER JOIN `char` c ON c.char_id = ps.char_id
                 INNER JOIN login l ON l.account_id = c.account_id
                 WHERE c.delete_date = 0{$gmFilter}
                 GROUP BY c.char_id, c.name
                 HAVING total_kills > 0
                 ORDER BY total_points DESC, total_kills DESC
                 LIMIT 1"
            )->fetch();
        } catch (\Throwable $e) {
            $pvpChamp = false;
        }

        if (!$pvpChamp) {
            $pvpChamp = $pdo->query(
                "SELECT c.name, c.base_level
                 FROM `char` c
                 INNER JOIN login l ON l.account_id = c.account_id
                 WHERE c.delete_date = 0{$gmFilter}
                 ORDER BY c.base_level DESC, c.job_level DESC, c.base_exp DESC
                 LIMIT 1"
            )->fetch();
        }

        return [
            'pvp'        => $pvpChamp ? $pvpChamp['name'] : '—',
            'woe'        => $woe ? $woe['name'] : '—',
            'woe_sprite' => $woe ? $woe['master'] : '',
            'mvp'        => $mvp ? $mvp['name'] : '—',
        ];
    }

    public static function topPreview(): array
    {
        $pdo = Database::connection();
        $gmFilter = self::gmFilter();
        $players = $pdo->query(
            "SELECT c.char_id, c.name, c.class, c.base_level, c.job_level, c.online, g.name AS guild_name
             FROM `char` c
             INNER JOIN login l ON l.account_id = c.account_id
             LEFT JOIN guild g ON g.guild_id = c.guild_id
             WHERE c.delete_date = 0{$gmFilter}
             ORDER BY c.base_level DESC, c.job_level DESC, c.base_exp DESC
             LIMIT 5"
        )->fetchAll();

        $guilds = $pdo->query(
            'SELECT g.guild_id, g.name, g.master, g.guild_lv, g.average_lv, g.exp,
                    (SELECT COUNT(*) FROM guild_member gm WHERE gm.guild_id = g.guild_id) AS member_count,
                    (SELECT COUNT(*) FROM guild_castle gc WHERE gc.guild_id = g.guild_id) AS castle_count
             FROM guild g
             ORDER BY g.guild_lv DESC, g.exp DESC
             LIMIT 5'
        )->fetchAll();

        return ['players' => $players, 'guilds' => $guilds];
    }

    /**
     * Aggregate live item counts held across inventory, cart_inventory, and storage in astra_main.
     * @param int[] $itemIds
     * @return array<int, int>
     */
    public static function itemCounts(array $itemIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $itemIds), static fn($id) => $id > 0)));
        if (empty($ids)) {
            return [];
        }
        $counts = array_fill_keys($ids, 0);
        try {
            $pdo = Database::connection();
            $in = implode(',', $ids);
            foreach (['inventory', 'cart_inventory', 'storage', 'guild_storage'] as $table) {
                $rows = $pdo->query("SELECT nameid, SUM(amount) AS total FROM `{$table}` WHERE nameid IN ({$in}) GROUP BY nameid")->fetchAll();
                foreach ($rows as $r) {
                    $nid = (int)$r['nameid'];
                    $counts[$nid] = ($counts[$nid] ?? 0) + (int)$r['total'];
                }
            }
        } catch (\Throwable $e) {
            // Keep zeroes if a table is unavailable
        }
        return $counts;
    }

    /**
     * Count card ownership per storage bucket (inventory, cart, storage, guild_storage, equipped) for MVP card tracker.
     * @param int[] $cardIds
     * @return array<int, array{inv:int, cart:int, storage:int, equipped:int, total:int}>
     */
    public static function mvpCardBreakdown(array $cardIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $cardIds), static fn($id) => $id > 0)));
        $out = [];
        foreach ($ids as $id) {
            $out[$id] = ['inv' => 0, 'cart' => 0, 'storage' => 0, 'equipped' => 0, 'total' => 0];
        }
        if (empty($ids)) {
            return $out;
        }
        $in = implode(',', $ids);
        $idMap = array_flip($ids);
        try {
            $pdo = Database::connection();
            foreach (['inventory' => 'inv', 'cart_inventory' => 'cart', 'storage' => 'storage', 'guild_storage' => 'storage'] as $table => $key) {
                $rows = $pdo->query("SELECT nameid, card0, card1, card2, card3, amount FROM `{$table}` WHERE nameid IN ({$in}) OR card0 IN ({$in}) OR card1 IN ({$in}) OR card2 IN ({$in}) OR card3 IN ({$in})")->fetchAll();
                foreach ($rows as $r) {
                    $amt = max(1, (int)$r['amount']);
                    $nid = (int)$r['nameid'];
                    if (isset($idMap[$nid])) {
                        $out[$nid][$key] += $amt;
                        $out[$nid]['total'] += $amt;
                    }
                    foreach (['card0', 'card1', 'card2', 'card3'] as $cf) {
                        $cid = (int)$r[$cf];
                        if ($cid > 0 && isset($idMap[$cid])) {
                            $out[$cid]['equipped'] += $amt;
                            $out[$cid]['total'] += $amt;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // Keep zeroes if table unavailable
        }
        return $out;
    }

    /**
     * Live active vending listings for a specific item ID.
     */
    public static function itemCommerce(int $itemId): array
    {
        $rows = [];
        try {
            $pdo = Database::connection();
            $stmt = $pdo->prepare(
                'SELECT v.id AS vending_id, v.title, v.map, v.x, v.y, v.autotrade,
                        c.name AS vendor_name, vi.amount, vi.price
                 FROM vending_items vi
                 INNER JOIN vendings v ON v.id = vi.vending_id
                 INNER JOIN cart_inventory ci ON ci.id = vi.cartinventory_id
                 INNER JOIN `char` c ON c.char_id = v.char_id
                 WHERE ci.nameid = ?
                 ORDER BY vi.price ASC'
            );
            $stmt->execute([$itemId]);
            $rows = $stmt->fetchAll();
        } catch (\Throwable $e) {
            $rows = [];
        }

        $totalStock = 0;
        $shops = [];
        $prices = [];
        foreach ($rows as $r) {
            $totalStock += (int)$r['amount'];
            $shops[(int)$r['vending_id']] = true;
            $prices[] = (int)$r['price'];
        }

        return [
            'rows'         => $rows,
            'cheapest'     => !empty($prices) ? min($prices) : null,
            'average'      => !empty($prices) ? (int)round(array_sum($prices) / count($prices)) : null,
            'high'         => !empty($prices) ? max($prices) : null,
            'total_stock'  => $totalStock,
            'active_shops' => count($shops),
        ];
    }

    public static function rankings(string $type = 'level', string $search = '', int $page = 1, int $perPage = 25, ?int $classId = null): array
    {
        $pdo = Database::connection();
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $search = trim($search);
        $like = '%' . $search . '%';

        switch ($type) {
            case 'guild':
                $where = $search !== '' ? 'WHERE (g.name LIKE ? OR g.master LIKE ?)' : '';
                $params = $search !== '' ? [$like, $like] : [];
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM guild g $where");
                $countStmt->execute($params);
                $total = (int)$countStmt->fetchColumn();

                $sql = "SELECT g.guild_id, g.name, g.master, g.guild_lv, g.average_lv, g.max_member, g.exp,
                               (SELECT COUNT(*) FROM guild_member gm WHERE gm.guild_id = g.guild_id) AS member_count,
                               (SELECT COUNT(*) FROM guild_castle gc WHERE gc.guild_id = g.guild_id) AS castle_count
                        FROM guild g
                        $where
                        ORDER BY g.guild_lv DESC, g.exp DESC
                        LIMIT $perPage OFFSET $offset";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                return ['rows' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => max(1, (int)ceil($total / $perPage))];

            case 'zeny':
                $where = 'WHERE c.delete_date = 0' . self::gmFilter();
                $params = [];
                if ($classId !== null && $classId >= 0) {
                    $where .= ' AND c.class = ?';
                    $params[] = $classId;
                }
                if ($search !== '') {
                    $where .= ' AND c.name LIKE ?';
                    $params[] = $like;
                }
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM `char` c INNER JOIN login l ON l.account_id = c.account_id $where");
                $countStmt->execute($params);
                $total = (int)$countStmt->fetchColumn();

                $sql = "SELECT c.char_id, c.name, c.class, c.base_level, c.job_level, c.zeny, c.online, g.name AS guild_name
                        FROM `char` c
                        INNER JOIN login l ON l.account_id = c.account_id
                        LEFT JOIN guild g ON g.guild_id = c.guild_id
                        $where
                        ORDER BY c.zeny DESC, c.base_level DESC
                        LIMIT $perPage OFFSET $offset";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                return ['rows' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => max(1, (int)ceil($total / $perPage))];

            case 'pvp':
                try {
                    $where = 'WHERE c.delete_date = 0' . self::gmFilter();
                    $params = [];
                    if ($classId !== null && $classId >= 0) {
                        $where .= ' AND c.class = ?';
                        $params[] = $classId;
                    }
                    if ($search !== '') {
                        $where .= ' AND c.name LIKE ?';
                        $params[] = $like;
                    }
                    $countStmt = $pdo->prepare(
                        "SELECT COUNT(DISTINCT ps.char_id)
                         FROM pvp_stats ps
                         INNER JOIN `char` c ON c.char_id = ps.char_id
                         INNER JOIN login l ON l.account_id = c.account_id
                         $where"
                    );
                    $countStmt->execute($params);
                    $total = (int)$countStmt->fetchColumn();

                    $sql = "SELECT c.char_id, c.name, c.class, c.base_level, c.job_level, c.online, g.name AS guild_name,
                                   SUM(ps.kills) AS pvp_kills, SUM(ps.deaths) AS pvp_deaths, SUM(ps.points) AS pvp_points,
                                   MAX(ps.best_streak) AS best_streak
                            FROM pvp_stats ps
                            INNER JOIN `char` c ON c.char_id = ps.char_id
                            INNER JOIN login l ON l.account_id = c.account_id
                            LEFT JOIN guild g ON g.guild_id = c.guild_id
                            $where
                            GROUP BY c.char_id, c.name, c.class, c.base_level, c.job_level, c.online, g.name
                            HAVING (pvp_kills > 0 OR pvp_deaths > 0)
                            ORDER BY pvp_points DESC, pvp_kills DESC, pvp_deaths ASC
                            LIMIT $perPage OFFSET $offset";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    return ['rows' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => max(1, (int)ceil($total / $perPage))];
                } catch (\Throwable $e) {
                    return ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
                }

            case 'mvp':
                try {
                    $where = 'WHERE c.delete_date = 0' . self::gmFilter();
                    $params = [];
                    if ($classId !== null && $classId >= 0) {
                        $where .= ' AND c.class = ?';
                        $params[] = $classId;
                    }
                    if ($search !== '') {
                        $where .= ' AND c.name LIKE ?';
                        $params[] = $like;
                    }
                    $countStmt = $pdo->prepare(
                        "SELECT COUNT(DISTINCT m.kill_char_id)
                         FROM mvplog m
                         INNER JOIN `char` c ON c.char_id = m.kill_char_id
                         INNER JOIN login l ON l.account_id = c.account_id
                         $where"
                    );
                    $countStmt->execute($params);
                    $total = (int)$countStmt->fetchColumn();

                    $sql = "SELECT c.char_id, c.name, c.class, c.base_level, c.online, g.name AS guild_name,
                                   COUNT(m.mvp_id) AS mvp_kills, MAX(m.mvp_date) AS last_mvp
                            FROM mvplog m
                            INNER JOIN `char` c ON c.char_id = m.kill_char_id
                            INNER JOIN login l ON l.account_id = c.account_id
                            LEFT JOIN guild g ON g.guild_id = c.guild_id
                            $where
                            GROUP BY c.char_id, c.name, c.class, c.base_level, c.online, g.name
                            ORDER BY mvp_kills DESC, last_mvp DESC
                            LIMIT $perPage OFFSET $offset";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    return ['rows' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => max(1, (int)ceil($total / $perPage))];
                } catch (\Throwable $e) {
                    return ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
                }

            case 'castles':
                $sql = 'SELECT gc.castle_id, gc.guild_id, gc.economy, gc.defense, g.name AS guild_name, g.master
                        FROM guild_castle gc
                        LEFT JOIN guild g ON g.guild_id = gc.guild_id
                        ORDER BY gc.castle_id ASC';
                $rows = $pdo->query($sql)->fetchAll();
                return ['rows' => $rows, 'total' => count($rows), 'page' => 1, 'pages' => 1];

            case 'level':
            default:
                $where = 'WHERE c.delete_date = 0' . self::gmFilter();
                $params = [];
                if ($classId !== null && $classId >= 0) {
                    $where .= ' AND c.class = ?';
                    $params[] = $classId;
                }
                if ($search !== '') {
                    $where .= ' AND c.name LIKE ?';
                    $params[] = $like;
                }
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM `char` c INNER JOIN login l ON l.account_id = c.account_id $where");
                $countStmt->execute($params);
                $total = (int)$countStmt->fetchColumn();

                $sql = "SELECT c.char_id, c.name, c.class, c.base_level, c.job_level, c.base_exp, c.online, c.last_map, g.name AS guild_name
                        FROM `char` c
                        INNER JOIN login l ON l.account_id = c.account_id
                        LEFT JOIN guild g ON g.guild_id = c.guild_id
                        $where
                        ORDER BY c.base_level DESC, c.job_level DESC, c.base_exp DESC
                        LIMIT $perPage OFFSET $offset";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                return ['rows' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => max(1, (int)ceil($total / $perPage))];
        }
    }

    public static function whosell(string $search = '', int $page = 1, int $perPage = 25, string $sort = 'price-asc'): array
    {
        $pdo = Database::connection();
        $sql = 'SELECT v.id AS vending_id, v.title, v.map, v.x, v.y, v.autotrade,
                       c.name AS vendor_name,
                       vi.amount, vi.price,
                       ci.nameid, ci.refine, ci.card0, ci.card1, ci.card2, ci.card3
                FROM vending_items vi
                INNER JOIN vendings v ON v.id = vi.vending_id
                INNER JOIN cart_inventory ci ON ci.id = vi.cartinventory_id
                INNER JOIN `char` c ON c.char_id = v.char_id
                ORDER BY vi.price ASC';
        $all = $pdo->query($sql)->fetchAll();
        $itemsDb = ItemMobDb::allItems();

        $q = mb_strtolower(trim($search));
        $enriched = [];
        $allShops = [];
        $matchedShops = [];
        $matchedMaps = [];

        foreach ($all as $row) {
            $itemId = (int)$row['nameid'];
            $itemInfo = $itemsDb[$itemId] ?? null;
            $itemName = $itemInfo['name'] ?? ("Item #" . $itemId);
            $slots = (int)($itemInfo['slots'] ?? 0);

            $cards = [];
            $cardItems = [];
            $c0Flag = (int)$row['card0'];
            if ($c0Flag !== 254 && $c0Flag !== 255) {
                foreach (['card0', 'card1', 'card2', 'card3'] as $ck) {
                    $cid = (int)$row[$ck];
                    if ($cid > 0 && isset($itemsDb[$cid])) {
                        $cName = $itemsDb[$cid]['name'] ?? ("Item #{$cid}");
                        $cards[] = $cName;
                        $cardItems[] = ['id' => $cid, 'name' => $cName];
                    }
                }
            }

            $vid = (int)$row['vending_id'];
            $titleStr = (string)$row['title'];
            $isCoinShop = (bool)preg_match('/coin|cash|donate|dp|tcg/i', $titleStr);
            $row['item_name'] = $itemName;
            $row['item_slots'] = $slots;
            $row['item_type'] = $itemInfo['type'] ?? 'Etc';
            $row['cards'] = $cards;
            $row['card_items'] = $cardItems;
            $row['currency_tag'] = $isCoinShop ? 'COINS' : 'ZENY';

            if (!isset($allShops[$vid])) {
                $allShops[$vid] = [
                    'id'           => $vid,
                    'title'        => $titleStr,
                    'vendor_name'  => (string)$row['vendor_name'],
                    'map'          => (string)$row['map'],
                    'x'            => (int)$row['x'],
                    'y'            => (int)$row['y'],
                    'autotrade'    => (int)$row['autotrade'],
                    'currency_tag' => $row['currency_tag'],
                    'items'        => [],
                ];
            }
            $allShops[$vid]['items'][] = [
                'nameid'     => $itemId,
                'item_name'  => $itemName,
                'item_slots' => $slots,
                'item_type'  => $row['item_type'],
                'weight'     => (int)($itemInfo['weight'] ?? 0),
                'def'        => (int)($itemInfo['def'] ?? 0),
                'atk'        => (int)($itemInfo['atk'] ?? 0),
                'refine'     => (int)$row['refine'],
                'amount'     => (int)$row['amount'],
                'price'      => (int)$row['price'],
                'card_items' => $cardItems,
            ];

            if ($q !== '') {
                $match = (string)$itemId === $q
                    || str_contains(mb_strtolower($itemName), $q)
                    || str_contains(mb_strtolower($titleStr), $q)
                    || str_contains(mb_strtolower((string)$row['vendor_name']), $q)
                    || str_contains(mb_strtolower((string)$row['map']), $q);
                if (!$match) {
                    continue;
                }
            }

            $matchedShops[$vid] = true;
            $matchedMaps[(string)$row['map']] = true;
            $enriched[] = $row;
        }

        switch ($sort) {
            case 'price-desc':
                usort($enriched, static fn($a, $b) => (int)$b['price'] <=> (int)$a['price']);
                break;
            case 'amount-desc':
                usort($enriched, static fn($a, $b) => (int)$b['amount'] <=> (int)$a['amount']);
                break;
            case 'amount-asc':
                usort($enriched, static fn($a, $b) => (int)$a['amount'] <=> (int)$b['amount']);
                break;
            case 'name-asc':
                usort($enriched, static fn($a, $b) => strcasecmp((string)$a['item_name'], (string)$b['item_name']));
                break;
            case 'name-desc':
                usort($enriched, static fn($a, $b) => strcasecmp((string)$b['item_name'], (string)$a['item_name']));
                break;
            case 'price-asc':
            default:
                usort($enriched, static fn($a, $b) => (int)$a['price'] <=> (int)$b['price']);
                break;
        }

        $total = count($enriched);
        $pages = max(1, (int)ceil($total / max(1, $perPage)));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;
        $pageRows = array_slice($enriched, $offset, $perPage);

        $pageShops = [];
        $shopItemIds = [];
        foreach ($pageRows as $pr) {
            $vid = (int)$pr['vending_id'];
            if (isset($allShops[$vid]) && !isset($pageShops[$vid])) {
                $pageShops[$vid] = $allShops[$vid];
                foreach ($allShops[$vid]['items'] as $si) {
                    $shopItemIds[(int)$si['nameid']] = true;
                }
            }
        }
        $shopDescs = !empty($shopItemIds) ? ItemMobDb::itemDescriptions(array_keys($shopItemIds)) : [];
        foreach ($pageShops as $vid => $shop) {
            foreach ($shop['items'] as $idx => $si) {
                $nid = (int)$si['nameid'];
                $pageShops[$vid]['items'][$idx]['desc_html'] = $shopDescs[$nid] ?? '';
            }
        }

        return [
            'rows'        => $pageRows,
            'total'       => $total,
            'page'        => $page,
            'pages'       => $pages,
            'total_shops' => count($matchedShops),
            'total_maps'  => count($matchedMaps),
            'shops'       => $pageShops,
        ];
    }

    public static function guildEmblemHex(int $guildId): ?string
    {
        if ($guildId <= 0) {
            return null;
        }
        try {
            $pdo = Database::connection();
            $st = $pdo->prepare('SELECT emblem_data FROM guild WHERE guild_id = ? LIMIT 1');
            $st->execute([$guildId]);
            $hex = $st->fetchColumn();
            return (is_string($hex) && $hex !== '') ? $hex : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Fetch guild emblem binary from modern `guild_emblems` table or legacy `guild.emblem_data`.
     * @return array{type:string, data:string}|null
     */
    public static function guildEmblemData(int $guildId): ?array
    {
        if ($guildId <= 0) {
            return null;
        }
        $pdo = Database::connection();
        try {
            $st = $pdo->prepare(
                'SELECT file_type, file_data
                 FROM guild_emblems
                 WHERE guild_id = ? AND file_data IS NOT NULL AND OCTET_LENGTH(file_data) > 0
                 ORDER BY version DESC
                 LIMIT 1'
            );
            $st->execute([$guildId]);
            $row = $st->fetch();
            if ($row && is_string($row['file_data']) && $row['file_data'] !== '') {
                $bin = $row['file_data'];
                if (!str_starts_with($bin, 'BM') && !str_starts_with($bin, 'GIF8') && !str_starts_with($bin, "\x89PNG")) {
                    $un = @gzuncompress($bin);
                    if (is_string($un) && $un !== '') {
                        $bin = $un;
                    }
                }
                $type = strtoupper((string)$row['file_type']);
                if (str_starts_with($bin, 'GIF8')) {
                    $type = 'GIF';
                } elseif (str_starts_with($bin, "\x89PNG")) {
                    $type = 'PNG';
                } elseif (str_starts_with($bin, 'BM')) {
                    $type = 'BMP';
                }
                return ['type' => $type, 'data' => $bin];
            }
        } catch (\Throwable $e) {
            // Fall through to legacy guild.emblem_data
        }

        $hex = self::guildEmblemHex($guildId);
        if ($hex !== null) {
            $packed = @pack('H*', $hex);
            $bin = is_string($packed) ? (@gzuncompress($packed) ?: $packed) : false;
            if (is_string($bin) && $bin !== '') {
                return ['type' => str_starts_with($bin, 'GIF8') ? 'GIF' : 'BMP', 'data' => $bin];
            }
        }
        return null;
    }

    /**
     * Full PvP Profile payload for /profile/pvp/<Name>.
     */
    public static function pvpProfile(string $charName, array $opts = []): ?array
    {
        $charName = trim($charName);
        if ($charName === '') {
            return null;
        }
        $pdo = Database::connection();
        $st = $pdo->prepare(
            "SELECT c.char_id, c.name, c.class, c.base_level, c.job_level, c.max_hp, c.max_sp, c.online,
                    c.guild_id, g.name AS guild_name,
                    ((g.emblem_data IS NOT NULL AND g.emblem_data != '')
                     OR EXISTS (SELECT 1 FROM guild_emblems ge WHERE ge.guild_id = g.guild_id AND ge.file_data IS NOT NULL AND OCTET_LENGTH(ge.file_data) > 0)) AS has_emblem,
                    COALESCE(
                        (SELECT CONCAT(ge2.version, '_', LEFT(MD5(ge2.file_data), 8))
                         FROM guild_emblems ge2
                         WHERE ge2.guild_id = g.guild_id AND ge2.file_data IS NOT NULL AND OCTET_LENGTH(ge2.file_data) > 0
                         ORDER BY ge2.version DESC LIMIT 1),
                        CONCAT(COALESCE(g.emblem_id, 0), '_', LEFT(MD5(COALESCE(g.emblem_data, '')), 8))
                    ) AS emblem_ver
             FROM `char` c
             INNER JOIN login l ON l.account_id = c.account_id
             LEFT JOIN guild g ON g.guild_id = c.guild_id
             WHERE c.name = ? AND c.delete_date = 0
             LIMIT 1"
        );
        $st->execute([$charName]);
        $char = $st->fetch();
        if (!$char) {
            return null;
        }

        $cid = (int)$char['char_id'];
        $rawMf = (string)($opts['mapflag'] ?? 'all');
        $mapflag = in_array($rawMf, ['all', '0', '4'], true) ? $rawMf : 'all';
        $limit = (int)($opts['limit'] ?? 10);
        if (!in_array($limit, [10, 20, 50], true)) {
            $limit = 10;
        }
        $killQ = trim((string)($opts['kill_q'] ?? ''));
        $killP = max(1, (int)($opts['kill_p'] ?? 1));
        $deathQ = trim((string)($opts['death_q'] ?? ''));
        $deathP = max(1, (int)($opts['death_p'] ?? 1));
        $archiveP = max(1, (int)($opts['archive_p'] ?? 1));

        $emptySummary = [
            'kills' => 0, 'deaths' => 0, 'points' => 0, 'kd' => '0.00',
            'streaks' => 0, 'best_streak' => 0,
            'top_single_hit' => 0, 'damage_done' => 0, 'damage_received' => 0,
            'dmg_ratio' => '0.0x', 'dmg_done_pct' => 50.0,
            'hp_potions' => 0, 'sp_potions' => 0, 'zeny_spent' => 0,
            'red_gems' => 0, 'blue_gems' => 0, 'yellow_gems' => 0,
            'ammo_used' => 0, 'acid_demo_used' => 0, 'poison_bottles' => 0,
            'sp_used' => 0, 'support_skills' => 0, 'healing_done' => 0,
        ];

        $mfRows = [];
        try {
            $mfSt = $pdo->prepare('SELECT * FROM pvp_stats WHERE char_id = ?');
            $mfSt->execute([$cid]);
            foreach ($mfSt->fetchAll() as $r) {
                $mfRows[(int)$r['mapflag']] = $r;
            }
        } catch (\Throwable $e) {
            $mfRows = [];
        }

        $sumFields = [
            'kills', 'deaths', 'points', 'streaks', 'damage_done', 'damage_received',
            'hp_potions', 'sp_potions', 'zeny_spent', 'red_gems', 'blue_gems', 'yellow_gems',
            'ammo_used', 'acid_demo_used', 'poison_bottles', 'sp_used', 'support_skills', 'healing_done',
        ];
        $summary = $emptySummary;
        $selectedRows = $mapflag === 'all'
            ? array_values($mfRows)
            : (isset($mfRows[(int)$mapflag]) ? [$mfRows[(int)$mapflag]] : []);
        foreach ($selectedRows as $sr) {
            foreach ($sumFields as $f) {
                $summary[$f] += (int)($sr[$f] ?? 0);
            }
            $summary['top_single_hit'] = max($summary['top_single_hit'], (int)($sr['top_single_hit'] ?? 0));
            $summary['best_streak'] = max($summary['best_streak'], (int)($sr['best_streak'] ?? 0));
        }

        $totalKillsAll = 0;
        $totalDeathsAll = 0;
        $totalPointsAll = 0;
        foreach ($mfRows as $sr) {
            $totalKillsAll += (int)$sr['kills'];
            $totalDeathsAll += (int)$sr['deaths'];
            $totalPointsAll += (int)$sr['points'];
        }

        $calcKd = static function (int $k, int $d): string {
            if ($d <= 0) {
                return number_format((float)$k, 2);
            }
            return number_format($k / $d, 2);
        };
        $summary['kd'] = $calcKd($summary['kills'], $summary['deaths']);
        $totalDmg = $summary['damage_done'] + $summary['damage_received'];
        $summary['dmg_done_pct'] = $totalDmg > 0 ? round(($summary['damage_done'] / $totalDmg) * 100, 1) : 50.0;
        if ($summary['damage_received'] > 0) {
            $summary['dmg_ratio'] = number_format($summary['damage_done'] / $summary['damage_received'], 1) . 'x';
        } elseif ($summary['damage_done'] > 0) {
            $summary['dmg_ratio'] = number_format((float)$summary['damage_done'], 1) . 'x';
        } else {
            $summary['dmg_ratio'] = '0.0x';
        }

        $ranksByMapflag = [];
        foreach ([0 => 'PvP Arena', 4 => 'Mapflag 4'] as $mfId => $mfLabel) {
            $mr = $mfRows[$mfId] ?? [];
            $mk = (int)($mr['kills'] ?? 0);
            $md = (int)($mr['deaths'] ?? 0);
            $mp = (int)($mr['points'] ?? 0);
            $ranksByMapflag[] = [
                'mapflag' => $mfId,
                'label'   => $mfLabel,
                'kills'   => $mk,
                'deaths'  => $md,
                'points'  => $mp,
                'kd'      => $calcKd($mk, $md),
            ];
        }

        $topSkills = [];
        try {
            if ($mapflag === 'all') {
                $skSt = $pdo->prepare('SELECT skill_id, SUM(cast_count) AS casts FROM pvp_skill_stats WHERE char_id = ? GROUP BY skill_id ORDER BY casts DESC LIMIT 10');
                $skSt->execute([$cid]);
            } else {
                $skSt = $pdo->prepare('SELECT skill_id, cast_count AS casts FROM pvp_skill_stats WHERE char_id = ? AND mapflag = ? ORDER BY casts DESC LIMIT 10');
                $skSt->execute([$cid, (int)$mapflag]);
            }
            foreach ($skSt->fetchAll() as $sr) {
                $sid = (int)$sr['skill_id'];
                $topSkills[] = [
                    'skill_id' => $sid,
                    'name'     => ItemMobDb::skillName($sid),
                    'casts'    => (int)$sr['casts'],
                    'has_icon' => ItemMobDb::hasSkillIcon($sid),
                ];
            }
        } catch (\Throwable $e) {
            $topSkills = [];
        }

        $queryLog = static function (bool $isKill, string $q, int $p) use ($pdo, $cid, $mapflag, $limit): array {
            $colCid = $isKill ? 'killer_char_id' : 'victim_char_id';
            $otherCol = $isKill ? 'victim_name' : 'killer_name';
            $where = "WHERE {$colCid} = ?";
            $params = [$cid];
            if ($mapflag !== 'all') {
                $where .= ' AND mapflag = ?';
                $params[] = (int)$mapflag;
            }
            if ($q !== '') {
                $like = '%' . $q . '%';
                $where .= " AND ({$otherCol} LIKE ? OR map LIKE ?)";
                $params[] = $like;
                $params[] = $like;
            }
            try {
                $cntSt = $pdo->prepare("SELECT COUNT(*) FROM pvp_logs {$where}");
                $cntSt->execute($params);
                $total = (int)$cntSt->fetchColumn();
                $pages = max(1, (int)ceil($total / $limit));
                $p = min($p, $pages);
                $offset = ($p - 1) * $limit;

                $rowsSt = $pdo->prepare(
                    "SELECT id, created_at, map, mapflag, killer_name, victim_name, skill_id, points_gained
                     FROM pvp_logs {$where}
                     ORDER BY created_at DESC, id DESC
                     LIMIT {$limit} OFFSET {$offset}"
                );
                $rowsSt->execute($params);
                $rows = [];
                foreach ($rowsSt->fetchAll() as $r) {
                    $sid = (int)$r['skill_id'];
                    $rows[] = [
                        'id'         => (int)$r['id'],
                        'created_at' => substr((string)$r['created_at'], 0, 16),
                        'map'        => (string)$r['map'],
                        'mapflag'    => (int)$r['mapflag'],
                        'target'     => $isKill ? (string)$r['victim_name'] : (string)$r['killer_name'],
                        'skill_id'   => $sid,
                        'skill_name' => ItemMobDb::skillName($sid),
                        'has_icon'   => ItemMobDb::hasSkillIcon($sid),
                    ];
                }
                return ['rows' => $rows, 'total' => $total, 'page' => $p, 'pages' => $pages];
            } catch (\Throwable $e) {
                return ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
            }
        };

        $killLog = $queryLog(true, $killQ, $killP);
        $deathLog = $queryLog(false, $deathQ, $deathP);

        $archive = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
        try {
            $mfClause = $mapflag !== 'all' ? ' AND mapflag = ' . (int)$mapflag : '';
            $unionSql = "
                SELECT DATE_SUB(DATE(created_at), INTERVAL WEEKDAY(created_at) DAY) AS week_start,
                       mapflag,
                       SUM(kills) AS kills,
                       SUM(deaths) AS deaths,
                       SUM(points) AS points
                FROM (
                    SELECT created_at, mapflag, 1 AS kills, 0 AS deaths, points_gained AS points
                    FROM pvp_logs WHERE killer_char_id = ?{$mfClause}
                    UNION ALL
                    SELECT created_at, mapflag, 0 AS kills, 1 AS deaths, 0 AS points
                    FROM pvp_logs WHERE victim_char_id = ?{$mfClause}
                ) t
                GROUP BY week_start, mapflag
            ";
            $cntSt = $pdo->prepare("SELECT COUNT(*) FROM ({$unionSql}) a");
            $cntSt->execute([$cid, $cid]);
            $arcTotal = (int)$cntSt->fetchColumn();
            $arcPages = max(1, (int)ceil($arcTotal / $limit));
            $archiveP = min($archiveP, $arcPages);
            $arcOffset = ($archiveP - 1) * $limit;

            $arcSt = $pdo->prepare("{$unionSql} ORDER BY week_start DESC, mapflag ASC LIMIT {$limit} OFFSET {$arcOffset}");
            $arcSt->execute([$cid, $cid]);
            $arcRows = [];
            foreach ($arcSt->fetchAll() as $ar) {
                $amf = (int)$ar['mapflag'];
                $arcRows[] = [
                    'week_start'    => (string)$ar['week_start'],
                    'mapflag'       => $amf,
                    'mapflag_label' => $amf === 0 ? 'PvP Arena' : ('Mapflag ' . $amf),
                    'kills'         => (int)$ar['kills'],
                    'deaths'        => (int)$ar['deaths'],
                    'points'        => (int)$ar['points'],
                ];
            }
            $archive = ['rows' => $arcRows, 'total' => $arcTotal, 'page' => $archiveP, 'pages' => $arcPages];
        } catch (\Throwable $e) {
            $archive = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
        }

        return [
            'char' => [
                'char_id'    => $cid,
                'name'       => (string)$char['name'],
                'class_id'   => (int)$char['class'],
                'job_name'   => Helpers::jobName((int)$char['class']),
                'base_level' => (int)$char['base_level'],
                'job_level'  => (int)$char['job_level'],
                'max_hp'     => (int)$char['max_hp'],
                'max_sp'     => (int)$char['max_sp'],
                'online'     => (int)$char['online'] === 1,
                'guild_id'   => (int)($char['guild_id'] ?? 0),
                'guild_name' => (string)($char['guild_name'] ?? ''),
                'has_emblem' => !empty($char['has_emblem']),
                'emblem_ver' => (string)($char['emblem_ver'] ?? '0'),
            ],
            'filters' => [
                'mapflag'   => $mapflag,
                'limit'     => $limit,
                'kill_q'    => $killQ,
                'death_q'   => $deathQ,
            ],
            'totals' => [
                'kills'  => $totalKillsAll,
                'deaths' => $totalDeathsAll,
                'points' => $totalPointsAll,
                'kd'     => $calcKd($totalKillsAll, $totalDeathsAll),
            ],
            'summary'          => $summary,
            'ranks_by_mapflag' => $ranksByMapflag,
            'top_skills'       => $topSkills,
            'kill_log'         => $killLog,
            'death_log'        => $deathLog,
            'archive'          => $archive,
        ];
    }
}
