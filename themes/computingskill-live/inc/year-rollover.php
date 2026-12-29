<?php
/**
 * New-year wording (29 Dec 2026, asked for by Ali): text that means "this
 * year" follows the site's own calendar year, so 2026 -> 2027 happens by
 * itself on 1 January (site timezone) with no push that day.
 *
 * Three kinds of year on the site:
 *  1. Evergreen "this year" wording: tier list titles, "Is 8GB of RAM
 *     enough in 2026?", "2026 sweet spot", the build-cost FAQ. These use
 *     cs_site_year() and become 2027 on 1 January.
 *  2. Real dated facts: release years, "Last updated" dates, the September
 *     2026 audit, the December 2026 score check, GTA 6's 19 November 2026
 *     launch, "asset streaming in 2026 games" (what the VRAM minimum was
 *     measured on). These stay 2026 and are never touched here.
 *  3. Held titles: pages where people still search with "2026" in GSC
 *     (29 Dec 2026: "best gpu for ryzen 5 5600 2026", "best am4 build
 *     2026"). /best-gpu-for-ryzen-5-5600/ and /best-am4-cpu-for-gaming/
 *     keep 2026 in their titles and body until GSC shows 2027 searches;
 *     those strings are plain literals in inc/seo-compat.php and the post
 *     text, so nothing here changes them.
 *
 * On the first request in a new year, cs_year_rollover() runs once:
 *  - the two tier list pages' stored titles (H1, schema headline) move to
 *    the new year,
 *  - the pages whose visible text changes that day get that day as their
 *    modified date (byline, schema dateModified and sitemap lastmod),
 *  - Rank Math's sitemap cache and the whole page cache are cleared, so
 *    the footer copyright and every page show the new year.
 *
 * @package ComputingSkill
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The site's current calendar year (Settings > General timezone). */
function cs_site_year() {
	return (int) wp_date( 'Y' );
}

/**
 * Database page text with the year written in. Each phrase is matched with
 * the previous year in it and rewritten with the current one, so in 2026
 * nothing changes and from 1 January 2027 it reads 2027.
 * Slug => list of phrases with {year}.
 */
function cs_year_page_phrases() {
	return array(
		'how-much-ram-do-i-need'  => array(
			'Is 8GB of RAM enough in {year}?',
			'sensible baseline for a new system in {year}',
		),
		'how-much-vram-do-i-need' => array(
			'Is 8GB of VRAM enough in {year}?',
		),
		'ram'                     => array(
			'Not recommended for a new build in {year}',
			'Is 16GB of RAM still enough in {year}?',
		),
	);
}

/**
 * Swaps "{phrase with previous year}" for "{phrase with this year}". Runs at
 * priority 8 like inc/u2-text.php, before shortcodes, so the FAQ schema
 * (built from the [cs_faq_item] text) gets the same question.
 */
function cs_year_page_text( $content ) {
	if ( ! is_singular( 'page' ) ) {
		return $content;
	}
	$slug    = get_post_field( 'post_name' );
	$phrases = cs_year_page_phrases();
	if ( empty( $phrases[ $slug ] ) ) {
		return $content;
	}
	$year = cs_site_year();
	foreach ( $phrases[ $slug ] as $phrase ) {
		// Any earlier year back to 2025 moves forward (covers a missed year).
		for ( $old = 2025; $old < $year; $old++ ) {
			$content = str_replace( str_replace( '{year}', (string) $old, $phrase ), str_replace( '{year}', (string) $year, $phrase ), $content );
		}
	}
	return $content;
}
add_filter( 'the_content', 'cs_year_page_text', 8 );

/** Pages whose visible text changes on 1 January (dated that day). */
function cs_year_rollover_slugs() {
	return array_merge(
		array( 'gpu-tier-list', 'cpu-tier-list', 'pc-build-cost-calculator' ),
		array_keys( cs_year_page_phrases() )
	);
}

function cs_year_rollover() {
	$year = cs_site_year();
	if ( wp_installing() || $year < 2027 ) {
		return;
	}
	$done = (int) get_option( 'cs_year_rollover', 2026 );
	if ( $done >= $year ) {
		return;
	}
	if ( ! add_option( 'cs_year_rollover_lock', time(), '', 'no' ) ) {
		if ( time() - (int) get_option( 'cs_year_rollover_lock' ) > 300 ) {
			delete_option( 'cs_year_rollover_lock' );
		}
		return;
	}
	global $wpdb;
	foreach ( cs_year_rollover_slugs() as $slug ) {
		$page = get_page_by_path( $slug );
		if ( ! $page || 'publish' !== $page->post_status ) {
			continue;
		}
		$data = array(
			'post_modified'     => current_time( 'mysql' ),
			'post_modified_gmt' => current_time( 'mysql', true ),
		);
		// Tier list titles: "GPU Tier List 2026: ..." -> "GPU Tier List 2027: ...".
		if ( preg_match( '/^(?:G|C)PU Tier List (20\d\d)\b/', $page->post_title, $m ) && (int) $m[1] < $year ) {
			$data['post_title'] = preg_replace( '/Tier List 20\d\d\b/', 'Tier List ' . $year, $page->post_title, 1 );
		}
		// Direct update: wp_update_post() would add a revision for a date change.
		$wpdb->update( $wpdb->posts, $data, array( 'ID' => $page->ID ) );
		clean_post_cache( $page->ID );
	}
	if ( class_exists( '\RankMath\Sitemap\Cache' ) && method_exists( '\RankMath\Sitemap\Cache', 'invalidate_storage' ) ) {
		\RankMath\Sitemap\Cache::invalidate_storage();
	}
	update_option( 'cs_year_rollover', $year, true );
	delete_option( 'cs_year_rollover_lock' );
	// Footer copyright is on every page: purge the whole page cache once.
	do_action( 'litespeed_purge_all' );
}
add_action( 'init', 'cs_year_rollover', 42 );
