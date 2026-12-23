<?php
// +---------------------------------------------------------------------------+
// | CAPTCHA v3.5 Plugin                                                       |
// +---------------------------------------------------------------------------+
// | Geeklog integration functions.                                            |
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

if (!function_exists('DB_query')) {
    return;
}

global $_CONF, $_TABLES, $_DB_table_prefix;
$_TABLES['cp_sessions'] = $_DB_table_prefix . 'cp_sessions';
CAPTCHA_loadLanguage();

/**
 * Registers plugin-owned language and configuration labels.
 *
 * @return void
 */
function CAPTCHA_loadLanguage()
{
    global $_CONF;
    $locale = isset($_CONF['language']) ? $_CONF['language'] : '';
    $file = $locale === 'french_france_utf-8' ? $locale : 'english';
    require_once __DIR__ . '/language/' . $file . '.php';
}

/**
 * Gets the current site's configuration without doing work at bootstrap.
 *
 * @return array CAPTCHA configuration.
 */
function CAPTCHA_config()
{
    require_once __DIR__ . '/install_defaults.php';
    global $_CP_DEFAULT;
    $settings = config::get_instance()->get_config('captcha');
    return array_replace($_CP_DEFAULT, is_array($settings) ? $settings : array());
}

/**
 * Determines if an integration applies to this visitor.
 *
 * @param string $type Geeklog form context.
 * @param array $settings Plugin configuration.
 * @return bool Whether this form needs protection.
 */
function CAPTCHA_required($type, $settings)
{
    global $_USER;
    $contexts = array('comment', 'contact', 'emailstory', 'forum', 'registration',
                      'mediagallery', 'rating', 'story', 'calendar', 'links');
    return in_array($type, $contexts, true)
        && !empty($settings['enable_' . $type])
        && (empty($settings['anonymous_only']) || empty($_USER['uid']) || $_USER['uid'] < 2
            || (!empty($settings['remoteusers']) && SEC_inGroup('Remote Users')));
}

/**
 * Supplies strong entropy using the platform API (OpenSSL on PHP 5.6).
 *
 * @param int $length Number of bytes.
 * @return string|false Random bytes, or failure without a weak fallback.
 */
function CAPTCHA_entropy($length)
{
    if (function_exists('random_bytes')) {
        try {
            return random_bytes($length);
        } catch (Exception $e) {
            return false;
        }
    }
    if (function_exists('openssl_random_pseudo_bytes')) {
        $strong = false;
        $bytes = openssl_random_pseudo_bytes($length, $strong);
        return $strong && is_string($bytes) && strlen($bytes) === $length ? $bytes : false;
    }
    return false;
}

/**
 * Computes the stored challenge value for a particular form and response.
 *
 * @param string $token Challenge ID.
 * @param string $type Geeklog form context.
 * @param string $answer Canonical response (empty in passive mode).
 * @return string Value that fits the legacy schema.
 */
function CAPTCHA_proof($token, $type, $answer)
{
    return substr(hash('sha256', $token . ':' . $type . ':' . $answer), 0, 40);
}

/**
 * Resolves the preserved invisible-field suffix to a safe HTML name.
 *
 * @param array $settings Plugin configuration.
 * @return string Field name.
 */
function CAPTCHA_trapName($settings)
{
    $id = isset($settings['input_id']) && is_scalar($settings['input_id']) ? (string) $settings['input_id'] : '';
    return 'comment_' . (preg_match('/\A[A-Za-z0-9_-]{1,32}\z/D', $id) ? $id : 'captcha');
}

/**
 * Reads a submitted string; absent and non-scalar entries are rejected.
 *
 * @param string $key POST key.
 * @return string|null Submitted scalar string.
 */
function CAPTCHA_post($key)
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : null;
}

/**
 * Cleans expired transient records on a sampled share of web requests.
 *
 * @param int $now Current timestamp.
 * @return void
 */
