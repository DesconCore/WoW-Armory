<?php

/**
 * HTML character statistics page (and its async category fragment).
 *
 * Page-by-page migration away from XML/XSLT: statistics shared the
 * achievements chrome in XSLT (statistics.xsl imported
 * achievements.xsl), so this reuses the shared body from
 * character-achievements-page.php and renders the same statistics
 * summary and async rows statistics.xsl / statistics-async.xsl
 * produced. The entry page keeps its data logic and hands the
 * same arrays it used to emit as XML to the renderers below.
 *
 * The async fragment stays a single well-formed root element
 * served as text/xml, because _js/achievements.js reads it through
 * Sarissa responseXML and moves the root children into the page.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__
        . '/includes/html/character-achievements-page.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/** Statistic quantity (statistics-async.xsl statistic-quantity). */
function ArmoryHtmlStatisticsQuantity($node) {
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
        $html = '';
        foreach($money as $key => $icon) {
            if(isset($node[$key]) && $node[$key] !== ''
                && $node[$key] !== null) {
                $html .= ArmoryHtmlEsc($node[$key])
                    . '<img class="p" src="images/icons/' . $icon
                    . '" alt=""/>';
                if($key !== 'quantityCopper') {
                    $html .= ' ';
                }
            }
        }
        return $html;
    }
    if(isset($node['highest']) && $node['highest'] !== ''
        && $node['highest'] !== null) {
        return ArmoryHtmlEsc($node['highest']) . ' ('
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($node, 'quantity'))
            . ')';
    }
    return ' ' . ArmoryHtmlEsc(ArmoryHtmlCharVal($node, 'quantity'));
}

/** Single statistic row (statistics.xsl statistic mode ach). */
function ArmoryHtmlStatisticsRow($statistic, $position) {
    return '<div class="stat_row'
        . ($position % 2 ? '' : ' zebra') . '">' . "\n"
        . '<div style="float:right">'
        . ArmoryHtmlStatisticsQuantity($statistic)
        . '</div>' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlCharVal($statistic, 'name'))
        . "\n" . '</div>' . "\n";
}

/**
 * Single-character summary (statistics.xsl summary mode ach).
 * $statistics is the list the entry page builds.
 */
function ArmoryHtmlStatisticsSummary($lang, $statistics) {
    $html = '<div class="summary">' . "\n"
        . '<div class="cat_header">'
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'achievements',
            'stats.latest'))
        . '</div>' . "\n";
    $position = 0;
    foreach(ArmoryHtmlCharList($statistics) as $statistic) {
        $position++;
        $html .= ArmoryHtmlStatisticsRow($statistic, $position);
    }
    $html .= '</div>' . "\n"
        . '<div class="loading" style="display:none;">' . "\n"
        . ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'common', 'loading'))
        . "\n" . '</div>' . "\n";
    return $html;
}

/** Comparison summary rows (statistics.xsl compare-summary). */
function ArmoryHtmlStatisticsCompareSummary($lang, $statistics,
        $headers) {
    $statistics = ArmoryHtmlCharList($statistics);
    $first = count($statistics) ? $statistics[0] : array();
    $cells = isset($first['c']) ? ArmoryHtmlCharList($first['c'])
        : array();
    $main = count($headers) ? $headers[0] : array();
    $html = '<tr>' . "\n"
        . '<td class="cat_header" colspan="' . (count($cells) + 1)
        . '">' . "\n"
        . ArmoryHtmlPrintf(
            ArmoryHtmlStrNode($lang, 'achievements',
                'stats.latest.compare'),
            array(1 => ArmoryHtmlCharVal($main, 'name')))
        . "\n" . '</td>' . "\n" . '</tr>' . "\n";
    $position = 0;
    foreach($statistics as $statistic) {
        $position++;
        $html .= '<tr class="stat_row'
            . ($position % 2 ? '' : ' zebra') . '">' . "\n"
            . '<td width="100%">'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($statistic, 'name'))
            . '</td>' . "\n";
        $cList = isset($statistic['c'])
            ? ArmoryHtmlCharList($statistic['c']) : array();
        $last = count($cList);
        foreach($cList as $index => $c) {
            $html .= '<td'
                . ($index + 1 !== $last ? ' class="row_b"' : '')
                . '>' . "\n"
                . '<div class="c_stat stat_val">'
                . ArmoryHtmlStatisticsQuantity($c)
                . '</div>' . "\n" . '</td>' . "\n";
        }
        $html .= '</tr>' . "\n";
    }
    return $html;
}

