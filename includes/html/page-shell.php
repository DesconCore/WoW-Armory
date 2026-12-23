<?php

/**
 * HTML interior page shell.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/includes.xsl (plus nav/menu.xsl, nav/user-menu.xsl,
 * nav/bookmarks.xsl and the related-info block of template-common.xsl)
 * used to produce for interior pages -- same head, CSS/JS includes,
 * search bar, navigation menu, login/user menu, related-info column
 * and footer, with the same localized strings from
 * _content/<lang>/strings.xml -- but without building XML or running
 * an XSLT transform (so migrated pages work without php_xsl).
 *
 * The region is the same one _layout/config.xsl hard-coded ('CN').
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

define('ARMORY_HTML_REGION', 'CN');

function ArmoryHtmlEsc($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

/** Load (and cache) an XML data file from the armory directory. */
function ArmoryHtmlLoadXml($relativePath) {
    static $cache = array();
    if(!isset($cache[$relativePath])) {
        $cache[$relativePath] = null;
        $file = __ARMORYDIRECTORY__ . '/' . $relativePath;
        if(is_file($file)) {
            $doc = new DOMDocument();
            if(@$doc->load($file)) {
                $cache[$relativePath] = $doc;
            }
            else {
                // A couple of shipped data files contain a stray
                // Windows-1252 byte (e.g. ri-login.xml in English),
                // which made the old XSLT document() fail and the
                // page render empty. Convert and retry so the
                // intended text shows.
                $raw = @file_get_contents($file);
                if($raw !== false && !mb_check_encoding($raw, 'UTF-8')) {
                    $converted = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
                    if(@$doc->loadXML($converted)) {
                        $cache[$relativePath] = $doc;
                    }
                }
            }
        }
    }
    return $cache[$relativePath];
}

function ArmoryHtmlValidLang($lang) {
    return preg_match('/^[a-z]{2}_[a-z]{2}$/', (string)$lang) ? $lang : 'en_gb';
}

/**
 * One localized string node from _content/<lang>/strings.xml.
 * $section is a section name ('common', 'unsorted', 'login', ...),
 * an array of nested section names (array('items', 'types')), or
 * null for the top-level <str> entries. Returns the DOM node or null.
 * Unlike the error page helper this is section-aware, because some
 * ids exist in more than one section with different texts.
 */
function ArmoryHtmlStrNode($lang, $section, $id) {
    $doc = ArmoryHtmlLoadXml('_content/' . ArmoryHtmlValidLang($lang) . '/strings.xml');
    if(!$doc) {
        return null;
    }
    $xpath = new DOMXPath($doc);
    $path = '/strs';
    if(is_array($section)) {
        foreach($section as $part) {
            $path .= '/' . $part;
        }
    }
    elseif($section !== null) {
        $path .= '/' . $section;
    }
    $nodes = $xpath->query($path . "/str[@id='" . $id . "']");
    return ($nodes && $nodes->length) ? $nodes->item(0) : null;
}

/** Text of one localized string, '' when missing (as in XSLT). */
function ArmoryHtmlStr($lang, $section, $id) {
    $node = ArmoryHtmlStrNode($lang, $section, $id);
    return $node ? $node->textContent : '';
}

/** Serialize the children of a node as HTML (identity template). */
function ArmoryHtmlInnerHtml($node) {
    if(!$node) {
        return '';
    }
    $html = '';
    foreach($node->childNodes as $child) {
        $html .= $node->ownerDocument->saveHTML($child);
    }
    return $html;
}

/**
 * Render a printf-style string node: <param1/>..<param3/> are
 * replaced by the (escaped) parameter text and <param-html1/>..
 * by raw HTML, mirroring the printf templates in language.xsl.
 */
function ArmoryHtmlPrintf($node, $params) {
    if(!$node) {
        return '';
    }
    $html = '';
    foreach($node->childNodes as $child) {
        if($child->nodeType === XML_ELEMENT_NODE
            && preg_match('/^param(-html)?([1-4])$/', $child->nodeName, $m)) {
            $value = isset($params[(int)$m[2]]) ? $params[(int)$m[2]] : '';
            $html .= ($m[1] === '-html') ? $value : ArmoryHtmlEsc($value);
        }
        else {
            $html .= $node->ownerDocument->saveHTML($child);
        }
    }
    return $html;
}

/** Plain-text version of ArmoryHtmlPrintf (for URLs). */
function ArmoryHtmlPrintfText($node, $params) {
    if(!$node) {
        return '';
    }
    $text = '';
    foreach($node->childNodes as $child) {
        if($child->nodeType === XML_ELEMENT_NODE
            && preg_match('/^param(-html)?([1-4])$/', $child->nodeName, $m)) {
            // param4 has no printf template in language.xsl and
            // rendered empty in the XSLT menu; keep that.
            if((int)$m[2] <= 3 && isset($params[(int)$m[2]])) {
                $text .= $params[(int)$m[2]];
            }
        }
        else {
            $text .= $child->textContent;
        }
    }
    return $text;
}

/** Region links (_content/_region/<region>/links.xml). */
function ArmoryHtmlRegionLink($id) {
    $doc = ArmoryHtmlLoadXml('_content/_region/'
        . strtolower(ARMORY_HTML_REGION) . '/links.xml');
    if($doc) {
        foreach($doc->getElementsByTagName('link') as $link) {
            if($link->getAttribute('id') === $id) {
                return $link->textContent;
            }
        }
    }
    return '';
}

