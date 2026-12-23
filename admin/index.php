<?php
// +---------------------------------------------------------------------------+
// | CAPTCHA 3.6.0 Plugin                                                       |
// +---------------------------------------------------------------------------+
// | admin/index.php - Root-only CAPTCHA log and settings navigation.                                        |
// +---------------------------------------------------------------------------+
// | Copyright (C) 2009-2010 by the following authors:                         |
// |                                                                           |
// | ben           cordiste AT free DOT fr                                     |
// |                                                                           |
// | Based on the original CAPTCHA Plugin                                      |
// | Copyright (C) 2007 by the following authors:                              |
// |                                                                           |
// | Mark R. Evans - mark AT glfusion DOT org                                  | 
// +---------------------------------------------------------------------------+
// |                                                                           |
// | This program is free software; you can redistribute it and/or             |
// | modify it under the terms of the GNU General Public License               |
// | as published by the Free Software Foundation; either version 2            |
// | of the License, or (at your option) any later version.                    |
// |                                                                           |
// | This program is distributed in the hope that it will be useful,           |
// | but WITHOUT ANY WARRANTY; without even the implied warranty of            |
// | MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the             |
// | GNU General Public License for more details.                              |
// |                                                                           |
// | You should have received a copy of the GNU General Public License         |
// | along with this program; if not, write to the Free Software Foundation,   |
// | Inc., 59 Temple Place - Suite 330, Boston, MA  02111-1307, USA.           |
// |                                                                           |
// +---------------------------------------------------------------------------+
//

require_once __DIR__ . '/../../../lib-common.php';

/**
 * Escape text and attribute values for rendering UTF-8 admin HTML.
 *
 * @param string $value Plain text from a trusted translation or the log.
 * @return string Escaped HTML; invalid UTF-8 bytes are replaced.
 */
function CAPTCHA_adminEscape($value)
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Open only the plugin-owned regular log and make sure the opened descriptor
 * matches the expected file. Do not follow a symlink or open an arbitrary path.
 *
 * @param string $pathLog Geeklog's configured local log directory.
 * @param bool $write Whether the caller needs to clear the log in place.
 * @return resource|false The verified log handle, or false on failure.
 */
function CAPTCHA_adminOpenLog($pathLog, $write)
{
    if ($pathLog === '') {
        return false;
    }
    $path = rtrim($pathLog, '/\\') . DIRECTORY_SEPARATOR . 'captcha.log';
    clearstatcache(true, $path);
    if (!is_file($path) || is_link($path) || !is_readable($path) || ($write && !is_writable($path))) {
        return false;
    }
    $expected = @lstat($path);
    if ($expected === false || ($expected['mode'] & 0170000) !== 0100000 || $expected['nlink'] !== 1) {
        return false;
    }

    $handle = @fopen($path, $write ? 'r+b' : 'rb');
    if ($handle === false) {
        return false;
    }
    $actual = fstat($handle);
    if ($actual === false || ($actual['mode'] & 0170000) !== 0100000
        || $actual['nlink'] !== 1 || $actual['dev'] !== $expected['dev'] || $actual['ino'] !== $expected['ino']) {
        fclose($handle);
        return false;
    }

    return $handle;
}

/**
 * Read at most the last 64 KiB of the plugin-owned log.
 *
 * @param resource $handle Verified readable log descriptor.
 * @return string|false Log tail (empty for an empty file) or false on failure.
 */
function CAPTCHA_adminReadLog($handle)
{
    $limit = 65536;
    $stat = fstat($handle);

    if ($stat === false || fseek($handle, max(0, $stat['size'] - $limit), SEEK_SET) !== 0) {
        return false;
    }

    return stream_get_contents($handle, $limit);
}

if (!SEC_inGroup('Root')) {
    http_response_code(403);
    COM_output(COM_createHTMLDocument(COM_showMessageText(
        CAPTCHA_adminEscape(isset($LANG_CP00['access_denied']) ? $LANG_CP00['access_denied'] : 'Access denied')
    )));
    exit;
}

// The Core does not load the plugin's hooks or language when it is disabled.
if (!function_exists('plugin_chkVersion_captcha') || !isset($LANG_CP00['plugin'])) {
    http_response_code(404);
    COM_output(COM_createHTMLDocument('', array('pagetitle' => 'CAPTCHA')));
    exit;
}

$pathLog = isset($_CONF['path_log']) ? $_CONF['path_log'] : '';
$status = '';
$clear = isset($_SERVER['REQUEST_METHOD'], $_POST['action'])
    && $_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'clear';

