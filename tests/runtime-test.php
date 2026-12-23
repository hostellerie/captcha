<?php
/**
 * CAPTCHA 3.6.0 native-hook contract tests using in-memory Core stubs.
 * GPL-2.0-or-later; does not run a live Geeklog or database.
 */
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

define('VERSION', '2.2.2');
define('XHTML', '');
$_CONF = array('language' => 'french_france_utf-8', 'site_url' => 'http://localhost');
$_DB_table_prefix = 'test_';
$_DB_dbms = 'mysql';
$_USER = array('uid' => 1);
$_TABLES = array('plugins' => 'test_plugins');
$fixture = array('dbCalls' => 0, 'configReads' => 0, 'challenge' => null, 'affected' => 0,
    'databaseError' => false, 'version' => '3.5.5', 'counter' => 1, 'settings' => array());

/** Verify a contract without relying on PHP assertion settings. */
function check($condition, $label)
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
}

class config
{
    public static function get_instance()
    {
        return new self();
    }
    public function get_config($name)
    {
        global $fixture;
        ++$fixture['configReads'];
        return $fixture['settings'];
    }
}

function DB_query($sql, $ignore = 0)
{
    global $fixture;
    ++$fixture['dbCalls'];
    $fixture['affected'] = 0;
    if ($fixture['databaseError']) {
        return false;
    }
    if (strpos($sql, 'SELECT counter') === 0) {
        return array('counter' => $fixture['counter']);
    }
    if (strpos($sql, 'SELECT validation') === 0) {
        return $fixture['challenge'] !== null ? array('validation' => $fixture['challenge']) : false;
    }
    if (strpos($sql, 'DELETE') === 0 && strpos($sql, 'session_id=') !== false) {
        $fixture['affected'] = $fixture['challenge'] === null ? 0 : 1;
        $fixture['challenge'] = null;
    }
    if (strpos($sql, 'UPDATE test_plugins') === 0) {
        $fixture['version'] = '3.6.0';
        $fixture['affected'] = 1;
    }
    return true;
}
function DB_getItem($table, $what, $where)
{
    global $fixture;
    return $what === 'counter' ? $fixture['counter'] : $fixture['version'];
}
function DB_fetchArray($result) { return $result; }
function DB_affectedRows($result) { global $fixture; return $fixture['affected']; }
function DB_escapeString($val) { return addslashes($val); }
function SEC_inGroup($group) { return false; }

/** Load from a function scope to exercise the real Core include convention. */
function load_from_scope()
{
    require dirname(__DIR__) . '/functions.inc';
}
load_from_scope();
check($fixture['dbCalls'] === 0 && $fixture['configReads'] === 0, 'bootstrap must not query the schema');
check(isset($LANG_CP00['challenge_question']), 'localized keys available after nested include');
$french = array_keys($LANG_CP00);
$before = array('core key' => true);
$LANG32 = $before;
require dirname(__DIR__) . '/language/english.php';
check(!array_diff($french, array_keys($LANG_CP00)) && !array_diff(array_keys($LANG_CP00), $french), 'translation parity');
check($LANG32 === $before, 'language files leave Core translations untouched');
check(plugin_getconfigtooltip_captcha('use_slider') !== '', 'native help is available');
check(strlen(CAPTCHA_entropy(21)) === 21, 'strong entropy source available');
check(plugin_chkVersion_captcha() === '3.6.0', 'metadata');
check(plugin_compatible_with_this_version_captcha('captcha'), 'runtime baseline');

$token = 'c' . str_repeat('a', 38);
$_POST = array('csid' => $token, 'captcha' => '7', 'no_email' => '', 'comment_captcha' => '');
$fixture['challenge'] = CAPTCHA_proof($token, 'registration', '7');
check(plugin_itemPreSave_captcha('registration') === '', 'valid registration response');
check($fixture['challenge'] === null, 'accepted response consumed');
check(plugin_itemPreSave_captcha('registration') !== '', 'used response is rejected');
$fixture['challenge'] = CAPTCHA_proof($token, 'registration', '7');
$_POST['captcha'] = '8';
check(plugin_itemPreSave_captcha('registration') !== '' && $fixture['challenge'] === null, 'incorrect response rejected and consumed');
$fixture['challenge'] = CAPTCHA_proof($token, 'registration', '7');
$_POST['captcha'] = array('7');
check(plugin_itemPreSave_captcha('registration') !== '', 'non-scalar response rejected without PHP notices');
$_POST = array();
check(plugin_commentPreSave_captcha(1, '', '', '', 0, 'article', 'text') === 1, 'no challenge means comment refusal');
$fixture['databaseError'] = true;
check(plugin_itemPreSave_captcha('registration') !== '', 'database unavailability fails closed');
$fixture['databaseError'] = false;
$fixture['counter'] = 31;
check(plugin_itemPreSave_captcha('registration') === $LANG_CP00['try_later'], 'rate threshold');
$fixture['settings']['enable_registration'] = 0;
check(plugin_itemPreSave_captcha('registration') === '', 'disabled protection setting preserved');
$fixture['settings']['enable_registration'] = 1;
$_USER['uid'] = 42;
check(plugin_itemPreSave_captcha('registration') === '', 'authenticated scope preserved');
$state = $fixture['settings'];
check(plugin_upgrade_captcha() === 1 && $fixture['version'] === '3.6.0', 'migration from 3.5.5');
check(plugin_upgrade_captcha() === 1 && $fixture['settings'] === $state, 'idempotent migration preserves settings');
echo "CAPTCHA runtime contract OK\n";
