<?php
// プラグインを削除したとき：設定と、届いた連絡（個人情報）をすべて消す
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
do {
	$ksrf_ids = get_posts( array( 'post_type' => 'ksrf_renraku', 'post_status' => array( 'private', 'publish', 'draft', 'trash', 'pending', 'auto-draft' ), 'fields' => 'ids', 'posts_per_page' => 200 ) );
	foreach ( $ksrf_ids as $ksrf_id ) {
		wp_delete_post( $ksrf_id, true );
	}
} while ( $ksrf_ids );
delete_option( 'ksrf_settings' );
