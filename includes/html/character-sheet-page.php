<?php

/**
 * HTML character sheet page.
 *
 * Page-by-page migration away from XML/XSLT, last and largest page:
 * step 1 renders the no-character error, step 2 the character
 * tabs/header, step 3 the paperdoll/3D, step 4 the stats
 * column and step 5 the gear list table (opt-in preview), the same
 * markup _layout/character/sheet.xsl produced for
 * characterInfo/@errCode="noCharacter" (dataElement/parchment/list/
 * player-side notab/info-pane around the shared errorSection), inside
 * the same interior page shell and with the sheet stylesheet in the
 * head, but without building XML or running an XSLT transform.
 *
 * A found character still renders through character-sheet.php's
 * XML/XSLT path, unchanged, unless the sheetHtml preview is asked
 * for; the sheet body moves here in later steps, reusing
 * ArmoryHtmlCharTabs()/ArmoryHtmlCharHeader() from
 * character-header.php like the migrated character sub-pages do.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__
        . '/includes/html/character-header.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** Sheet body for a missing character (sheet.xsl @errCode branch). */
function ArmoryHtmlSheetErrorContent($lang) {
    return ArmoryHtmlCharErrorContent($lang, 'noCharacter');
}

/** Full sheet error page as HTML, same URL/visual as the XSLT one. */
function ArmoryHtmlSheetErrorPage($lang) {
    $headContent = '<link rel="stylesheet" type="text/css" '
        . 'href="_css/character/sheet.css" />' . "\n";
    return ArmoryHtmlCharPage($lang, 'profile',
        'character-sheet.xml', array(),
        ArmoryHtmlSheetErrorContent($lang),
        'ri-armory.xml', $headContent);
}

/** Send the sheet error page as HTML and stop. */
function ArmoryHtmlShowSheetErrorPage() {
    ArmoryHtmlCharShow(
        ArmoryHtmlSheetErrorPage(Armory::GetLocale()));
}

/**
 * Opening markup of the sheet body with tabs (sheet.xsl otherwise
 * branch): same dataElement/parchment/list wrappers, character
 * tabs, full-list/info-pane and profile-wrapper char_sheet the
 * XSLT produced. The caller adds the character header and sheet
 * body, then ArmoryHtmlSheetContentClose(). The sheet script
 * variables (theClassId, talentsTreeArray, ...) stay with the
 * body migration step.
 */
function ArmoryHtmlSheetContentOpen($lang, $tabUrl, $header,
        $numArenaTeams = 0) {
    return '<div id="dataElement">' . "\n"
        . '<div class="parchment-top">' . "\n"
        . '<div class="parchment-content">' . "\n"
        . '<div class="list">' . "\n"
        . ArmoryHtmlCharTabs($lang, 'profile', $tabUrl,
            ArmoryHtmlCharVal($header, 'guildName'), $numArenaTeams)
        . '<div class="full-list">' . "\n"
        . '<div class="info-pane">' . "\n"
        . '<div class="profile-wrapper char_sheet">' . "\n"
        . '<div class="profile type_'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'faction'))
        . '">' . "\n";
}

/** Closing markup matching ArmoryHtmlSheetContentOpen(). */
function ArmoryHtmlSheetContentClose() {
    return '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '</div>' . "\n" . '</div>' . "\n";
}

/**
 * Sheet header/tabs content (migration steps 2-5): tabs plus the
 * shared character header and, when given, the paperdoll/3D and
 * stats column, in the sheet wrappers. Items still render
 * through XML/XSLT on
 * the normal path; this is shown only by the opt-in preview in
 * character-sheet.php until the body moves here.
 */
function ArmoryHtmlSheetHeaderContent($lang, $tabUrl, $header,
        $numArenaTeams = 0, $paperdoll = null) {
    return ArmoryHtmlSheetContentOpen($lang, $tabUrl, $header,
            $numArenaTeams)
        . ArmoryHtmlCharHeader($lang, $header)
        . (is_array($paperdoll)
            ? ArmoryHtmlSheetPaperdoll($lang, $header, $paperdoll)
            : '')
        . ArmoryHtmlSheetContentClose();
}

/** Full sheet header/tabs preview page in the interior shell. */
function ArmoryHtmlSheetHeaderPage($lang, $tabUrl, $header,
        $numArenaTeams = 0, $paperdoll = null) {
    $lang = ArmoryHtmlValidLang($lang);
    $headContent = '<link rel="stylesheet" type="text/css" '
        . 'href="_css/character/sheet.css" />'
        . '<link rel="alternate" type="application/rss+xml" title="'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'name'))
        . ' - '
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'custom-rss', 'activity'))
        . '" href="character-feed.atom?'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'charUrl'))
        . '" />' . "\n";
    return ArmoryHtmlCharPage($lang, 'profile',
        'character-sheet.xml', $header,
        ArmoryHtmlSheetHeaderContent($lang, $tabUrl, $header,
            $numArenaTeams, $paperdoll),
        'ri-character-sheet.xml', $headContent);
}