if ($clear) {
    if (!isset($_POST[CSRF_TOKEN]) || !is_string($_POST[CSRF_TOKEN]) || $_POST[CSRF_TOKEN] === '') {
        http_response_code(403);
        $status = isset($LANG_CP00['log_token_error']) ? $LANG_CP00['log_token_error'] : 'The request was not validated. Reload the page and try again.';
    } elseif (COM_isDemoMode() || !isset($_POST['confirm_clear']) || $_POST['confirm_clear'] !== '1') {
        $status = isset($LANG_CP00['log_confirm_clear']) ? $LANG_CP00['log_confirm_clear'] : 'Confirm clearing the CAPTCHA log.';
    } elseif (SEC_checkToken()) {
        $handle = CAPTCHA_adminOpenLog($pathLog, true);
        $cleared = false;
        if ($handle !== false) {
            if (@flock($handle, LOCK_EX | LOCK_NB)) {
                $cleared = @ftruncate($handle, 0) && @fflush($handle);
                flock($handle, LOCK_UN);
            }
            fclose($handle);
        }

        $status = $cleared ? $LANG_CP00['file_cleared']
            : (isset($LANG_CP00['log_failed']) ? $LANG_CP00['log_failed'] : 'The CAPTCHA log could not be accessed.');
    }
}

$logFilename = $pathLog === '' ? '' : rtrim($pathLog, '/\\') . DIRECTORY_SEPARATOR . 'captcha.log';
$handle = CAPTCHA_adminOpenLog($pathLog, false);
$log = '';
if ($handle !== false) {
    $log = CAPTCHA_adminReadLog($handle);
    fclose($handle);
} elseif ($logFilename !== '' && (file_exists($logFilename) || is_link($logFilename))) {
    $log = false;
}

$logStatus = '';
if ($log === false) {
    $log = '';
    $logStatus = isset($LANG_CP00['log_failed']) ? $LANG_CP00['log_failed'] : 'The CAPTCHA log could not be accessed.';
} elseif ($log === '') {
    $logStatus = isset($LANG_CP00['log_empty']) ? $LANG_CP00['log_empty'] : 'No CAPTCHA log entries.';
}

$adminUrl = rtrim($_CONF['site_admin_url'], '/');
$title = $LANG_CP00['plugin'];
$T = new Template(rtrim($_CONF['path'], '/\\') . DIRECTORY_SEPARATOR . 'plugins/captcha/templates');
$T->set_file(array('admin' => 'admin.thtml', 'log_template' => 'administration.thtml'));
$T->set_var(array(
    'admin_url' => CAPTCHA_adminEscape($adminUrl . '/plugins/captcha/index.php'),
    'config_url' => CAPTCHA_adminEscape($adminUrl . '/configuration.php'),
    'csrf_name' => CAPTCHA_adminEscape(CSRF_TOKEN),
    'csrf_value' => CAPTCHA_adminEscape(SEC_createToken()),
    'lang_admin' => CAPTCHA_adminEscape($title),
    'lang_config' => CAPTCHA_adminEscape(isset($LANG_CP00['conf_link']) ? $LANG_CP00['conf_link'] : 'Configuration'),
    'lang_help' => CAPTCHA_adminEscape(isset($LANG_CP00['admin_help']) ? $LANG_CP00['admin_help'] : 'Help'),
    'lang_help_text' => CAPTCHA_adminEscape(isset($LANG_CP00['admin_help_text']) ? $LANG_CP00['admin_help_text'] : 'Choose protected forms in Configuration, then verify normal submission in a private browser window. CAPTCHA is one layer of spam protection, not proof of a human visitor.'),
    'lang_log_title' => CAPTCHA_adminEscape($LANG_CP00['log_viewer']),
    'lang_log_tail' => CAPTCHA_adminEscape(isset($LANG_CP00['log_tail']) ? $LANG_CP00['log_tail'] : 'Showing up to the last 64 KiB.'),
    'lang_clear' => CAPTCHA_adminEscape($LANG_CP00['clear_file']),
    'lang_confirm_clear' => CAPTCHA_adminEscape(isset($LANG_CP00['log_confirm_clear']) ? $LANG_CP00['log_confirm_clear'] : 'Confirm clearing the CAPTCHA log.'),
    'log_status' => CAPTCHA_adminEscape($logStatus),
    'status' => CAPTCHA_adminEscape($status),
    'log' => CAPTCHA_adminEscape($log),
    'version' => CAPTCHA_adminEscape(plugin_chkVersion_captcha()),
));
$T->parse('log_section', 'log_template');
$T->parse('output', 'admin');

COM_output(COM_createHTMLDocument($T->finish($T->get_var('output')), array('pagetitle' => $title)));
