<?php
// +---------------------------------------------------------------------------+
// | CAPTCHA v3.5 Plugin                                                       |
// +---------------------------------------------------------------------------+
// | This is the English language page for the CAPTCHA Plugin                  |
// +---------------------------------------------------------------------------|
// | Copyright (C) 2009-2014 by the following authors:                         |
// |                                                                           |
// | ben           ben AT geeklog DOT fr                                     |
// |                                                                           |
// | Based on the original CAPTCHA Plugin                                      |
// | Copyright (C) 2007 by the following authors:                              |
// |                                                                           |
// | Mark R. Evans - mark AT glfusion DOT org                                  | 
// +---------------------------------------------------------------------------|
// |                                                                           |
// | If you translate this file, please consider uploading a copy at           |
// |    http://geeklog.net so others can benefit from your                     |
// |    translation.  Thank you!                                               |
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
// | along with this program; if not, write to the Free Software               |
// | Foundation, Inc., 59 Temple Place - Suite 330, Boston, MA  02111-1307, USA|
// |                                                                           |
// +---------------------------------------------------------------------------|

global $LANG_CP00, $PLG_captcha_MESSAGE1, $PLG_captcha_MESSAGE2, $PLG_captcha_MESSAGE3;
global $LANG_configsections, $LANG_confignames, $LANG_configsubgroups, $LANG_tab, $LANG_fs, $LANG_configselects;

$LANG_CP00 = array (
    'conf_link' => "Configuration",
    'log_token_error' => "The request was not validated. Reload the page and try again.",
    'log_confirm_clear' => "Confirm clearing the CAPTCHA log.",
    'log_tail' => "Showing up to the last 64 KiB.",
    'log_failed' => "The CAPTCHA log could not be accessed.",
    'log_empty' => "No CAPTCHA log entries.",
    'admin_help_text' => "Choose protected forms in Configuration, then verify normal submission in a private browser window. CAPTCHA is one layer of spam protection, not proof of a human visitor.",
    'admin_help' => "Help",
    'session_expired' => "The verification has expired or was already used. Reload the form.",
    'try_later' => "Verification is temporarily unavailable. Try again in a few minutes.",
    'challenge_question' => "Anti-spam check: what is %d + %d?",
    'plugin'            => 'CAPTCHA',
    'access_denied'     => 'Access Denied',
    'access_denied_msg' => "You do not have permission to access this page.",
    'entry_error' => "Verification failed. Try again with the new question.",
    'log_viewer' => "CAPTCHA log",
    'view_log' => "View or clear the CAPTCHA log.",
    'clear_file'        => 'Clear Log File',
    'file_cleared'      => 'Log File Cleared',
);

$PLG_captcha_MESSAGE1 = 'CAPTCHA plugin upgrade: Update completed successfully.';
$PLG_captcha_MESSAGE2 = 'CAPTCHA plugin upgrade failed - check error.log';
$PLG_captcha_MESSAGE3 = 'CAPTCHA Plugin Successfully Installed';

// Localization of the Admin Configuration UI
$LANG_configsections['captcha'] = array(
    'label' => 'Captcha',
    'title' => 'Captcha Configuration'
);

$LANG_confignames['captcha'] = array(
    'anonymous_only' => 'Anonymous Only',
	'remoteusers' => 'Force CAPTCHA for all Remote Users',
	'debug' => 'Debug',
	'enable_comment' => 'Enable Comment',
	'enable_contact' => 'Enable Contact',
	'enable_emailstory' => 'Enable Email Story',
	'enable_forum' => 'Enable Forum',
	'enable_registration' => 'Enable Registration',
	'enable_mediagallery' => 'Enable Media Gallery (Postcards)',
	'enable_rating' => 'Enable Rating Plugin Support',
	'enable_story' => 'Enable Story',
	'enable_calendar' => 'Enable Calendar Plugin Support',
	'enable_links' => 'Enable Links Plugin Support',
	'logging' => 'Log invalid CAPTCHA attempts',
    'input_id' => "Honeypot field suffix (1–32 letters, digits, hyphens or underscores)",
    'use_slider' => "Enable the local anti-spam question (formerly the slider setting)",
);

$LANG_configsubgroups['captcha'] = array(
    'sg_main' => 'Main Settings'
);

$LANG_tab['captcha'] = array(
    'tab_main' => 'General Captcha Settings'
);
 
$LANG_fs['captcha'] = array(
    'fs_config' => 'CAPTCHA Configuration',
    'fs_integration' => 'CAPTCHA Integration'    
);

// Note: entries 0 is the same as in $LANG_configselects['Core']
$LANG_configselects['captcha'] = array(
    0 => array('True' => 1, 'False' => 0)
);

global $LANG_configtooltips;
$LANG_configtooltips['captcha'] = array(
    'use_slider' => "Keeping this option off preserves the former passive mode: the hidden fields and rate limit remain, but no question is displayed.",
    'logging' => "The optional log records rejected contexts. New entries do not include form contents, network addresses or challenge tokens.",
    'input_id' => "Leave the suggested suffix unless another field on the site conflicts with it.",
);
