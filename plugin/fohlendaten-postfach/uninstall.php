<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'fdp_tresor' );
delete_option( 'fdp_verbindung' );
delete_transient( 'fdp_ungelesen' );
delete_transient( 'fdp_pause' );

global $wpdb;
$wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->options WHERE option_name LIKE %s", $wpdb->esc_like( 'fdp_weg_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
