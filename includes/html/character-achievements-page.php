<?php

/**
 * HTML character achievements page (and its async category
 * fragment), plus the shared achievement/statistics chrome the
 * statistics page reuses.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * markup _layout/character/achievements.xsl and
 * achievements-async.xsl used to produce -- same character
 * tabs/header, category navigation, progress bars, comparison
 * table and localized strings, inside the same interior page
 * shell -- but without building XML or running an XSLT transform.
 * The entry page keeps its data logic (including comparison and
 * the feats-of-strength special case) and hands the same arrays it
 * used to emit as XML to the renderers below.
 *
 * The async fragment stays a single well-formed root element
 * served as text/xml, because _js/achievements.js reads it through
 * Sarissa responseXML and moves the root children into the page.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__
        . '/includes/html/character-header.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** XPath number-to-string (integers without a decimal point). */
function ArmoryHtmlAchNum($value) {
    if(!is_numeric($value)) {
        return 'NaN';
    }
    $number = (float)$value;
    if($number == floor($number) && abs($number) < 1e15) {
        return (string)(int)$number;
    }
    return rtrim(rtrim(sprintf('%.10F', $number), '0'), '.');
}

/** Date in the locale format (language.xsl format-date). */
function ArmoryHtmlAchFormatDate($lang, $date) {
    $format = ArmoryHtmlStrNode($lang, 'cfg', 'date.format');
    $leadingZero = ArmoryHtmlStr($lang, 'cfg',
        'date.format.leadingZero');
    $component = function($start) use ($date, $leadingZero) {
        $part = substr((string)$date, $start - 1, 2);
        return $leadingZero === '1' || $leadingZero === 1
            ? $part : ArmoryHtmlAchNum($part);
    };
    return ArmoryHtmlPrintf($format, array(
        1 => substr((string)$date, 0, 4),
        2 => $component(6),
        3 => $component(9),
    ));
}

/**
 * Progress bar (achievements-async.xsl achievement-progress-bar).
 * $node carries the criteria quantity attributes when present.
 */
function ArmoryHtmlAchProgressBar($lang, $value, $max, $stype = '',
        $text = '', $tooltip = '', $node = array()) {
    $class = 'prog_bar';
    $onmouseover = '';
    if($tooltip !== '' && $tooltip !== null) {
        $class .= ' staticTip';
        $onmouseover = ' onmouseover="setTipText(\''
            . ArmoryHtmlEsc($tooltip) . '\');"';
    }
    if($stype !== '' && $stype !== null) {
        $class .= ' ' . $stype;
    }
    $html = '<div class="' . ArmoryHtmlEsc($class) . '"'
        . $onmouseover . '>' . "\n";
    if($stype !== 'blue') {
        $html .= '<div class="progress_cap"'
            . ((string)$value === '0'
                ? ' style="background-position:bottom"' : '')
            . '><!-- --></div>' . "\n"
            . '<div class="progress_cap_r"';
        $capBottom = false;
        if(is_numeric($value) && is_numeric($max) && $max != 0
            && $value / $max * 100 < 100) {
            $capBottom = true;
        }
        if(isset($node['maxQuantityGold'])
            && is_numeric($node['maxQuantityGold'])
            && $node['maxQuantityGold'] != 0
            && isset($node['quantityGold'])
            && is_numeric($node['quantityGold'])
            && $node['quantityGold'] / $node['maxQuantityGold']
                * 100 < 100) {
            $capBottom = true;
        }
        $html .= $capBottom
            ? ' style="background-position:bottom"' : '';
        $html .= '><!-- --></div>' . "\n";
    }
    $html .= '<div class="progress_int">' . "\n";
    if(isset($node['maxQuantityGold'])
        && $node['maxQuantityGold'] !== ''
        && $node['maxQuantityGold'] !== null) {
        $quantityGold = isset($node['quantityGold'])
            ? $node['quantityGold'] : '';
        $normalized = (is_numeric($quantityGold)
            && is_numeric($node['maxQuantityGold'])
            && $quantityGold > $node['maxQuantityGold'])
            ? $node['maxQuantityGold'] : $quantityGold;
        $width = (is_numeric($normalized)
            && is_numeric($node['maxQuantityGold'])
            && $node['maxQuantityGold'] != 0)
            ? ArmoryHtmlAchNum(
                $normalized / $node['maxQuantityGold'] * 100)
            : 'NaN';
        $html .= '<div style="width:' . $width
            . '%" class="progress_fill"><!-- --></div>' . "\n"
            . '<div class="prog_int_text">' . "\n";
        $money = array(
            'quantityGold' => 'money-gold-small.png',
            'quantitySilver' => 'money-silver-small.png',
            'quantityCopper' => 'money-copper-small.png',
        );
        $anyMoney = false;
        foreach($money as $key => $icon) {
            if(isset($node[$key]) && $node[$key] !== ''
                && $node[$key] !== null) {
                $anyMoney = true;
            }
        }
        if($anyMoney) {
            foreach($money as $key => $icon) {
                if(isset($node[$key]) && $node[$key] !== ''
                    && $node[$key] !== null) {
                    $html .= ArmoryHtmlEsc($node[$key])
                        . '<img class="p" src="images/icons/' . $icon
                        . '" alt=""/>' . ' ';
                }
            }
        }
        else {
            $html .= '0<img class="p" '
                . 'src="images/icons/money-copper-small.png" alt=""/>';
        }
        $html .= "\n" . '</div>' . "\n";
    }
    else {
        $normalized = (is_numeric($value) && is_numeric($max)
            && $value > $max) ? $max : $value;
        $width = (is_numeric($normalized) && is_numeric($max)
            && $max != 0)
            ? ArmoryHtmlAchNum($normalized / $max * 100) : 'NaN';
        $html .= '<div style="width:' . $width
            . '%" class="progress_fill"><!-- --></div>' . "\n"
            . '<div class="prog_int_text">' . "\n";
        if($text !== '' && $text !== null) {
            $html .= ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements',
                    $text))
                . ' ';
        }
        $html .= ArmoryHtmlEsc($value) . ' / '
            . ArmoryHtmlEsc($max) . "\n" . '</div>' . "\n";
    }
    $html .= '</div>' . "\n" . '</div>' . "\n";
    return $html;
}

