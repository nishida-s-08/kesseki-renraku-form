<?php
/**
 * Plugin Name:       Kesseki Form - 欠席れんらくフォーム
 * Plugin URI:        https://nippe-y0814.com/kesseki/wordpress/
 * Description:       塾・習い事の教室のサイトに、欠席・遅刻・早退の連絡フォームを置きます。届いた連絡はメールで知らせ、管理画面で一覧にします。
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Sustain
 * Author URI:        https://nippe-y0814.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kesseki-renraku-form
 *
 * @package KessekiRenrakuForm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const KSRF_TYPE = 'ksrf_renraku';
const KSRF_OPT  = 'ksrf_settings';
const KSRF_CRON = 'ksrf_daily_cleanup';

/** 設定（保存されていない項目は初期値） */
function ksrf_settings() {
	return wp_parse_args(
		(array) get_option( KSRF_OPT, array() ),
		array(
			'to'      => '',
			'classes' => '',
			'kinds'   => "欠席\n遅刻\n早退",
			'note'    => '当日の連絡は、開始の1時間前までにお願いします。',
			'done'    => '連絡を受け付けました。',
			'days'    => 90,
		)
	);
}

/** 1行に1つ書かれた設定を配列にする */
function ksrf_lines( $text ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\R/u', (string) $text ) ), 'strlen' ) );
}

