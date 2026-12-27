<?php

/**
 * HTML character sheet page.
 *
 * Page-by-page migration away from XML/XSLT, last and largest page:
 * step 1 renders the no-character error, step 2 the character
 * tabs/header and step 3 the paperdoll/3D (opt-in preview), the same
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
 * Sheet header/tabs content (migration steps 2-3): tabs plus the
 * shared character header and, when given, the paperdoll/3D, in
 * the sheet wrappers. Stats/items still render through XML/XSLT on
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
 * Paperdoll/3D block (migration step 3): gear-profile with the
 * display toggles, health/secondary bars, left/right/bottom gear
 * slots and the 3D center, same markup sheet.xsl produced. The
 * gear list table and stats column move in later steps.
 * $paperdoll: health, secondBar (type/effective), items by slot,
 * modelConfig.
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
    $html = '<div id="gear-profile" class="detail_active">' . "\n"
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
        . '</div>' . "\n" . '</div>' . "\n"
        . '<script>if(getcookie2("armory.cookieGearMode"))'
        . '{ toggle_gear(getcookie2("armory.cookieGearMode")); }'
        . 'if(location.href.indexOf("list=true")>0)'
        . '{ toggle_gear("list_active") }'
        . 'if(getcookie2("armory.cookieDualTooltip") == 1)'
        . '{ $("#checkboxDualTooltip").attr("checked","checked"); }'
        . '</script>' . "\n";
    return $html;
}