/** Send the sheet header/tabs preview as HTML and stop. */
function ArmoryHtmlShowSheetHeaderPage($tabUrl, $header,
        $numArenaTeams = 0, $paperdoll = null) {
    ArmoryHtmlCharShow(ArmoryHtmlSheetHeaderPage(
        Armory::GetLocale(), $tabUrl, $header, $numArenaTeams,
        $paperdoll));
}

/** One paperdoll gear slot (sheet.xsl gearSlot template). */
function ArmoryHtmlSheetGearSlot($lang, $header, $items, $slotNum,
        $recUrl) {
    $item = isset($items[$slotNum]) && is_array($items[$slotNum])
        ? $items[$slotNum] : null;
    $class = 'gearItem';
    $style = '';
    if($item) {
        $style = ' style="background-image: url(\'wow-icons/'
            . '_images/51x51/'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($item, 'icon'))
            . '.jpg\')"';
    }
    elseif($slotNum == 17 && in_array(
            (string)ArmoryHtmlCharVal($header, 'classId'),
            array('11', '2', '7', '6'), true)) {
        $class .= ' s_relic';
    }
    $html = '<div class="' . $class . '"' . $style . '>' . "\n"
        . '<div class="rarityglow rarity'
        . ($item ? ArmoryHtmlEsc(ArmoryHtmlCharVal($item, 'rarity'))
            : '') . '">' . "\n";
    if($item && $slotNum != 3 && $slotNum != 18) {
        $html .= '<div class="fly-horz"><a class="upgrd" '
            . 'href="search.xml?searchType=items&amp;'
            . ArmoryHtmlEsc($recUrl) . '&amp;pi='
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($item, 'id')) . '">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'characterSheet',
                'armory.character-sheet.findupgrade'))
            . '</a></div>' . "\n";
    }
    $charUrl = ArmoryHtmlCharVal($header, 'charUrl');
    if(!$item) {
        $html .= '<a id="i=&amp;' . ArmoryHtmlEsc($charUrl)
            . '&amp;s=' . $slotNum . '" href="javascript:void(0)" '
            . 'onmouseover="setTipText(getEmptySlotToolTip(\''
            . $slotNum . '\',\''
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'classId'))
            . '\'))" class="staticTip noUpgrade gearFrame"></a>'
            . "\n";
    }
    else {
        $noUpgrade = ($slotNum == 3 || $slotNum == 18);
        $html .= '<a id="i='
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($item, 'id'))
            . '&amp;' . ArmoryHtmlEsc($charUrl) . '&amp;s='
            . $slotNum . '" href="item-info.xml?i='
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($item, 'id'))
            . '" class="staticTip ' . ($noUpgrade ? 'noUpgrade ' : '')
            . 'itemToolTip gearFrame">'
            . ($noUpgrade ? '' : '<span class="upgradeBox"> </span>')
            . '</a>' . "\n";
    }
    return $html . '</div>' . "\n" . '</div>' . "\n";
}

/** Paperdoll center: 3D model + portrait fallback (character_model). */
function ArmoryHtmlSheetModel($header, $modelConfig) {
    $level = (int)ArmoryHtmlCharVal($header, 'level');
    $portrait = $level >= 80 ? 'wow-80' : ($level >= 70 ? 'wow-70'
        : ($level >= 60 ? 'wow' : 'wow-default'));
    $html = '<div class="profileCenter paperdollCenter" '
        . 'id="center_target">' . "\n";
    if($modelConfig) {
        $html .= '<div id="model3d" data-config="'
            . ArmoryHtmlEsc($modelConfig) . '"></div>' . "\n"
            . '<script type="text/javascript" '
            . 'src="_js/model-viewer.js"></script>' . "\n";
    }
    $html .= '<div class="paperdollPortrait"><img src="images/'
        . 'portraits/' . $portrait . '/'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'genderId'))
        . '-' . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'raceId'))
        . '-' . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'classId'))
        . '.gif" alt="" /></div>' . "\n"
        . '<div class="paperdollName">'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'prefix'))
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'name'))
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'suffix'))
        . '</div>' . "\n";
    if(ArmoryHtmlCharVal($header, 'guildName')) {
        $html .= '<div class="paperdollGuild">&lt;<a '
            . 'href="guild-info.xml?'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'guildUrl'))
            . '">'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'guildName'))
            . '</a>&gt;</div>' . "\n";
    }
    return $html . '<div class="paperdollDesc">'
        . '<img class="paperdollIcon" src="images/icons/race/'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'raceId')) . '-'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'genderId'))
        . '.gif" alt="" />'
        . '<img class="paperdollIcon" src="images/icons/class/'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'classId'))
        . '.gif" alt="" />'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'level'))
        . '&nbsp;' . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'race'))
        . '&nbsp;' . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'class'))
        . '</div>' . "\n"
        . '<div class="paperdollRealm">'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'realm'))
        . '</div>' . "\n" . '</div>' . "\n";
}