/** Battlegroups submenu entries (same data battlegroups.php emits). */
function ArmoryHtmlBattlegroupsMenu($teamSize) {
    if(!is_array(Armory::$realmData) || !count(Armory::$realmData)) {
        return '';
    }
    $name = Armory::$armoryconfig['defaultBGName'];
    $url = 'arena-ladder.xml?ts=' . ArmoryHtmlEsc($teamSize)
        . '&amp;b=' . ArmoryHtmlEsc(urlencode($name));
    return '<li class="nofly"><a href="' . $url . '">'
        . ArmoryHtmlEsc($name) . '</a></li>' . "\n";
}

/** Menu link text, following the node/node2/key rules of menu.xsl. */
function ArmoryHtmlMenuLinkText($lang, $link) {
    $key = $link->getAttribute('key');
    $node = $link->getAttribute('node');
    $node2 = $link->getAttribute('node2');
    if($node !== '' && $node2 !== '') {
        return ArmoryHtmlStr($lang, array($node, $node2), $key);
    }
    if($node !== '') {
        return ArmoryHtmlStr($lang, $node, $key);
    }
    return ArmoryHtmlStr($lang, 'unsorted', $key);
}

/**
 * Menu link URL, following menu.xsl: explicit @url wins, otherwise
 * the printf url template from menu.xml is filled from the
 * param1..param3 attributes of the link and its ancestors.
 */
function ArmoryHtmlMenuLinkUrl($menuDoc, $link) {
    if($link->hasAttribute('url')) {
        return $link->getAttribute('url');
    }
    $xpath = new DOMXPath($menuDoc);
    $all = 'all';
    $urlStr = $xpath->query("/menuNav/urls/urlstr[@id='all']");
    if($urlStr && $urlStr->length) {
        $all = $urlStr->item(0)->textContent;
    }
    $params = array(1 => $all, 2 => $all, 3 => $all);
    $urlId = 'items';
    if($link->hasAttribute('param1')) {
        $urlId = $link->getAttribute('param1');
        $params[1] = $urlId;
    }
    elseif($link->hasAttribute('param2')) {
        $urlId = $link->parentNode->getAttribute('param1');
        $params[1] = $urlId;
        $params[2] = $link->getAttribute('param2');
    }
    elseif($link->hasAttribute('param3')) {
        $urlId = $link->parentNode->parentNode->getAttribute('param1');
        $params[1] = $urlId;
        $params[2] = $link->parentNode->getAttribute('param2');
        $params[3] = $link->getAttribute('param3');
    }
    elseif($link->hasAttribute('param4')) {
        // menu.xsl passes param4 too, but language.xsl has no
        // param4 printf template, so it rendered empty; keep that.
        $urlId = $link->parentNode->parentNode->parentNode->getAttribute('param1');
        $params[1] = $urlId;
        $params[2] = $link->parentNode->parentNode->getAttribute('param2');
        $params[3] = $link->parentNode->getAttribute('param3');
    }
    $urlNodes = $xpath->query("/menuNav/urls/url[@id='" . $urlId . "']");
    if(!$urlNodes || !$urlNodes->length) {
        return '';
    }
    // The url template text contains surrounding whitespace/newlines
    // in menu.xml; XSLT copied them into the href as-is, browsers
    // trim them. Trim here so the href is the usable URL.
    return trim(ArmoryHtmlPrintfText($urlNodes->item(0), $params));
}

/** One <link> of _layout/nav/menu.xml, recursively (menu.xsl). */
function ArmoryHtmlMenuLink($lang, $menuDoc, $link, $topLevel) {
    foreach($link->childNodes as $child) {
        if($child->nodeType === XML_ELEMENT_NODE
            && $child->nodeName === 'exclude'
            && $child->getAttribute('region') === ARMORY_HTML_REGION) {
            return '';
        }
    }
    $subLinks = array();
    foreach($link->childNodes as $child) {
        if($child->nodeType === XML_ELEMENT_NODE && $child->nodeName === 'link') {
            $subLinks[] = $child;
        }
    }
    $class = (count($subLinks) || $link->hasAttribute('subMenu')) ? 'fly' : 'nofly';
    if($topLevel) {
        $class = 'fly toplevel-li';
    }
    $html = '<li class="' . $class . '">' . "\n";
    $text = ArmoryHtmlEsc(ArmoryHtmlMenuLinkText($lang, $link));
    if($link->hasAttribute('span')) {
        $html .= '<span>' . $text . '</span>' . "\n";
    }
    else {
        $url = ArmoryHtmlMenuLinkUrl($menuDoc, $link);
        $attrs = '';
        if($topLevel) {
            $attrs = ' class="toplevel"';
            $url = 'javascript:void(0)';
        }
        $html .= '<a href="' . ArmoryHtmlEsc($url) . '"' . $attrs . '>'
            . $text . '</a>' . "\n";
    }
    if($link->getAttribute('subMenu') === 'battlegroups') {
        $html .= '<ul>' . "\n"
            . '<iframe class="iframeFix" src="javascript:\'\';" marginwidth="0" '
            . 'marginheight="0" align="bottom" scrolling="no" frameborder="1"></iframe>' . "\n"
            . ArmoryHtmlBattlegroupsMenu($link->getAttribute('teamSize'))
            . '</ul>' . "\n";
    }
    if(count($subLinks)) {
        $html .= '<ul>' . "\n"
            . '<iframe class="iframeFix" src="javascript:\'\';" marginwidth="0" '
            . 'marginheight="0" align="bottom" scrolling="no" frameborder="1"></iframe>' . "\n";
        foreach($subLinks as $subLink) {
            $html .= ArmoryHtmlMenuLink($lang, $menuDoc, $subLink, false);
        }
        $html .= '</ul>' . "\n";
    }
    $html .= '</li>' . "\n";
    return $html;
}