/** Category navigation (achievements.xsl rootCategories mode ach). */
function ArmoryHtmlAchNav($lang, $rootCategories) {
    $html = '<div class="achv_lnav">' . "\n"
        . '<div class="achv_bdr">'
        . '<img src="images/achievements/achv_lnav_top.jpg"/></div>'
        . "\n"
        . '<div class="category-root">' . "\n"
        . '<div class="selected">' . "\n"
        . '<a href="javascript:void(0)" '
        . 'onclick="Armory.Achievements.toggleCategory(this.parentNode)">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements',
            'achievements.summary'))
        . '</a>' . "\n" . '</div>' . "\n";
    foreach(ArmoryHtmlCharList($rootCategories) as $category) {
        $html .= '<div>' . "\n"
            . '<a href="javascript:void(0)" '
            . 'onclick="Armory.Achievements.toggleCategory('
            . 'this.parentNode, \''
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($category, 'id'))
            . '\')">'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($category, 'name'))
            . '</a>' . "\n";
        $children = ArmoryHtmlCharList(
            isset($category['child']) ? $category['child'] : null);
        if(count($children)) {
            $html .= '<div class="cat_list">' . "\n";
            foreach($children as $child) {
                $html .= '<div class="nav-subcat">' . "\n"
                    . '<a href="javascript:void(0)" '
                    . 'onclick="Armory.Achievements.toggleCategory('
                    . 'this.parentNode, \''
                    . ArmoryHtmlEsc(ArmoryHtmlCharVal($child, 'id'))
                    . '\')">'
                    . ArmoryHtmlEsc(ArmoryHtmlCharVal($child, 'name'))
                    . '</a>' . "\n" . '</div>' . "\n";
            }
            $html .= '</div>' . "\n";
        }
        $html .= '</div>' . "\n";
    }
    $html .= '</div>' . "\n"
        . '<div class="achv_bdr">'
        . '<img src="images/achievements/achv_lnav_btm.jpg"/></div>'
        . "\n" . '</div>' . "\n";
    return $html;
}

