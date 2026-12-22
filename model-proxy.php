<?php
/**
 * Same-origin proxy for the Wowhead (ZAM) 3D model viewer assets.
 *
 * The CDN at wow.zamimg.com sends no CORS headers, so the browser
 * cannot load the model files cross-origin. This endpoint fetches
 * only whitelisted paths under modelviewer/live/ and caches them on
 * disk (cache/modelviewer/) so repeat views do not hit the CDN.
 * It is not an open proxy: the host and prefix are fixed.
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
$cacheFile = $cacheDir . '/' . md5('v3:' . $path) . '.' . $ext;
$ttl = 7 * 24 * 3600;
if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < $ttl) {
    header('Content-Type: ' . $types[$ext]);
    header('Cache-Control: public, max-age=86400');
    readfile($cacheFile);
    exit;
}
$url = 'https://wow.zamimg.com/modelviewer/' . $path;
$ctx = stream_context_create(array('http' => array(
    'header' => "User-Agent: Mozilla/5.0\r\n",
    'ignore_errors' => true,
    'timeout' => 20,
)));
$data = @file_get_contents($url, false, $ctx);
$status = 0;
if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) {
    $status = (int) $m[1];
}
if ($data === false || $status !== 200) {
    // Serve a stale cache copy rather than breaking the sheet.
    if (is_file($cacheFile)) {
        header('Content-Type: ' . $types[$ext]);
        readfile($cacheFile);
        exit;
    }
    if (preg_match('#^live/meta/(item|armor)/#', $path)) {
        // Many weapon display IDs (about half of the staves in
        // model-items.json) have no metadata in the live CDN, so
        // the weapon silently vanished from the model, but the
        // same display ID exists under the wrath prefix in the
        // identical format, and its model/texture files are in
        // the live tree. Fall back to the wrath metadata and
        // cache it under the live path.
        $wrathUrl = 'https://wow.zamimg.com/modelviewer/wrath/'
            . substr($path, strlen('live/'));
        $wrathData = @file_get_contents($wrathUrl, false, $ctx);
        $wrathStatus = 0;
        if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) {
            $wrathStatus = (int) $m[1];
        }
        if ($wrathData !== false && $wrathStatus === 200) {
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0777, true);
            }
            @file_put_contents($cacheFile, $wrathData, LOCK_EX);
            header('Content-Type: application/json');
            header('Cache-Control: public, max-age=86400');
            echo $wrathData;
            exit;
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
