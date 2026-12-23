<?php

/**
 * HTML login page.
 *
 * Page-by-page migration away from XML/XSLT: this renders the same
 * standalone markup _layout/login.xsl used to produce -- same form,
 * error tooltips, logout view and localized strings -- but without
 * building XML or running an XSLT transform. The authentication and
 * redirect logic stays in login.php, unchanged.
 */

if(!defined('__ARMORY__')) {
    die('Direct access to this file not allowed!');
}

if(!@include_once(__ARMORYDIRECTORY__ . '/includes/html/page-shell.php')) {
    die('<b>Fatal error:</b> unable to load system files.');
}

/**
 * Full login page as HTML (login.xsl). $loginError/$passwordError
 * are '' or the error codes login.php sets, $logout is '' or '1'.
 */
function ArmoryHtmlLoginPage($lang, $loginError, $passwordError, $username, $logout) {
    $lang = ArmoryHtmlValidLang($lang);
    $str = function($id) use ($lang) {
        return ArmoryHtmlEsc(ArmoryHtmlStr($lang, 'login', $id));
    };

    $html = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" '
        . '"http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">' . "\n"
        . '<html xmlns="http://www.w3.org/1999/xhtml">' . "\n"
        . '<head>' . "\n"
        . '<title>' . $str('login-title') . '</title>' . "\n"
        . '<meta http-equiv="imagetoolbar" content="false"/>' . "\n"
        . '<link rel="shortcut icon" href="images/login/favicon.ico" type="image/x-icon"/>' . "\n"
        . '<link rel="stylesheet" type="text/css" media="screen, projection" href="_css/login/master.css"/>' . "\n"
        . '<link rel="stylesheet" type="text/css" media="screen, projection" href="_css/login/region_EU.css"/>' . "\n"
        . '<!--[if IE 6]>' . "\n"
        . '<link rel="stylesheet" type="text/css" href="_css/login/master-ie6.css" />' . "\n"
        . '<![endif]-->' . "\n";
    if((string)$logout === '1') {
        $html .= '<meta http-equiv="refresh" content="3;url=index.xml"/>' . "\n";
    }
    $html .= '<script type="text/javascript" src="_js/login/common.js"></script>' . "\n"
        . '<script type="text/javascript" src="_js/login/jquery.js"></script>' . "\n"
        . '<script type="text/javascript">' . "\n"
        . 'var $j = jQuery.noConflict();' . "\n"
        . 'var processingStr = '
        . json_encode(ArmoryHtmlStr($lang, 'login', 'login-jquery-processed'),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';' . "\n"
        . '</script>' . "\n"
        . '</head>' . "\n"
        . '<body>' . "\n";
    if((string)$logout === '1') {
        $html .= '<div class="page logoutView">' . "\n"
            . '<div class="logout">' . "\n"
            . '<h2 class="loggedOut">' . $str('logoff-you-logged-off') . '</h2>' . "\n"
            . '<p class="redirect">' . $str('logoff-redirect-info') . '</p>' . "\n"
            . '<p class="redirect">' . $str('logoff-redirect-link-1')
            . ' <a href="index.xml">' . $str('logoff-redirect-link-2') . '</a>'
            . $str('logoff-redirect-link-3') . '</p>' . "\n"
            . '</div>' . "\n"
            . '</div>' . "\n";
    }
    if((string)$logout === '') {
        $html .= '<div class="page loginView">' . "\n"
            . '<div class="">' . "\n"
            . '<form id="loginForm" class="submitForm" name="loginForm" method="post" action="" onsubmit="login.disableButton(\'submit\', this); return true;">' . "\n"
            . '<div class="formRow accountName">' . "\n"
            . '<label class="formLabel" for="accountName" style="margin-bottom:1px">'
            . $str('login-username-label') . '</label>' . "\n"
            . '<input value="' . ArmoryHtmlEsc($username)
            . '" id="accountName" name="accountName" maxlength="320" type="text" tabindex="1" class="text" />' . "\n";
        if((string)$loginError === '1') {
            $html .= '<div class="errorTooltip"><div class="tooltipBg"><p>'
                . $str('login-error-username')
                . '</p><div class="arrow"></div></div></div>' . "\n"
                . '<script type="text/javascript">' . "\n"
                . "document.getElementById('accountName').focus();" . "\n"
                . '</script>' . "\n";
        }
        $html .= '</div>' . "\n"
            . '<div class="formRow password">' . "\n"
            . '<label class="formLabel" for="password">'
            . $str('login-password-label') . '</label>' . "\n"
            . '<input id="password" name="password" maxlength="16" type="password" tabindex="2" class="text" />' . "\n";
        if((string)$passwordError === '1' || (string)$passwordError === '2') {
            $html .= '<div class="errorTooltip"><div class="tooltipBg"><p>'
                . $str((string)$passwordError === '1'
                    ? 'login-error-password' : 'login-error-incorrect-password')
                . '</p><div class="arrow"></div></div></div>' . "\n"
                . '<script type="text/javascript">' . "\n"
                . "document.getElementById('password').focus();" . "\n"
                . '</script>' . "\n";
        }
        $html .= '</div>' . "\n"
            . '<input type="submit" class="hiddenSubmit" />' . "\n"
            . '<br />' . "\n"
            . '<a class="submit" href="javascript:;" onclick="Form.submit(this)" tabindex="3">'
            . $str('login-auth-button') . '</a>' . "\n"
            . '<div class="signUp">' . "\n"
            . '<p> </p>' . "\n"
            . '<p><a href="index.xml">' . $str('login-return-to-armory') . '</a></p>' . "\n"
            . '</div>' . "\n"
            . '</form>' . "\n"
            . '</div>' . "\n"
            . '</div>' . "\n";
    }
    $html .= '</body>' . "\n"
        . '</html>' . "\n";
    return $html;
}

/** Send the login page as HTML and stop. */
function ArmoryHtmlShowLoginPage($loginError, $passwordError, $username, $logout) {
    header('Content-Type: text/html; charset=UTF-8');
    echo ArmoryHtmlLoginPage(Armory::GetLocale(),
        $loginError, $passwordError, $username, $logout);
    exit;
}
