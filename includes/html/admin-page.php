<?php

/**
 * Admin panel page (HTML).
 *
 * Rendering only: admin.php does the login/GM check, the CSRF
 * check and every write, then hands plain arrays to the
 * functions below. The panel is self-contained (inline CSS, no
 * site assets) so it still renders when the site itself is in
 * maintenance mode or a template/CSS file is broken -- that is
 * exactly when an admin needs it.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

function ArmoryAdminEsc($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function ArmoryAdminLayout($title, $section, $username, $gmLevel, $body, $notice = '', $error = '') {
    $nav = array(
        'dashboard' => 'Dashboard',
        'news'      => 'News',
        'settings'  => 'Settings',
        'tools'     => 'Tools',
    );
    $links = '';
    foreach($nav as $key => $label) {
        $links .= '<a href="admin.xml?section=' . $key . '"'
            . ($section === $key ? ' class="active"' : '')
            . '>' . $label . '</a>';
    }
    $html = '<!DOCTYPE html>' . "\n"
        . '<html lang="en"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow">'
        . '<title>' . ArmoryAdminEsc($title) . ' - WoW-Armory Admin</title>'
        . '<style>'
        . 'body{margin:0;font-family:Verdana,Arial,sans-serif;background:#17130e;color:#e8dcc0;font-size:14px}'
        . 'header{background:#241b10;border-bottom:2px solid #8a6d2f;padding:12px 20px;display:flex;flex-wrap:wrap;gap:14px;align-items:center}'
        . 'header h1{font-size:18px;margin:0;color:#f0c75e}'
        . 'nav a{color:#e8dcc0;text-decoration:none;padding:6px 10px;border:1px solid #8a6d2f;border-radius:4px;margin-right:6px}'
        . 'nav a.active,nav a:hover{background:#8a6d2f;color:#17130e}'
        . '.who{margin-left:auto;color:#b8a888}'
        . '.who a{color:#f0c75e}'
        . 'main{max-width:980px;margin:20px auto;padding:0 16px 40px}'
        . '.cards{display:flex;flex-wrap:wrap;gap:12px}'
        . '.card{background:#241b10;border:1px solid #8a6d2f;border-radius:6px;padding:14px 18px;min-width:150px;flex:1}'
        . '.card b{display:block;font-size:24px;color:#f0c75e}'
        . 'table{border-collapse:collapse;width:100%;margin:12px 0}'
        . 'th,td{border:1px solid #55452a;padding:7px 9px;text-align:left;vertical-align:top}'
        . 'th{background:#241b10;color:#f0c75e}'
        . 'input[type=text],input[type=number],input[type=datetime-local],select,textarea{width:100%;box-sizing:border-box;background:#0f0c08;color:#e8dcc0;border:1px solid #8a6d2f;border-radius:4px;padding:7px}'
        . 'label{display:block;margin:12px 0 4px;color:#f0c75e}'
        . 'button{background:#8a6d2f;color:#17130e;border:0;border-radius:4px;padding:8px 16px;font-weight:bold;cursor:pointer;margin-top:14px}'
        . 'button.danger{background:#8f2f2f;color:#fff}'
        . '.notice{background:#23401c;border:1px solid #5d8a3c;padding:10px 14px;border-radius:6px;margin-bottom:16px}'
        . '.error{background:#4a1d1d;border:1px solid #a33;padding:10px 14px;border-radius:6px;margin-bottom:16px}'
        . '.muted{color:#b8a888}.ok{color:#9fd36a}.bad{color:#ff8a7a}'
        . 'form.inline{display:inline}form.inline button{margin:0;padding:4px 10px}'
        . '</style></head><body>'
        . '<header><h1>WoW-Armory Admin</h1><nav>' . $links . '</nav>'
        . '<span class="who">' . ArmoryAdminEsc($username)
        . ' (GM level ' . (int) $gmLevel . ') | '
        . '<a href="index.xml">Site</a> | '
        . '<a href="login.xml?logoff">Logout</a></span></header>'
        . '<main>';
    if($notice !== '') {
        $html .= '<div class="notice">' . ArmoryAdminEsc($notice) . '</div>';
    }
    if($error !== '') {
        $html .= '<div class="error">' . ArmoryAdminEsc($error) . '</div>';
    }
    $html .= $body . '</main></body></html>';
    return $html;
}

function ArmoryAdminDashboard($stats, $checks, $config) {
    $html = '<h2>Dashboard</h2><div class="cards">';
    foreach($stats as $label => $value) {
        $html .= '<div class="card"><b>'
            . ArmoryAdminEsc($value === false || $value === null ? 'n/a' : $value)
            . '</b>' . ArmoryAdminEsc($label) . '</div>';
    }
    $html .= '</div><h3>Server checks</h3><table>'
        . '<tr><th>Check</th><th>Status</th></tr>';
    foreach($checks as $label => $ok) {
        $html .= '<tr><td>' . ArmoryAdminEsc($label) . '</td><td class="'
            . ($ok ? 'ok">OK' : 'bad">Missing / not writable') . '</td></tr>';
    }
    $html .= '</table><h3>Current settings</h3><table>'
        . '<tr><th>Setting</th><th>Value</th></tr>';
    foreach($config as $label => $value) {
        $html .= '<tr><td>' . ArmoryAdminEsc($label) . '</td><td>'
            . ArmoryAdminEsc($value) . '</td></tr>';
    }
    $html .= '</table>'
        . '<p class="muted">Change these under Settings. '
        . 'Database hosts, users and passwords are never shown here.</p>';
    return $html;
}

function ArmoryAdminNews($items, $edit, $csrf, $useNews) {
    $html = '<h2>News</h2>';
    if(!$useNews) {
        $html .= '<p class="error">News is disabled (useNews = false). '
            . 'Items saved here will not show on the site until you '
            . 'enable it under Settings.</p>';
    }
    $id = $edit ? (int) $edit['id'] : 0;
    $title = $edit ? $edit['title_en_gb'] : '';
    $text = $edit ? $edit['text_en_gb'] : '';
    $display = $edit ? (int) $edit['display'] : 1;
    $date = $edit ? date('Y-m-d\TH:i', (int) $edit['date']) : date('Y-m-d\TH:i');
    $html .= '<h3>' . ($id ? 'Edit news #' . $id : 'Add news') . '</h3>'
        . '<form method="post" action="admin.xml?section=news">'
        . '<input type="hidden" name="csrf" value="' . ArmoryAdminEsc($csrf) . '">'
        . '<input type="hidden" name="action" value="news_save">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<label>Title</label>'
        . '<input type="text" name="title" maxlength="255" required value="'
        . ArmoryAdminEsc($title) . '">'
        . '<label>Text</label>'
        . '<textarea name="text" rows="6" required>'
        . ArmoryAdminEsc($text) . '</textarea>'
        . '<label>Date</label>'
        . '<input type="datetime-local" name="date" value="'
        . ArmoryAdminEsc($date) . '">'
        . '<label><input type="checkbox" name="display" value="1"'
        . ($display ? ' checked' : '') . '> Visible on the site</label>'
        . '<button type="submit">' . ($id ? 'Save changes' : 'Add news') . '</button>'
        . ($id ? ' <a href="admin.xml?section=news">Cancel edit</a>' : '')
        . '</form>'
        . '<p class="muted">Title and text are saved for every locale; '
        . 'the site falls back to this text when a locale has no '
        . 'translation of its own.</p>'
        . '<h3>Existing news</h3>';
    if(!$items) {
        return $html . '<p class="muted">No news items yet.</p>';
    }
    $html .= '<table><tr><th>Date</th><th>Title</th><th>Visible</th>'
        . '<th></th></tr>';
    foreach($items as $item) {
        $html .= '<tr><td>' . ArmoryAdminEsc(date('Y-m-d H:i', (int) $item['date']))
            . '</td><td>' . ArmoryAdminEsc($item['title_en_gb']) . '</td><td>'
            . ((int) $item['display'] ? 'Yes' : 'No') . '</td><td>'
            . '<a href="admin.xml?section=news&amp;edit=' . (int) $item['id'] . '">Edit</a> '
            . '<form class="inline" method="post" action="admin.xml?section=news"'
            . ' onsubmit="return confirm(\'Delete this news item?\');">'
            . '<input type="hidden" name="csrf" value="' . ArmoryAdminEsc($csrf) . '">'
            . '<input type="hidden" name="action" value="news_delete">'
            . '<input type="hidden" name="id" value="' . (int) $item['id'] . '">'
            . '<button type="submit" class="danger">Delete</button></form>'
            . '</td></tr>';
    }
    return $html . '</table>';
}

function ArmoryAdminSettings($values, $csrf, $configWritable) {
    $bool = function($key, $label, $help) use ($values) {
        return '<label><input type="checkbox" name="' . $key . '" value="1"'
            . (!empty($values[$key]) ? ' checked' : '') . '> ' . $label
            . '</label><div class="muted">' . $help . '</div>';
    };
    $num = function($key, $label, $min, $max, $help) use ($values) {
        return '<label>' . $label . '</label>'
            . '<input type="number" name="' . $key . '" min="' . $min
            . '" max="' . $max . '" value="' . (int) $values[$key] . '">'
            . '<div class="muted">' . $help . '</div>';
    };
    $locales = array('en_gb', 'en_us', 'es_es', 'de_de', 'fr_fr', 'ru_ru', 'zh_cn');
    $options = '';
    foreach($locales as $locale) {
        $options .= '<option value="' . $locale . '"'
            . ($values['defaultLocale'] === $locale ? ' selected' : '')
            . '>' . $locale . '</option>';
    }
    $html = '<h2>Settings</h2>';
    if(!$configWritable) {
        $html .= '<p class="error">includes/classes/configuration.php is '
            . 'not writable by the web server, so settings cannot be '
            . 'saved from here. Edit the file by hand instead.</p>';
    }
    $html .= '<form method="post" action="admin.xml?section=settings">'
        . '<input type="hidden" name="csrf" value="' . ArmoryAdminEsc($csrf) . '">'
        . '<input type="hidden" name="action" value="settings_save">'
        . $bool('maintenance', 'Maintenance mode',
            'Visitors see the maintenance page. This panel stays reachable.')
        . $bool('useNews', 'Show news on the home page', '')
        . $bool('useCache', 'Page cache', 'Clear it under Tools after big changes.')
        . $num('cache_lifetime', 'Cache lifetime (seconds)', 60, 31536000, '')
        . $num('minlevel', 'Minimum character level shown', 1, 80, '')
        . $num('minGmLevelToShow', 'Show characters up to GM level', 0, 100,
            'Lower hides GM characters from the Armory.')
        . '<label>Battlegroup name</label>'
        . '<input type="text" name="defaultBGName" maxlength="64" value="'
        . ArmoryAdminEsc($values['defaultBGName']) . '">'
        . '<div class="muted">Cosmetic only.</div>'
        . '<label>Default locale</label>'
        . '<select name="defaultLocale">' . $options . '</select>'
        . $bool('useDebug', 'Debug log', '')
        . $num('logLevel', 'Log level (1 = errors, 2 = full)', 1, 2, '')
        . $num('adminMinGmLevel', 'Minimum GM level for this panel', 1, 10,
            'You cannot set this above your own GM level.')
        . '<button type="submit"' . ($configWritable ? '' : ' disabled')
        . '>Save settings</button></form>'
        . '<p class="muted">Saving rewrites only these lines in '
        . 'includes/classes/configuration.php and keeps a backup next '
        . 'to it (configuration.php.admin-backup.php). Database '
        . 'settings are not touched.</p>';
    return $html;
}

function ArmoryAdminTools($cacheFiles, $cacheBytes, $csrf) {
    $mb = number_format($cacheBytes / 1048576, 2);
    return '<h2>Tools</h2>'
        . '<h3>Page cache</h3><p>' . (int) $cacheFiles . ' cached file(s), '
        . $mb . ' MB under cache/.</p>'
        . '<form method="post" action="admin.xml?section=tools"'
        . ' onsubmit="return confirm(\'Clear the whole page cache?\');">'
        . '<input type="hidden" name="csrf" value="' . ArmoryAdminEsc($csrf) . '">'
        . '<input type="hidden" name="action" value="cache_clear">'
        . '<button type="submit">Clear page cache</button></form>'
        . '<h3>Install tools</h3>'
        . '<p class="muted">The scripts in tools/ (loot tables, database '
        . 'dump, rename tables) stay manual on purpose: they are '
        . 'one-time install jobs, disabled by their .default suffix, '
        . 'and running them from the web would be a security risk. '
        . 'See ADMIN-PANEL.md.</p>';
}

function ArmoryAdminDenied($username, $gmLevel, $minGmLevel) {
    return '<!DOCTYPE html>' . "\n"
        . '<html lang="en"><head><meta charset="UTF-8">'
        . '<meta name="robots" content="noindex,nofollow">'
        . '<title>WoW-Armory Admin</title></head>'
        . '<body style="font-family:Verdana,Arial,sans-serif;background:#17130e;color:#e8dcc0;padding:40px">'
        . '<h1>Admin panel</h1><p>Account <b>' . ArmoryAdminEsc($username)
        . '</b> (GM level ' . (int) $gmLevel . ') cannot use this panel. '
        . 'It requires GM level ' . (int) $minGmLevel . ' or higher.</p>'
        . '<p><a style="color:#f0c75e" href="index.xml">Back to the site</a></p>'
        . '</body></html>';
}