function CAPTCHA_collect($now)
{
    global $_TABLES;
    static $done = false;
    if (!$done && mt_rand(1, 64) === 1) {
        $done = true;
        DB_query("DELETE FROM {$_TABLES['cp_sessions']} WHERE cptime < " . ($now - 900), 1);
    }
}

/**
 * Counts protected form operations per network address and site.
 *
 * @param string $operation Internal operation name.
 * @param int $now Current timestamp.
 * @param int $limit Limit per 15-minute bucket.
 * @return bool Whether the operation is permitted.
 */
function CAPTCHA_budget($operation, $now, $limit)
{
    global $_CONF, $_TABLES;
    $address = isset($_SERVER['REMOTE_ADDR']) && filter_var($_SERVER['REMOTE_ADDR'], FILTER_VALIDATE_IP)
        ? $_SERVER['REMOTE_ADDR'] : '';
    $bucket = (int) floor($now / 900);
    $id = 'r' . substr(hash('sha256', (isset($_CONF['site_url']) ? $_CONF['site_url'] : '')
        . '|' . $bucket . '|' . $operation . '|' . $address), 0, 39);
    $end = ($bucket + 1) * 900;
    $table = $_TABLES['cp_sessions'];
    if (!DB_query("INSERT INTO $table (session_id,cptime,validation,counter) VALUES ('$id',$end,'',1)"
        . ' ON DUPLICATE KEY UPDATE counter=LEAST(counter+1,127)', 1)) {
        return false;
    }
    $rs = DB_query("SELECT counter FROM $table WHERE session_id='$id'", 1);
    $row = $rs ? DB_fetchArray($rs) : false;
    return isset($row['counter']) && is_numeric($row['counter']) && (int) $row['counter'] <= $limit;
}

/**
 * Checks one protected form, atomically consuming its challenge.
 *
 * @param string $type Geeklog form context.
 * @param array $settings Plugin configuration.
 * @return string Empty on success, localized rejection otherwise.
 */
function CAPTCHA_validate($type, $settings)
{
    global $_TABLES, $LANG_CP00;
    $now = time();
    CAPTCHA_collect($now);
    if (!CAPTCHA_budget('submit', $now, 30)) {
        return $LANG_CP00['try_later'];
    }
    $id = CAPTCHA_post('csid');
    if ($id === null || !preg_match('/\Ac[0-9a-f]{38}\z/D', $id)) {
        return $LANG_CP00['session_expired'];
    }
    $table = $_TABLES['cp_sessions'];
    $where = "session_id='$id' AND cptime >= " . ($now - 900);
    $rs = DB_query("SELECT validation FROM $table WHERE $where", 1);
    $row = $rs ? DB_fetchArray($rs) : false;
    if (!$row || !isset($row['validation'])) {
        return $LANG_CP00['session_expired'];
    }
    $deleted = DB_query("DELETE FROM $table WHERE $where", 1);
    if (!$deleted || DB_affectedRows($deleted) !== 1) {
        return $LANG_CP00['session_expired'];
    }
    $answer = '';
    if (!empty($settings['use_slider'])) {
        $value = CAPTCHA_post('captcha');
        if ($value === null || !preg_match('/\A[0-9]{1,2}\z/D', trim($value))) {
            return $LANG_CP00['entry_error'];
        }
        $answer = (string) (int) trim($value);
    }
    if (CAPTCHA_post('no_email') !== '' || CAPTCHA_post(CAPTCHA_trapName($settings)) !== ''
        || !hash_equals($row['validation'], CAPTCHA_proof($id, $type, $answer))) {
        CAPTCHA_errorLog('CAPTCHA rejected: ' . $type);
        return $LANG_CP00['entry_error'];
    }
    return '';
}

/**
 * Implements Geeklog's comment validation hook.
 *
 * @param int $uid Author ID.
 * @param string $title Comment title.
 * @param string $comment Comment body.
 * @param string $sid Parent item ID.
 * @param int $pid Parent comment ID.
 * @param string $type Parent item type.
 * @param string $postmode Comment format.
 * @return int 1 on rejection and 0 otherwise.
 */
