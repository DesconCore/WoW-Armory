<?php

/**
 * Admin panel entry page: admin.xml (the .xml -> .php rewrite
 * covers it, like every other page).
 *
 * Access: the normal site login (SRP6, $_SESSION['accountId'])
 * plus a GM-level check against account_access in the auth
 * database. The required level is the adminMinGmLevel setting
 * (default 3 = administrator in AzerothCore) so a moderator or
 * GM account does not get in unless the owner lowers it.
 *
 * MAINTENANCE_PAGE is defined on purpose: the panel must stay
 * reachable while maintenance mode is on, otherwise there would
 * be no way to turn it back off from here.
 *
 * Writes are POST-only and CSRF-checked. Settings saving only
 * rewrites whitelisted lines in configuration.php (with a
 * backup); database credentials are never read out or shown.
 */

define('__ARMORY__', true);
define('MAINTENANCE_PAGE', true);
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
if(!@include('includes/html/admin-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

// --- Access check -------------------------------------------------
if(!isset($_SESSION['accountId'])) {
    header('Location: login.xml?ref=' . urlencode('admin.xml'));
    exit;
}
$adminUsername = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$adminGmLevel = (int) Armory::$rDB->selectCell(
    "SELECT `gmlevel` FROM `account_access` WHERE `id` = %d LIMIT 1",
    $_SESSION['accountId']);
$adminMinGmLevel = isset(Armory::$armoryconfig['adminMinGmLevel'])
    ? (int) Armory::$armoryconfig['adminMinGmLevel'] : 3;
if($adminGmLevel < $adminMinGmLevel) {
    http_response_code(403);
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryAdminDenied($adminUsername, $adminGmLevel, $adminMinGmLevel);
    exit;
}

// --- CSRF ---------------------------------------------------------
if(empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(16));
}
$adminCsrf = $_SESSION['admin_csrf'];

$adminSection = isset($_GET['section']) ? $_GET['section'] : 'dashboard';
if(!in_array($adminSection, array('dashboard', 'news', 'settings', 'tools'), true)) {
    $adminSection = 'dashboard';
}
$adminNotice = '';
$adminError = '';

// --- Helpers ------------------------------------------------------
function ArmoryAdminCacheStats() {
    $files = 0;
    $bytes = 0;
    $base = __ARMORYDIRECTORY__ . '/cache';
    if(!is_dir($base)) {
        return array(0, 0);
    }
    foreach(glob($base . '/*', GLOB_ONLYDIR) as $dir) {
        if(basename($dir) === '_debug') {
            continue;
        }
        foreach(glob($dir . '/*') as $file) {
            if(is_file($file) && preg_match('/\.(cache|data)$/', $file)) {
                $files++;
                $bytes += filesize($file);
            }
        }
    }
    return array($files, $bytes);
}

function ArmoryAdminClearCache() {
    $removed = 0;
    $base = realpath(__ARMORYDIRECTORY__ . '/cache');
    if($base === false) {
        return 0;
    }
    foreach(glob($base . '/*', GLOB_ONLYDIR) as $dir) {
        if(basename($dir) === '_debug') {
            continue;
        }
        foreach(glob($dir . '/*') as $file) {
            // Only generated cache files, only inside cache/.
            if(is_file($file) && preg_match('/\.(cache|data)$/', $file)
                && strpos(realpath($file), $base) === 0
                && @unlink($file)) {
                $removed++;
            }
        }
    }
    return $removed;
}

/**
 * Rewrite whitelisted settings in configuration.php.
 * Returns true, or an error message. A backup is kept as
 * configuration.php.admin-backup.php (the .php suffix keeps the
 * __ARMORY__ guard in the copy effective if it is requested
 * directly, so it cannot leak the database passwords).
 */
function ArmoryAdminSaveSettings($values) {
    $path = __ARMORYDIRECTORY__ . '/includes/classes/configuration.php';
    if(!is_writable($path)) {
        return 'configuration.php is not writable by the web server.';
    }
    $content = file_get_contents($path);
    if($content === false) {
        return 'Could not read configuration.php.';
    }
    foreach($values as $key => $value) {
        $line = '$ArmoryConfig[\'settings\'][\'' . $key . '\'] = '
            . var_export($value, true) . ';';
        $pattern = '/^\$ArmoryConfig\[\'settings\'\]\[\''
            . preg_quote($key, '/') . '\'\]\s*=.*;[ \t]*$/m';
        if(preg_match($pattern, $content)) {
            $content = preg_replace_callback($pattern,
                function() use ($line) { return $line; }, $content, 1);
        }
        else {
            // New setting (e.g. adminMinGmLevel on an old config):
            // insert before the configVersion line, else at the end.
            $anchor = '$ArmoryConfig[\'settings\'][\'configVersion\']';
            $pos = strpos($content, $anchor);
            if($pos !== false) {
                $content = substr($content, 0, $pos) . $line . "\n"
                    . substr($content, $pos);
            }
            else {
                $content = preg_replace('/\?>\s*$/', $line . "\n?>\n", $content, 1);
            }
        }
    }
    $backup = $path . '.admin-backup.php';
    if(@file_put_contents($backup, file_get_contents($path)) === false) {
        return 'Could not write the configuration backup; nothing was changed.';
    }
    if(@file_put_contents($path, $content, LOCK_EX) === false) {
        return 'Could not write configuration.php.';
    }
    // Verify the written file parses and holds the new values;
    // restore the backup if anything is off.
    $check = function() use ($path) {
        $ArmoryConfig = null;
        include $path;
        return $ArmoryConfig;
    };
    $written = $check();
    foreach($values as $key => $value) {
        if(!isset($written['settings'][$key])
            || $written['settings'][$key] !== $value) {
            @file_put_contents($path, file_get_contents($backup), LOCK_EX);
            return 'Saved settings did not verify; the backup was restored.';
        }
    }
    return true;
}

// --- Actions (POST only) ------------------------------------------
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!isset($_POST['csrf']) || !hash_equals($adminCsrf, $_POST['csrf'])) {
        $adminError = 'Invalid form token. Reload the page and try again.';
    }
    else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        if($action === 'cache_clear') {
            $removed = ArmoryAdminClearCache();
            $adminNotice = 'Page cache cleared (' . $removed . ' file(s) removed).';
        }
        elseif($action === 'news_save') {
            $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
            $title = isset($_POST['title']) ? trim($_POST['title']) : '';
            $text = isset($_POST['text']) ? trim($_POST['text']) : '';
            $display = isset($_POST['display']) ? 1 : 0;
            $date = isset($_POST['date']) ? strtotime($_POST['date']) : false;
            if($date === false) {
                $date = time();
            }
            if($title === '' || $text === '') {
                $adminError = 'News title and text are required.';
            }
            elseif($id > 0) {
                // Same text for every locale; GetArmoryNews()
                // falls back to en_gb when a locale is empty, and
                // keeping them in sync avoids stale translations
                // of an edited item. (Utils::AddNewsItem() is not
                // used: its INSERT has mismatched columns/values.)
                $ok = Armory::$aDB->query(
                    "UPDATE `ARMORYDBPREFIX_news` SET `date` = %d, "
                    . "`title_de_de` = '%s', `title_zh_cn` = '%s', "
                    . "`title_en_gb` = '%s', `title_es_es` = '%s', "
                    . "`title_fr_fr` = '%s', `title_ru_ru` = '%s', "
                    . "`text_de_de` = '%s', `text_zh_cn` = '%s', "
                    . "`text_en_gb` = '%s', `text_es_es` = '%s', "
                    . "`text_fr_fr` = '%s', `text_ru_ru` = '%s', "
                    . "`display` = %d WHERE `id` = %d",
                    $date, $title, $title, $title, $title, $title, $title,
                    $text, $text, $text, $text, $text, $text, $display, $id);
                if($ok) {
                    $adminNotice = 'News item updated.';
                }
                else {
                    $adminError = 'Could not update the news item.';
                }
            }
            else {
                $newId = (int) Armory::$aDB->selectCell(
                    "SELECT COALESCE(MAX(`id`), 0) + 1 FROM `ARMORYDBPREFIX_news`");
                $ok = Armory::$aDB->query(
                    "INSERT INTO `ARMORYDBPREFIX_news` (`id`, `date`, "
                    . "`title_de_de`, `title_zh_cn`, `title_en_gb`, "
                    . "`title_es_es`, `title_fr_fr`, `title_ru_ru`, "
                    . "`text_de_de`, `text_zh_cn`, `text_en_gb`, "
                    . "`text_es_es`, `text_fr_fr`, `text_ru_ru`, `display`) "
                    . "VALUES (%d, %d, '%s', '%s', '%s', '%s', '%s', '%s', "
                    . "'%s', '%s', '%s', '%s', '%s', '%s', %d)",
                    $newId, $date, $title, $title, $title, $title, $title,
                    $title, $text, $text, $text, $text, $text, $text, $display);
                if($ok) {
                    $adminNotice = 'News item added.';
                }
                else {
                    $adminError = 'Could not add the news item.';
                }
            }
        }
        elseif($action === 'news_delete') {
            $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
            if($id > 0 && Armory::$aDB->query(
                "DELETE FROM `ARMORYDBPREFIX_news` WHERE `id` = %d", $id)) {
                $adminNotice = 'News item deleted.';
            }
            else {
                $adminError = 'Could not delete the news item.';
            }
        }
        elseif($action === 'settings_save') {
            $int = function($key, $min, $max) {
                $value = isset($_POST[$key]) ? (int) $_POST[$key] : $min;
                return max($min, min($max, $value));
            };
            $locale = isset($_POST['defaultLocale']) ? $_POST['defaultLocale'] : 'en_gb';
            if(!in_array($locale,
                array('en_gb', 'en_us', 'es_es', 'de_de', 'fr_fr', 'ru_ru', 'zh_cn'),
                true)) {
                $locale = 'en_gb';
            }
            $values = array(
                'maintenance'      => isset($_POST['maintenance']),
                'useNews'          => isset($_POST['useNews']),
                'useCache'         => isset($_POST['useCache']),
                'cache_lifetime'   => $int('cache_lifetime', 60, 31536000),
                'minlevel'         => $int('minlevel', 1, 80),
                'minGmLevelToShow' => $int('minGmLevelToShow', 0, 100),
                'defaultBGName'    => isset($_POST['defaultBGName'])
                    ? substr(trim($_POST['defaultBGName']), 0, 64) : '',
                'defaultLocale'    => $locale,
                'useDebug'         => isset($_POST['useDebug']),
                'logLevel'         => $int('logLevel', 1, 2),
                // Never above the admin's own level: no lockout.
                'adminMinGmLevel'  => max(1, min($adminGmLevel,
                    $int('adminMinGmLevel', 1, 10))),
            );
            $result = ArmoryAdminSaveSettings($values);
            if($result === true) {
                // Reflect the new values in this request too.
                foreach($values as $key => $value) {
                    Armory::$armoryconfig[$key] = $value;
                }
                $adminNotice = 'Settings saved.';
            }
            else {
                $adminError = $result;
            }
        }
    }
}