/**
 * Paperdoll/3D block (migration steps 3-5): gear-profile with the
 * display toggles, health/secondary bars, left/right/bottom gear
 * slots, the 3D center, the gear list table and, when given, the
 * stats column (stats_drop) plus the estimated-stats notice, same
 * markup sheet.xsl produced.
 * $paperdoll: health, secondBar (type/effective), items by slot,
 * modelConfig, stats, statsNotice.
 */
function ArmoryHtmlSheetPaperdoll($lang, $header, $paperdoll) {
    $recUrl = str_replace(array('r=', 'cn='), array('pr=', 'pn='),
        ArmoryHtmlCharVal($header, 'charUrl'));
    $items = isset($paperdoll['items'])
        && is_array($paperdoll['items']) ? $paperdoll['items']
        : array();
    $second = isset($paperdoll['secondBar'])
        && is_array($paperdoll['secondBar'])
        ? $paperdoll['secondBar'] : array();
    $type = ArmoryHtmlCharVal($second, 'type');
    $secondClass = $type === 'r' ? 'rage' : ($type === 'e'
        ? 'energy' : ($type === 'p' ? 'runic' : 'mana-stat'));
    $secondKey = $type === 'r' ? 'character.rage' : ($type === 'e'
        ? 'character.energy' : ($type === 'p'
        ? 'character.runicpower' : 'character.mana'));
    $html = '';
    if(!empty($paperdoll['statsNotice'])) {
        $html .= '<div style="margin:10px 0;padding:10px 14px;'
            . 'background:#3a2f14;border:1px solid #8a6d2f;'
            . 'color:#ffd98a;font-size:13px;line-height:1.5;">'
            . ArmoryHtmlEsc($paperdoll['statsNotice'])
            . '</div>' . "\n";
    }
    $html .= '<div id="gear-profile" class="detail_active">' . "\n"
        . '<div class="gear_display_option">'
        . '<a class="toggle_gear_list staticTip" href="javascript:;" '
        . 'onmouseover="setTipText(\''
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'itemInfo',
            'armory.item-info.label.items_list'))
        . '\')" onclick="toggle_gear(\'list_active\')"></a>'
        . '<a class="toggle_gear_detail staticTip" '
        . 'href="javascript:;" onmouseover="setTipText(\''
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'itemInfo',
            'armory.item-info.label.items_detailed'))
        . '\')" onclick="toggle_gear(\'detail_active\')"></a>'
        . '</div>' . "\n"
        . '<div class="btn_dual_tooltip"><label>'
        . '<input type="checkbox" id="checkboxDualTooltip" '
        . 'onClick="javascript:setDualTooltipCookie();" />'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common',
            'pin.enabledual')) . '</label></div>' . "\n"
        . '<div class="gear_bg">' . "\n"
        . '<div class="health_stat">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'character',
            'character.health')) . ' <em>'
        . number_format((float)(isset($paperdoll['health'])
            ? $paperdoll['health'] : 0))
        . '</em></div>' . "\n"
        . '<div class="secondary_stat"><div class="'
        . $secondClass . '">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'character',
            $secondKey)) . ' <em>'
        . number_format((float)ArmoryHtmlCharVal($second,
            'effective'))
        . '</em></div></div>' . "\n";
    foreach(array(
            'leftItems' => array(0, 1, 2, 14, 4, 3, 18, 8),
            'rightItems' => array(9, 5, 6, 7, 10, 11, 12, 13),
            'bottomItems' => array(15, 16, 17)) as $cls => $slots) {
        $html .= '<div class="' . $cls . '">' . "\n";
        foreach($slots as $slotNum) {
            $html .= ArmoryHtmlSheetGearSlot($lang, $header, $items,
                $slotNum, $recUrl);
        }
        $html .= '</div>' . "\n";
    }
    $html .= ArmoryHtmlSheetModel($header,
            isset($paperdoll['modelConfig'])
                ? $paperdoll['modelConfig'] : null)
        . '</div>' . "\n"
        . '<div class="gear_list">' . "\n"
        . '<div class="gear_list_int">' . "\n"
        . ArmoryHtmlSheetGearList($lang, $header, $items)
        . '</div>' . "\n" . '</div>' . "\n";
    if(isset($paperdoll['stats']) && is_array($paperdoll['stats'])) {
        $html .= '<div class="stats_drop">' . "\n"
            . ArmoryHtmlSheetStats($lang, $header,
                $paperdoll['stats'])
            . '</div>' . "\n";
    }
    $html .= '</div>' . "\n"
        . '<script>if(getcookie2("armory.cookieGearMode"))'
        . '{ toggle_gear(getcookie2("armory.cookieGearMode")); }'
        . 'if(location.href.indexOf("list=true")>0)'
        . '{ toggle_gear("list_active") }'
        . 'if(getcookie2("armory.cookieDualTooltip") == 1)'
        . '{ $("#checkboxDualTooltip").attr("checked","checked"); }'
        . '</script>' . "\n";
    return $html;
}