/** Compare-character box (achievements.xsl achievement-bookmarks). */
function ArmoryHtmlAchBookmarks($lang, $headers) {
    $html = '<div id="achievements-characterCompareEntry" '
        . 'class="compare_box">' . "\n"
        . '<div class="comp_out"><div class="comp_int" >' . "\n"
        . '<img src="images/achievements/compare_top_btm.gif" '
        . 'class="comp_box_t_btm"/>' . "\n"
        . '<img src="images/achievements/compare_top_btm_r.gif" '
        . 'class="comp_box_t_btm_r"/>' . "\n";
    if(count($headers) >= 4) {
        $html .= ArmoryHtmlPrintf(
            ArmoryHtmlStrNode($lang, 'achievements', 'compare.max'),
            array(1 => 4)) . "\n";
    }
    else {
        $first = count($headers) ? $headers[0] : array();
        $html .= '<form action="." '
            . 'onsubmit="Armory.Achievements.addCharacter('
            . 'this.n.value, this.r.value); return false">' . "\n"
            . '<label>' . "\n" . '<div>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                'armory.labels.character-name'))
            . '</div>' . "\n"
            . '<input type="text" name="n"/>' . "\n" . '</label>' . "\n"
            . '<label>' . "\n" . '<div>'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'unsorted',
                'armory.labels.realm'))
            . '</div>' . "\n"
            . '<input type="text" name="r" value="'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($first, 'realm'))
            . '"/>' . "\n" . '</label>' . "\n"
            . '<div><input class="comp_submit" type="submit" value="'
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements',
                'compare.achievements.button'))
            . '"/></div>' . "\n" . '</form>' . "\n";
    }
    $html .= '</div></div>' . "\n"
        . '<div style="cursor:pointer">' . "\n"
        . '<div class="comp_box_t_l"> </div>' . "\n"
        . '<div class="comp_box_t_r"> </div>' . "\n"
        . '<div class="comp_btn_title">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements',
            'compare.achievements'))
        . "\n" . '</div>' . "\n" . '</div>' . "\n" . '</div>' . "\n";
    return $html;
}

/** Init script (achievements.xsl achievements-script). */
function ArmoryHtmlAchScript($type, $mode, $headers) {
    $chars = array();
    foreach($headers as $header) {
        if(isset($header['errorCode'])) {
            continue;
        }
        $chars[] = '['
            . json_encode(ArmoryHtmlCharVal($header, 'realm'),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            . ','
            . json_encode(ArmoryHtmlCharVal($header, 'name'),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            . '],';
    }
    return '<script type="text/javascript" src="_js/achievements.js">'
        . '</script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'Armory.Achievements.init('
        . json_encode($type) . ', ' . json_encode($mode) . ', ['
        . implode("\n", $chars) . ']);' . "\n"
        . '</script>' . "\n";
}

/** One summary progress cell (achievements.xsl c mode progress). */
function ArmoryHtmlAchProgressCell($lang, $c) {
    if(isset($c['total']) && $c['total'] !== ''
        && $c['total'] !== null) {
        $points = isset($c['points']) && $c['points'] !== ''
            && $c['points'] !== null
            ? $c['points']
            : ArmoryHtmlCharVal($c, 'earnedPoints');
        $tooltip = $points . ' / '
            . ArmoryHtmlCharVal($c, 'totalPoints') . ' '
            . ArmoryHtmlStr($lang, 'achievements', 'points');
        return ArmoryHtmlAchProgressBar($lang,
            ArmoryHtmlCharVal($c, 'earned'),
            ArmoryHtmlCharVal($c, 'total'), 'blue', '', $tooltip);
    }
    return '<div class="null_progress">'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($c, 'earned'))
        . '</div>' . "\n";
}

/** Recent achievement row (achievements-async.xsl s_ach). */
function ArmoryHtmlAchRecent($lang, $achievement, $rootCategories) {
    $categoryIndex = 1;
    $position = 0;
    foreach(ArmoryHtmlCharList($rootCategories) as $category) {
        $position++;
        if(ArmoryHtmlCharVal($category, 'id')
            === ArmoryHtmlCharVal($achievement, 'categoryId')) {
            $categoryIndex = $position;
            break;
        }
    }
    $onclick = 'Armory.Achievements.openCategory('
        . json_encode(ArmoryHtmlCharVal($achievement, 'categoryId'))
        . ', ' . json_encode((string)$categoryIndex) . ', '
        . json_encode(ArmoryHtmlCharVal($achievement, 'id')) . ')';
    $html = '<div class="s_achievement" onclick="'
        . ArmoryHtmlEsc($onclick) . '">' . "\n"
        . '<div class="s_ach_stat">' . "\n";
    if(isset($achievement['points'])
        && $achievement['points'] !== ''
        && $achievement['points'] !== null) {
        $html .= ArmoryHtmlEsc($achievement['points'])
            . '<img src="images/achievements/tiny_shield.gif"/>'
            . "\n";
    }
    if(isset($achievement['dateCompleted'])
        && $achievement['dateCompleted'] !== ''
        && $achievement['dateCompleted'] !== null) {
        $html .= '('
            . ArmoryHtmlAchFormatDate($lang,
                $achievement['dateCompleted'])
            . ')' . "\n";
    }
    $html .= '</div>' . "\n"
        . '<span>'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($achievement, 'title'))
        . '</span><span class="achv_desc">'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($achievement, 'desc'))
        . '</span>' . "\n" . '</div>' . "\n";
    return $html;
}

