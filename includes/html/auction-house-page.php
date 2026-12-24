<?php

/**
 * HTML Auction House page (read-only).
 *
 * Lists the auctions currently running on the realm, straight from
 * the characters database (auctionhouse + item_instance), with item
 * names/quality/icons resolved from the world and armory databases
 * the same way the search page resolves them. Viewing only: no
 * bidding or buying from the website, so nothing here writes to
 * any database.
 *
 * Query parameters:
 *   q     item name search (substring, optional)
 *   house all (default), alliance, horde or neutral
 *         (auctionhouse.houseid 2 = Alliance, 6 = Horde,
 *          7 = Neutral, the AzerothCore values)
 *   r     realm name, handled by the loader like every other page
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** Copper amount as "12g 34s 56c" (zero parts omitted, 0 = "0c"). */
function ArmoryHtmlAuctionMoney($copper) {
    $copper = max(0, (int)$copper);
    $gold = intdiv($copper, 10000);
    $silver = intdiv($copper % 10000, 100);
    $parts = array();
    if($gold > 0) {
        $parts[] = number_format($gold) . 'g';
    }
    if($silver > 0 || $gold > 0) {
        $parts[] = $silver . 's';
    }
    $parts[] = ($copper % 100) . 'c';
    return implode(' ', $parts);
}

/** Remaining time as the in-game buckets plus an exact-ish value. */
function ArmoryHtmlAuctionTimeLeft($expires, $now) {
    $left = (int)$expires - (int)$now;
    if($left <= 0) {
        return 'Expired';
    }
    if($left < 1800) {
        $bucket = 'Short';
    }
    elseif($left < 7200) {
        $bucket = 'Medium';
    }
    elseif($left < 43200) {
        $bucket = 'Long';
    }
    else {
        $bucket = 'Very Long';
    }
    if($left >= 86400) {
        $exact = intdiv($left, 86400) . 'd ' . intdiv($left % 86400, 3600) . 'h';
    }
    elseif($left >= 3600) {
        $exact = intdiv($left, 3600) . 'h ' . intdiv($left % 3600, 60) . 'm';
    }
    else {
        $exact = max(1, intdiv($left, 60)) . 'm';
    }
    return $bucket . ' (' . $exact . ')';
}

/** House filter name => auctionhouse.houseid (0 = all houses). */
function ArmoryHtmlAuctionHouseId($house) {
    $houses = array('alliance' => 2, 'horde' => 6, 'neutral' => 7);
    return isset($houses[$house]) ? $houses[$house] : 0;
}

/**
 * Running auctions matching the search, soonest to expire first.
 * Returns array($rows, $total); each row carries the auction fields
 * plus entry/count/seller and, when known, name/quality/icon.
 */