/** Navigation menu (nav/menu.xsl over _layout/nav/menu.xml). */
function ArmoryHtmlNavMenu($lang) {
    $menuDoc = ArmoryHtmlLoadXml('_layout/nav/menu.xml');
    if(!$menuDoc) {
        return '';
    }
    $xpath = new DOMXPath($menuDoc);
    $html = '<ul id="nav">' . "\n";
    foreach($xpath->query('/menuNav/links/link') as $link) {
        $html .= ArmoryHtmlMenuLink($lang, $menuDoc, $link, true);
    }
    $html .= '</ul>' . "\n";
    return $html;
}

/**
 * Characters/bookmarks for the user menu, from the same Utils
 * methods character-select.php and bookmarks.php use. The FAQ
 * pages skip the utils class in the loader, so load it (and the
 * achievements class GetAllCharacters needs) on demand here.
 */
function ArmoryHtmlUserData() {
    global $utils;
    if(!isset($utils) || !($utils instanceof Utils)) {
        if(!class_exists('Utils', false)) {
            include_once(__ARMORYDIRECTORY__ . '/includes/classes/class.utils.php');
        }
        $utils = new Utils();
    }
    // GetAllCharacters() instantiates Achievements for every character
    // of a logged-in account. Pages whose loader already created $utils
    // (updates, PvP rewards) never loaded that class, so load it here
    // regardless of how $utils arrived.
    if(!class_exists('Achievements', false)) {
        include_once(__ARMORYDIRECTORY__ . '/includes/classes/class.achievements.php');
    }
    $characters = $utils->GetAllCharacters();
    if(!is_array($characters)) {
        $characters = array();
    }
    $bookmarks = $utils->GetBookmarks();
    if(!is_array($bookmarks)) {
        $bookmarks = array();
    }
    return array($characters, $bookmarks);
}

/** Bookmark list inside the user menu (nav/bookmarks.xsl). */
function ArmoryHtmlBookmarksList($lang, $bookmarks) {
    $charPerPage = 6;
    $totalPages = (int)ceil(count($bookmarks) / $charPerPage);
    $html = '<div id="bookmarkHolder">' . "\n"
        . '<span id="bm-currPage" style="display: none;">1</span>' . "\n"
        . '<span id="bm-totalPages" style="display: none;">' . $totalPages . '</span>' . "\n";
    for($page = 1; $page <= $totalPages; $page++) {
        $html .= '<div id="page' . $page . '" class="bmPage" style="'
            . ($page === 1 ? 'display: block' : 'display: none;') . '">' . "\n";
        $slice = array_slice($bookmarks, ($page - 1) * $charPerPage, $charPerPage);
        foreach($slice as $bookmark) {
            $levelStr = ArmoryHtmlPrintf(
                ArmoryHtmlStrNode($lang, 'character', 'charLevelStr'),
                array(1 => isset($bookmark['level']) ? $bookmark['level'] : '',
                      2 => '',
                      3 => isset($bookmark['classText']) ? $bookmark['classText'] : ''));
            $html .= '<div class="menuItem bmlist">' . "\n"
                . '<a href="javascript:void(0);" class="rmBookmark staticTip" '
                . 'onMouseOver="setTipText(\''
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login', 'armory.login.bookmark.remove'))
                . '\');">&nbsp;</a>' . "\n"
                . '<a class="character-achievement staticTip" onMouseOver="setTipText(\''
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login', 'armory.login.achievements'))
                . '\');" href="character-achievements.xml?'
                . ArmoryHtmlEsc(isset($bookmark['url']) ? $bookmark['url'] : '') . '">'
                . ArmoryHtmlEsc(isset($bookmark['achPoints']) ? $bookmark['achPoints'] : '')
                . '</a>' . "\n"
                . '<em class="classId'
                . ArmoryHtmlEsc(isset($bookmark['classId']) ? $bookmark['classId'] : '')
                . ' staticTip" onmouseover="setTipText(\''
                . ArmoryHtmlEsc(isset($bookmark['classText']) ? $bookmark['classText'] : '')
                . '\')"></em>' . "\n"
                . '<a href="character-sheet.xml?'
                . ArmoryHtmlEsc(isset($bookmark['url']) ? $bookmark['url'] : '')
                . '" class="charName">'
                . ArmoryHtmlEsc(isset($bookmark['name']) ? $bookmark['name'] : '') . '</a>' . "\n"
                . '<span>&nbsp;-&nbsp;'
                . ArmoryHtmlEsc(isset($bookmark['realm']) ? $bookmark['realm'] : '')
                . '</span>' . "\n"
                . '<p>' . $levelStr . '</p>' . "\n"
                . '</div>' . "\n";
        }
        $html .= '</div>' . "\n";
    }
    $html .= '</div>' . "\n";
    return $html;
}