/**
 * Single-character summary (achievements.xsl summary mode ach).
 * $summary: array(c, categories, last) as the entry page builds it.
 */
function ArmoryHtmlAchSummary($lang, $summary, $rootCategories) {
    $c = isset($summary['c'][0]) && is_array($summary['c'][0])
        ? $summary['c'][0] : array();
    $html = '<div class="summary">' . "\n" . '<div>' . "\n"
        . ArmoryHtmlAchProgressBar($lang,
            ArmoryHtmlCharVal($c, 'earned'),
            ArmoryHtmlCharVal($c, 'total'), '', 'totalcompleted')
        . '</div>' . "\n"
        . '<div class="summary_progress_container">';
    $categories = ArmoryHtmlCharList(
        isset($summary['categories']) ? $summary['categories'] : null);
    $roots = ArmoryHtmlCharList($rootCategories);
    foreach($categories as $index => $category) {
        $name = isset($roots[$index])
            ? ArmoryHtmlCharVal($roots[$index], 'name') : '';
        $html .= '<div class="summary_progress">' . "\n"
            . '<div>' . ArmoryHtmlEsc($name) . ': </div>' . "\n";
        foreach(ArmoryHtmlCharList($category) as $cell) {
            $html .= '<div>' . "\n"
                . ArmoryHtmlAchProgressCell($lang, $cell)
                . '</div>' . "\n";
        }
        $html .= '</div>' . "\n";
    }
    $html .= '<br clear="all"/><br /></div>' . "\n"
        . '<div class="recent_header">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements', 'recent'))
        . '</div>' . "\n";
    foreach(ArmoryHtmlCharList(
            isset($summary['last']) ? $summary['last'] : null)
            as $achievement) {
        if(is_array($achievement)) {
            $html .= ArmoryHtmlAchRecent($lang, $achievement,
                $rootCategories);
        }
    }
    $html .= '</div>' . "\n"
        . '<div class="loading" style="display:none;">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'loading'))
        . "\n" . '</div>' . "\n";
    return $html;
}

/** Comparison summary rows (achievements.xsl compare-summary). */
function ArmoryHtmlAchCompareSummary($lang, $summary,
        $rootCategories) {
    $html = '<tr class="summary_row1">' . "\n"
        . '<th>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements', 'points'))
        . '</th>' . "\n";
    foreach(ArmoryHtmlCharList(
            isset($summary['c']) ? $summary['c'] : null) as $c) {
        $html .= '<td class="comp_points">' . "\n"
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($c, 'points'))
            . '<img src="images/achievements/tiny_shield.gif"/>'
            . "\n" . '</td>' . "\n";
    }
    $html .= '</tr>' . "\n" . '<tr>' . "\n"
        . '<th>'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements',
            'progress'))
        . '</th>' . "\n";
    foreach(ArmoryHtmlCharList(
            isset($summary['c']) ? $summary['c'] : null) as $c) {
        $html .= '<td>' . "\n"
            . ArmoryHtmlAchProgressCell($lang, $c)
            . '</td>' . "\n";
    }
    $html .= '</tr>' . "\n"
        . '<tr><td><br /></td></tr>' . "\n";
    $roots = ArmoryHtmlCharList($rootCategories);
    foreach(ArmoryHtmlCharList(
            isset($summary['categories'])
                ? $summary['categories'] : null)
            as $index => $category) {
        $name = isset($roots[$index])
            ? ArmoryHtmlCharVal($roots[$index], 'name') : '';
        $html .= '<tr>' . "\n"
            . '<td class="comp_prog_name">'
            . ArmoryHtmlEsc($name) . '</td>' . "\n";
        foreach(ArmoryHtmlCharList($category) as $cell) {
            $html .= '<td>' . "\n"
                . ArmoryHtmlAchProgressCell($lang, $cell)
                . '</td>' . "\n";
        }
        $html .= '</tr>' . "\n";
    }
    return $html;
}

