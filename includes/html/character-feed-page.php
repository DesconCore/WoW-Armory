<?php

/**
 * HTML character feed (activity) page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/character/feed.xsl used to produce for the
 * characterInfo template -- same character tabs/header, share
 * links, activity groups and localized strings, inside the same
 * interior page shell -- but without building XML or running an
 * XSLT transform. The XSLT pulled the events and the owned flag in
 * through document() sub-requests (character-feed-data.xml and
 * character-model.xml); the entry page now loads the feed and the
 * owned flag directly and hands them to the renderer below.
 *
 * This is only the HTML activity page. The feed endpoints
 * themselves (character-feed-data.php, the Atom feed and
 * custom-rss.php, which still uses feed.xsl) are untouched.
 *
 * Event descriptions are HTML built by
 * Characters::GetCharacterFeed() (achievement link plus tooltip)
 * and were copied through as markup by the XSLT; they are emitted
 * as markup here too.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__
        . '/includes/html/character-header.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** One feed event row (feed.xsl event template). */
function ArmoryHtmlFeedEvent($lang, $item, $position) {
    $event = isset($item['event']) && is_array($item['event'])
        ? $item['event'] : array();
    $type = ArmoryHtmlCharVal($event, 'type');
    $class = 'event_' . $type;
    $attrs = '';
    if(isset($event['icon']) && $event['icon'] !== ''
        && $event['icon'] !== null) {
        $class = 'staticTip itemToolTip';
        $attrs .= ' style="background-image:url('
            . 'wow-icons/_images/21x21/'
            . ArmoryHtmlEsc($event['icon']) . '.png)"';
        // The XSLT read character/@characterurl relative to the
        // event, which never matched the <character characterUrl>
        // child feed-data emits, so the middle segment was empty.
        if(isset($event['slot']) && is_numeric($event['slot'])
            && $event['slot'] > -1) {
            $id = 'i=' . ArmoryHtmlCharVal($event, 'id')
                . '&&s=' . $event['slot'];
        }
        else {
            $id = 'i=' . ArmoryHtmlCharVal($event, 'id');
        }
        $attrs .= ' id="' . ArmoryHtmlEsc($id) . '"'
            . ' href="item-info.xml?i='
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($event, 'id')) . ' "';
    }
    if($type === 'achievement' || $type === 'criteria') {
        $class = 'staticTip';
        $tooltip = isset($item['tooltip']) ? $item['tooltip'] : '';
        $attrs .= ' onmouseover="setTipText('
            . ArmoryHtmlEsc(json_encode((string)$tooltip,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            . ');"';
    }
    if(isset($event['reldate']) && $event['reldate'] !== ''
        && $event['reldate'] !== null) {
        $timestamp = $event['reldate'];
    }
    elseif(ArmoryHtmlCharVal($event, 'sort') === 'yesterday') {
        $timestamp = ArmoryHtmlStr($lang, 'custom-rss', 'yesterday')
            . ' - ' . ArmoryHtmlCharVal($event, 'time');
    }
    else {
        $timestamp = ArmoryHtmlCharVal($event, 'date');
    }
    $html = '<div class="feed_entry'
        . ($position % 2 === 0 ? ' zebra' : '') . '">' . "\n"
        . '<table><tr><td class="td_icon">' . "\n"
        . '<div class="feed_icon"><a class="'
        . ArmoryHtmlEsc($class) . '"' . $attrs . '>' . "\n"
        . '<img class="p" src="images/feed_icon_'
        . ArmoryHtmlEsc($type) . '.png"/>' . "\n"
        . '</a></div>' . "\n"
        . '</td><td>' . "\n"
        . '<div class="timestamp">'
        . ArmoryHtmlEsc($timestamp) . '</div>' . "\n"
        . (isset($item['desc']) ? $item['desc'] : '') . "\n";
    if($type === 'loot' && isset($event['slot'])
        && (string)$event['slot'] !== '-1') {
        $html .= '&#160;<strong>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'custom-rss',
                'currently_equipped'))
            . '</strong>';
    }
    $html .= '</td></tr></table>' . "\n" . '</div>' . "\n";
    return $html;
}