/** Statistics body (statistics.xsl characterInfo). */
function ArmoryHtmlStatisticsContent($lang, $tabUrl, $headers,
        $statistics, $rootCategories) {
    $headers = ArmoryHtmlCharList($headers);
    if(count($headers) === 1) {
        $summaryHtml = ArmoryHtmlStatisticsSummary($lang, $statistics);
    }
    elseif(count($headers)) {
        $summaryHtml = ArmoryHtmlStatisticsCompareSummary($lang,
            $statistics, $headers);
    }
    else {
        $summaryHtml = '';
    }
    return ArmoryHtmlAchBody($lang, $tabUrl, $headers, 'statistics',
        $summaryHtml, $rootCategories);
}

/** Full statistics page as HTML, same URL/visual as the XSLT one. */
function ArmoryHtmlStatisticsPage($lang, $tabUrl, $headers,
        $statistics, $rootCategories) {
    $headers = ArmoryHtmlCharList($headers);
    $first = count($headers) ? $headers[0] : array();
    return ArmoryHtmlCharPage($lang, 'statistics',
        'character-statistics.xml', $first,
        ArmoryHtmlStatisticsContent($lang, $tabUrl, $headers,
            $statistics, $rootCategories),
        count($headers) ? 'ri-achievements.xml' : 'ri-armory.xml',
        '<link href="_css/character/achievements.css" '
            . 'rel="stylesheet" type="text/css" />' . "\n");
}

/** Send the statistics page as HTML and stop. */
function ArmoryHtmlShowStatisticsPage($tabUrl, $headers, $statistics,
        $rootCategories, $cacheId = null, $cacheData = null) {
    ArmoryHtmlCharShow(
        ArmoryHtmlStatisticsPage(Armory::GetLocale(), $tabUrl,
            $headers, $statistics, $rootCategories),
        $cacheId, $cacheData);
}

/**
 * Async category fragment (statistics-async.xsl). Comparison rows
 * carry a 'c' list of per-character quantity arrays.
 */
function ArmoryHtmlStatisticsAsync($lang, $categoryName, $statistics,
        $isComparison) {
    $statistics = ArmoryHtmlCharList($statistics);
    if(!$isComparison) {
        $html = '<div>' . "\n" . '<div>' . "\n"
            . '<div class="cat_header">'
            . ArmoryHtmlEsc($categoryName) . '</div>' . "\n";
        $position = 0;
        foreach($statistics as $statistic) {
            $position++;
            $html .= ArmoryHtmlStatisticsRow($statistic, $position);
        }
        $html .= '</div>' . "\n" . '</div>' . "\n";
        return $html;
    }
    $first = count($statistics) ? $statistics[0] : array();
    $cells = isset($first['c']) ? ArmoryHtmlCharList($first['c'])
        : array();
    $html = '<table>' . "\n"
        . '<tbody class="summary">' . "\n" . '<tr>' . "\n"
        . '<td class="cat_header" colspan="' . (count($cells) + 1)
        . '">' . ArmoryHtmlEsc($categoryName) . '</td>' . "\n"
        . '</tr>' . "\n";
    $position = 0;
    foreach($statistics as $statistic) {
        $position++;
        $html .= '<tr class="stat_row'
            . ($position % 2 ? '' : ' zebra') . '">' . "\n"
            . '<td width="100%">'
            . ArmoryHtmlEsc(ArmoryHtmlCharVal($statistic, 'name'))
            . '</td>' . "\n";
        $cList = isset($statistic['c'])
            ? ArmoryHtmlCharList($statistic['c']) : array();
        $last = count($cList);
        foreach($cList as $index => $c) {
            $html .= '<td'
                . ($index + 1 !== $last ? ' class="row_b"' : '')
                . '>' . "\n"
                . '<div class="c_stat stat_val">'
                . ArmoryHtmlStatisticsQuantity($c)
                . '</div>' . "\n" . '</td>' . "\n";
        }
        $html .= '</tr>' . "\n";
    }
    $html .= '</tbody>' . "\n" . '</table>' . "\n";
    return $html;
}

/** Send the async statistics fragment and stop. */
function ArmoryHtmlShowStatisticsAsync($categoryName, $statistics,
        $isComparison, $cacheId = null, $cacheData = null) {
    ArmoryHtmlCharShow(
        ArmoryHtmlStatisticsAsync(Armory::GetLocale(),
            $categoryName, $statistics, $isComparison),
        $cacheId, $cacheData, 'characters', 'text/xml');
}
