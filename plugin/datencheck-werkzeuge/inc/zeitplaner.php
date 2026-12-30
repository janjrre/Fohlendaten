<?php
defined( 'ABSPATH' ) || exit;

/**
 * Hält den Zeitplaner am Laufen, auch wenn er in wp-config.php abgeschaltet ist (DISABLE_WP_CRON).
 * Dann starten Seitenaufrufe ihn nicht mehr, und geplante Beiträge, Sicherungen und Löschfristen bleiben liegen,
 * sofern der Anbieter wp-cron.php nicht selbst aufruft. spawn_cron() sperrt sich für eine Minute,
 * deshalb läuft nichts doppelt, auch nicht neben einem Aufruf durch den Anbieter.
 */
add_action( 'shutdown', 'dcw_zp_anstossen', 20 );
function dcw_zp_anstossen() {
	if ( ! defined( 'DISABLE_WP_CRON' ) || ! DISABLE_WP_CRON || wp_doing_cron() || wp_installing() || 'cli' === PHP_SAPI ) {
		return false;
	}
	if ( ! wp_get_ready_cron_jobs() ) {
		return false;
	}
	return spawn_cron();
}