/** Feed body (feed.xsl characterInfo). */
function ArmoryHtmlFeedContent($lang, $tabUrl, $header, $feed,
        $owned) {
    $lang = ArmoryHtmlValidLang($lang);
    if(!is_array($header)) {
        return ArmoryHtmlCharErrorContent($lang, 'noCharacter');
    }
    $charUrl = ArmoryHtmlCharVal($header, 'charUrl');
    $html = ArmoryHtmlCharContentOpen($lang, 'feed', $tabUrl, $header,
            0, 'profile type_' . ArmoryHtmlCharVal($header, 'faction'))
        . ArmoryHtmlCharHeader($lang, $header)
        . '<div class="activity_bg">' . "\n"
        . '<div class="share_container">' . "\n";
    if($owned) {
        $html .= '<a target="_blank" alt="facebook" title="Facebook" '
            . 'href="http://apps.facebook.com/wow-armory" '
            . 'onclick="window.open(this.href); return false;" '
            . 'class="fa fa-2x fa-facebook"></a>' . "\n"
            . '<a target="_blank" alt="twitter" title="Twitter" '
            . 'href="http://twitter.com" '
            . 'onclick="window.open(this.href); return false;" '
            . 'class="fa fa-2x fa-twitter"></a>' . "\n";
    }
    $html .= '<a target="_blank" alt="feed" title="Feed" '
        . 'href="character-feed.atom?' . ArmoryHtmlEsc($charUrl)
        . '" onclick="location.href=\'/custom-rss.xml?'
        . ArmoryHtmlEsc($charUrl)
        . '\'; return false;" class="fa fa-2x fa-feed"></a></div>'
        . "\n"
        . '<h1>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'custom-rss', 'activity'))
        . ' <span>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'custom-rss',
            'activity_desc'))
        . '</span></h1>' . "\n"
        . '<div class="activity_body_rpt">'
        . '<div class="activity_body_top">'
        . '<div class="activity_body_btm">'
        . '<div class="activity_body_int">' . "\n";
    $groups = array('today' => array(), 'yesterday' => array(),
        'earlier' => array());
    foreach(ArmoryHtmlCharList($feed) as $item) {
        if(!is_array($item) || !isset($item['event'])
            || !is_array($item['event'])) {
            continue;
        }
        $sort = ArmoryHtmlCharVal($item['event'], 'sort');
        if(isset($groups[$sort])) {
            $groups[$sort][] = $item;
        }
    }
    foreach(array('today', 'yesterday', 'earlier') as $sort) {
        // The previous heading shows even with no earlier events.
        if($sort !== 'earlier' && !count($groups[$sort])) {
            continue;
        }
        $labelId = $sort === 'earlier' ? 'previous' : $sort;
        $html .= '<h3>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'custom-rss',
                $labelId))
            . '</h3>' . "\n";
        $position = 0;
        foreach($groups[$sort] as $item) {
            $position++;
            $html .= ArmoryHtmlFeedEvent($lang, $item, $position);
        }
    }
    $html .= '</div></div></div></div>' . "\n"
        . '</div>' . "\n"
        . ArmoryHtmlCharContentClose();
    return $html;
}

/** Full feed page as HTML, same URL/visual as the XSLT one. */
function ArmoryHtmlFeedPage($lang, $tabUrl, $header, $feed, $owned) {
    $lang = ArmoryHtmlValidLang($lang);
    $headContent = '<link rel="stylesheet" type="text/css" '
        . 'href="_css/character-select.css" />'
        . '<link rel="stylesheet" type="text/css" '
        . 'href="_css/character/feed.css" />'
        . '<link rel="alternate" type="application/rss+xml" title="'
        . ArmoryHtmlEsc(is_array($header)
            ? ArmoryHtmlCharVal($header, 'name') : '')
        . ' - '
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'custom-rss', 'activity'))
        . '" href="character-feed.atom?'
        . ArmoryHtmlEsc(is_array($header)
            ? ArmoryHtmlCharVal($header, 'charUrl') : '')
        . '" />' . "\n"
        . '<script src="_js/character/character-select.js"></script>'
        . "\n";
    return ArmoryHtmlCharPage($lang, 'feed', 'character-feed.xml',
        is_array($header) ? $header : array(),
        ArmoryHtmlFeedContent($lang, $tabUrl, $header, $feed, $owned),
        'ri-character-feed.xml', $headContent);
}

/** Send the feed page as HTML and stop. */
function ArmoryHtmlShowFeedPage($tabUrl, $header, $feed, $owned) {
    ArmoryHtmlCharShow(
        ArmoryHtmlFeedPage(Armory::GetLocale(), $tabUrl, $header,
            $feed, $owned));
}
