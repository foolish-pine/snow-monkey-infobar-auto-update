<?php
/**
 * Plugin name: My Snow Monkey
 * Description: snow-monkey-infobar-auto-update
 *
 * @package my-snow-monkey
 */

// お知らせバー自動制御（投稿保存時のみ実行）.
add_action( 'acf/save_post', 'update_infobar_on_post_save' );

/**
 * お知らせバー表示用の記事を取得
 *
 * @return WP_Post|null お知らせバー表示対象の記事、見つからない場合はnull.
 */
function get_infobar_post(): ?WP_Post {
	// チェックありの投稿のうち、投稿日が最新のものを1件取得する.
	$posts = get_posts(
		array(
			'post_type'   => 'post',
			'post_status' => 'publish',
			'meta_key'    => 'show_in_infobar',
			'meta_value'  => '1',
			'orderby'     => 'date',
			'order'       => 'DESC',
			'numberposts' => 1,
		)
	);

	return $posts ? $posts[0] : null;
}

/**
 * 投稿保存時にお知らせバーを更新
 *
 * @param int $post_id 保存された投稿のID.
 */
function update_infobar_on_post_save( int $post_id ): void {
	// 投稿タイプが'post'の場合のみ処理.
	if ( 'post' !== get_post_type( $post_id ) ) {
			return;
	}

	// お知らせバー設定を再計算して更新.
	refresh_infobar_settings();
}

/**
 * お知らせバー設定を最新状態に更新
 */
function refresh_infobar_settings(): void {
	$infobar_post = get_infobar_post();

	if ( $infobar_post ) {
		// お知らせ記事がある場合はカスタマイザー設定を更新.
		set_theme_mod( 'infobar-content', $infobar_post->post_title );
		set_theme_mod( 'infobar-url', get_permalink( $infobar_post->ID ) );
	} else {
		// お知らせ記事がない場合はお知らせバー設定をクリア.
		remove_theme_mod( 'infobar-content' );
		remove_theme_mod( 'infobar-url' );
	}
}

// 管理画面の投稿一覧にお知らせバー設定カラムを追加.
add_filter( 'manage_post_posts_columns', 'add_infobar_column' );
add_action( 'manage_post_posts_custom_column', 'display_infobar_column', 10, 2 );

/**
 * 管理画面の投稿一覧にお知らせバー設定カラムを追加
 *
 * @param array $columns 既存のカラム配列.
 * @return array 修正されたカラム配列.
 */
function add_infobar_column( array $columns ): array {
	$columns['infobar_setting'] = 'お知らせバー';
	return $columns;
}

/**
 * お知らせバー設定カラムの表示内容を出力
 *
 * @param string $column_name カラム名.
 * @param int    $post_id     投稿ID.
 */
function display_infobar_column( string $column_name, int $post_id ): void {
	if ( 'infobar_setting' !== $column_name ) {
		return;
	}

	$is_infobar_enabled = get_field( 'show_in_infobar', $post_id );

	if ( $is_infobar_enabled ) {
		echo '<span style="color: #00a32a; font-weight: bold;">✓ 表示</span>';
	} else {
		echo '<span style="color: #999;">ー</span>';
	}
}
