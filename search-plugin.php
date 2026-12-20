<?php

/**
 * Browser search plugin page and OpenSearch descriptor.
 *
 * The related-info links and the page header point to
 * search-plugin.xml, which the rewrite rules map to this file.
 * Without parameters it renders the install page; with
 * ?descriptor=1 it returns an OpenSearch description generated
 * for the current host and folder, so the browser search box
 * queries this armory instead of the long-gone official one.
 *
 * @package World of Warcraft Armory
 * @license http://opensource.org/licenses/gpl-license.php GNU Public License
 **/

if(isset($_GET['descriptor'])) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/search-plugin.php')), '/');
    $base = $scheme . '://' . $host . $dir;
    header('Content-type: application/opensearchdescription+xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<OpenSearchDescription xmlns="http://a9.com/-/spec/opensearch/1.1/" xmlns:moz="http://www.mozilla.org/2006/browser/search/">' . "\n";
    echo '<ShortName>World of Warcraft Armory</ShortName>' . "\n";
    echo '<Description>World of Warcraft Armory Search</Description>' . "\n";
    echo '<InputEncoding>UTF-8</InputEncoding>' . "\n";
    echo '<Image height="16" width="16" type="image/x-icon">' . htmlspecialchars($base . '/favicon.ico', ENT_XML1, 'UTF-8') . '</Image>' . "\n";
    echo '<Url method="get" template="' . htmlspecialchars($base . '/search.xml?searchQuery={searchTerms}&searchType=all', ENT_XML1, 'UTF-8') . '" type="text/html"/>' . "\n";
    echo '<moz:SearchForm>' . htmlspecialchars($base . '/', ENT_XML1, 'UTF-8') . '</moz:SearchForm>' . "\n";
    echo '</OpenSearchDescription>' . "\n";
    exit;
}

define('__ARMORY__', true);
define('skip_utils_class', true);
if(!@include('includes/armory_loader.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}
header('Content-type: text/xml');
// Load XSLT template
$xml->LoadXSLT('search-engine.xsl');
$xml->XMLWriter()->startElement('page');
$xml->XMLWriter()->writeAttribute('globalSearch', 1);
$xml->XMLWriter()->writeAttribute('lang', Armory::GetLocale());
$xml->XMLWriter()->startElement('searchEngine');
$xml->XMLWriter()->endElement();   //searchEngine
$xml->XMLWriter()->endElement(); //page
$xml_cache_data = $xml->StopXML();
echo $xml_cache_data;
exit;
?>