// --- Sections -----------------------------------------------------
header('Content-Type: text/html; charset=UTF-8');
header('X-Robots-Tag: noindex, nofollow');

if($adminSection === 'news') {
    $items = Armory::$aDB->select(
        "SELECT `id`, `date`, `title_en_gb`, `display` "
        . "FROM `ARMORYDBPREFIX_news` ORDER BY `date` DESC");
    $edit = null;
    if(isset($_GET['edit']) && (int) $_GET['edit'] > 0) {
        $edit = Armory::$aDB->selectRow(
            "SELECT `id`, `date`, `title_en_gb`, `text_en_gb`, `display` "
            . "FROM `ARMORYDBPREFIX_news` WHERE `id` = %d",
            (int) $_GET['edit']);
        if(!$edit) {
            $edit = null;
            $adminError = 'News item not found.';
        }
    }
    $body = ArmoryAdminNews($items ? $items : array(), $edit, $adminCsrf,
        !empty(Armory::$armoryconfig['useNews']));
    echo ArmoryAdminLayout('News', $adminSection, $adminUsername,
        $adminGmLevel, $body, $adminNotice, $adminError);
    exit;
}

if($adminSection === 'settings') {
    $cfg = Armory::$armoryconfig;
    $values = array(
        'maintenance'      => !empty($cfg['maintenance']),
        'useNews'          => !empty($cfg['useNews']),
        'useCache'         => !empty($cfg['useCache']),
        'cache_lifetime'   => isset($cfg['cache_lifetime']) ? (int) $cfg['cache_lifetime'] : 86400,
        'minlevel'         => isset($cfg['minlevel']) ? (int) $cfg['minlevel'] : 10,
        'minGmLevelToShow' => isset($cfg['minGmLevelToShow']) ? (int) $cfg['minGmLevelToShow'] : 100,
        'defaultBGName'    => isset($cfg['defaultBGName']) ? $cfg['defaultBGName'] : '',
        'defaultLocale'    => isset($cfg['defaultLocale']) ? $cfg['defaultLocale'] : 'en_gb',
        'useDebug'         => !empty($cfg['useDebug']),
        'logLevel'         => isset($cfg['logLevel']) ? (int) $cfg['logLevel'] : 2,
        'adminMinGmLevel'  => $adminMinGmLevel,
    );
    $configPath = __ARMORYDIRECTORY__ . '/includes/classes/configuration.php';
    $body = ArmoryAdminSettings($values, $adminCsrf, is_writable($configPath));
    echo ArmoryAdminLayout('Settings', $adminSection, $adminUsername,
        $adminGmLevel, $body, $adminNotice, $adminError);
    exit;
}