function ArmoryHtmlAuctionFetch($search, $house, $limit = 100) {
    $now = time();
    $houseId = ArmoryHtmlAuctionHouseId($house);

    // Item name search resolves to item entries in the world DB
    // first; characters and world are separate connections, so the
    // auction query itself stays inside the characters DB.
    $entries = null;
    if($search !== '') {
        $like = '%' . addcslashes($search, '\\%_') . '%';
        $found = Armory::$wDB->select(
            "SELECT `entry` FROM `item_template` WHERE `name` LIKE '%s' LIMIT 500",
            $like);
        $entries = array();
        if(is_array($found)) {
            foreach($found as $row) {
                $entries[] = (int)$row['entry'];
            }
        }
        if(!count($entries)) {
            return array(array(), 0);
        }
    }

    $where = 'a.`time` > %d';
    $args = array($now);
    if($houseId > 0) {
        $where .= ' AND a.`houseid` = %d';
        $args[] = $houseId;
    }
    if($entries !== null) {
        $where .= ' AND i.`itemEntry` IN (%s)';
        $args[] = $entries;
    }
    $from = 'FROM `auctionhouse` a'
        . ' JOIN `item_instance` i ON i.`guid` = a.`itemguid`'
        . ' LEFT JOIN `characters` c ON c.`guid` = a.`itemowner`'
        . ' WHERE ' . $where;

    $total = (int)call_user_func_array(
        array(Armory::$cDB, 'selectCell'),
        array_merge(array('SELECT COUNT(*) ' . $from), $args));

    $rows = call_user_func_array(
        array(Armory::$cDB, 'select'),
        array_merge(array(
            'SELECT a.`id`, a.`houseid`, a.`buyoutprice`, a.`time`,'
            . ' a.`lastbid`, a.`startbid`, i.`itemEntry` AS `entry`,'
            . ' i.`count`, c.`name` AS `seller` '
            . $from . ' ORDER BY a.`time` ASC LIMIT ' . (int)$limit),
            $args));
    if(!is_array($rows)) {
        return array(array(), $total);
    }

    // Item names/quality/display from the world DB, icons from the
    // armory DB, exactly like class.search.php does it.
    $shown = array();
    foreach($rows as $row) {
        $shown[(int)$row['entry']] = (int)$row['entry'];
    }
    $items = array();
    $icons = array();
    if(count($shown)) {
        $templates = Armory::$wDB->select(
            "SELECT `entry`, `name`, `Quality`, `displayid`, `InventoryType`"
            . " FROM `item_template` WHERE `entry` IN (%s)",
            array_values($shown));
        $displayIds = array();
        if(is_array($templates)) {
            foreach($templates as $template) {
                $items[(int)$template['entry']] = $template;
                $displayIds[(int)$template['displayid']]
                    = (int)$template['displayid'];
            }
        }
        if(count($displayIds)) {
            $iconRows = Armory::$aDB->select(
                "SELECT `displayid`, `icon` FROM `ARMORYDBPREFIX_icons`"
                . " WHERE `displayid` IN (%s)",
                array_values($displayIds));
            if(is_array($iconRows)) {
                foreach($iconRows as $iconRow) {
                    $icons[(int)$iconRow['displayid']] = $iconRow['icon'];
                }
            }
        }
    }
    foreach($rows as $index => $row) {
        $entry = (int)$row['entry'];
        $template = isset($items[$entry]) ? $items[$entry] : null;
        $rows[$index]['name'] = $template ? $template['name']
            : 'Item #' . $entry;
        $rows[$index]['quality'] = $template ? (int)$template['Quality'] : 1;
        $displayId = $template ? (int)$template['displayid'] : 0;
        $rows[$index]['icon'] = isset($icons[$displayId])
            ? $icons[$displayId] : 'inv_misc_questionmark';
        $rows[$index]['inventoryType'] = $template
            ? (int)$template['InventoryType'] : 0;
        $rows[$index]['displayId'] = $displayId;
    }
    return array($rows, $total);
}


/**
 * 3D viewer config for one item, or null when it has no visible
 * model. Reuses the character sheet viewer (model-viewer.html):
 * a default human wears/holds the single item. Retail display IDs
 * come from includes/model-items.json, the same map the sheet
 * uses; unmapped items fall back to the 3.3.5 display ID.
 */
function ArmoryHtmlAuctionModelConfig($row) {
    static $modelItems = null;
    if($modelItems === null) {
        $mapFile = __ARMORYDIRECTORY__ . '/includes/model-items.json';
        $modelItems = is_file($mapFile)
            ? json_decode(file_get_contents($mapFile), true) : array();
        if(!is_array($modelItems)) {
            $modelItems = array();
        }
    }
    $entry = (int)$row['entry'];
    if(isset($modelItems[$entry])) {
        $invType = (int)$modelItems[$entry][0];
        $display = (int)$modelItems[$entry][1];
    }
    else {
        $invType = isset($row['inventoryType'])
            ? (int)$row['inventoryType'] : 0;
        $display = isset($row['displayId']) ? (int)$row['displayId'] : 0;
        if($display <= 0 || !in_array($invType,
                array(1, 3, 4, 5, 6, 7, 8, 9, 10, 13, 14, 15, 16, 17,
                      19, 20, 21, 22, 23, 24, 25, 26, 29), true)) {
            return null;
        }
    }
    if($display <= 0 || $entry === 5976) {
        return null;
    }
    // Item alone, no character: only slots with a standalone model
    // in the viewer (helm, shoulders, weapons, shield, off-hand,
    // ranged). Texture-only armor (chest, legs, gloves, boots,
    // bracers, belt, shirt, tabard, cloak) has no standalone
    // model, so those rows get no 3D button.
    if(!in_array($invType,
            array(1, 3, 13, 14, 15, 17, 21, 22, 23, 25, 26), true)) {
        return null;
    }
    return array(
        'itemOnly' => true,
        'invType' => $invType,
        'display' => $display,
    );
}

