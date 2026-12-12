<?php
/**
 * P1 (12 Dec 2026 audit, tool accuracy): one-time date refresh for the
 * generated posts whose visible text or numbers this push changed, then one
 * LiteSpeed purge. Same pattern as CS_U1_TOUCH_REV (inc/combo-pages.php).
 *
 * What changed for them: the VRAM minimum at 1440p went from 6/8/10GB to
 * 8/10/12GB (medium/high/ultra) in cs_bottleneck_vram_need(), so
 *  - every combo page (the VRAM FAQ quotes the guideline),
 *  - every GPU part page (the VRAM rule sentence) and every CPU part page
 *    (its GPU table includes 8GB cards at 1440p),
 *  - every game page (FPS by preset uses the same engine),
 *  - GPU comparison pages where a card has less than 12GB (1440p FPS).
 * CPU-vs-CPU comparisons use the fastest GPU and do not change.
 * Pages (calculators and guides) are dated by CS_CALC_PAGES_REV.
 *
 * Bump CS_P1_TOUCH_REV only with a change to cs_p1_touch_targets().
 *
 * @package ComputingSkill
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'CS_P1_TOUCH_REV' ) ) {
	define( 'CS_P1_TOUCH_REV', '2026-12-12-p1' );
}

function cs_p1_touch_targets() {
	$gpus  = function_exists( 'cs_get_gpu_data' ) ? cs_get_gpu_data() : array();
	$cpus  = function_exists( 'cs_get_cpu_data' ) ? cs_get_cpu_data() : array();
	$small = array();
	foreach ( $gpus as $slug => $g ) {
		if ( isset( $g['vram_gb'] ) && (float) $g['vram_gb'] < 12 ) {
			$small[] = $slug;
		}
	}
	$ids = array();
	$q   = array( 'post_type' => array( 'cs_bottleneck', 'cs_hardware', 'cs_comparison', 'cs_game' ), 'post_status' => 'publish', 'posts_per_page' => -1, 'no_found_rows' => true );
	foreach ( get_posts( $q ) as $p ) {
		if ( 'cs_bottleneck' === $p->post_type || 'cs_game' === $p->post_type ) {
			$ids[] = $p->ID;
		} elseif ( 'cs_hardware' === $p->post_type ) {
			if ( isset( $gpus[ $p->post_name ] ) || isset( $cpus[ $p->post_name ] ) ) {
				$ids[] = $p->ID;
			}
		} elseif ( array_intersect( explode( '-vs-', $p->post_name ), $small ) ) {
			$ids[] = $p->ID;
		}
	}
	$tier = get_page_by_path( 'gpu-tier-list' );
	if ( $tier && 'publish' === $tier->post_status ) {
		$ids[] = $tier->ID;
	}
	return $ids;
}

function cs_p1_pages_touch() {
	if ( wp_installing() || get_option( 'cs_p1_touch_rev' ) === CS_P1_TOUCH_REV ) {
		return;
	}
	if ( ! add_option( 'cs_p1_touch_lock', time(), '', 'no' ) ) {
		if ( time() - (int) get_option( 'cs_p1_touch_lock' ) > 300 ) {
			delete_option( 'cs_p1_touch_lock' );
		}
		return;
	}
	global $wpdb;
	foreach ( cs_p1_touch_targets() as $id ) {
		// Direct update: wp_update_post() would add a revision for a date change.
		$wpdb->update(
			$wpdb->posts,
			array( 'post_modified' => current_time( 'mysql' ), 'post_modified_gmt' => current_time( 'mysql', true ) ),
			array( 'ID' => $id ),
			array( '%s', '%s' ),
			array( '%d' )
		);
		clean_post_cache( $id );
	}
	if ( class_exists( '\RankMath\Sitemap\Cache' ) && method_exists( '\RankMath\Sitemap\Cache', 'invalidate_storage' ) ) {
		\RankMath\Sitemap\Cache::invalidate_storage();
	}
	update_option( 'cs_p1_touch_rev', CS_P1_TOUCH_REV, true );
	delete_option( 'cs_p1_touch_lock' );
	// Every calculator page loads calculators.js with the new ?ver=, and
	// many pages changed: purge the whole page cache once.
	do_action( 'litespeed_purge_all' );
}
add_action( 'init', 'cs_p1_pages_touch', 41 );