/** Comparison table head cells (achievements.xsl compare-thead). */
function ArmoryHtmlAchCompareHead($lang, $headers) {
    $html = '';
    $position = 0;
    foreach($headers as $header) {
        $position++;
        if(isset($header['errorCode'])) {
            continue;
        }
        $level = ArmoryHtmlCharVal($header, 'level');
        if(is_numeric($level) && $level < 60) {
            $suffix = '-default';
        }
        elseif(is_numeric($level) && $level < 70) {
            $suffix = '';
        }
        elseif(is_numeric($level) && $level < 80) {
            $suffix = '-70';
        }
        else {
            $suffix = '-80';
        }
        $tip = ArmoryHtmlStr($lang, 'calendar', 'remove')
            . '&#160;' . ArmoryHtmlCharVal($header, 'name');
        $html .= '<th class="achv_comp_chr">' . "\n"
            . '<div class="achv_portrait">' . "\n"
            . '<a class="rem_link staticTip" href="javascript:void(0)" '
            . 'onclick="Armory.Achievements.removeCharacter('
            . ($position - 1) . '); return false" '
            . 'onmouseover="setTipText(\''
            . ArmoryHtmlEsc($tip) . '\')">' . "\n" . '</a>' . "\n"
            . '<a href="?' . ArmoryHtmlEsc(
                ArmoryHtmlCharVal($header, 'charUrl')) . '">' . "\n"
            . '<img src="images/portraits/wow' . $suffix . '/'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'genderId'))
            . '-'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'raceId'))
            . '-'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'classId'))
            . '.gif" alt=""/>' . "\n"
            . '<span>'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'name'))
            . '</span>' . "\n" . '</a>' . "\n"
            . '<div class="achv_comp_realm">'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($header, 'realm'))
            . '</div>' . "\n" . '</div>' . "\n" . '</th>' . "\n";
    }
    return $html;
}

/**
 * Achievements/statistics body chrome (achievements.xsl
 * characterInfo + achievements|statistics modes). $summaryHtml is
 * the single summary block or the comparison summary rows.
 */
