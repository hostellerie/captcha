<?php
// +---------------------------------------------------------------------------+
// | CAPTCHA v3.5 Plugin                                                       |
// +---------------------------------------------------------------------------+
// | This is the French language page for the CAPTCHA Plugin                   |
// +---------------------------------------------------------------------------|
// | Copyright (C) 2009-2014 by the following authors:                         |
// |                                                                           |
// | ben           cordiste AT free DOT fr                                     |
// |                                                                           |
// | Based on the original CAPTCHA Plugin                                      |
// | Copyright (C) 2007 by the following authors:                              |
// |                                                                           |
// | Mark R. Evans - mark AT glfusion DOT org                                  | 
// +---------------------------------------------------------------------------|
// |                                                                           |
// | If you translate this file, please consider uploading a copy at           |
// |    http://geeklog.net so others can benefit from your            |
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
    'log_token_error' => "La demande n’a pas été validée. Rechargez la page et réessayez.",
    'log_confirm_clear' => "Confirmez l’effacement du journal CAPTCHA.",
    'log_tail' => "Affichage des derniers 64 Kio au maximum.",
    'log_failed' => "Impossible d’accéder au journal CAPTCHA.",
    'log_empty' => "Aucune entrée dans le journal CAPTCHA.",
    'admin_help_text' => "Choisissez les formulaires à protéger dans Configuration, puis vérifiez leur envoi dans une fenêtre privée. Le CAPTCHA est une protection complémentaire contre le spam, pas une preuve qu’un visiteur est humain.",
    'admin_help' => "Aide",
    'session_expired' => "La vérification a expiré ou a déjà été utilisée. Rechargez le formulaire.",
    'try_later' => "Vérification temporairement indisponible. Réessayez dans quelques minutes.",
    'challenge_question' => "Vérification anti-spam : combien font %d + %d ?",
    'plugin'            => 'CAPTCHA',
    'access_denied'     => 'Accès non autorisé',
    'access_denied_msg' => "Vous ne disposez pas des droits nécessaires.",
    'entry_error' => "La vérification a échoué. Réessayez avec la nouvelle question.",
    'log_viewer' => "Journal CAPTCHA",
    'view_log' => "Consulter ou vider le journal CAPTCHA.",
    'clear_file'        => 'Effacer le fichier Log',
    'file_cleared'      => 'Fichier Log effacé',
);

$PLG_captcha_MESSAGE1 = 'CAPTCHA : mise à jour réussie.';
$PLG_captcha_MESSAGE2 = 'CAPTCHA : échec de la mise à jour. Consultez le journal Geeklog.';
$PLG_captcha_MESSAGE3 = 'CAPTCHA : installation réussie.';

// Localization of the Admin Configuration UI
$LANG_configsections['captcha'] = array(
    'label' => "CAPTCHA",
    'title' => "Configuration de CAPTCHA"
);

$LANG_confignames['captcha'] = array(
    'anonymous_only' => "Limiter la protection aux visiteurs anonymes",
    'remoteusers' => "Protéger aussi les comptes à connexion distante",
    'debug' => "Activer le diagnostic",
    'enable_comment' => "Protéger les commentaires",
    'enable_contact' => "Protéger le formulaire de contact",
    'enable_emailstory' => "Protéger l’envoi des articles par courriel",
    'enable_forum' => "Protéger le forum",
    'enable_registration' => "Protéger les inscriptions",
    'enable_mediagallery' => "Protéger les cartes Media Gallery",
    'enable_rating' => "Protéger les évaluations",
    'enable_story' => "Protéger les propositions d’articles",
    'enable_calendar' => "Protéger les propositions d’événements",
    'enable_links' => "Protéger les propositions de liens",
    'logging' => "Consigner les refus dans le journal CAPTCHA",
    'input_id' => "Suffixe du champ leurre (1 à 32 lettres, chiffres, tirets ou soulignés)",
    'use_slider' => "Activer la question anti-spam locale (ancien réglage du curseur)",
);

$LANG_configsubgroups['captcha'] = array(
    'sg_main' => "Paramètres principaux"
);

$LANG_tab['captcha'] = array(
    'tab_main' => "Paramètres généraux"
);
 
$LANG_fs['captcha'] = array(
    'fs_config' => "Configuration de CAPTCHA",
    'fs_integration' => "Formulaires protégés"
);

// Note: entries 0 is the same as in $LANG_configselects['Core']
$LANG_configselects['captcha'] = array(
    0 => array('Oui' => 1, 'Non' => 0)
);

global $LANG_configtooltips;
$LANG_configtooltips['captcha'] = array(
    'use_slider' => "La désactivation conserve le mode passif historique : les champs invisibles et la limite de fréquence restent actifs.",
    'logging' => "Le journal facultatif indique les formulaires concernés par des refus. Il ne consigne ni leur contenu, ni les adresses réseau, ni les jetons.",
    'input_id' => "Conservez le suffixe proposé, sauf si un autre champ du site utilise le même nom.",
);