/** User dropdown menu (nav/user-menu.xsl userMenu template). */
function ArmoryHtmlUserMenu($lang, $characters, $bookmarks) {
    $html = '<script type="text/javascript">' . "\n"
        . 'function loadCalendarAlerts(data) {' . "\n"
        . '    if(!data.invites || !data.invites.length)' . "\n"
        . '        return;' . "\n"
        . '    $("#pendingInvitesNotification").show();' . "\n"
        . '    var bookmarks = $("#userSelect .js-bookmark-characters");' . "\n"
        . '    var names = bookmarks.find(".js-character-name");' . "\n"
        . '    var realms = bookmarks.find(".js-character-realm");' . "\n"
        . '    var inviteNodes = bookmarks.find(".user-alerts");' . "\n"
        . '    for(var j = 0, invite, invites = data.invites; invite = invites[j]; j++) {' . "\n"
        . '        for(var i = 0; i < names.length; i++) {' . "\n"
        . '            if($(names[i]).text() == invite.character && $(realms[i]).text() == invite.realm) {' . "\n"
        . '                $(inviteNodes[i]).show().text(invite.invites);' . "\n"
        . '            }' . "\n"
        . '        }' . "\n"
        . '    }' . "\n"
        . '}' . "\n"
        . '</script>' . "\n";

    $html .= '<div id="menuHolder">' . "\n"
        . '<div id="myCharacters">' . "\n"
        . '<a id="changeLink" href="character-select.xml"> '
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'user.manage.more')) . '</a>' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'user.change.character')) . "\n"
        . '</div>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . '$(function() {' . "\n"
        . '  $(\'.charlist\').click(function() {' . "\n"
        . '      var that = $(this);' . "\n"
        . '      var name = $(\'.menu-char-name\', that).val();' . "\n"
        . '      var realm = $(\'.menu-char-realm\', that).val();' . "\n"
        . '      changeMainCharacter(name, realm, this);' . "\n"
        . '  });' . "\n"
        . '});' . "\n"
        . '</script>' . "\n"
        . '<div id="characterHolder">' . "\n";

    $selected = array();
    foreach($characters as $character) {
        if(isset($character['selected']) && $character['selected'] < 5) {
            $selected[] = $character;
        }
    }
    usort($selected, function($a, $b) {
        return strcmp((string)$a['selected'], (string)$b['selected']);
    });
    foreach($selected as $character) {
        $txtClass = ArmoryHtmlStr($lang, 'classes',
            'armory.classes.class.' . $character['classId'] . '.' . $character['genderId']);
        $level = (int)$character['level'];
        if($level === 80) {
            $portrait = 'wow-80';
        }
        elseif($level >= 70) {
            $portrait = 'wow-70';
        }
        elseif($level >= 60) {
            $portrait = 'wow';
        }
        else {
            $portrait = 'wow-default';
        }
        $levelStr = ArmoryHtmlPrintf(
            ArmoryHtmlStrNode($lang, 'character', 'charLevelStr'),
            array(1 => $character['level'], 2 => '', 3 => $txtClass));
        $html .= '<div class="menuItem charlist">' . "\n"
            . '<input type="hidden" class="menu-char-name" value="'
            . ArmoryHtmlEsc($character['name']) . '" />' . "\n"
            . '<input type="hidden" class="menu-char-realm" value="'
            . ArmoryHtmlEsc($character['realm']) . '" />' . "\n"
            . '<div class="menuItemRank" style="'
            . ($character['selected'] == 1 ? '' : 'visibility: hidden') . '">' . "\n"
            . '<img src="images/icons/icon-guildmaster.gif" alt="Selected" class="staticTip" '
            . 'onmouseover="setTipText(\''
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'character-select', 'primaryChar'))
            . '\')" />' . "\n"
            . '</div>' . "\n"
            . '<div class="menuItemAvatar">' . "\n"
            . '<img class="primchar-avatar" src="images/portraits/' . $portrait . '/'
            . ArmoryHtmlEsc($character['genderId']) . '-'
            . ArmoryHtmlEsc($character['raceId']) . '-'
            . ArmoryHtmlEsc($character['classId'])
            . '.gif" width="30" height="30" />' . "\n"
            . '</div>' . "\n"
            . '<div class="menuItemMeta">' . "\n"
            . '<a href="character-calendar.xml?' . ArmoryHtmlEsc($character['url'])
            . '" class="user-alerts staticTip" style="display: none;" '
            . 'onmouseover="setTipText(\''
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login', 'armory.login.calendar.pending'))
            . '\')">0</a>' . "\n"
            . '<a href="character-sheet.xml?' . ArmoryHtmlEsc($character['url'])
            . '" class="charName js-character-name">'
            . ArmoryHtmlEsc($character['name']) . '</a> -' . "\n"
            . '<span class="js-character-realm">'
            . ArmoryHtmlEsc($character['realm']) . '</span>' . "\n"
            . '<p>' . "\n"
            . '<a href="character-achievements.xml?' . ArmoryHtmlEsc($character['url'])
            . '" class="character-achievement staticTip" onmouseover="setTipText(\''
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login', 'armory.login.achievements'))
            . '\');">'
            . ArmoryHtmlEsc(isset($character['achPoints']) ? $character['achPoints'] : '')
            . '</a>' . "\n"
            . $levelStr . "\n"
            . '</p>' . "\n"
            . '</div>' . "\n"
            . '<span class="clear"><!-- --></span>' . "\n"
            . '</div>' . "\n";
    }
    $html .= '</div>' . "\n";

    $html .= '<div id="myBookmarks">' . "\n"
        . '<div id="bmArrows">' . "\n"
        . '<a id="bmBack" class="staticTip" onmouseover="setTipText(\''
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'user.bookmark.previous'))
        . '\');" href="javascript:void(0)"> </a>' . "\n"
        . '<a id="bmFwd" class="staticTip" onmouseover="setTipText(\''
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'user.bookmark.forward'))
        . '\');" href="javascript:void(0)"> </a>' . "\n"
        . '</div>' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'user.change.bookmarks')) . "\n"
        . '</div>' . "\n"
        . ArmoryHtmlBookmarksList($lang, $bookmarks)
        . '</div>' . "\n"
        . '<span class="clear"><!-- --></span>' . "\n";
    return $html;
}