function ArmoryHtmlAchBody($lang, $tabUrl, $headers, $type,
        $summaryHtml, $rootCategories) {
    $lang = ArmoryHtmlValidLang($lang);
    $subTab = $type === 'statistics' ? 'statistics' : 'achievements';
    $first = count($headers) ? $headers[0] : array();
    $html = ArmoryHtmlCharContentOpen($lang, $subTab, $tabUrl, $first)
        . ArmoryHtmlCharHeader($lang, $first);
    if(count($headers) === 1) {
        $html .= ArmoryHtmlAchBookmarks($lang, $headers)
            . '<div class="achievements">' . "\n"
            . ArmoryHtmlAchNav($lang, $rootCategories)
            . '<div class="achieve_rcol">' . "\n"
            . '<div class="topcurve">'
            . '<img src="images/achievements/achv_rcol_top.jpg"/></div>'
            . "\n"
            . '<div class="achievements-container">' . "\n"
            . '<div id="achievements-content">' . "\n"
            . $summaryHtml
            . '</div>' . "\n" . '</div>' . "\n"
            . '<div class="achv_r_btm">'
            . '<img src="images/achievements/achv_rcol_btm.jpg"/></div>'
            . "\n" . '</div>' . "\n"
            . '<br clear="all"/>' . "\n" . '</div>' . "\n"
            . '<div style="clear:both"><br/></div>' . "\n"
            . ArmoryHtmlAchScript($type, 'single', $headers);
    }
    elseif(count($headers)) {
        $html .= ArmoryHtmlAchBookmarks($lang, $headers)
            . '<div class="achievements">' . "\n"
            . ArmoryHtmlAchNav($lang, $rootCategories)
            . '<div class="achieve_rcol">' . "\n"
            . '<div class="topcurve">'
            . '<img src="images/achievements/achv_rcol_top.jpg"/></div>'
            . "\n"
            . '<div class="achievements-container" >' . "\n"
            . '<div class="compare_container">' . "\n"
            . '<table class="compare_table" id="achievements-content">'
            . "\n" . '<thead>' . "\n" . '<tr>' . "\n"
            . '<th></th>' . "\n"
            . ArmoryHtmlAchCompareHead($lang, $headers)
            . '</tr>' . "\n" . '</thead>' . "\n"
            . '<tbody class="summary">' . "\n"
            . $summaryHtml
            . '</tbody>' . "\n"
            . '<tbody class="loading" style="display:none">' . "\n"
            . '<tr>' . "\n" . '<td width="100%">' . "\n"
            . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'loading'))
            . "\n" . '</td>' . "\n" . '</tr>' . "\n" . '</tbody>'
            . "\n" . '</table>' . "\n" . '</div>' . "\n" . '</div>'
            . "\n"
            . '<div class="achv_r_btm">'
            . '<img src="images/achievements/achv_rcol_btm.jpg"/></div>'
            . "\n" . '</div>' . "\n" . '</div>' . "\n"
            . '<div style="clear:both"><br/></div>' . "\n"
            . ArmoryHtmlAchScript($type, 'compare', $headers);
    }
    else {
        $html .= '<script type="text/javascript">'
            . 'hide(\'divCharTabs\')</script>' . "\n"
            . ArmoryHtmlCharUnavailable($lang);
    }
    $html .= ArmoryHtmlCharContentClose()
        . '<script>' . "\n"
        . 'if(armory_query.alink){' . "\n"
        . '$(document).ready(function() {' . "\n"
        . 'var alink = armory_query.alink.split(":");' . "\n"
        . 'Armory.Achievements.openCategory(alink[0],alink[1],alink[2])'
        . "\n" . '});}' . "\n" . '</script>' . "\n";
    return $html;
}

/** Achievements body (achievements.xsl characterInfo). */
function ArmoryHtmlAchievementsContent($lang, $tabUrl, $headers,
        $summary, $rootCategories) {
    $headers = ArmoryHtmlCharList($headers);
    if(count($headers) === 1) {
        $summaryHtml = ArmoryHtmlAchSummary($lang, $summary,
            $rootCategories);
    }
    elseif(count($headers)) {
        $summaryHtml = ArmoryHtmlAchCompareSummary($lang, $summary,
            $rootCategories);
    }
    else {
        $summaryHtml = '';
    }
    return ArmoryHtmlAchBody($lang, $tabUrl, $headers, 'achievements',
        $summaryHtml, $rootCategories);
}

/** Full achievements page as HTML, same URL/visual as the XSLT one. */
function ArmoryHtmlAchievementsPage($lang, $tabUrl, $headers,
        $summary, $rootCategories) {
    $headers = ArmoryHtmlCharList($headers);
    $first = count($headers) ? $headers[0] : array();
    return ArmoryHtmlCharPage($lang, 'achievements',
        'character-achievements.xml', $first,
        ArmoryHtmlAchievementsContent($lang, $tabUrl, $headers,
            $summary, $rootCategories),
        count($headers) ? 'ri-achievements.xml' : 'ri-armory.xml',
        '<link href="_css/character/achievements.css" '
            . 'rel="stylesheet" type="text/css" />' . "\n");
}

/** Send the achievements page as HTML and stop. */
function ArmoryHtmlShowAchievementsPage($tabUrl, $headers, $summary,
        $rootCategories, $cacheId = null, $cacheData = null) {
    ArmoryHtmlCharShow(
        ArmoryHtmlAchievementsPage(Armory::GetLocale(), $tabUrl,
            $headers, $summary, $rootCategories),
        $cacheId, $cacheData);
}

/** Achievement icon (achievements-async.xsl icon mode). */
function ArmoryHtmlAchIcon($data) {
    return '<div class="firsts_icon" '
        . 'style="background-image:url(&quot;wow-icons/_images/51x51/'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($data, 'icon'))
        . '.jpg&quot;)">'
        . '<img class="p" src="images/achievements/fst_iconframe.png" />'
        . '</div>' . "\n";
}