/** 連絡の置き場所（サイトには表示しない。見られるのは編集者以上） */
function ksrf_register() {
	$cap = 'edit_others_posts';
	register_post_type(
		KSRF_TYPE,
		array(
			'labels'              => array(
				'name'          => '欠席れんらく',
				'singular_name' => '欠席れんらく',
				'all_items'     => '届いた連絡',
				'edit_item'     => '連絡の内容',
				'search_items'  => '連絡をさがす',
				'not_found'     => '届いた連絡はまだありません。',
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'can_export'          => false,
			'menu_icon'           => 'dashicons-clipboard',
			'supports'            => array( 'title' ),
			'capabilities'        => array(
				'edit_post'              => $cap,
				'read_post'              => $cap,
				'delete_post'            => $cap,
				'edit_posts'             => $cap,
				'edit_others_posts'      => $cap,
				'delete_posts'           => $cap,
				'delete_others_posts'    => $cap,
				'delete_private_posts'   => $cap,
				'delete_published_posts' => $cap,
				'edit_private_posts'     => $cap,
				'edit_published_posts'   => $cap,
				'publish_posts'          => $cap,
				'read_private_posts'     => $cap,
				'create_posts'           => 'do_not_allow',
			),
			'map_meta_cap'        => false,
		)
	);
}
add_action( 'init', 'ksrf_register' );

/* ---------- フォーム ---------- */

/** 入力の決まり。項目名 => 上限の文字数 */
function ksrf_limits() {
	return array(
		'child'  => 60,
		'class'  => 60,
		'kind'   => 30,
		'date'   => 10,
		'reason' => 500,
		'email'  => 200,
	);
}

function ksrf_shortcode() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- キャッシュ系プラグイン共通の決まりの名前
	}
	$s       = ksrf_settings();
	$status  = isset( $_GET['ksrf'] ) ? sanitize_key( wp_unslash( $_GET['ksrf'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- 表示の切りかえだけ
	$classes = ksrf_lines( $s['classes'] );
	$msgs    = array(
		'ok'    => $s['done'],
		'input' => '送信できませんでした。お名前・区分・日付を確かめて、もう一度送ってください。',
		'wait'  => '続けて送信されたため、受け付けませんでした。1分ほど待ってから、もう一度送ってください。',
		'old'   => 'ページを開いてから時間がたっているため、送信できませんでした。もう一度入力してください。',
		'fail'  => '送信できませんでした。お手数ですが、お電話などでご連絡ください。',
	);

	ob_start();
	echo '<div class="ksrf" id="ksrf">';
	echo '<style>.ksrf form{display:grid;gap:16px;max-width:560px}.ksrf label{display:block;font-weight:600;margin-bottom:4px}.ksrf input,.ksrf select,.ksrf textarea{width:100%;box-sizing:border-box;padding:10px;font-size:16px}.ksrf .ksrf-need{font-size:.8em;color:#b3261e;margin-left:.5em}.ksrf .ksrf-msg{padding:12px 14px;border:1px solid currentColor;border-radius:4px}.ksrf .ksrf-hp{position:absolute;left:-9999px}</style>';
	if ( isset( $msgs[ $status ] ) ) {
		echo '<p class="ksrf-msg" role="status">' . esc_html( $msgs[ $status ] ) . '</p>';
	}
	if ( 'ok' !== $status ) {
		if ( '' !== trim( $s['note'] ) ) {
			echo '<p>' . nl2br( esc_html( $s['note'] ) ) . '</p>';
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ksrf_send">
			<input type="hidden" name="ksrf_back" value="<?php echo esc_url( get_permalink() ); ?>">
			<?php wp_nonce_field( 'ksrf_send', 'ksrf_nonce', false ); ?>
			<p class="ksrf-hp" aria-hidden="true"><label>ここには入力しないでください<input type="text" name="ksrf_url" tabindex="-1" autocomplete="off"></label></p>
			<div>
				<label for="ksrf-child">お子さま（生徒）のお名前<span class="ksrf-need">必須</span></label>
				<input type="text" id="ksrf-child" name="ksrf_child" maxlength="60" required>
			</div>
			<?php if ( $classes ) : ?>
				<div>
					<label for="ksrf-class">クラス</label>
					<select id="ksrf-class" name="ksrf_class">
						<option value="">選んでください</option>
						<?php foreach ( $classes as $c ) : ?>
							<option><?php echo esc_html( $c ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>
			<div>
				<label for="ksrf-kind">区分<span class="ksrf-need">必須</span></label>
				<select id="ksrf-kind" name="ksrf_kind" required>
					<?php foreach ( ksrf_lines( $s['kinds'] ) as $k ) : ?>
						<option><?php echo esc_html( $k ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div>
				<label for="ksrf-date">対象の日<span class="ksrf-need">必須</span></label>
				<input type="date" id="ksrf-date" name="ksrf_date" value="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" required>
			</div>
			<div>
				<label for="ksrf-reason">伝えたいこと（任意）</label>
				<textarea id="ksrf-reason" name="ksrf_reason" rows="3" maxlength="500"></textarea>
			</div>
			<div>
				<label for="ksrf-email">控えを受け取るメールアドレス（任意）</label>
				<input type="email" id="ksrf-email" name="ksrf_email" maxlength="200" autocomplete="email">
			</div>
			<div><button type="submit">連絡を送る</button></div>
		</form>
		<?php
	}
	echo '</div>';
	return ob_get_clean();
}
add_shortcode( 'kesseki_form', 'ksrf_shortcode' );

/** 入力を確かめて整える。だめなら null */
function ksrf_clean( array $in, array $s ) {
	$v = array();
	foreach ( ksrf_limits() as $k => $max ) {
		$raw     = isset( $in[ 'ksrf_' . $k ] ) && is_string( $in[ 'ksrf_' . $k ] ) ? $in[ 'ksrf_' . $k ] : '';
		$v[ $k ] = 'reason' === $k ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
		if ( mb_strlen( $v[ $k ] ) > $max ) {
			return null;
		}
	}
	$d = explode( '-', $v['date'] );
	if ( '' === $v['child'] || ! in_array( $v['kind'], ksrf_lines( $s['kinds'] ), true )
		|| ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v['date'] ) || ! checkdate( (int) $d[1], (int) $d[2], (int) $d[0] )
		|| ( '' !== $v['class'] && ! in_array( $v['class'], ksrf_lines( $s['classes'] ), true ) )
		|| ( '' !== $v['email'] && ! is_email( $v['email'] ) ) ) {
		return null;
	}
	return $v;
}

function ksrf_send() {
	$back = isset( $_POST['ksrf_back'] ) ? esc_url_raw( wp_unslash( $_POST['ksrf_back'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- 下で確かめる
	$back = wp_validate_redirect( $back, home_url( '/' ) );
	$go   = static function ( $status ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'ksrf', $status, $back ) . '#ksrf' );
		exit;
	};
	if ( ! isset( $_POST['ksrf_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ksrf_nonce'] ) ), 'ksrf_send' ) ) {
		$go( 'old' );
	}
	if ( ! empty( $_POST['ksrf_url'] ) ) {
		$go( 'ok' ); // 人には見えない欄に入力があるものは、受け付けたことにして捨てる
	}
	$s = ksrf_settings();
	$v = ksrf_clean( wp_unslash( $_POST ), $s );
	if ( null === $v ) {
		$go( 'input' );
	}
	// 同じ所からは1分に3件まで（きょうだいの分を続けて送れるように、1件にはしない）
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'ksrf_' . substr( wp_hash( $ip ), 0, 20 );
	$n   = (int) get_transient( $key );
	if ( $n >= 3 ) {
		$go( 'wait' );
	}
	set_transient( $key, $n + 1, MINUTE_IN_SECONDS );

	$id = wp_insert_post(
		wp_slash(
			array(
				'post_type'   => KSRF_TYPE,
				'post_status' => 'private',
				'post_title'  => $v['child'],
				'meta_input'  => array(
					'_ksrf_class'  => $v['class'],
					'_ksrf_kind'   => $v['kind'],
					'_ksrf_date'   => $v['date'],
					'_ksrf_reason' => $v['reason'],
					'_ksrf_email'  => $v['email'],
					'_ksrf_done'   => '0',
				),
			)
		)
	);

	$lines = array(
		'お名前：' . $v['child'],
		'クラス：' . ( '' === $v['class'] ? '（なし）' : $v['class'] ),
		'区分：' . $v['kind'],
		'対象の日：' . $v['date'],
		'伝えたいこと：' . ( '' === $v['reason'] ? '（なし）' : "\n" . $v['reason'] ),
	);
	$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$to    = is_email( $s['to'] ) ? $s['to'] : get_option( 'admin_email' );
	$sent  = wp_mail(
		$to,
		'[' . $site . '] ' . $v['kind'] . '：' . $v['child'] . '（' . $v['date'] . '）',
		implode( "\n", $lines ) . "\n\n一覧：" . admin_url( 'edit.php?post_type=' . KSRF_TYPE ) . "\n",
		'' === $v['email'] ? array() : array( 'Reply-To: ' . $v['email'] )
	);
	if ( ( ! $id || is_wp_error( $id ) ) && ! $sent ) {
		$go( 'fail' ); // 保存もメールもできなかったときだけ、送れなかったと伝える
	}
	if ( '' !== $v['email'] ) {
		// 控えには自由な文章を入れない（他人のアドレスを入れた、いたずらの送信に使わせないため）
		wp_mail( $v['email'], '[' . $site . '] 連絡を受け付けました', "次の内容で受け付けました。\n\n" . implode( "\n", array_slice( $lines, 0, 4 ) ) . "\n\n" . $site . "\n" . home_url( '/' ) . "\n" );
	}
	$go( 'ok' );
}
add_action( 'admin_post_ksrf_send', 'ksrf_send' );
add_action( 'admin_post_nopriv_ksrf_send', 'ksrf_send' );

/* ---------- 管理画面 ---------- */

function ksrf_columns() {
	return array(
		'cb'          => '<input type="checkbox">',
		'title'       => 'お名前',
		'ksrf_kind'   => '区分',
		'ksrf_date'   => '対象の日',
		'ksrf_class'  => 'クラス',
		'ksrf_reason' => '伝えたいこと',
		'ksrf_done'   => '対応',
		'date'        => '届いた日時',
	);
}
add_filter( 'manage_' . KSRF_TYPE . '_posts_columns', 'ksrf_columns' );

function ksrf_done_url( $id ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=ksrf_done&id=' . (int) $id ), 'ksrf_done_' . (int) $id );
}

function ksrf_column( $col, $id ) {
	if ( 'ksrf_done' === $col ) {
		$done = '1' === get_post_meta( $id, '_ksrf_done', true );
		echo $done ? '対応済み ' : '<strong>未対応</strong> ';
		echo '<br><a href="' . esc_url( ksrf_done_url( $id ) ) . '">' . ( $done ? '未対応に戻す' : '対応済みにする' ) . '</a>';
	} elseif ( 0 === strpos( $col, 'ksrf_' ) ) {
		echo nl2br( esc_html( get_post_meta( $id, '_' . $col, true ) ) );
	}
}
add_action( 'manage_' . KSRF_TYPE . '_posts_custom_column', 'ksrf_column', 10, 2 );

function ksrf_done() {
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	check_admin_referer( 'ksrf_done_' . $id );
	if ( ! current_user_can( 'edit_others_posts' ) || KSRF_TYPE !== get_post_type( $id ) ) {
		wp_die( '権限がありません。', '', array( 'response' => 403 ) );
	}
	update_post_meta( $id, '_ksrf_done', '1' === get_post_meta( $id, '_ksrf_done', true ) ? '0' : '1' );
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=' . KSRF_TYPE ) );
	exit;
}
add_action( 'admin_post_ksrf_done', 'ksrf_done' );

/** 編集画面では、届いた内容を読むだけにする */
function ksrf_metabox( $post ) {
	echo '<table class="form-table"><tbody>';
	foreach ( array( 'kind' => '区分', 'date' => '対象の日', 'class' => 'クラス', 'reason' => '伝えたいこと', 'email' => '控えの送り先' ) as $k => $label ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . nl2br( esc_html( get_post_meta( $post->ID, '_ksrf_' . $k, true ) ) ) . '</td></tr>';
	}
	echo '</tbody></table>';
}
add_action(
	'add_meta_boxes_' . KSRF_TYPE,
	function () {
		add_meta_box( 'ksrf', '連絡の内容', 'ksrf_metabox', KSRF_TYPE, 'normal', 'high' );
	}
);

/* ---------- 設定 ---------- */

function ksrf_sanitize_settings( $in ) {
	$in = is_array( $in ) ? $in : array();
	$t  = static function ( $k ) use ( $in ) {
		return isset( $in[ $k ] ) && is_string( $in[ $k ] ) ? $in[ $k ] : '';
	};
	$kinds = implode( "\n", ksrf_lines( sanitize_textarea_field( $t( 'kinds' ) ) ) );
	return array(
		'to'      => is_email( trim( $t( 'to' ) ) ) ? sanitize_email( trim( $t( 'to' ) ) ) : '',
		'classes' => implode( "\n", ksrf_lines( sanitize_textarea_field( $t( 'classes' ) ) ) ),
		'kinds'   => '' === $kinds ? '欠席' : $kinds,
		'note'    => sanitize_textarea_field( $t( 'note' ) ),
		'done'    => '' === trim( $t( 'done' ) ) ? '連絡を受け付けました。' : sanitize_text_field( $t( 'done' ) ),
		'days'    => min( 730, max( 7, absint( $t( 'days' ) ) ) ),
	);
}

add_action(
	'admin_init',
	function () {
		register_setting( 'ksrf', KSRF_OPT, array( 'type' => 'array', 'sanitize_callback' => 'ksrf_sanitize_settings' ) );
	}
);
add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=' . KSRF_TYPE, '欠席れんらくフォームの設定', '設定', 'manage_options', 'ksrf-settings', 'ksrf_settings_page' );
	}
);

function ksrf_settings_page() {
	$s     = ksrf_settings();
	$field = static function ( $k, $label, $help, $rows = 0 ) use ( $s ) {
		$name = KSRF_OPT . '[' . $k . ']';
		echo '<tr><th scope="row"><label for="ksrf-s-' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( $rows ) {
			echo '<textarea class="large-text" rows="' . (int) $rows . '" id="ksrf-s-' . esc_attr( $k ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $s[ $k ] ) . '</textarea>';
		} else {
			echo '<input class="regular-text" type="text" id="ksrf-s-' . esc_attr( $k ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $s[ $k ] ) . '">';
		}
		echo '<p class="description">' . esc_html( $help ) . '</p></td></tr>';
	};
	?>
	<div class="wrap">
		<h1>欠席れんらくフォームの設定</h1>
		<p>連絡を受け付けたい固定ページに、<code>[kesseki_form]</code> と書くとフォームが表示されます。</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'ksrf' ); ?>
			<table class="form-table"><tbody>
				<?php
				$field( 'to', '知らせるメールアドレス', '空のときは、サイトの管理者のアドレス（' . get_option( 'admin_email' ) . '）に届きます。' );
				$field( 'classes', 'クラス', '1行に1つ。空のときは、クラスの欄を出しません。', 6 );
				$field( 'kinds', '区分', '1行に1つ。', 5 );
				$field( 'note', 'フォームの上に出す説明', '締切の時刻や、急ぎのときの電話番号など。', 3 );
				$field( 'done', '送ったあとに出す文', '' );
				$field( 'days', '残しておく日数', '届いてからこの日数がたった連絡は、自動で完全に消えます（7〜730日）。' );
				?>
			</tbody></table>
			<?php submit_button( '保存する' ); ?>
		</form>
		<hr>
		<p>振替の希望日を3つまで聞く、CSV に書き出す、先生5人までに知らせる、サイトの管理画面に入らずに一覧を見る、といった使い方をしたいときは、同じ作者の有料サービス<a href="https://nippe-y0814.com/kesseki/?from=wp" target="_blank" rel="noopener">「欠席れんらく帳」</a>があります。このプラグインから外部へ情報を送ることはありません。</p>
	</div>
	<?php
}

/* ---------- 古い連絡を消す ---------- */

function ksrf_cleanup() {
	$ids = get_posts(
		array(
			'post_type'      => KSRF_TYPE,
			'post_status'    => array( 'private', 'publish', 'draft', 'trash' ),
			'fields'         => 'ids',
			'posts_per_page' => 200,
			'date_query'     => array( array( 'before' => (int) ksrf_settings()['days'] . ' days ago' ) ),
		)
	);
	foreach ( $ids as $id ) {
		wp_delete_post( $id, true );
	}
}
add_action( KSRF_CRON, 'ksrf_cleanup' );
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( KSRF_CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', KSRF_CRON );
		}
	}
);
register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( KSRF_CRON );
	}
);