/** Login/logout area (nav/user-menu.xsl loginLogoutLink template). */
function ArmoryHtmlLoginLink($lang, $requestUrl) {
    $username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
    if($username === '') {
        return '<a id="loginLinkRedirect" class="loginLink" href="'
            . ArmoryHtmlEsc($requestUrl) . '?login&amp;cr">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login', 'armory.login.login'))
            . '</a>' . "\n";
    }
    list($characters, $bookmarks) = ArmoryHtmlUserData();
    $pinned = null;
    foreach($characters as $character) {
        if(isset($character['selected']) && $character['selected'] == 1) {
            $pinned = $character;
            break;
        }
    }
    $txtPinClass = $pinned ? ArmoryHtmlStr($lang, 'classes',
        'armory.classes.class.' . $pinned['classId'] . '.' . $pinned['genderId']) : '';

    $html = ArmoryHtmlUserMenu($lang, $characters, $bookmarks);
    $html .= '<div class="user-mod" style="text-align: right;">' . "\n"
        . '<a href="javascript:void(0)" id="bookmark-user"></a>' . "\n";
    if($txtPinClass === '') {
        $html .= '<span class="loggedInAs">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login', 'armory.login.nochars'))
            . '</span>' . "\n"
            . '<br />' . "\n"
            . '<a id="logoutLink" href="index.xml?logout=1">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login', 'armory.login.logout'))
            . '</a>' . "\n";
    }
    else {
        $html .= '<span class="loggedInAs">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login', 'armory.login.logged'))
            . '</span>' . "\n"
            . '<br />' . "\n"
            . '<a href="character-sheet.xml?' . ArmoryHtmlEsc($pinned['url'])
            . '" class="userName iconClassId' . ArmoryHtmlEsc($pinned['classId'])
            . ' staticTip" onmouseover="setTipText(\''
            . ArmoryHtmlEsc($txtPinClass) . '\')">'
            . ArmoryHtmlEsc($pinned['name']) . '</a> |' . "\n"
            . '<a id="logoutLink" href="index.xml?logout=1">'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login', 'armory.login.logout'))
            . '</a>' . "\n";
    }
    $html .= '</div>' . "\n";
    return $html;
}