/**
 * Category progress bar of an async page
 * (achievements-async.xsl category mode progress-bar). Only shown
 * when an achievement carries points or comparison cells.
 */
function ArmoryHtmlAchCategoryProgress($lang, $achievements,
        $index = null, $type = '') {
    $show = false;
    foreach($achievements as $achievement) {
        $data = isset($achievement['data'])
            && is_array($achievement['data'])
            ? $achievement['data'] : array();
        if(isset($data['points']) || isset($achievement['c'])) {
            $show = true;
            break;
        }
    }
    if(!$show) {
        return '';
    }
    $earned = 0;
    $max = 0;
    foreach($achievements as $achievement) {
        $data = isset($achievement['data'])
            && is_array($achievement['data'])
            ? $achievement['data'] : array();
        if($index === null) {
            if(isset($data['dateCompleted'])
                && $data['dateCompleted'] !== ''
                && $data['dateCompleted'] !== null) {
                $earned++;
            }
        }
        elseif(isset($achievement['c'][$index])
            && $achievement['c'][$index] !== null
            && $achievement['c'][$index] !== '') {
            $earned++;
        }
        if(!isset($data['factionId'])
            || (string)$data['factionId'] === '0') {
            $max++;
        }
    }
    return ArmoryHtmlAchProgressBar($lang, $earned, $max, $type);
}

/** One achievement block (achievements-async.xsl ach mode). */
function ArmoryHtmlAchBlock($lang, $achievement) {
    $data = isset($achievement['data'])
        && is_array($achievement['data'])
        ? $achievement['data'] : array();
    $locked = !isset($data['dateCompleted'])
        || $data['dateCompleted'] === ''
        || $data['dateCompleted'] === null;
    $html = '<div id="ach'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($data, 'id'))
        . '" class="achievement' . ($locked ? ' locked' : '')
        . '" onclick="Armory.Achievements.select(this, true)">'
        . "\n";
    if(isset($data['points']) && $data['points'] !== ''
        && $data['points'] !== null) {
        $html .= '<div class="pointshield">' . "\n" . '<div>'
            . ArmoryHtmlEsc($data['points']) . '</div>' . "\n"
            . '</div>' . "\n";
    }
    $html .= ArmoryHtmlAchIcon($data)
        . '<div class="achv_title">'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($data, 'title'))
        . '</div>' . "\n"
        . '<div class="achv_desc">'
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($data, 'desc'))
        . '</div>' . "\n";
    if(!$locked) {
        $html .= '<div class="achv_date">'
            . ArmoryHtmlEsc($data['dateCompleted']) . '</div>' . "\n";
    }
    $criteria = ArmoryHtmlCharList(
        isset($achievement['criteria'])
            ? $achievement['criteria'] : null);
    $tree = ArmoryHtmlCharList(
        isset($achievement['tree']) ? $achievement['tree'] : null);
    if(count($criteria) || count($tree)) {
        $hasBar = false;
        foreach($criteria as $criterion) {
            if(isset($criterion['maxQuantity'])
                || isset($criterion['maxQuantityGold'])) {
                $hasBar = true;
            }
        }
        $html .= '<ul class="criteria'
            . ($hasBar ? '' : ' c_list') . '">' . "\n";
        $position = 0;
        foreach($criteria as $criterion) {
            $position++;
            if(isset($criterion['maxQuantity'])
                || isset($criterion['maxQuantityGold'])) {
                $html .= '<div class="critbar">' . "\n"
                    . ArmoryHtmlAchProgressBar($lang,
                        ArmoryHtmlCharVal($criterion, 'quantity'),
                        ArmoryHtmlCharVal($criterion, 'maxQuantity'),
                        '', '', '', $criterion)
                    . '</div>' . "\n";
            }
            else {
                $html .= '<li class="c_list_col'
                    . (isset($criterion['date'])
                        ? ' criteriamet' : '')
                    . '"'
                    . ($position % 2 ? ' style="float:left"' : '')
                    . '>'
                    . ArmoryHtmlEsc(
                        ArmoryHtmlCharVal($criterion, 'name'))
                    . '</li>' . "\n";
            }
        }
        foreach($tree as $sub) {
            $position++;
            $html .= '<li id="ach'
                . ArmoryHtmlEsc(ArmoryHtmlCharVal($sub, 'id'))
                . '" class="c_list_col'
                . (isset($sub['dateCompleted'])
                    ? ' criteriamet' : '')
                . '"'
                . ($position % 2 ? ' style="float:left"' : '')
                . '>'
                . ArmoryHtmlEsc(ArmoryHtmlCharVal($sub, 'title'))
                . ' ('
                . ArmoryHtmlEsc(ArmoryHtmlCharVal($sub, 'points'))
                . ')</li>' . "\n";
        }
        $html .= '</ul>' . "\n" . '<br clear="all"/>' . "\n";
    }
    if(isset($data['reward']) && $data['reward'] !== ''
        && $data['reward'] !== null) {
        $html .= '<div class="achv_reward_bg">' . "\n"
            . ArmoryHtmlEsc($data['reward']) . "\n" . '</div>' . "\n";
    }
    $html .= '</div>' . "\n";
    return $html;
}

