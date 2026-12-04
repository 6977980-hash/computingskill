<?php
/**
 * R3 (Dec 2026): /ads.txt and IndexNow.
 *
 * - /ads.txt returned 404 and made up ~39% of Googlebot's crawl requests
 *   (GSC crawl stats, 4 Dec 2026). The site runs no ads yet, so it serves
 *   the IAB "no authorized sellers" placeholder. When AdSense is approved,
 *   define CS_ADSENSE_PUB_ID (e.g. 'pub-1234567890123456') and the real
 *   Google line is served instead. A physical ads.txt in public_html wins
 *   over this, because the web server serves it before WordPress runs.
 * - IndexNow (Bing, Yandex, Seznam, Naver...): the key file is served at
 *   /{CS_INDEXNOW_KEY}.txt and a URL is pinged when a public post is
 *   published or updated. Only on the live host.
 *
 * @package ComputingSkill
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'CS_INDEXNOW_KEY' ) ) {
	define( 'CS_INDEXNOW_KEY', '1a0c694117ca864e16eae0e8c7493110' );
}
if ( ! defined( 'CS_LIVE_HOST' ) ) {
	define( 'CS_LIVE_HOST', 'computingskill.com' );
}

function cs_r3_ads_txt_body() {
	$pub = defined( 'CS_ADSENSE_PUB_ID' ) ? trim( (string) CS_ADSENSE_PUB_ID ) : '';
	if ( preg_match( '/^pub-\d{10,20}$/', $pub ) ) {
		return "google.com, {$pub}, DIRECT, f08c47fec0942fa0\n";
	}
	return "# computingskill.com does not sell ad inventory yet.\nplaceholder.example.com, placeholder, DIRECT, placeholder\n";
}

function cs_r3_serve_text_files() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$body = null;
	if ( '/ads.txt' === $path ) {
		$body = cs_r3_ads_txt_body();
	} elseif ( CS_INDEXNOW_KEY && '/' . CS_INDEXNOW_KEY . '.txt' === $path ) {
		$body = CS_INDEXNOW_KEY;
	}
	if ( null === $body ) {
		return;
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	header( 'Cache-Control: public, max-age=86400' );
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text file.
	exit;
}
add_action( 'init', 'cs_r3_serve_text_files', 0 );

function cs_r3_is_live() {
	return CS_LIVE_HOST === wp_parse_url( home_url(), PHP_URL_HOST );
}

function cs_r3_indexnow_ping( $url ) {
	if ( ! cs_r3_is_live() || ! CS_INDEXNOW_KEY || ! $url ) {
		return;
	}
	$lock = 'cs_indexnow_' . md5( $url );
	if ( get_transient( $lock ) ) {
		return;
	}
	set_transient( $lock, 1, 10 * MINUTE_IN_SECONDS );
	wp_remote_get(
		add_query_arg(
			array(
				'url' => rawurlencode( $url ),
				'key' => CS_INDEXNOW_KEY,
			),
			'https://api.indexnow.org/indexnow'
		),
		array(
			'timeout'  => 3,
			'blocking' => false,
		)
	);
}

function cs_r3_on_save( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! $post instanceof WP_Post ) {
		return;
	}
	if ( 'publish' !== $post->post_status || ! is_post_type_viewable( $post->post_type ) ) {
		return;
	}
	if ( function_exists( 'cs_r1_status' ) && 'noindex' === cs_r1_status( $post ) ) {
		return;
	}
	cs_r3_indexnow_ping( get_permalink( $post ) );
}
add_action( 'save_post', 'cs_r3_on_save', 99, 2 );