/**
 * Gear list table (migration step 5): gear_list template of
 * sheet.xsl -- one row per equipped item in the XML items order
 * (head..tabard as character-sheet.php built them), icon/name
 * tooltip links, item level, socketed gem icons and the permanent
 * enchant icon (item tooltip, or spell tooltip when the enchant
 * has no item). Empty slots have no row, as on the XML path.
 */
function ArmoryHtmlSheetGearList($lang, $header, $items) {
    $charUrl = ArmoryHtmlCharVal($header, 'charUrl');
    $html = '<table class="gear_list_table">' . "\n"
        . '<tr><th><!-- --></th><th class="glist_name">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'characterSheet',
            'armory.character.list.name'))
        . '</th><th>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'characterSheet',
            'armory.character.list.lvl'))
        . '</th><th>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'characterSheet',
            'armory.character.list.gems'))
        . '</th><th>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'characterSheet',
            'armory.character.list.ench'))
        . '</th></tr>' . "\n";
    foreach(array(0, 1, 2, 3, 4, 8, 6, 7, 5, 9, 10, 11, 12, 13,
            14, 15, 16, 17, 18) as $slotNum) {
        if(!isset($items[$slotNum]) || !is_array($items[$slotNum])) {
            continue;
        }
        $item = $items[$slotNum];
        $id = ArmoryHtmlEsc(ArmoryHtmlCharVal($item, 'id'));
        $linkId = 'i=' . $id . '&amp;'
            . ArmoryHtmlEsc($charUrl) . '&amp;s=' . $slotNum;
        $rarity = ArmoryHtmlEsc(ArmoryHtmlCharVal($item, 'rarity'));
        $html .= '<tr>' . "\n"
            . '<td class="glist_icon">'
            . '<a id="' . $linkId . '" href="item-info.xml?i=' . $id
            . '" class="staticTip itemToolTip">'
            . '<img class="stats_rarity' . $rarity
            . '" src="wow-icons/_images/21x21/'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($item, 'icon'))
            . '.png" /></a></td>' . "\n"
            . '<td class="glist_name">'
            . '<a id="' . $linkId . '" href="item-info.xml?i=' . $id
            . '" class="staticTip itemToolTip">'
            . '<span class="stats_rarity' . $rarity . '">'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($item, 'name'))
            . '</span></a></td>' . "\n"
            . '<td class="glist_ilvl">'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($item, 'level'))
            . '</td>' . "\n"
            . '<td class="glist_gems">';
        for($i = 0; $i < 3; $i++) {
            $gemId = ArmoryHtmlCharVal($item, 'gem' . $i . 'Id');
            if($gemId !== '' && $gemId !== '0') {
                $html .= '<a class="staticTip itemToolTip" id="i='
                    . ArmoryHtmlEsc($gemId) . '&amp;'
                    . ArmoryHtmlEsc($charUrl)
                    . '" href="item-info.xml?i='
                    . ArmoryHtmlEsc($gemId) . '">'
                    . '<img src="wow-icons/_images/21x21/'
                    . ArmoryHtmlEsc(ArmoryHtmlCharVal($item,
                        'gemIcon' . $i))
                    . '.png" /></a> ';
            }
        }
        $html .= '</td>' . "\n" . '<td class="glist_ench">';
        $enchant = ArmoryHtmlCharVal($item, 'permanentenchant');
        if($enchant !== '' && $enchant !== '0') {
            $desc = ArmoryHtmlCharVal($item,
                'permanentEnchantSpellDesc');
            if($desc !== '') {
                $tip = 'setTipText(enchanttip('
                    . json_encode(ArmoryHtmlCharVal($item,
                        'permanentEnchantSpellName'),
                        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS
                        | JSON_HEX_QUOT)
                    . ','
                    . json_encode(str_replace("\n", '*', $desc),
                        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS
                        | JSON_HEX_QUOT)
                    . ','
                    . json_encode(ArmoryHtmlStr($lang,
                        'characterSheet',
                        'armory.character-sheet.spell.display'),
                        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS
                        | JSON_HEX_QUOT)
                    . '))';
                $html .= '<a class="staticTip spellEnchant" id="" '
                    . 'href="javascript:;" onmouseover="'
                    . ArmoryHtmlEsc($tip) . '">';
            }
            else {
                $enchId = ArmoryHtmlEsc(ArmoryHtmlCharVal($item,
                    'permanentEnchantItemId'));
                $html .= '<a class="staticTip itemToolTip" id="i='
                    . $enchId . '&amp;' . ArmoryHtmlEsc($charUrl)
                    . '" href="item-info.xml?i=' . $enchId . '">';
            }
            $html .= '<img src="wow-icons/_images/21x21/'
                . ArmoryHtmlEsc(ArmoryHtmlCharVal($item,
                    'permanentEnchantIcon'))
                . '.png" /></a> ';
        }
        $html .= '</td>' . "\n" . '</tr>' . "\n";
    }
    return $html . '</table>' . "\n";
}

