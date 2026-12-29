<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'fdp_tresor' );
delete_option( 'fdp_verbindung' );
delete_transient( 'fdp_ungelesen' );
delete_transient( 'fdp_pause' );
