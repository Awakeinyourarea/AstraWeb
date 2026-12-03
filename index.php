<?php
declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

use App\Auth;
use App\Helpers;
use App\ItemMobDb;
use App\ServerData;

$route = trim((string)($_GET['route'] ?? $_GET['page'] ?? ''), '/');
if ($route === '' && !empty($_SERVER['REQUEST_URI'])) {
    $reqPath = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $baseDir = rtrim(BASE_URL, '/');
    if ($baseDir !== '' && str_starts_with($reqPath, $baseDir)) {
        $reqPath = substr($reqPath, strlen($baseDir));
    }
    $route = trim(rawurldecode($reqPath), '/');
    if ($route === 'index.php') {
        $route = '';
    }
}
if ($route === '') {
    $route = 'home';
}

// Lightweight JSON API endpoints
if (str_starts_with($route, 'api/')) {
    switch ($route) {
        case 'api/summary':
            Helpers::json(['ok' => true, 'data' => ServerData::summary()]);
        case 'api/item':
            $id = (int)($_GET['id'] ?? 0);
            $item = ItemMobDb::findItem($id);
            if ($item) {
                $descs = ItemMobDb::itemDescriptions([$id]);
                $item['desc_html'] = $descs[$id] ?? '';
                $item['icon_img'] = Helpers::itemSpriteUrl($id);
                $item['collection_img'] = Helpers::itemCollectionUrl($id);
            }
            Helpers::json($item ? ['ok' => true, 'data' => $item] : ['ok' => false, 'error' => 'Not found'], $item ? 200 : 404);
        case 'api/mob':
            $id = (int)($_GET['id'] ?? 0);
            $mob = ItemMobDb::findMob($id);
            Helpers::json($mob ? ['ok' => true, 'data' => $mob] : ['ok' => false, 'error' => 'Not found'], $mob ? 200 : 404);
        case 'api/sprite':
            $type = (string)($_GET['type'] ?? 'item');
            if ($type === 'map') {
                $mapRaw = trim((string)($_GET['name'] ?? $_GET['id'] ?? ''));
                if ($mapRaw === '' || !preg_match('/^[a-zA-Z0-9_@-]+$/', $mapRaw)) {
                    http_response_code(400);
                    exit;
                }
                $cacheDir = STORAGE_PATH . '/cache/sprites';
                if (!is_dir($cacheDir)) {
                    @mkdir($cacheDir, 0775, true);
                }
                $cacheFile = $cacheDir . '/map_' . preg_replace('/[^a-zA-Z0-9_@-]/', '_', $mapRaw) . '.png';
                if (!is_file($cacheFile) || filesize($cacheFile) < 50) {
                    $mapDir = WEB_ROOT . '/chargen/client/data/texture/map/';
                    $bmpFile = is_file($mapDir . $mapRaw . '.bmp') ? ($mapDir . $mapRaw . '.bmp') : (is_file($mapDir . strtolower($mapRaw) . '.bmp') ? ($mapDir . strtolower($mapRaw) . '.bmp') : null);
                    if ($bmpFile === null || !function_exists('imagecreatefrombmp')) {
                        http_response_code(404);
                        exit;
                    }
                    $src = @imagecreatefrombmp($bmpFile);
                    if (!$src) {
                        http_response_code(404);
                        exit;
                    }
                    if (!imageistruecolor($src)) {
                        imagepalettetotruecolor($src);
                    }
                    $w = imagesx($src);
                    $h = imagesy($src);
                    $out = imagecreatetruecolor($w, $h);
                    imagealphablending($out, false);
                    imagesavealpha($out, true);
                    $trans = imagecolorallocatealpha($out, 0, 0, 0, 127);
                    imagefill($out, 0, 0, $trans);
                    for ($y = 0; $y < $h; $y++) {
                        for ($x = 0; $x < $w; $x++) {
                            $rgb = imagecolorat($src, $x, $y);
                            $r = ($rgb >> 16) & 0xFF;
                            $g = ($rgb >> 8) & 0xFF;
                            $b = $rgb & 0xFF;
                            if ($r >= 246 && $g <= 12 && $b >= 246) {
                                continue;
                            }
                            $col = imagecolorallocatealpha($out, $r, $g, $b, 0);
                            imagesetpixel($out, $x, $y, $col);
                        }
                    }
                    imagedestroy($src);
                    if ($w > 256 || $h > 256) {
                        $scaled = imagecreatetruecolor(256, 256);
                        imagealphablending($scaled, false);
                        imagesavealpha($scaled, true);
                        $tr2 = imagecolorallocatealpha($scaled, 0, 0, 0, 127);
                        imagefill($scaled, 0, 0, $tr2);
                        imagecopyresampled($scaled, $out, 0, 0, 0, 0, 256, 256, $w, $h);
                        imagedestroy($out);
                        $out = $scaled;
                    }
                    imagepng($out, $cacheFile);
                    imagedestroy($out);
                }
                header('Content-Type: image/png');
                header('Cache-Control: public, max-age=2592000');
                readfile($cacheFile);
                exit;
            }
            $id = (int)($_GET['id'] ?? 0);
            if (!in_array($type, ['item', 'collection', 'skill'], true) || $id <= 0) {
                http_response_code(400);
                exit;
            }
            $cacheDir = STORAGE_PATH . '/cache/sprites';
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0775, true);
            }
            $cacheFile = $cacheDir . "/{$type}_{$id}.png";
            if (!is_file($cacheFile) || filesize($cacheFile) < 50) {
                if ($type === 'skill') {
                    $bmpFile = ItemMobDb::skillIconFile($id);
                    if ($bmpFile === null) {
                        http_response_code(404);
                        exit;
                    }
                    if (str_ends_with(strtolower($bmpFile), '.png')) {
                        header('Content-Type: image/png');
                        header('Cache-Control: public, max-age=604800');
                        readfile($bmpFile);
                        exit;
                    }
                } else {
                    $resName = ItemMobDb::itemResourceName($id);
                    if ($resName === null) {
                        http_response_code(404);
                        exit;
                    }
                    $texDir = WEB_ROOT . '/chargen/client/data/texture/' . $type . '/';
                    $candidates = [
                        $texDir . $resName . '.bmp',
                        $texDir . mb_convert_encoding($resName, 'ISO-8859-1', 'UTF-8') . '.bmp',
                    ];
                    $bmpFile = null;
                    foreach ($candidates as $cand) {
                        if (is_file($cand)) {
                            $bmpFile = $cand;
                            break;
                        }
                    }
                }
                if ($bmpFile === null || !function_exists('imagecreatefrombmp')) {
                    http_response_code(404);
                    exit;
                }
                $src = @imagecreatefrombmp($bmpFile);
                if (!$src) {
                    http_response_code(404);
                    exit;
                }
                if (!imageistruecolor($src)) {
                    imagepalettetotruecolor($src);
                }
                $w = imagesx($src);
                $h = imagesy($src);
                $out = imagecreatetruecolor($w, $h);
                imagealphablending($out, false);
                imagesavealpha($out, true);
                $trans = imagecolorallocatealpha($out, 0, 0, 0, 127);
                imagefill($out, 0, 0, $trans);
                for ($y = 0; $y < $h; $y++) {
                    for ($x = 0; $x < $w; $x++) {
                        $rgb = imagecolorat($src, $x, $y);
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $b = $rgb & 0xFF;
                        // Cut out RO magenta (#FF00FF) transparency
                        if ($r >= 246 && $g <= 12 && $b >= 246) {
                            continue;
                        }
                        $col = imagecolorallocatealpha($out, $r, $g, $b, 0);
                        imagesetpixel($out, $x, $y, $col);
                    }
                }
                imagedestroy($src);
                imagepng($out, $cacheFile);
                imagedestroy($out);
            }
            header('Content-Type: image/png');
            header('Cache-Control: public, max-age=604800');
            readfile($cacheFile);
            exit;
        case 'api/guild-emblem':
            $guildId = (int)($_GET['id'] ?? 0);
            $emblem = ServerData::guildEmblemData($guildId);
            if ($emblem === null) {
                http_response_code(404);
                exit;
            }
            $binary = $emblem['data'];
            $emType = $emblem['type'];
            if ($emType === 'GIF') {
                header('Content-Type: image/gif');
                header('Cache-Control: public, max-age=300');
                echo $binary;
                exit;
            }
            if ($emType === 'PNG') {
                header('Content-Type: image/png');
                header('Cache-Control: public, max-age=300');
                echo $binary;
                exit;
            }
            $cacheDir = STORAGE_PATH . '/cache/sprites';
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0775, true);
            }
            $hash = substr(md5($binary), 0, 12);
            $cacheFile = $cacheDir . "/emblem_{$guildId}_{$hash}.png";
            if (!is_file($cacheFile) || filesize($cacheFile) < 30) {
                $tmpBmp = $cacheDir . "/tmp_emblem_{$guildId}.bmp";
                @file_put_contents($tmpBmp, $binary);
                $src = function_exists('imagecreatefrombmp') ? @imagecreatefrombmp($tmpBmp) : false;
                @unlink($tmpBmp);
                if (!$src) {
                    http_response_code(404);
                    exit;
                }
                if (!imageistruecolor($src)) {
                    imagepalettetotruecolor($src);
                }
                $w = imagesx($src);
                $h = imagesy($src);
                $out = imagecreatetruecolor($w, $h);
                imagealphablending($out, false);
                imagesavealpha($out, true);
                $trans = imagecolorallocatealpha($out, 0, 0, 0, 127);
                imagefill($out, 0, 0, $trans);
                for ($y = 0; $y < $h; $y++) {
                    for ($x = 0; $x < $w; $x++) {
                        $rgb = imagecolorat($src, $x, $y);
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $b = $rgb & 0xFF;
                        if ($r >= 246 && $g <= 12 && $b >= 246) {
                            continue;
                        }
                        imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, $r, $g, $b, 0));
                    }
                }
                imagedestroy($src);
                imagepng($out, $cacheFile);
                imagedestroy($out);
            }
            header('Content-Type: image/png');
            header('Cache-Control: public, max-age=300');
            readfile($cacheFile);
            exit;
        case 'api/pvp-profile':
            $name = rawurldecode((string)($_GET['name'] ?? ''));
            $profile = ServerData::pvpProfile($name, $_GET);
            Helpers::json($profile ? ['ok' => true, 'data' => $profile] : ['ok' => false, 'error' => 'Character not found'], $profile ? 200 : 404);
        default:
            Helpers::json(['ok' => false, 'error' => 'Unknown API route'], 404);
    }
}

