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
 *  3. The two posts with the year in their title, /best-gpu-for-ryzen-5-5600/
 *     and /best-am4-cpu-for-gaming/: Ali (29 Dec 2026) wants them on 2027
 *     from 1 January too, even while GSC still shows "2026" searches.
 *
 * On the first request in a new year, cs_year_rollover() runs once:
 *  - the stored titles (H1, schema headline) of the two tier lists and
 *    the two posts above move to the new year,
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
/** The same for published posts (slug => phrases with {year}). */
function cs_year_post_phrases() {
	return array(
		'best-am4-cpu-for-gaming' => array(
			'the best for gaming in {year}',
			'Is AM4 still worth it in {year}?',
		),
	);
}

function cs_year_page_text( $content ) {
	if ( is_singular( 'post' ) ) {
		$phrases = cs_year_post_phrases();
	} elseif ( is_singular( 'page' ) ) {
		$phrases = cs_year_page_phrases();
	} else {
		return $content;
	}
	$slug = get_post_field( 'post_name' );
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

/**
 * Pages and posts whose visible text changes on 1 January (dated that day).
 * Slug => post type.
 */
function cs_year_rollover_slugs() {
	$list = array( 'gpu-tier-list' => 'page', 'cpu-tier-list' => 'page', 'pc-build-cost-calculator' => 'page', 'best-gpu-for-ryzen-5-5600' => 'post' );
	foreach ( array_keys( cs_year_page_phrases() ) as $slug ) {
		$list[ $slug ] = 'page';
	}
	foreach ( array_keys( cs_year_post_phrases() ) as $slug ) {
		$list[ $slug ] = 'post';
	}
	return $list;
}

/** Stored titles that carry the year: "Tier List 2026", "(2026)", "in 2026 (". */
function cs_year_title( $title, $year ) {
	return preg_replace( '/(Tier List |\(|\bin )20(?:2[5-9])(?=[\s:)])/', '${1}' . $year, $title, 1 );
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
	foreach ( cs_year_rollover_slugs() as $slug => $type ) {
		$page = get_page_by_path( $slug, OBJECT, $type );
		if ( ! $page || 'publish' !== $page->post_status ) {
			continue;
		}
		$data = array(
			'post_modified'     => current_time( 'mysql' ),
			'post_modified_gmt' => current_time( 'mysql', true ),
		);
		// "GPU Tier List 2026: ..." / "Best AM4 CPU for Gaming (2026): ..." /
		// "... 5600X in 2026 (Without Bottleneck)" -> the new year.
		$title = cs_year_title( $page->post_title, $year );
		if ( $title !== $page->post_title ) {
			$data['post_title'] = $title;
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