/** Related-info column (template-common.xsl related-info). */
function ArmoryHtmlRelatedInfo($lang, $srcFile) {
    $doc = ArmoryHtmlLoadXml('_content/' . ArmoryHtmlValidLang($lang) . '/' . $srcFile);
    if(!$doc) {
        return '';
    }
    $xpath = new DOMXPath($doc);
    $faqs = $xpath->query('/relatedinfo/faqlist/faq');
    $links = $xpath->query('/relatedinfo/relatedlinks/relatedlink');

    $html = '<div class="module-block-left">' . "\n"
        . '<div class="rinfo">' . "\n"
        . '<div class="module">' . "\n"
        . '<h1>' . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'related-info.header.faq'))
        . '</h1>' . "\n"
        . '<div class="faq">' . "\n"
        . '<div class="rlbox2">' . "\n"
        . '<div class="module-lite">' . "\n"
        . '<div class="faq-links">' . "\n"
        . '<ol>' . "\n";
    $position = 0;
    foreach($faqs as $faq) {
        if(strpos($faq->getAttribute('exclude'), ARMORY_HTML_REGION) !== false) {
            continue;
        }
        $position++;
        $html .= '<li><a href="javascript:faqSwitch(' . $position
            . ');" class="faq-off" id="faqlink' . $position . '">'
            . ArmoryHtmlEsc($faq->getAttribute('question')) . '</a></li>' . "\n";
    }
    $html .= '</ol>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="module-lite" style="margin-top:5px">' . "\n"
        . '<div class="speak-bubble">' . "\n";
    $position = 0;
    foreach($faqs as $faq) {
        $position++;
        $html .= '<div id="faq' . $position . '" style="display:none;">' . "\n"
            . '<h2>' . ArmoryHtmlEsc($faq->getAttribute('question')) . '</h2>' . "\n"
            . ArmoryHtmlInnerHtml($faq) . "\n"
            . '</div>' . "\n";
    }
    $html .= '<div class="faq-desc">' . "\n"
        . '<div id="faq-container"></div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n";

    $html .= '<div class="module-block-right">' . "\n"
        . '<div class="rinfo">' . "\n"
        . '<div class="module">' . "\n"
        . '<h1>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'related-info.header.related-links'))
        . '</h1>' . "\n"
        . '<div class="related-links">' . "\n"
        . '<div class="module-lite">' . "\n"
        . '<ul>' . "\n";
    foreach($links as $link) {
        $type = $link->getAttribute('type');
        if($type === 'hr') {
            $html .= '<div class="hr"></div>' . "\n";
            continue;
        }
        $class = '';
        if($type === 'new') {
            $class = 'relatedlinknew';
        }
        elseif($type === 'external') {
            $class = 'external';
        }
        elseif($type === 'report') {
            $class = 'report';
        }
        $html .= '<li class="' . $class . '">';
        if($type === 'external') {
            $html .= '<a href="' . ArmoryHtmlEsc($link->getAttribute('url'))
                . '" class="staticTip" onmouseover="setTipText(\''
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'external-link'))
                . '\')" target="_blank">'
                . ArmoryHtmlEsc($link->getAttribute('name')) . '</a>';
        }
        elseif($type === 'report') {
            $html .= '<a id="reportLinkError" class="staticTip" href="'
                . ArmoryHtmlEsc($link->getAttribute('url'))
                . '" onmouseover="setTipText(\''
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'report-error'))
                . '\')">'
                . ArmoryHtmlEsc($link->getAttribute('name')) . '</a>' . "\n"
                . '<script type="text/javascript">' . "\n"
                . 'fixReportLink("reportLinkError", "'
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'url.armory')) . '");' . "\n"
                . '</script>';
        }
        elseif($type === 'translation') {
            $html .= '<a id="reportLinkTranslation" href="'
                . ArmoryHtmlEsc($link->getAttribute('url'))
                . '" class="staticTip" onmouseover="setTipText(\''
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'report-translation'))
                . '\')" target="_blank">'
                . ArmoryHtmlEsc($link->getAttribute('name')) . '</a>' . "\n"
                . '<script type="text/javascript">' . "\n"
                . 'fixReportLink("reportLinkTranslation", "'
                . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'url.armory')) . '");' . "\n"
                . '</script>';
        }
        else {
            $html .= '<a href="' . ArmoryHtmlEsc($link->getAttribute('url')) . '">'
                . ArmoryHtmlEsc($link->getAttribute('name')) . '</a>';
        }
        $html .= '</li>' . "\n";
    }
    $html .= '</ul>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'faqSwitch(currentFaq);' . "\n"
        . '</script>' . "\n";
    return $html;
}

/** Footer with language/region selectors (includes.xsl footer). */
function ArmoryHtmlFooter($lang) {
    $html = '<div id="languageFooter" class="language">' . "\n"
        . '<div class="module">' . "\n"
        . '<em>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'labels.selectlanguagecolon'))
        . '</em>' . "\n";
    $languages = ArmoryHtmlLoadXml('data/languages.xml');
    if($languages) {
        $items = $languages->getElementsByTagName('language');
        $count = $items->length;
        $index = 0;
        foreach($items as $language) {
            $index++;
            $class = ($language->getAttribute('loc') === $lang)
                ? 'langLink select' : 'langLink';
            $html .= '<a href="?locale=' . ArmoryHtmlEsc($language->getAttribute('loc'))
                . '" class="' . $class . '">'
                . ArmoryHtmlEsc($language->getAttribute('n')) . '</a>';
            if($index !== $count) {
                $html .= '<span>|</span>';
            }
            $html .= "\n";
        }
    }
    $html .= '<br/>' . "\n"
        . '<em>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'labels.selectregioncolon'))
        . '</em>' . "\n";
    $strings = ArmoryHtmlLoadXml('_content/' . ArmoryHtmlValidLang($lang) . '/strings.xml');
    if($strings) {
        $xpath = new DOMXPath($strings);
        foreach($xpath->query('/strs/region/str') as $regionStr) {
            $class = (strpos(ARMORY_HTML_REGION, $regionStr->getAttribute('id')) === 0)
                ? 'select' : '';
            $html .= '<a href="' . ArmoryHtmlEsc($regionStr->getAttribute('url'))
                . '" class="' . $class . '">'
                . ArmoryHtmlEsc($regionStr->getAttribute('name')) . '</a><span>|</span>' . "\n";
        }
    }
    $html .= '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="footer">' . "\n"
        . '<a href="' . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'url.blizzard'))
        . '" class="blizzard"></a>' . "\n"
        . '<p>' . "\n"
        . '<a href="' . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'url.privacy')) . '">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'labels.privacy')) . '</a><br/>' . "\n"
        . '<a href="' . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'url.legalfaq')) . '">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'labels.copyright')) . '</a><br/>' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'labels.proprietary')) . "\n"
        . '</p>' . "\n";
    if(ARMORY_HTML_REGION === 'US') {
        $html .= '<div id="legalicon-container" style="display:block; ">' . "\n"
            . '<a href="' . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'esrb', 'privacyurl'))
            . '" target="_blank" class="legalicon3"></a>' . "\n"
            . '<a href="' . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'esrb', 'ratingsurl'))
            . '" target="_blank" class="legalicon"></a>' . "\n"
            . '<a href="' . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'esrb', 'ratingsurl'))
            . '" target="_blank" class="legalicon2"></a>' . "\n"
            . '</div>' . "\n";
    }
    $html .= '<div class="clear"><!-- --></div>' . "\n"
        . '</div>' . "\n";
    return $html;
}

