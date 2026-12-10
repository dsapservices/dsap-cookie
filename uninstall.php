<?php
/**
 * Wird beim Löschen des Plugins ausgeführt.
 *
 * Die Einstellungen werden entfernt. Die Einwilligungs-Tabelle bleibt absichtlich
 * stehen, weil sie der gesetzliche Nachweis nach Art. 7 Abs. 1 DSGVO ist. Wer sie
 * wirklich loswerden will, löscht sie von Hand.
 *
 * @package DSAPCookie
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'dsapc_einstellungen' );
delete_transient( 'dsapc_release' );