function plugin_commentPreSave_captcha($uid, $title, $comment, $sid, $pid, $type, $postmode)
{
    $settings = CAPTCHA_config();
    return CAPTCHA_required('comment', $settings) && CAPTCHA_validate('comment', $settings) !== '' ? 1 : 0;
}

/**
 * Implements Geeklog's protected item validation hook.
 *
 * @param string $type Item type.
 * @param mixed $content Item data supplied by Geeklog.
 * @return string Empty on acceptance or a localized error.
 */
function plugin_itemPreSave_captcha($type = 'registration', $content = '')
{
    $settings = CAPTCHA_config();
    return CAPTCHA_required($type, $settings) ? CAPTCHA_validate($type, $settings) : '';
}

/**
 * Escapes a value for UTF-8 HTML output.
 *
 * @param string $value Text or attribute.
 * @return string Escaped text.
 */
function CAPTCHA_h($value)
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Renders an independent accessible challenge on a supported Geeklog form.
 *
 * @param string $name Geeklog context.
 * @param Template $template Target template.
 * @return void
 */
function plugin_templatesetvars_captcha($name, &$template)
{
    global $_CONF, $_TABLES, $LANG_CP00, $_SCRIPTS;
    $template->set_var('captcha', '');
    $settings = CAPTCHA_config();
    if (!CAPTCHA_required($name, $settings)) {
        return;
    }

    // Some integrations invoke both the direct hook and Geeklog's dispatcher.
    // Reuse a challenge only for the same template instance and form context.
    static $rendered;
    if ($rendered === null) {
        $rendered = new SplObjectStorage();
    }
    $forms = $rendered->contains($template) ? $rendered[$template] : array();
    if (isset($forms[$name])) {
        $template->set_var('captcha', $forms[$name]);
        return;
    }
    $now = time();
    $random = CAPTCHA_entropy(21);
    $id = '';
    $question = '';
    if ($random !== false && CAPTCHA_budget('issue', $now, 100)) {
        $id = 'c' . bin2hex(substr($random, 0, 19));
        $challenge = !empty($settings['use_slider']);
        $a = 2 + ord($random[19]) % 8;
        $b = 2 + ord($random[20]) % 8;
        $proof = CAPTCHA_proof($id, $name, $challenge ? (string) ($a + $b) : '');
        if (!DB_query("INSERT INTO {$_TABLES['cp_sessions']} (session_id,cptime,validation,counter)"
            . " VALUES ('$id',$now,'$proof',0)", 1)) {
            $id = '';
        } elseif ($challenge) {
            $field = 'captcha-' . $id;
            $question = '<div class="captcha-challenge"><label for="' . $field . '">'
                . CAPTCHA_h(sprintf($LANG_CP00['challenge_question'], $a, $b))
                . '</label><input type="text" id="' . $field
                . '" name="captcha" inputmode="numeric" maxlength="2" autocomplete="off" required' . XHTML . '></div>';
        }
    }
    $t = new Template(__DIR__ . '/templates');
    $file = 'captcha_' . $name . '.thtml';
    $t->set_file('page', $file);
    $trap = CAPTCHA_trapName($settings);
    $inputs = '<div hidden aria-hidden="true"><input name="no_email" tabindex="-1" autocomplete="off"' . XHTML . '>'
        . '<input name="' . CAPTCHA_h($trap) . '" tabindex="-1" autocomplete="off"' . XHTML . '></div>';
    $t->set_var(array('csid' => $id, 'xhtml' => XHTML, 'input' => $inputs,
        'slider' => $id === '' ? '<p role="alert">' . CAPTCHA_h($LANG_CP00['try_later']) . '</p>' : $question));
    static $styleLoaded = false;
    if (!$styleLoaded && isset($_SCRIPTS)) {
        $styleLoaded = $_SCRIPTS->setCSS('<link rel="stylesheet" href="' . CAPTCHA_h($_CONF['site_url'])
            . '/captcha/style.css?v=' . plugin_chkVersion_captcha() . '"' . XHTML . '>');
    }
    $t->parse('output', 'page');
    $forms[$name] = $t->finish($t->get_var('output'));
    $rendered[$template] = $forms;
    $template->set_var('captcha', $forms[$name]);
}