/**
 * Full interior page: same shell includes.xsl produced around the
 * page content. $options: globalSearch, requestUrl, relatedSrc
 * (related-info file, default ri-armory.xml as the XSLT fallback),
 * headContent (extra markup for <head>, the old XSLT head-content
 * template) and title (full <title> text, for pages whose XSLT
 * title carried a suffix, e.g. guild pages; default is the plain
 * armory title).
 */
function ArmoryHtmlInteriorPage($lang, $contentHtml, $options = array()) {
    $lang = ArmoryHtmlValidLang($lang);
    $globalSearch = isset($options['globalSearch']) ? $options['globalSearch'] : 1;
    $requestUrl = isset($options['requestUrl']) ? $options['requestUrl'] : '';
    $relatedSrc = isset($options['relatedSrc']) ? $options['relatedSrc'] : 'ri-armory.xml';
    $headContent = isset($options['headContent']) ? $options['headContent'] : '';
    $username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
    $title = ArmoryHtmlStr($lang, 'common', 'the-wow-armory');
    $pageTitle = isset($options['title']) ? $options['title'] : $title;

    $html = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" '
        . '"http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">' . "\n"
        . '<html>' . "\n"
        . '<head>' . "\n"
        . '<link rel="shortcut icon" href="favicon.ico" />' . "\n"
        . '<link rel="search" type="application/opensearchdescription+xml" '
        . 'href="search-plugin.xml?descriptor=1" title="'
        . ArmoryHtmlEsc($title) . '" />' . "\n"
        . '<title>' . ArmoryHtmlEsc($pageTitle) . '</title>' . "\n"
        . '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />' . "\n"
        . '<meta name="description" content="'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'meta-description')) . '" />' . "\n"
        . '<style type="text/css" media="screen, projection">' . "\n"
        . '@import "_css/master.css";' . "\n"
        . '@import "shared/global/menu/topnav/topnav.css";' . "\n"
        . '@import "_css/int.css";' . "\n"
        . '@import "_css/_lang/' . ArmoryHtmlEsc($lang) . '/language.css";' . "\n"
        . '@import "_css/_region/' . strtolower(ARMORY_HTML_REGION) . '/region.css";' . "\n"
        . '</style>' . "\n"
        . '<script type="text/javascript" src="shared/global/third-party/jquery/jquery.js"></script>' . "\n"
        . '<script type="text/javascript" src="shared/global/third-party/jquery/datefunctions.js"></script>' . "\n"
        . '<script type="text/javascript" src="shared/global/third-party/jquery/jquery.datepicker.js"></script>' . "\n"
        . '<script type="text/javascript" src="shared/global/third-party/jquery/jquery.tablesorter.min.js"></script>' . "\n"
        . '<script type="text/javascript" src="shared/global/third-party/jquery/jquery.tablesorter.pager.js"></script>' . "\n"
        . '<script type="text/javascript" src="shared/global/third-party/jquery/jquery.bgiframe.min.js"></script>' . "\n"
        . '<script type="text/javascript" src="shared/global/third-party/jquery/jquery.color.js"></script>' . "\n"
        . '<script type="text/javascript" src="shared/global/third-party/sarissa/sarissa.js"></script>' . "\n"
        . '<script type="text/javascript" src="_js/common.js"></script>' . "\n"
        . '<script type="text/javascript" src="_js/armory.js"></script>' . "\n"
        . $headContent
        . '<script type="text/javascript">' . "\n"
        . 'if(Browser.iphone && Number(getcookie2("mobIntPageVisits")) < 3 && getcookie2("hasSeenMobInt") == ""){' . "\n"
        . 'setcookie("mobIntPageOrigin",window.location.href,"session");' . "\n"
        . 'window.location.href = "mobile-armory-splash.xml";' . "\n"
        . '}' . "\n"
        . '</script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'if($.browser.msie){' . "\n"
        . 'if($.browser.version == "8.0") addStylesheet(\'_css/browser/ie8.css\');' . "\n"
        . 'if($.browser.version == "7.0") addStylesheet(\'_css/browser/ie7.css\');' . "\n"
        . 'if($.browser.version == "6.0") addStylesheet(\'_css/browser/ie.css\');' . "\n"
        . '}else if($.browser.mozilla){' . "\n"
        . 'if(parseFloat($.browser.version) <= 1.9) addStylesheet(\'_css/browser/firefox2.css\');' . "\n"
        . '}else if($.browser.opera) addStylesheet(\'_css/browser/opera.css\');' . "\n"
        . 'else if($.browser.safari) addStylesheet(\'_css/browser/safari.css\');' . "\n"
        . 'var isLoggedIn = ("' . ArmoryHtmlEsc($username) . '" != \'\');' . "\n"
        . 'var bookmarkToolTip = "'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'user.bookmark.tooltip')) . '";' . "\n"
        . 'var isHomepage = ("true" != "true");' . "\n"
        . 'var globalSearch = "' . ArmoryHtmlEsc($globalSearch) . '";' . "\n"
        . 'var theLang = "' . ArmoryHtmlEsc($lang) . '";' . "\n"
        . 'var region = "' . ARMORY_HTML_REGION . '";' . "\n"
        . 'var regionUrl = {' . "\n"
        . 'armory: "' . ArmoryHtmlEsc(ArmoryHtmlRegionLink('armory')) . '",' . "\n"
        . 'forums: "' . ArmoryHtmlEsc(ArmoryHtmlRegionLink('forums')) . '",' . "\n"
        . 'wow: "' . ArmoryHtmlEsc(ArmoryHtmlRegionLink('wow')) . '"' . "\n"
        . '}' . "\n"
        . '$(document).ready(function() {' . "\n"
        . 'initializeArmory();' . "\n"
        . '});' . "\n"
        . '</script>' . "\n"
        . '</head>' . "\n"
        . '<body>' . "\n"
        . '<form id="historyStorageForm" method="GET">' . "\n"
        . '<textarea id="historyStorageField" name="historyStorageField"></textarea>' . "\n"
        . '</form>' . "\n"
        . '<script type="text/javascript" src="_js/_lang/'
        . ArmoryHtmlEsc($lang) . '/strings.js"></script>' . "\n"
        . '<script type="text/javascript">global_nav_lang = \''
        . ArmoryHtmlEsc($lang) . '\'</script>' . "\n"
        . '<div id="shared_topnav" class="tn_armory">'
        . '<script src="shared/global/menu/topnav/buildtopnav.js"></script></div>' . "\n"
        . '<div class="outer-container">' . "\n"
        . '<div class="inner-container">' . "\n"
        . '<div class="int-top">' . "\n"
        . '<div class="logo">' . "\n"
        . '<a href="index.xml"><span>' . ArmoryHtmlEsc($title) . '</span></a>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="int">' . "\n"
        . '<div class="search-bar">' . "\n"
        . '<div class="module">' . "\n"
        . '<div class="search-container">' . "\n"
        . '<div class="search-module">' . "\n"
        . '<em class="search-icon"></em>' . "\n"
        . '<form name="formSearch" action="search.xml" method="get" '
        . 'onSubmit="return menuCheckLength(document.formSearch);">' . "\n"
        . '<input id="armorySearch" type="text" name="searchQuery" value="" size="16" '
        . 'maxlength="72" onkeypress="$(\'#formSearch_errorSearchLength\').html(\'\')" />' . "\n"
        . '<a href="#" class="submit" onclick="menuCheckLength(document.formSearch); return false;">' . "\n"
        . '<span>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted', 'armory.labels.search'))
        . '</span>' . "\n"
        . '</a>' . "\n"
        . '<div id="errorSearchType"></div>' . "\n"
        . '<div id="formSearch_errorSearchLength"></div>' . "\n"
        . '<input type="hidden" name="searchType" value="all" />' . "\n"
        . '</form>' . "\n"
        . '<div class="navigation">' . "\n"
        . '<iframe id="iframeNav" src="javascript:\'\';" marginwidth="0" marginheight="0" '
        . 'align="bottom" scrolling="no" style="" frameborder="1">' . "\n"
        . '</iframe>' . "\n"
        . ArmoryHtmlNavMenu($lang)
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="login-container">' . "\n"
        . ArmoryHtmlLoginLink($lang, $requestUrl)
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="data-container">' . "\n"
        . '<div class="data-shadow-top"><!-- --></div>' . "\n"
        . '<div class="data-shadow-sides">' . "\n"
        . '<div class="parch-int">' . "\n"
        . '<div class="parch-bot">' . "\n"
        . '<div id="replaceMain">' . "\n"
        . $contentHtml
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '</div>' . "\n"
        . '<div class="data-shadow-bot"><!-- --></div>' . "\n"
        . '</div>' . "\n"
        . '<div class="page-bot"></div>' . "\n"
        . ArmoryHtmlRelatedInfo($lang, $relatedSrc)
        . '</div>' . "\n"
        . '</div>' . "\n"
        . ArmoryHtmlFooter($lang)
        . '</div>' . "\n"
        . '<div id="globalToolTip">' . "\n"
        . '<table>' . "\n"
        . '<tr>' . "\n"
        . '<td class="tl"><em></em></td><td class="tm"></td><td class="tr"><em></em></td>' . "\n"
        . '</tr>' . "\n"
        . '<tr>' . "\n"
        . '<td class="ml"></td><td class="mm" valign="top">'
        . '<div id="globalToolTip_text"></div></td><td class="mr"></td>' . "\n"
        . '</tr>' . "\n"
        . '<tr>' . "\n"
        . '<td class="bl"><em></em></td><td class="bm"></td><td class="br"><em></em></td>' . "\n"
        . '</tr>' . "\n"
        . '</table>' . "\n"
        . '</div>' . "\n"
        . '<div id="output"></div>' . "\n"
        . '<div id="blackout" style="display:none"></div>' . "\n"
        . '</body>' . "\n"
        . '</html>' . "\n";
    return $html;
}
