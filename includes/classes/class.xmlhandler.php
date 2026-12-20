<?php

/**
 * @package World of Warcraft Armory
 * @version Release 4.50
 * @revision 450
 * @copyright (c) 2009-2011 Shadez
 * @license http://opensource.org/licenses/gpl-license.php GNU Public License
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA
 **/

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

/**
 * XMLWriter that tolerates null values, which many armory pages pass for
 * optional attributes. PHP 8.1+ deprecates passing null to XMLWriter.
 **/
Class ArmoryXMLWriter extends XMLWriter {
    public function writeAttribute(string $name, ?string $value = null): bool {
        return parent::writeAttribute($name, $value ?? '');
    }
    public function writeElement(string $name, ?string $content = null): bool {
        return parent::writeElement($name, $content ?? '');
    }
    public function text(?string $content = null): bool {
        return parent::text($content ?? '');
    }
    public function writeRaw(?string $content = null): bool {
        return parent::writeRaw($content ?? '');
    }
    public function writeCData(?string $content = null): bool {
        return parent::writeCData($content ?? '');
    }
}

Class XMLHandler {
    private $writer = null;
    private $region = 'cn';
    private $locale = 'zh_cn';
    private $attData = array();
    private $xsltPath = null;
    private static $documentCache = array();
    private static $stylesheetDir = null;

    public function __construct($locale = null, $region = null) {
        $this->writer = new ArmoryXMLWriter;
        $this->writer->openMemory();
        if($region) {
            $this->region = $region;
        }
        if($locale) {
            $this->locale = $locale;
        }
        return true;
    }

    public function XMLWriter() {
        if($this->writer) {
            return $this->writer;
        }
        else {
            $this->writer = new ArmoryXMLWriter;
            $this->writer->openMemory();
            return $this->writer;
        }
    }

    /**
     * Create new XML document
     * Return: bool
     **/
    public function StartXML() {
        $this->writer->startDocument('1.0', 'UTF-8');
    }

    /**
     * Load XSLT sheet
     * Return: bool
     **/
    public function LoadXSLT($xslt_link, $path = false) {
        // Remember the stylesheet so StopXML() can transform on the
        // server: current browsers (Chrome) no longer apply XSLT.
        $this->xsltPath = ($path == false) ? '_layout/' . $xslt_link : $xslt_link;
        $this->writer->writePI('xml-stylesheet', sprintf('type="text/xsl" href="%s"', $this->xsltPath));
    }

    /**
     * End current document and flush memory buffer
     * Return: bool
     **/
    public function EndXML() {
        $this->writer->endDocument();
        $this->writer->flush();
    }

    /**
     * End current document, send memory buffer to caller and flush it
     * Return: bool
     **/
    public function StopXML() {
        $this->writer->endDocument();
        $xml_output = $this->writer->outputMemory(true);
        $this->writer->flush();
        if($this->xsltPath === null || isset($_GET['armory_raw'])) {
            // Data endpoints (Atom feed, login status, ...) stay XML.
            // armory_raw is used by our own document() sub-requests.
            return $xml_output;
        }
        return $this->TransformToHtml($xml_output);
    }

    /**
     * Apply the page stylesheet on the server and return HTML.
     * Browsers used to do this from the xml-stylesheet instruction,
     * but current Chrome removed XSLT support, so the raw XML would
     * be shown instead of the page.
     **/
    private function TransformToHtml($xml_output) {
        if(!class_exists('XSLTProcessor')) {
            if(!headers_sent()) {
                header('Content-Type: text/html; charset=UTF-8');
            }
            return '<!DOCTYPE html><html><head><meta charset="UTF-8">'
                . '<title>WoW-Armory: PHP xsl extension missing</title></head><body>'
                . '<h1>PHP xsl extension is not enabled</h1>'
                . '<p>This armory renders its pages on the server and needs the '
                . 'PHP <b>xsl</b> extension. Enable <code>extension=xsl</code> '
                . '(on Windows: <code>extension=php_xsl.dll</code>) in your '
                . '<code>php.ini</code>, restart the web server and reload this page.</p>'
                . '</body></html>';
        }
        // Forward slashes everywhere: a mixed "C:\...\Armory/_layout/x.xsl"
        // path is not a valid URI base on Windows, so libxml then hands
        // document() calls to the loader unresolved (relative paths),
        // which used to come back empty and strip all labels/menus.
        $root = str_replace('\\', '/', dirname(dirname(__DIR__)));
        $xsl_file = $root . '/' . str_replace('\\', '/', $this->xsltPath);
        self::$stylesheetDir = dirname($xsl_file);
        $xml_doc = new DOMDocument();
        $xsl_doc = new DOMDocument();
        if(!@$xml_doc->loadXML($xml_output) || !@$xsl_doc->load($xsl_file)) {
            error_log('WoW-Armory: could not load XML or stylesheet ' . $this->xsltPath);
            return $xml_output;
        }
        $processor = new XSLTProcessor();
        $html = null;
        if(@$processor->importStylesheet($xsl_doc)) {
            // Stylesheets pull in extra documents with document(): real
            // files (strings, menus) and dynamic endpoints (login
            // status, character select, tooltips). Resolve both in the
            // loader. It is only set now, after the import, because it
            // would also intercept xsl:include and lose their base path.
            libxml_set_external_entity_loader(function($public_id, $system_id, $context) {
                return XMLHandler::LoadExternalDocument($public_id, $system_id, $context);
            });
            // Release the session lock so document() sub-requests
            // carrying the same session cookie do not wait for us.
            if(session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            $html = @$processor->transformToXML($xml_doc);
            libxml_set_external_entity_loader(null);
        }
        if($html === null || $html === false || $html === '') {
            error_log('WoW-Armory: XSLT transform failed for ' . $this->xsltPath);
            return $xml_output;
        }
        if(!headers_sent()) {
            header('Content-Type: text/html; charset=UTF-8');
        }
        return $html;
    }

    /**
     * libxml external entity loader used during the transform.
     * Real files are read from disk; a missing "<name>.xml" that has a
     * matching "<name>.php" page is fetched from this same site (with
     * the visitor's cookies, so login status stays correct) asking for
     * raw XML. Anything else resolves to an empty document instead of
     * a warning, so optional parts never break the page.
     **/
    public static function LoadExternalDocument($public_id, $system_id, $context) {
        $path = trim((string)$system_id);
        $query = '';
        if(strpos($path, '?') !== false) {
            list($path, $query) = explode('?', $path, 2);
        }
        $path = str_replace('\\', '/', urldecode($path));
        if(stripos($path, 'file://') === 0) {
            $path = substr($path, 7);
        }
        elseif(stripos($path, 'file:') === 0) {
            $path = substr($path, 5);
        }
        if(preg_match('#^/([a-zA-Z]:/.*)$#', $path, $m)) {
            $path = $m[1]; // Windows drive letter: /C:/... -> C:/...
        }
        $root = str_replace('\\', '/', dirname(dirname(__DIR__)));
        foreach(self::DocumentCandidates($path, $root) as $candidate) {
            if(is_file($candidate)) {
                $handle = @fopen($candidate, 'rb');
                if($handle !== false) {
                    return $handle;
                }
            }
            // Dynamic endpoint: "<name>.xml" served by "<name>.php".
            if(substr($candidate, -4) === '.xml'
                && strpos($candidate, $root . '/') === 0) {
                $relative_php = substr($candidate, strlen($root) + 1, -4) . '.php';
                if(is_file($root . '/' . $relative_php)) {
                    $xml = self::FetchDynamicDocument($relative_php, $query);
                    if($xml !== null) {
                        return self::StringStream($xml);
                    }
                }
            }
        }
        error_log('WoW-Armory: document() could not resolve ' . $system_id);
        return self::StringStream('<?xml version="1.0" encoding="UTF-8"?><page/>');
    }

    /**
     * Possible on-disk locations for a document() reference. libxml
     * normally hands over an absolute path, but on Windows/Apache the
     * reference can arrive unresolved ("../_content/en_gb/strings.xml",
     * "nav/menu.xml") or with a mangled prefix (drive letter treated
     * as URI scheme, encoded or accented folders). Try, in order: the
     * path as given, resolved against the stylesheet folder and the
     * armory root, and finally mapped by its known tail under the
     * root, so labels and menus load in every setup.
     **/
    private static function DocumentCandidates($path, $root) {
        $candidates = array();
        $add = function($candidate) use (&$candidates) {
            $candidate = XMLHandler::NormalizePath($candidate);
            if($candidate !== '' && !in_array($candidate, $candidates, true)) {
                $candidates[] = $candidate;
            }
        };
        $add($path);
        if(!preg_match('#^([a-zA-Z]:)?/#', $path)) {
            // Relative reference: resolve against likely bases.
            $bases = array(self::$stylesheetDir, $root . '/_layout', $root);
            foreach($bases as $base) {
                if($base) {
                    $add($base . '/' . $path);
                }
            }
        }
        // Map by known tail: .../anything/_content/en_gb/strings.xml
        // becomes <root>/_content/en_gb/strings.xml, and likewise for
        // the other folders the stylesheets read from.
        foreach(array('/_content/', '/_layout/', '/_data/', '/data/') as $marker) {
            $pos = strpos($path, $marker);
            if($pos !== false) {
                $add($root . substr($path, $pos));
            }
        }
        // Last resort for endpoints at the root (login-status.xml and
        // friends): drop leading segments until the tail exists here.
        if(substr($path, -4) === '.xml') {
            $segments = explode('/', trim($path, '/'));
            for($i = 1; $i < count($segments); $i++) {
                $add($root . '/' . implode('/', array_slice($segments, $i)));
            }
            $add($root . '/' . basename($path));
        }
        return $candidates;
    }

    /** Resolve "." and ".." segments without touching the disk. **/
    private static function NormalizePath($path) {
        $prefix = '';
        if(preg_match('#^([a-zA-Z]:)(/.*)?$#', $path, $m)) {
            $prefix = $m[1];
            $path = isset($m[2]) ? $m[2] : '/';
        }
        elseif(strpos($path, '/') === 0) {
            $prefix = '/';
        }
        $parts = array();
        foreach(explode('/', $path) as $part) {
            if($part === '' || $part === '.') {
                continue;
            }
            if($part === '..') {
                array_pop($parts);
                continue;
            }
            $parts[] = $part;
        }
        $normalized = implode('/', $parts);
        if($prefix === '/') {
            return '/' . $normalized;
        }
        if($prefix !== '') {
            return $prefix . '/' . $normalized;
        }
        return $normalized;
    }

    private static function FetchDynamicDocument($relative_php, $query) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '127.0.0.1';
        $base = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])) : '';
        if($base === '/' || $base === '.') {
            $base = '';
        }
        $url = $scheme . '://' . $host . $base . '/' . $relative_php
            . '?' . ($query !== '' ? $query . '&' : '') . 'armory_raw=1';
        if(isset(self::$documentCache[$url])) {
            return self::$documentCache[$url];
        }
        $headers = "Accept: text/xml\r\n";
        if(!empty($_SERVER['HTTP_COOKIE'])) {
            $headers .= 'Cookie: ' . $_SERVER['HTTP_COOKIE'] . "\r\n";
        }
        if(!empty($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            $headers .= 'Accept-Language: ' . $_SERVER['HTTP_ACCEPT_LANGUAGE'] . "\r\n";
        }
        $context = stream_context_create(array('http' => array(
            'method' => 'GET',
            'header' => $headers,
            'timeout' => 5,
            'follow_location' => 0,
            'ignore_errors' => true,
        )));
        $xml = @file_get_contents($url, false, $context);
        if($xml === false && function_exists('curl_init')) {
            // Some portable stacks (USBWebServer) ship allow_url_fopen=Off.
            $curl = curl_init($url);
            $curl_headers = array('Accept: text/xml');
            if(!empty($_SERVER['HTTP_COOKIE'])) {
                $curl_headers[] = 'Cookie: ' . $_SERVER['HTTP_COOKIE'];
            }
            curl_setopt_array($curl, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $curl_headers,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_FOLLOWLOCATION => false,
            ));
            $xml = curl_exec($curl);
            curl_close($curl);
        }
        if($xml === false || strpos(ltrim($xml), '<') !== 0
            || stripos($xml, 'Fatal error') !== false) {
            error_log('WoW-Armory: document() sub-request failed: ' . $url);
            $xml = null;
        }
        self::$documentCache[$url] = $xml;
        return $xml;
    }

    private static function StringStream($contents) {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $contents);
        rewind($handle);
        return $handle;
    }

    /**
     * Flush memory buffer
     * Return: bool
     **/
    public function FlushXML() {
        $this->writer->flush();
    }
}

?>