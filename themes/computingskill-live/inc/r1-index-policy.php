<?php
/**
 * R1 (Dec 2026): keep thin template pages out of Google's index.
 *
 * After the Google November 2026 core update (10-24 Nov) the whole site
 * dropped from avg position 20 to 61. About 270 of the 356 sitemap URLs
 * are template pages (bottleneck combos, comparisons, hardware parts,
 * games) and Google had left 213 of them as "Discovered - currently not
 * indexed". Report: audit/gsc-bing-2026-12/gsc-bing-report.md.
 *
 * Every page stays live for visitors and internal links stay followed.
 * For the template post types only:
 * - URL in 'google_keep'        -> no change (indexable everywhere).
 * - URL in 'bing_only'          -> <meta name="googlebot" content="noindex, follow">.
 *                                  Bing still indexes it; stays in the sitemap.
 * - anything else               -> robots noindex, follow, and out of the sitemap.
 * - published after CS_R1_SINCE -> left alone (new content is judged on its own).
 *
 * Kill switch: define( 'CS_R1_DISABLE', true ) in wp-config.php.
 *
 * @package ComputingSkill
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'CS_R1_SINCE' ) ) {
	define( 'CS_R1_SINCE', '2026-12-05 00:00:00' );
}
if ( ! defined( 'CS_R1_REV' ) ) {
	define( 'CS_R1_REV', '2026-12-04-r1b' );
}

function cs_r1_post_types() {
	return array( 'cs_bottleneck', 'cs_comparison', 'cs_hardware', 'cs_game' );
}

function cs_r1_lists() {
	static $lists = null;
	if ( null === $lists ) {
		$file  = CS_THEME_DIR . '/data/r1-index-policy.php';
		$data  = is_readable( $file ) ? include $file : array();
		$lists = array(
			'google_keep' => array_flip( isset( $data['google_keep'] ) ? (array) $data['google_keep'] : array() ),
			'bing_only'   => array_flip( isset( $data['bing_only'] ) ? (array) $data['bing_only'] : array() ),
		);
	}
	return $lists;
}

/**
 * 'index', 'bing_only' or 'noindex' for a post.
 *
 * @param WP_Post|int|null $post Post.
 */
function cs_r1_status( $post ) {
	if ( defined( 'CS_R1_DISABLE' ) && CS_R1_DISABLE ) {
		return 'index';
	}
	$post = get_post( $post );
	if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, cs_r1_post_types(), true ) ) {
		return 'index';
	}
	if ( $post->post_date_gmt && $post->post_date_gmt >= CS_R1_SINCE ) {
		return 'index';
	}
	$path = wp_parse_url( get_permalink( $post ), PHP_URL_PATH );
	if ( ! is_string( $path ) || '' === $path ) {
		return 'index';
	}
	$path  = trailingslashit( $path );
	$lists = cs_r1_lists();
	if ( isset( $lists['google_keep'][ $path ] ) ) {
		return 'index';
	}
	if ( isset( $lists['bing_only'][ $path ] ) ) {
		return 'bing_only';
	}
	return 'noindex';
}

function cs_r1_current_status() {
	return is_singular( cs_r1_post_types() ) ? cs_r1_status( get_queried_object() ) : 'index';
}

function cs_r1_robots( $robots ) {
	if ( 'noindex' === cs_r1_current_status() ) {
		$robots['index']  = 'noindex';
		$robots['follow'] = 'follow';
	}
	return $robots;
}
add_filter( 'rank_math/frontend/robots', 'cs_r1_robots', 20 );

// Fallback when Rank Math is not active: core wp_robots.
function cs_r1_wp_robots( $robots ) {
	if ( ! defined( 'RANK_MATH_VERSION' ) && 'noindex' === cs_r1_current_status() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['index'] );
	}
	return $robots;
}
add_filter( 'wp_robots', 'cs_r1_wp_robots', 20 );

function cs_r1_googlebot_meta() {
	if ( 'bing_only' === cs_r1_current_status() ) {
		echo '<meta name="googlebot" content="noindex, follow" />' . "\n";
	}
}
add_action( 'wp_head', 'cs_r1_googlebot_meta', 1 );

function cs_r1_sitemap_entry( $url, $type, $object ) {
	// Rank Math passes a plain row object here (not always a WP_Post).
	if ( 'post' === $type && is_object( $object ) && ! empty( $object->ID ) && 'noindex' === cs_r1_status( (int) $object->ID ) ) {
		return false;
	}
	return $url;
}
add_filter( 'rank_math/sitemap/entry', 'cs_r1_sitemap_entry', 10, 3 );

/**
 * Once per CS_R1_REV: drop Rank Math's sitemap cache and purge the
 * LiteSpeed page cache, so the new robots tags and sitemap go out now.
 */
function cs_r1_flush_once() {
	if ( wp_installing() || get_option( 'cs_r1_rev' ) === CS_R1_REV ) {
		return;
	}
	update_option( 'cs_r1_rev', CS_R1_REV, true );
	if ( class_exists( '\RankMath\Sitemap\Cache' ) && method_exists( '\RankMath\Sitemap\Cache', 'invalidate_storage' ) ) {
		\RankMath\Sitemap\Cache::invalidate_storage();
	}
	do_action( 'litespeed_purge_all' );
}
add_action( 'init', 'cs_r1_flush_once', 40 );
