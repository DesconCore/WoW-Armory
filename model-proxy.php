<?php
/**
 * Same-origin proxy for the Wowhead (ZAM) 3D model viewer assets.
 *
 * The CDN at wow.zamimg.com sends no CORS headers, so the browser
 * cannot load the model files cross-origin. This endpoint fetches
 * only whitelisted paths under modelviewer/live/ and caches them on
 * disk (cache/modelviewer/) so repeat views do not hit the CDN.
 * It is not an open proxy: the host and prefix are fixed.
 *
 * Item metadata fallback chain: many display IDs have no metadata
 * in the live CDN (about half of the staves, most one-hand weapons
 * in an earlier map build), so the item silently vanished from the
 * model. The same display ID usually exists under another expansion
 * prefix (wrath, cata, tbc, classic, mop) in the identical format,
 * and its model/texture files are in the live tree. If no prefix
 * has the retail display ID, includes/model-items-fallback.json
 * maps it to the old 3.3.5 display ID, whose metadata often exists
 * under wrath/cata. Only when every step misses do we answer with
 * empty metadata so the viewer skips that item instead of failing
 * the whole model.
 */
$path = isset($_GET['path']) ? $_GET['path'] : '';
if (!preg_match('#^live/[a-zA-Z0-9/_.\-]+$#', $path) || strpos($path, '..') !== false) {
    http_response_code(400);
    exit;
}
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$types = array(
    'js'   => 'application/javascript',
    'json' => 'application/json',
    'webp' => 'image/webp',
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'm2'   => 'application/octet-stream',
    'skin' => 'application/octet-stream',
    'anim' => 'application/octet-stream',
    'bone' => 'application/octet-stream',
    'skel' => 'application/octet-stream',
    'tex'  => 'application/octet-stream',
    'blp'  => 'application/octet-stream',
    'phys' => 'application/octet-stream',
);
if (!isset($types[$ext])) {
    http_response_code(400);
    exit;
}
$cacheDir = __DIR__ . '/cache/modelviewer';
// Versioned cache key: bump when proxy behavior changes so
// stale entries from older versions are never served again.
$cacheFile = $cacheDir . '/' . md5('v4:' . $path) . '.' . $ext;
$ttl = 7 * 24 * 3600;
if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < $ttl) {
    header('Content-Type: ' . $types[$ext]);
    header('Cache-Control: public, max-age=86400');
    readfile($cacheFile);
    exit;
}
$ctx = stream_context_create(array('http' => array(
    'header' => "User-Agent: Mozilla/5.0\r\n",
    'ignore_errors' => true,
    'timeout' => 20,
)));
function armory_model_fetch($url, $ctx) {
    $data = @file_get_contents($url, false, $ctx);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }
    return array($data, $status);
}
list($data, $status) = armory_model_fetch(
    'https://wow.zamimg.com/modelviewer/' . $path, $ctx);
if ($data === false || $status !== 200) {
    // Serve a stale cache copy rather than breaking the sheet.
    if (is_file($cacheFile)) {
        header('Content-Type: ' . $types[$ext]);
        readfile($cacheFile);
        exit;
    }
    if (preg_match('#^live/meta/(item|armor)/#', $path)) {
        $rel = substr($path, strlen('live/'));
        $candidates = array($rel);
        // Old 3.3.5 display ID for retail IDs with no metadata
        // under any prefix (see header comment).
        if (preg_match('#^meta/(?:item|armor/\d+)/(\d+)\.json$#', $rel, $m)) {
            $fallbackFile = __DIR__ . '/includes/model-items-fallback.json';
            if (is_file($fallbackFile)) {
                $fallback = json_decode(file_get_contents($fallbackFile), true);
                if (is_array($fallback) && isset($fallback[$m[1]])) {
                    $old = (int) $fallback[$m[1]];
                    $candidates[] = preg_replace('#\d+\.json$#', $old . '.json', $rel);
                    $candidates[] = 'meta/item/' . $old . '.json';
                }
            }
        }
        foreach (array_unique($candidates) as $candidate) {
            foreach (array('wrath', 'cata', 'tbc', 'classic', 'mop') as $prefix) {
                list($altData, $altStatus) = armory_model_fetch(
                    'https://wow.zamimg.com/modelviewer/' . $prefix . '/' . $candidate,
                    $ctx);
                if ($altData !== false && $altStatus === 200) {
                    if (!is_dir($cacheDir)) {
                        @mkdir($cacheDir, 0777, true);
                    }
                    @file_put_contents($cacheFile, $altData, LOCK_EX);
                    header('Content-Type: application/json');
                    header('Cache-Control: public, max-age=86400');
                    echo $altData;
                    exit;
                }
            }
        }
        // No metadata anywhere: answer with empty item metadata
        // so the viewer skips that item instead of failing the
        // whole model. Not cached, so the item appears if the
        // CDN ever gains it.
        header('Content-Type: application/json');
        // Never let the browser cache the empty placeholder:
        // a cached copy would keep the item invisible even
        // after the proxy learned to fetch its metadata.
        header('Cache-Control: no-store');
        echo '{"Model":0,"Textures":{},"Textures2":null,"TextureFiles":null,'
            . '"ModelFiles":{},"ComponentModels":{},'
            . '"Item":{"Flags":0,"InventoryType":0,"ItemClass":0,"ItemSubClass":0,'
            . '"HideGeosetMale":null,"HideGeosetFemale":null,'
            . '"GeosetGroup":[0,0,0,0,0,0],"AttachGeosetGroup":[0,0,0,0,0,0],'
            . '"GeosetGroupOverride":0,"ItemVisual":0,"ParticleColor":null}}';
        exit;
    }
    http_response_code($status === 404 ? 404 : 502);
    exit;
}
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0777, true);
}
@file_put_contents($cacheFile, $data, LOCK_EX);
header('Content-Type: ' . $types[$ext]);
header('Cache-Control: public, max-age=86400');
echo $data;