/** Raw stat value from the sheet stats array, '' when absent. */
function ArmoryHtmlSheetStatVal($stats, $group, $stat, $key) {
    if(isset($stats[$group][$stat]) && is_array($stats[$group][$stat])
            && isset($stats[$group][$stat][$key])) {
        return $stats[$group][$stat][$key];
    }
    return '';
}

/** Stat value as a quoted JS string, like the XSL "..." fields. */
function ArmoryHtmlSheetStatStr($stats, $group, $stat, $key) {
    return json_encode((string)ArmoryHtmlSheetStatVal($stats, $group,
        $stat, $key), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS
        | JSON_HEX_QUOT);
}

/**
 * Stat value as a bare JS number, like the XSL unquoted fields.
 * Missing or non-numeric values become 0 so the preview script
 * stays valid instead of emitting an empty assignment.
 */
function ArmoryHtmlSheetStatNum($stats, $group, $stat, $key) {
    $value = ArmoryHtmlSheetStatVal($stats, $group, $stat, $key);
    return is_numeric($value) ? (string)$value : '0';
}

/**
 * Stats column (migration step 4): statsDropDownMenu markup and
 * the stat objects sheet.xsl emitted, same field names/order, so
 * _js/character/functions.js, the language character-sheet.js and
 * textObjects.js render the dropdown exactly as on the XML path.
 * $stats: base/melee/ranged/spell/defenses stat arrays from
 * GetCharacterStat() plus resistances from
 * GetCharacterResistances() (petBonus -1, as the XML path wrote).
 */