/**
 * Writes a plugin diagnostic without request data, tokens or addresses.
 *
 * @param string $logentry Plugin-generated message.
 * @param int $override Nonzero for diagnostic mode.
 * @return void
 */
function CAPTCHA_errorLog($logentry, $override = 0)
{
    global $_CONF;
    $settings = CAPTCHA_config();
    if ((empty($settings['logging']) && empty($settings['debug']) && !$override)
        || empty($_CONF['path_log'])) {
        return;
    }
    $file = rtrim($_CONF['path_log'], '/\\') . DIRECTORY_SEPARATOR . 'captcha.log';
    if (!is_link($file)) {
        @file_put_contents($file, date(DATE_ATOM) . ' - ' . str_replace(array("\r", "\n"), ' ', $logentry)
            . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}

/**
 * Returns the code version regardless of the current site's schema version.
 *
 * @return string Plugin version.
 */
function plugin_chkVersion_captcha()
{
    require_once __DIR__ . '/autoinstall.php';
    $manifest = plugin_autoinstall_captcha('captcha');
    return $manifest['info']['pi_version'];
}

/**
 * Exposes an administration shortcut to root users.
 *
 * @return array|string Shortcut or empty string.
 */
function plugin_cclabel_captcha()
{
    global $_CONF, $LANG_CP00;
    return SEC_inGroup('Root') ? array($LANG_CP00['plugin'],
        $_CONF['site_admin_url'] . '/plugins/captcha/index.php',
        $_CONF['site_url'] . '/captcha/captcha.png') : '';
}

/**
 * Exposes the administration menu entry to root users.
 *
 * @return array|string Menu entry or empty string.
 */
function plugin_getadminoption_captcha()
{
    global $_CONF, $LANG_CP00;
    return SEC_inGroup('Root') ? array($LANG_CP00['plugin'],
        $_CONF['site_admin_url'] . '/plugins/captcha/index.php', '') : '';
}

/**
 * Lists plugin-owned database and ACL items for native uninstallation.
 *
 * @return array Uninstallation manifest.
 */
function plugin_autouninstall_captcha()
{
    return array('tables' => array('cp_sessions'), 'groups' => array('Captcha Admin'),
        'features' => array('config.captcha.tab_main'), 'php_blocks' => array(), 'vars' => array());
}

/**
 * Migrates a 3.5.5 installation without rewriting its existing settings.
 *
 * @return int Geeklog message number: 1 success, 2 failure.
 */
function plugin_upgrade_captcha()
{
    global $_TABLES;
    $table = $_TABLES['plugins'];
    $current = DB_getItem($table, 'pi_version', "pi_name='captcha'");
    if ($current === plugin_chkVersion_captcha()) {
        return 1;
    }
    if ($current !== '3.5.5' || !plugin_compatible_with_this_version_captcha('captcha')) {
        return 2;
    }
    $version = DB_escapeString(plugin_chkVersion_captcha());
    $result = DB_query("UPDATE $table SET pi_version='$version', pi_gl_version='2.2.2', "
        . "pi_homepage='https://github.com/hostellerie/captcha' WHERE pi_name='captcha' AND pi_version='3.5.5'", 1);
    return $result && DB_affectedRows($result) === 1 ? 1 : 2;
}


/**
 * Supplies contextual help to native Geeklog Configuration.
 *
 * @param string $id Option identifier.
 * @return string Localized help or empty string.
 */
function plugin_getconfigtooltip_captcha($id)
{
    global $LANG_configtooltips;
    return isset($LANG_configtooltips['captcha'][$id]) ? $LANG_configtooltips['captcha'][$id] : '';
}