/**
 * Async category fragment (achievements-async.xsl). $achievements
 * is the normalized list the entry page builds; comparison items
 * carry a 'c' list of completion dates (null when not completed).
 */
function ArmoryHtmlAchievementsAsync($lang, $achievements,
        $isComparison) {
    $lang = ArmoryHtmlValidLang($lang);
    $achievements = ArmoryHtmlCharList($achievements);
    if(!$isComparison) {
        $html = '<div>' . "\n" . '<div>' . "\n" . '<div>' . "\n"
            . ArmoryHtmlAchCategoryProgress($lang, $achievements)
            . '</div>' . "\n";
        foreach($achievements as $achievement) {
            $html .= ArmoryHtmlAchBlock($lang, $achievement);
        }
        $html .= '</div>' . "\n" . '</div>' . "\n";
        return $html;
    }
    $html = '<table>' . "\n"
        . '<tbody class="summary">' . "\n"
        . '<tr class="comp_progress">' . "\n"
        . '<td width="100%"></td>' . "\n";
    $first = count($achievements) ? $achievements[0] : array();
    $cells = isset($first['c']) ? ArmoryHtmlCharList($first['c'])
        : array();
    foreach($cells as $index => $cell) {
        $html .= '<td>' . "\n"
            . ArmoryHtmlAchCategoryProgress($lang, $achievements,
                $index, 'blue')
            . '</td>' . "\n";
    }
    $html .= '</tr>' . "\n";
    foreach($achievements as $achievement) {
        $data = isset($achievement['data'])
            && is_array($achievement['data'])
            ? $achievement['data'] : array();
        $html .= '<tr class="comp_row">' . "\n"
            . '<td class="desc_td">' . "\n"
            . ArmoryHtmlAchIcon($data)
            . '<div class="firsts_icon_block"><!-- --></div>' . "\n"
            . '<div class="compare_desc">'
            . '<div style="font-weight: bold">'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($data, 'title'))
            . '</div>' . "\n" . '<div>'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($data, 'desc'))
            . '</div></div>' . "\n" . '</td>' . "\n";
        foreach(ArmoryHtmlCharList(
                isset($achievement['c']) ? $achievement['c'] : null)
                as $date) {
            if($date !== null && $date !== '') {
                $html .= '<td align="center" class="completed">'
                    . "\n"
                    . '<div class="comp_points">'
                    . ArmoryHtmlEsc(ArmoryHtmlCharVal($data, 'points'))
                    . '</div>' . "\n"
                    . '<div class="comp_date">['
                    . ArmoryHtmlEsc($date) . ']</div>' . "\n"
                    . '</td>' . "\n";
            }
            else {
                $html .= '<td align="center" class="p_box">' . "\n"
                    . '&#8212;' . "\n" . '</td>' . "\n";
            }
        }
        $html .= '</tr>' . "\n";
    }
    $html .= '</tbody>' . "\n" . '</table>' . "\n";
    return $html;
}

/** Send the async achievements fragment and stop. */
function ArmoryHtmlShowAchievementsAsync($achievements, $isComparison,
        $cacheId = null, $cacheData = null) {
    ArmoryHtmlCharShow(
        ArmoryHtmlAchievementsAsync(Armory::GetLocale(),
            $achievements, $isComparison),
        $cacheId, $cacheData, 'characters', 'text/xml');
}
