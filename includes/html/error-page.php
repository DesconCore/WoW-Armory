<?php

/**
 * HTML error/maintenance page.
 *
 * First step of the page-by-page migration away from XML/XSLT:
 * this renders the same markup as _layout/error/error.xsl used to
 * produce, with the same CSS files and the same localized strings
 * from _content/<lang>/strings.xml, but without building XML or
 * running an XSLT transform (so it also works without php_xsl).
 *
 * All error pages use this renderer now; _layout/error/error.xsl
 * is no longer referenced by any page.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

/**
 * Read one localized string by id from _content/<lang>/strings.xml.
 * Falls back to en_gb, then to $fallback. The strings file is plain
 * data; reading it needs no XSLT.
 */
function ArmoryHtmlString($lang, $id, $fallback) {
    static $cache = array();
    foreach(array($lang, 'en_gb') as $candidate) {
        if(!preg_match('/^[a-z]{2}_[a-z]{2}$/', (string)$candidate)) {
            continue;
        }
        if(!isset($cache[$candidate])) {
            $cache[$candidate] = array();
            $file = __ARMORYDIRECTORY__ . '/_content/' . $candidate . '/strings.xml';
            if(is_file($file)) {
                $doc = new DOMDocument();
                if(@$doc->load($file)) {
                    foreach($doc->getElementsByTagName('str') as $str) {
                        $cache[$candidate][$str->getAttribute('id')] = $str->textContent;
                    }
                }
            }
        }
        if(isset($cache[$candidate][$id]) && $cache[$candidate][$id] !== '') {
            return $cache[$candidate][$id];
        }
    }
    return $fallback;
}

/**
 * Region "wow" link, same source the XSLT used
 * (_content/_region/<region>/links.xml, region from _layout/config.xsl).
 */
function ArmoryHtmlRegionWowUrl() {
    $file = __ARMORYDIRECTORY__ . '/_content/_region/cn/links.xml';
    if(is_file($file)) {
        $doc = new DOMDocument();
        if(@$doc->load($file)) {
            foreach($doc->getElementsByTagName('link') as $link) {
                if($link->getAttribute('id') === 'wow' && $link->textContent !== '') {
                    return $link->textContent;
                }
            }
        }
    }
    return 'index.xml';
}

/**
 * Render the error/maintenance page as HTML.
 * $type: 'maintenance', '404', '503' or anything else (general error).
 */
function ArmoryHtmlErrorPage($type, $lang) {
    $esc = function($text) {
        return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
    };
    if(!preg_match('/^[a-z]{2}_[a-z]{2}$/', (string)$lang)) {
        $lang = 'en_gb';
    }
    $title = ArmoryHtmlString($lang, 'armory.labels.wow-the-armory', 'World of Warcraft: The Armory');

    $html = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" '
        . '"http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">' . "\n"
        . '<html>' . "\n"
        . '<head>' . "\n"
        . '<title>' . $esc($title) . '</title>' . "\n"
        . '<link rel="stylesheet" type="text/css" href="_css/errors.css" />' . "\n"
        . '<link rel="stylesheet" type="text/css" href="_css/_lang/' . $esc($lang) . '/language.css" />' . "\n"
        . '</head>' . "\n"
        . '<body class="errorpage">' . "\n"
        . '<div class="container">' . "\n";

    if($type === 'maintenance') {
        $html .= '<h1>' . $esc(ArmoryHtmlString($lang, 'armory.maintenance.text',
            'The Armory is currently undergoing maintenance. Please check back later.')) . '</h1>' . "\n";
    }
    else {
        if($type === '404') {
            $message = ArmoryHtmlString($lang, 'armory.labels.error.filenotfound', 'File Not Found');
        }
        elseif($type === '503') {
            $message = ArmoryHtmlString($lang, 'armory.labels.error.unavailable', 'Service Unavailable');
        }
        else {
            $message = ArmoryHtmlString($lang, 'armory.labels.errormessage', 'You have encountered an error.');
        }
        $html .= '<h1>' . $esc($message) . '</h1>' . "\n"
            . '<ul>' . "\n"
            . '<li><a href="index.xml">'
            . $esc(ArmoryHtmlString($lang, 'armory.labels.returntoprevious', 'Return to the Armory'))
            . '</a></li>' . "\n"
            . '<li><a href="' . $esc(ArmoryHtmlRegionWowUrl()) . '">'
            . $esc(ArmoryHtmlString($lang, 'armory.labels.returntomain', 'Return to the main site'))
            . '</a></li>' . "\n"
            . '</ul>' . "\n";
    }

    $html .= '</div>' . "\n"
        . '</body>' . "\n"
        . '</html>' . "\n";
    return $html;
}

/**
 * Send the error page as HTML and stop, replacing the old
 * XML + error/error.xsl blocks. Status code is left as-is
 * (the old blocks also answered 200); only the content type
 * changes from text/xml to text/html.
 */
function ArmoryHtmlShowErrorPage($type = 'error') {
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlErrorPage($type, Armory::GetLocale());
    exit;
}