/** Auction House body: search form plus the auction table. */
function ArmoryHtmlAuctionHouseContent($lang, $search, $house, $rows, $total) {
    $lang = ArmoryHtmlValidLang($lang);
    $now = time();
    $realm = isset(Armory::$currentRealmInfo['name'])
        ? Armory::$currentRealmInfo['name'] : '';
    $houseNames = array(2 => 'Alliance', 6 => 'Horde', 7 => 'Neutral');

    $html = '<div id="dataElement">' . "\n"
        . '<div class="parchment-top" id="top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . '<div class="full-list notab">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div class="profile-wrapper">' . "\n"
        . '<div class="generic-wrapper">' . "\n"
        . '<div class="generic-right">' . "\n"
        . '<div class="genericHeader">' . "\n"
        . '<div class="update-content">' . "\n"
        . '<h1>Auction House</h1>' . "\n"
        . '<b><em>Auctions currently running'
        . ($realm !== '' ? ' on ' . ArmoryHtmlEsc($realm) : '')
        . '. Viewing only &mdash; bidding and buying happen in game.'
        . '</em></b>' . "\n"
        . '<style type="text/css">' . "\n"
        . '.ah-table { width: 100%; border-collapse: collapse; margin-top: 6px; }' . "\n"
        . '.ah-table th { text-align: left; padding: 5px 8px; border-bottom: 2px solid #8a6d3b; white-space: nowrap; }' . "\n"
        . '.ah-table td { padding: 4px 8px; border-bottom: 1px solid rgba(138,109,59,0.35); vertical-align: middle; }' . "\n"
        . '.ah-table tbody tr:nth-child(even) td { background: rgba(255,248,220,0.35); }' . "\n"
        . '.ah-table tbody tr:hover td { background: rgba(255,248,220,0.65); }' . "\n"
        . '.ah-money { text-align: right; white-space: nowrap; }' . "\n"
        . '.ah-nowrap { white-space: nowrap; }' . "\n"
        . '.ah-3d-btn { margin-left: 6px; cursor: pointer; }' . "\n"
        . '#ah-3d-panel { display: none; margin: 10px auto; text-align: center; width: 361px; padding: 10px 0 14px; background: radial-gradient(ellipse at center, #3a4a5f 0%, #1c2733 55%, #0b1118 100%); border: 2px solid #2b3a4a; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.35); }' . "\n"
        . '#ah-3d-panel h2, #ah-3d-panel p { color: #e8eef4; }' . "\n"
        . '#ah-3d-frame { width: 321px; height: 444px; border: 0; background: transparent; }' . "\n"
        . '</style>' . "\n"
        . '<form method="get" action="auction-house.xml"'
        . ' style="margin: 10px 0;">' . "\n"
        . '<input type="text" name="q" value="'
        . ArmoryHtmlEsc($search) . '" placeholder="Item name" />' . "\n"
        . '<select name="house">' . "\n";
    foreach(array('all' => 'All houses', 'alliance' => 'Alliance',
                  'horde' => 'Horde', 'neutral' => 'Neutral')
            as $value => $label) {
        $html .= '<option value="' . $value . '"'
            . ($house === $value ? ' selected="selected"' : '')
            . '>' . $label . '</option>' . "\n";
    }
    $html .= '</select>' . "\n"
        . '<input type="submit" value="Search" />' . "\n"
        . '</form>' . "\n"
        . '<p>' . number_format($total) . ' auction'
        . ($total === 1 ? '' : 's') . ' found'
        . ($total > count($rows)
            ? ', showing the ' . count($rows) . ' ending soonest' : '')
        . '.</p>' . "\n";

    $html .= '<div id="ah-3d-panel"><h2 id="ah-3d-title"></h2>'
        . '<iframe id="ah-3d-frame" title="3D item preview"></iframe>'
        . '<p><button type="button" id="ah-3d-close">Close 3D</button></p>'
        . '<p><em>Drag to rotate. If the model stays empty, this item'
        . ' has no 3D metadata.</em></p></div>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'function ahShow3d(btn) {' . "\n"
        . '  var panel = document.getElementById("ah-3d-panel");' . "\n"
        . '  document.getElementById("ah-3d-title").textContent ='
        . ' btn.getAttribute("data-name");' . "\n"
        . '  var frame = document.getElementById("ah-3d-frame");' . "\n"
        . '  var fresh = frame.cloneNode(false);' . "\n"
        . '  fresh.src = "model-viewer.html?v=2#"'
        . ' + encodeURIComponent(btn.getAttribute("data-config"));' . "\n"
        . '  frame.parentNode.replaceChild(fresh, frame);' . "\n"
        . '  panel.style.display = "block";' . "\n"
        . '  panel.scrollIntoView();' . "\n"
        . '}' . "\n"
        . 'document.getElementById("ah-3d-close").onclick = function() {' . "\n"
        . '  document.getElementById("ah-3d-panel").style.display = "none";' . "\n"
        . '  document.getElementById("ah-3d-frame").src = "about:blank";' . "\n"
        . '};' . "\n"
        . '</script>' . "\n";

    if(count($rows)) {
        $html .= '<table class="ah-table">'
            . "\n" . '<thead><tr>'
            . '<th>Item</th>'
            . '<th>Seller</th>'
            . '<th>House</th>'
            . '<th class="ah-money">Current Bid</th>'
            . '<th class="ah-money">Buyout</th>'
            . '<th class="ah-nowrap">Time Left</th>'
            . '</tr></thead>' . "\n" . '<tbody>' . "\n";
        foreach($rows as $row) {
            $bid = (int)$row['lastbid'] > 0
                ? (int)$row['lastbid'] : (int)$row['startbid'];
            $count = (int)$row['count'];
            $html .= '<tr>'
                . '<td><a href="item-info.xml?i=' . (int)$row['entry']
                . '" class="rarity' . (int)$row['quality']
                . ' staticTip itemToolTip" style="background: url(\''
                . 'wow-icons/_images/21x21/'
                . ArmoryHtmlEsc($row['icon'])
                . '.png\') 0 0 no-repeat; padding: 2px 0 4px 25px;">'
                . ArmoryHtmlEsc($row['name']) . '</a>'
                . ($count > 1 ? ' x' . $count : '')
                . (($modelConfig = ArmoryHtmlAuctionModelConfig($row))
                    ? ' <button type="button" class="ah-3d-btn"'
                      . ' data-name="' . ArmoryHtmlEsc($row['name']) . '"'
                      . ' data-config="'
                      . ArmoryHtmlEsc(json_encode($modelConfig)) . '"'
                      . ' onclick="ahShow3d(this)">3D</button>'
                    : '')
                . '</td>'
                . '<td>' . ArmoryHtmlEsc(
                    isset($row['seller']) && $row['seller'] !== null
                        ? $row['seller'] : '-') . '</td>'
                . '<td>' . ArmoryHtmlEsc(isset($houseNames[(int)$row['houseid']])
                    ? $houseNames[(int)$row['houseid']] : '-') . '</td>'
                . '<td class="ah-money">'
                . ArmoryHtmlAuctionMoney($bid)
                . ((int)$row['lastbid'] > 0 ? '' : ' (starting)')
                . '</td>'
                . '<td class="ah-money">'
                . ((int)$row['buyoutprice'] > 0
                    ? ArmoryHtmlAuctionMoney($row['buyoutprice']) : '-')
                . '</td>'
                . '<td class="ah-nowrap">' . ArmoryHtmlAuctionTimeLeft($row['time'], $now)
                . '</td>'
                . '</tr>' . "\n";
        }
        $html .= '</tbody></table>' . "\n";
    }
    else {
        $html .= '<p>No auctions found.</p>' . "\n";
    }

    $html .= '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/** Full Auction House page as HTML. */
function ArmoryHtmlAuctionHousePage($lang, $search, $house, $rows, $total) {
    return ArmoryHtmlInteriorPage(
        $lang,
        ArmoryHtmlAuctionHouseContent($lang, $search, $house, $rows, $total),
        array('globalSearch' => 1, 'requestUrl' => 'auction-house.xml',
              'relatedSrc' => 'ri-armory.xml',
              'title' => 'Auction House'));
}

/** Send the Auction House page as HTML and stop. */
function ArmoryHtmlShowAuctionHousePage() {
    $search = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
    $house = isset($_GET['house']) ? strtolower((string)$_GET['house']) : 'all';
    if(!in_array($house, array('all', 'alliance', 'horde', 'neutral'), true)) {
        $house = 'all';
    }
    list($rows, $total) = ArmoryHtmlAuctionFetch($search, $house);
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlAuctionHousePage(
        Armory::GetLocale(), $search, $house, $rows, $total);
    exit;
}
