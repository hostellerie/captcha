# CAPTCHA for Geeklog

CAPTCHA is an optional anti-spam layer for supported Geeklog forms. Version 3.6.0 replaces the old slider with a local, labelled question that requires no JavaScript or external service. It does not establish that a visitor is human. The old passive mode remains available for sites that deliberately disabled the slider.

## Installation and upgrade

Minimum targets: Geeklog 2.2.2, PHP 5.6.40 (OpenSSL on PHP 5.6), MySQL or MariaDB using Geeklog's MySQL driver. PostgreSQL is not supported by this distribution. These are target requirements, not a claim that every combination was exercised.

1. Save the current files, database and configuration. First qualify the upgrade on an isolated copy.
2. In Geeklog's plugin administration, upload [`dist/captcha_3.6.0_2.2.2.zip`](dist/captcha_3.6.0_2.2.2.zip) via the native installer. Compare its SHA-256 with the file in `dist/`.
3. If upgrading from 3.5.5, run the native update on each site. Existing settings and ACLs are retained; the database table layout stays compatible with a pending site. Refresh open forms after changing the files. Older versions must first migrate to 3.5.5.
4. Under **Configuration → CAPTCHA**, choose which forms and which visitors to protect. Existing slider preferences keep the same key: on means the local question; off means passive checks. No bundled JavaScript is needed.
5. Verify with a private window that protected forms show the expected prompt and submit successfully when answered. Check the active theme and each optional integration used by the site. Contact/e-mail tests require an isolated mail transport or test inbox.
6. The root-only administration page links to Configuration and shows the optional CAPTCHA log. The native plugin manager controls activation and uninstallation; uninstallation removes the plugin's schema and settings.

## Behavior and limits

- A protected form gets its own 15-minute, one-use token. Checks are enforced server-side. Missing or unavailable validation does not allow submission.
- Rate limits use the network address reported by the web server, not an untrusted forwarded header. The default ceiling per site/address and 15-minute interval is 100 issued forms and 30 submissions; shared network addresses can hit it collectively. Rate records contain a short-lived address-derived key, not the literal address; expired records are removed by periodic sampled cleanup.
- The built-in question and concealed fields reduce opportunistic spam, not coordinated abuse. Use moderation or independent traffic controls as appropriate. The transient database state is not tracking or telemetry.
- The obsolete AJAX endpoint now returns HTTP 410. Remove obsolete static `captcha/jquery/` assets only after confirming no custom theme still links to them; they are not in the ZIP.
- Core forms qualified on isolated Geeklog 2.2.2: registration, comments, contact, article sharing, article submissions, links and calendar events. Forum 2.9.6 topic composition and anonymous submission were also checked. Earlier Media Gallery and Rating integration switches remain available for compatible legacy callers; Media Gallery 2.0.0 does not render or validate CAPTCHA and the standalone Rating integration is not certified. Leave an unused integration switch off.
- An archive-upload issue in Geeklog Core, tracked as [#1145](https://github.com/Geeklog-Core/geeklog/issues/1145), may affect PHP 8.4. Net_URL2 2.2.2 in Geeklog 2.2.2 can also warn with recent PCRE2; the independent dependency fix is already in Geeklog 2.2.3 Beta 2, which ships Net_URL2 2.2.3. This package does not patch the Core.
- For tests and packaging: `php tests/runtime-test.php`, `python3 tools/build-zip.py`, `python3 tools/build-zip.py --check`. See the [roadmap](ROADMAP.md) for qualification gaps.

## Guide rapide en français

Sauvegardez fichiers, base et configuration. Installez le ZIP depuis l’administration native des plugins. Pour une mise à jour depuis 3.5.5, lancez la mise à jour native sur **chaque site** utilisant les fichiers partagés. Les réglages et les droits existants sont conservés. Dans **Configuration → CAPTCHA**, sélectionnez les formulaires à protéger. L’ancien réglage « curseur » active désormais une question locale accessible au clavier ; s’il était désactivé, le mode passif reste actif. Dans une fenêtre privée, testez les formulaires utilisés sur votre site. Rechargez tout formulaire ouvert avant la mise à jour. N’activez un essai d’envoi de courriel que dans un environnement isolé prévu à cet effet.

Forum 2.9.6 a été testé. Media Gallery 2.0.0 ne rend ni ne valide le CAPTCHA ; l’intégration du plugin Rating autonome n’est pas certifiée. Laissez désactivées les intégrations que votre site n’utilise pas.

Le journal facultatif est visible dans l’administration Root. Il ne contient pas de nouvelle adresse réseau, de jeton ou de contenu de formulaire. Le module n’envoie plus de télémétrie. Ce filtre complète la modération, sans garantir qu’un visiteur est humain.

## License

The original source headers and their attribution are retained. The plugin uses the GNU GPL, version 2 or (where stated in the source header) any later version.