if ($route === 'logout') {
    Auth::logout();
    Auth::startSession();
    Helpers::setFlash('success', 'You have been signed out.');
    header('Location: ' . Helpers::baseUrl('/'));
    exit;
}

$routes = [
    'home'      => ['file' => 'pages/home.php',      'title' => 'Home'],
    'rankings'  => ['file' => 'pages/rankings.php',  'title' => 'Rankings'],
    'whosell'   => ['file' => 'pages/whosell.php',   'title' => 'WhoSell Market'],
    'database'  => ['file' => 'pages/database.php',  'title' => 'Item & Monster Database'],
    'item'      => ['file' => 'pages/item.php',      'title' => 'Item Details'],
    'mob'       => ['file' => 'pages/mob.php',       'title' => 'Monster Profile'],
    'map'       => ['file' => 'pages/map.php',       'title' => 'Map Details'],
    'downloads' => ['file' => 'pages/downloads.php', 'title' => 'Downloads'],
    'wiki'      => ['file' => 'pages/wiki.php',      'title' => 'Server Wiki'],
    'donate'    => ['file' => 'pages/donate.php',    'title' => 'Donate & Support'],
    'login'     => ['file' => 'pages/login.php',     'title' => 'Login'],
    'register'  => ['file' => 'pages/register.php',  'title' => 'Register'],
    'account'   => ['file' => 'pages/account.php',   'title' => 'Account Control Panel'],
    'gm'        => ['file' => 'pages/gm.php',        'title' => 'GM Control Panel'],
];

if (preg_match('#^profile/pvp/(.+)$#', $route, $pm)) {
    $targetName = rawurldecode($pm[1]);
    $_GET['name'] = $targetName;
    $pageTitle = $targetName . ' PvP Profile';
    $currentUser = Auth::currentUser();
    require __DIR__ . '/pages/profile_pvp.php';
    exit;
}

if (!isset($routes[$route])) {
    http_response_code(404);
    $pageTitle = '404 Not Found';
    $currentUser = Auth::currentUser();
    require __DIR__ . '/partials/header.php';
    echo '<section class="page-hero"><div class="wrap"><div class="eyebrow hero-eyebrow">Error 404</div><h1>Page <span class="hl">Not Found</span></h1><p>The page you requested does not exist.</p></div></section>';
    echo '<div class="page-main"><div class="panel center"><a class="btn btn-gold" href="' . Helpers::e(Helpers::baseUrl('/')) . '">Return Home</a></div></div>';
    require __DIR__ . '/partials/footer.php';
    exit;
}

$pageTitle = $routes[$route]['title'];
$currentUser = Auth::currentUser();
require __DIR__ . '/' . $routes[$route]['file'];