if($adminSection === 'tools') {
    list($cacheFiles, $cacheBytes) = ArmoryAdminCacheStats();
    $body = ArmoryAdminTools($cacheFiles, $cacheBytes, $adminCsrf);
    echo ArmoryAdminLayout('Tools', $adminSection, $adminUsername,
        $adminGmLevel, $body, $adminNotice, $adminError);
    exit;
}

// Dashboard (default). Every count is guarded: a missing table
// shows n/a instead of breaking the panel.
list($cacheFiles, $cacheBytes) = ArmoryAdminCacheStats();
$stats = array(
    'Accounts' => Armory::$rDB->selectCell("SELECT COUNT(*) FROM `account`"),
    'Characters' => Armory::$cDB->selectCell("SELECT COUNT(*) FROM `characters`"),
    'Characters online' => Armory::$cDB->selectCell(
        "SELECT COUNT(*) FROM `characters` WHERE `online` = 1"),
    'Guilds' => Armory::$cDB->selectCell("SELECT COUNT(*) FROM `guild`"),
    'Visitors today' => Armory::$aDB->selectCell(
        "SELECT `count` FROM `ARMORYDBPREFIX_visitors` WHERE `date` = %d",
        strtotime('TODAY')),
    'News items' => Armory::$aDB->selectCell(
        "SELECT COUNT(*) FROM `ARMORYDBPREFIX_news`"),
    'Cached files' => $cacheFiles,
);
$checks = array(
    'PHP ' . PHP_VERSION => true,
    'mysqli extension' => extension_loaded('mysqli'),
    'xsl extension (php_xsl)' => extension_loaded('xsl'),
    'configuration.php writable' => is_writable(
        __ARMORYDIRECTORY__ . '/includes/classes/configuration.php'),
    'cache/ writable' => is_writable(__ARMORYDIRECTORY__ . '/cache'),
);
$cfg = Armory::$armoryconfig;
$boolText = function($key) use ($cfg) {
    return !empty($cfg[$key]) ? 'on' : 'off';
};
$config = array(
    'Realm' => isset(Armory::$currentRealmInfo['name'])
        ? Armory::$currentRealmInfo['name'] : '',
    'Maintenance mode' => $boolText('maintenance'),
    'News' => $boolText('useNews'),
    'Page cache' => $boolText('useCache'),
    'Minimum character level' => isset($cfg['minlevel']) ? $cfg['minlevel'] : '',
    'Battlegroup' => isset($cfg['defaultBGName']) ? $cfg['defaultBGName'] : '',
    'Default locale' => isset($cfg['defaultLocale']) ? $cfg['defaultLocale'] : '',
    'Panel minimum GM level' => $adminMinGmLevel,
);
$body = ArmoryAdminDashboard($stats, $checks, $config);
echo ArmoryAdminLayout('Dashboard', $adminSection, $adminUsername,
    $adminGmLevel, $body, $adminNotice, $adminError);