function ArmoryHtmlSheetStats($lang, $header, $stats) {
    $b = 'base'; $m = 'melee'; $r = 'ranged';
    $sp = 'spell'; $d = 'defenses';
    $resist = isset($stats['resistances'])
        && is_array($stats['resistances']) ? $stats['resistances']
        : array();
    $resistStr = function($school) use ($resist) {
        return json_encode((string)(isset($resist[$school])
            ? $resist[$school] : ''), JSON_HEX_TAG | JSON_HEX_AMP
            | JSON_HEX_APOS | JSON_HEX_QUOT);
    };
    $html = '<div class="stat_drop_titles">' . "\n"
        . '<div class="stat_drop_titles_int">' . "\n"
        . '<a class="stats_page_right" href="javascript:;" '
        . 'onclick="page_stats(1)"></a>' . "\n"
        . '<a class="stats_page_left" href="javascript:;" '
        . 'onclick="page_stats(-1)"></a>' . "\n"
        . '<div id="displayLeft">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'characterSheet',
            'armory.character-sheet.base-stats.display'))
        . '</div>' . "\n"
        . '<div id="displayRight"><!--Secondary Stat--></div>'
        . "\n" . '</div>' . "\n" . '</div>' . "\n"
        . '<div class="stats_holder">' . "\n"
        . '<div class="stats1"><div class="character-stats">'
        . '<div id="replaceStatsLeft"></div></div></div>' . "\n"
        . '<div class="stats2"><div class="character-stats">'
        . '<div id="replaceStatsRight"></div></div></div>' . "\n"
        . '</div>' . "\n"
        . '<script type="text/javascript" '
        . 'src="_js/character/functions.js"></script>' . "\n"
        . '<script type="text/javascript">' . "\n";
    $objects = array(
        'strengthObject' => array(
            array('base', $b, 'strength', 'base', 'str'),
            array('effective', $b, 'strength', 'effective', 'str'),
            array('block', $b, 'strength', 'block', 'str'),
            array('attack', $b, 'strength', 'attack', 'str'),
            array('diff', null, null, 'this.effective - this.base',
                'raw')),
        'agilityObject' => array(
            array('base', $b, 'agility', 'base', 'str'),
            array('effective', $b, 'agility', 'effective', 'str'),
            array('critHitPercent', $b, 'agility',
                'critHitPercent', 'str'),
            array('attack', $b, 'agility', 'attack', 'str'),
            array('armor', $b, 'agility', 'armor', 'str'),
            array('diff', null, null, 'this.effective - this.base',
                'raw')),
        'staminaObject' => array(
            array('base', $b, 'stamina', 'base', 'str'),
            array('effective', $b, 'stamina', 'effective', 'str'),
            array('health', $b, 'stamina', 'health', 'str'),
            array('petBonus', $b, 'stamina', 'petBonus', 'str'),
            array('diff', null, null, 'this.effective - this.base',
                'raw')),
        'intellectObject' => array(
            array('base', $b, 'intellect', 'base', 'str'),
            array('effective', $b, 'intellect', 'effective', 'str'),
            array('mana', $b, 'intellect', 'mana', 'str'),
            array('critHitPercent', $b, 'intellect',
                'critHitPercent', 'str'),
            array('petBonus', $b, 'intellect', 'petBonus', 'str'),
            array('diff', null, null, 'this.effective - this.base',
                'raw')),
        'spiritObject' => array(
            array('base', $b, 'spirit', 'base', 'str'),
            array('effective', $b, 'spirit', 'effective', 'str'),
            array('healthRegen', $b, 'spirit', 'healthRegen', 'str'),
            array('manaRegen', $b, 'spirit', 'manaRegen', 'str'),
            array('diff', null, null, 'this.effective - this.base',
                'raw')),
        'armorObject' => array(
            array('base', $b, 'armor', 'base', 'str'),
            array('effective', $b, 'armor', 'effective', 'str'),
            array('reductionPercent', $b, 'armor', 'percent', 'str'),
            array('petBonus', $b, 'armor', 'petBonus', 'str'),
            array('diff', null, null, 'this.effective - this.base',
                'raw')),
        'meleeMainHandWeaponSkillObject' => array(
            array('value', $m, 'expertise', 'value', 'str'),
            array('rating', $m, 'expertise', 'rating', 'str'),
            array('additional', $m, 'expertise', 'additional',
                'str'),
            array('percent', $m, 'expertise', 'percent', 'str')),
        'meleeOffHandWeaponSkillObject' => array(
            array('value', $m, 'offHandWeaponSkill', 'value', 'str'),
            array('rating', $m, 'offHandWeaponSkill', 'rating',
                'str')),
        'meleeMainHandDamageObject' => array(
            array('speed', $m, 'mainHandDamage', 'speed', 'str'),
            array('min', $m, 'mainHandDamage', 'min', 'str'),
            array('max', $m, 'mainHandDamage', 'max', 'str'),
            array('percent', $m, 'mainHandDamage', 'percent', 'str'),
            array('dps', $m, 'mainHandDamage', 'dps', 'str'),
            array(null, null, null,
                'if (this.percent > 0) this.effectiveColor='
                . '"class=\'mod\'"; else if (this.percent < 0) '
                . 'this.effectiveColor="class=\'moddown\'";',
                'line')),
        'meleeOffHandDamageObject' => array(
            array('speed', $m, 'offHandDamage', 'speed', 'str'),
            array('min', $m, 'offHandDamage', 'min', 'str'),
            array('max', $m, 'offHandDamage', 'max', 'str'),
            array('percent', $m, 'offHandDamage', 'percent', 'str'),
            array('dps', $m, 'offHandDamage', 'dps', 'str')),
        'meleeMainHandSpeedObject' => array(
            array('value', $m, 'mainHandSpeed', 'value', 'str'),
            array('hasteRating', $m, 'mainHandSpeed',
                'hasteRating', 'str'),
            array('hastePercent', $m, 'mainHandSpeed',
                'hastePercent', 'str')),
        'meleeOffHandSpeedObject' => array(
            array('value', $m, 'offHandSpeed', 'value', 'str'),
            array('hasteRating', $m, 'offHandSpeed', 'hasteRating',
                'str'),
            array('hastePercent', $m, 'offHandSpeed',
                'hastePercent', 'str')),
        'meleePowerObject' => array(
            array('base', $m, 'power', 'base', 'str'),
            array('effective', $m, 'power', 'effective', 'str'),
            array('increasedDps', $m, 'power', 'increasedDps',
                'str'),
            array('diff', null, null, 'this.effective - this.base',
                'raw')),
        'meleeHitRatingObject' => array(
            array('value', $m, 'hitRating', 'value', 'str'),
            array('increasedHitPercent', $m, 'hitRating',
                'increasedHitPercent', 'str'),
            array('armorPenetration', $m, 'hitRating',
                'penetration', 'str'),
            array('reducedArmorPercent', $m, 'hitRating',
                'reducedArmorPercent', 'str')),
        'meleeCritChanceObject' => array(
            array('percent', $m, 'critChance', 'percent', 'str'),
            array('rating', $m, 'critChance', 'rating', 'str'),
            array('plusPercent', $m, 'critChance', 'plusPercent',
                'str')),
        'rangedWeaponSkillObject' => array(
            array('value', $r, 'weaponSkill', 'value', 'num'),
            array('rating', $r, 'weaponSkill', 'rating', 'num')),
        'rangedDamageObject' => array(
            array('speed', $r, 'damage', 'speed', 'num'),
            array('min', $r, 'damage', 'min', 'num'),
            array('max', $r, 'damage', 'max', 'num'),
            array('dps', $r, 'damage', 'dps', 'num'),
            array('percent', $r, 'damage', 'percent', 'num'),
            array(null, null, null,
                'if (this.percent > 0) this.effectiveColor='
                . '"class=\'mod\'"; else if (this.percent < 0) '
                . 'this.effectiveColor="class=\'moddown\'";',
                'line')),
        'rangedSpeedObject' => array(
            array('value', $r, 'speed', 'value', 'num'),
            array('hasteRating', $r, 'speed', 'hasteRating', 'num'),
            array('hastePercent', $r, 'speed', 'hastePercent',
                'num')),
        'rangedPowerObject' => array(
            array('base', $r, 'power', 'base', 'num'),
            array('effective', $r, 'power', 'effective', 'num'),
            array('increasedDps', $r, 'power', 'increasedDps',
                'num'),
            array('petAttack', $r, 'power', 'petAttack', 'num'),
            array('petSpell', $r, 'power', 'petSpell', 'num'),
            array('diff', null, null, 'this.effective - this.base',
                'raw')),
        'rangedHitRatingObject' => array(
            array('value', $r, 'hitRating', 'value', 'str'),
            array('increasedHitPercent', $r, 'hitRating',
                'increasedHitPercent', 'str'),
            array('armorPenetration', $r, 'hitRating',
                'penetration', 'str'),
            array('reducedArmorPercent', $r, 'hitRating',
                'reducedArmorPercent', 'str')),
        'rangedCritChanceObject' => array(
            array('percent', $r, 'critChance', 'percent', 'num'),
            array('rating', $r, 'critChance', 'rating', 'num'),
            array('plusPercent', $r, 'critChance', 'plusPercent',
                'num')),
        'spellBonusDamageObject' => array(
            array('holy', $sp, 'bonusDamage', 'holy', 'num'),
            array('arcane', $sp, 'bonusDamage', 'arcane', 'num'),
            array('fire', $sp, 'bonusDamage', 'fire', 'num'),
            array('nature', $sp, 'bonusDamage', 'nature', 'num'),
            array('frost', $sp, 'bonusDamage', 'frost', 'num'),
            array('shadow', $sp, 'bonusDamage', 'shadow', 'num'),
            array('petBonusAttack', $sp, 'bonusDamage', 'attack',
                'num'),
            array('petBonusDamage', $sp, 'bonusDamage', 'damage',
                'num'),
            array('petBonusFromType', $sp, 'bonusDamage',
                'fromType', 'str'),
            array(null, null, null,
                'this.value=Math.min(this.holy,this.arcane,'
                . 'this.fire,this.nature,this.frost,this.shadow);',
                'line')),
        'spellBonusHealingObject' => array(
            array('value', $sp, 'bonusHealing', 'value', 'num')),
        'spellHasteRatingObject' => array(
            array('value', $sp, 'hasteRating', 'hasteRating', 'num'),
            array('percent', $sp, 'hasteRating', 'hastePercent',
                'num')),
        'spellHitRatingObject' => array(
            array('value', $sp, 'hitRating', 'value', 'num'),
            array('increasedHitPercent', $sp, 'hitRating',
                'increasedHitPercent', 'num'),
            array('spellPenetration', $sp, 'penetration', 'value',
                'num')),
        'spellCritChanceObject' => array(
            array('rating', $sp, 'critChance', 'rating', 'num'),
            array('holy', $sp, 'critChance', 'holy', 'num'),
            array('arcane', $sp, 'critChance', 'arcane', 'num'),
            array('fire', $sp, 'critChance', 'fire', 'num'),
            array('nature', $sp, 'critChance', 'nature', 'num'),
            array('frost', $sp, 'critChance', 'frost', 'num'),
            array('shadow', $sp, 'critChance', 'shadow', 'num'),
            array(null, null, null,
                'this.percent=Math.min(this.holy,this.arcane,'
                . 'this.fire,this.nature,this.frost,this.shadow);',
                'line')),
        'spellPenetrationObject' => array(
            array('value', $sp, 'penetration', 'value', 'num')),
        'spellManaRegenObject' => array(
            array('casting', $sp, 'manaRegen', 'casting', 'num'),
            array('notCasting', $sp, 'manaRegen', 'notCasting',
                'num')),
        'defensesArmorObject' => array(
            array('base', $d, 'armor', 'base', 'num'),
            array('effective', $d, 'armor', 'effective', 'num'),
            array('percent', $d, 'armor', 'percent', 'num'),
            array('petBonus', $d, 'armor', 'petBonus', 'num'),
            array('diff', null, null, 'this.effective - this.base',
                'raw')),
        'defensesDefenseObject' => array(
            array('rating', $d, 'defense', 'rating', 'num'),
            array('plusDefense', $d, 'defense', 'plusDefense',
                'num'),
            array('increasePercent', $d, 'defense',
                'increasePercent', 'num'),
            array('decreasePercent', $d, 'defense',
                'decreasePercent', 'num'),
            array('value', null, null,
                ArmoryHtmlSheetStatNum($stats, $d, 'defense',
                    'value') . ' + this.plusDefense', 'raw')),
        'defensesDodgeObject' => array(
            array('percent', $d, 'dodge', 'percent', 'num'),
            array('rating', $d, 'dodge', 'rating', 'num'),
            array('increasePercent', $d, 'dodge',
                'increasePercent', 'num')),
        'defensesParryObject' => array(
            array('percent', $d, 'parry', 'percent', 'num'),
            array('rating', $d, 'parry', 'rating', 'num'),
            array('increasePercent', $d, 'parry',
                'increasePercent', 'num')),
        'defensesBlockObject' => array(
            array('percent', $d, 'block', 'percent', 'num'),
            array('rating', $d, 'block', 'rating', 'num'),
            array('increasePercent', $d, 'block',
                'increasePercent', 'num')),
        'defensesResilienceObject' => array(
            array('value', $d, 'resilience', 'value', 'num'),
            array('hitPercent', $d, 'resilience', 'hitPercent',
                'num'),
            array('damagePercent', $d, 'resilience',
                'damagePercent', 'num')),
    );
    foreach($objects as $name => $fields) {
        $html .= 'function ' . $name . '() {' . "\n";
        if($name === 'armorObject') {
            // resistancesObject sits between armor and melee in
            // the XSL, emitted right after this object below.
        }
        foreach($fields as $field) {
            list($prop, $group, $stat, $key, $kind) = $field;
            if($kind === 'line') {
                $html .= $key . "\n";
            }
            elseif($kind === 'raw') {
                $html .= 'this.' . $prop . '=' . $key . ';' . "\n";
            }
            elseif($kind === 'num') {
                $html .= 'this.' . $prop . '='
                    . ArmoryHtmlSheetStatNum($stats, $group, $stat,
                        $key) . ';' . "\n";
            }
            else {
                $html .= 'this.' . $prop . '='
                    . ArmoryHtmlSheetStatStr($stats, $group, $stat,
                        $key) . ';' . "\n";
            }
        }
        $html .= '}' . "\n";
        if($name === 'armorObject') {
            $html .= 'function resistancesObject() {' . "\n"
                . 'this.arcane=new resistArcaneObject('
                . $resistStr('arcane') . ', "-1");' . "\n"
                . 'this.nature=new resistNatureObject('
                . $resistStr('nature') . ', "-1");' . "\n"
                . 'this.fire=new resistFireObject('
                . $resistStr('fire') . ', "-1");' . "\n"
                . 'this.frost=new resistFrostObject('
                . $resistStr('frost') . ', "-1");' . "\n"
                . 'this.shadow=new resistShadowObject('
                . $resistStr('shadow') . ', "-1");' . "\n"
                . '}' . "\n";
        }
    }
    $html .= 'var theCharacter = new characterObject();' . "\n"
        . 'var theCharUrl = '
        . json_encode((string)ArmoryHtmlCharVal($header, 'charUrl'),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS
            | JSON_HEX_QUOT) . ';' . "\n"
        . '</script>' . "\n"
        . '<script type="text/javascript" src="_js/_lang/'
        . ArmoryHtmlEsc($lang)
        . '/character-sheet.js"></script>' . "\n"
        . '<script type="text/javascript" '
        . 'src="_js/character/textObjects.js"></script>' . "\n";
    return $html;
}
