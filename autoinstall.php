<?php

/* Reminder: always indent with 4 spaces (no tabs). */
// +---------------------------------------------------------------------------+
// | Captcha Plugin 3.5                                                        |
// +---------------------------------------------------------------------------+
// | autoinstall.php                                                           |
// |                                                                           |
// | This file provides helper functions for the automatic plugin install.     |
// +---------------------------------------------------------------------------+
// | Copyright (C) 2013 by the following authors:                              |
// |                                                                           |
// | Authors: Ben         - ben AT geeklog DOT fr                              |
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

/**
* Captcha plugin automatic plugin install
*
* @package Captcha
*/

/**
 * Register plugin metadata, ACLs and schema.
 *
 * @param string $pi_name Plugin identifier required by Geeklog.
 * @return array Installation manifest.
 */
function plugin_autoinstall_captcha($pi_name)
{
    $pi_name         = 'captcha';
    $pi_display_name = 'Captcha';
    $pi_admin        = $pi_display_name . ' Admin';

    $info = array(
        'pi_name'         => $pi_name,
        'pi_display_name' => $pi_display_name,
        'pi_version'      => '3.6.0',
        'pi_gl_version'   => '2.2.2',
        'pi_homepage'     => 'https://github.com/hostellerie/captcha'
    );

    $groups = array(
        $pi_admin => 'Has full access to ' . $pi_display_name . ' features'
    );

    $features = array(
        'config.' . $pi_name . '.tab_main'                  => 'Access to configure general captcha settings',
    );

    $mappings = array(
        'config.' . $pi_name . '.tab_main'                  => array($pi_admin)
    );

    $tables = array(
        'cp_sessions'
    );

    $inst_parms = array(
        'info'      => $info,
        'groups'    => $groups,
        'features'  => $features,
        'mappings'  => $mappings,
        'tables'    => $tables
    );

    return $inst_parms;
}

/**
 * Initialize native configuration on installation.
 *
 * @param string $pi_name Plugin identifier.
 * @return bool True on success.
 */
function plugin_load_configuration_captcha($pi_name)
{
    global $_CONF;

    $base_path = $_CONF['path'] . 'plugins/' . $pi_name . '/';

    require_once $_CONF['path_system'] . 'classes/config.class.php';
    require_once $base_path . 'install_defaults.php';

    return plugin_initconfig_captcha();
}

/** Check the native installer runtime prerequisites.
 *
 * @param string $pi_name Plugin identifier.
 * @return bool True for the supported Core, PHP and database baseline.
 */
function plugin_compatible_with_this_version_captcha($pi_name)
{
    global $_DB_dbms;
    return PHP_VERSION_ID >= 50640
        && (function_exists('random_bytes') || function_exists('openssl_random_pseudo_bytes'))
        && defined('VERSION') && isset($_DB_dbms)
        && version_compare(VERSION, '2.2.2', '>=')
        && $_DB_dbms === 'mysql';
}
