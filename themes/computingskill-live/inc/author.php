<?php
/**
 * The site's named author (Oct 2026 audit, FIX-15).
 *
 * Every byline and the schema `author` used to show the WordPress account's
 * display name, "Computing Skill" — the brand, not a person. The site is run
 * by Ali Ahmad, so the author identity now comes from here, in the theme,
 * instead of depending on a wp-admin profile setting. "Computing Skill"
 * stays the publisher (Organization) in schema and in the footer.
 *
 * Only facts Ali Ahmad has given go in here: the bio lines are his own,
 * and nothing may be added to them from guesswork (no invented
 * background, credentials or experience).
 *
 * @package ComputingSkill
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The public author: name, role, profile URL (the author page
 * /author/ali-ahmad/, inc/p2-author-page.php, since P2 Dec 2026; was
 * About Us), schema @id, bio paragraphs, and the optional photo, PC spec
 * and profiles. Leave a field empty until Ali Ahmad gives it: the author
 * page and schema show nothing in its place.
 */
function cs_site_author() {
	return array(
		'name'     => 'Ali Ahmad',
		'role'     => __( 'Founder and writer', 'computingskill' ),
		'url'      => home_url( '/author/ali-ahmad/' ),
		'id'       => home_url( '/author/ali-ahmad/#person' ),
		// Photo: drop a square file at assets/img/author/ali-ahmad.(webp|jpg|png).
		'image'    => cs_site_author_photo(),
		// Ali Ahmad's own words (13 Oct and 12 Dec 2026), translated from Roman Urdu.
		'bio'      => array(
			__( 'Ali Ahmad is a hardware and software solutions expert who has been upgrading PCs and working with computer hardware for 14 years.', 'computingskill' ),
			__( 'Computing Skill was built so that anyone planning a PC can see exactly what they need before they buy: how much storage, how much RAM and which graphics card.', 'computingskill' ),
			__( 'The aim is that nobody wastes money on the wrong parts, or ends up with a PC that is too weak for the games or work it was bought for.', 'computingskill' ),
		),
		// Profiles Ali Ahmad gave as his own; used for schema sameAs, the
		// author page and the About Us section.
		'profiles' => array(
			'LinkedIn' => 'https://www.linkedin.com/in/ali-ahmad-chaudhry-12777486/',
			'Facebook' => 'https://www.facebook.com/aac7980',
		),
		// His own PC, part => model, exactly as he gives it. Empty = hidden.
		// Given by Ali Ahmad, 12 Dec 2026.
		'pc'       => array(
			__( 'Computer', 'computingskill' )  => 'Dell Vostro',
			__( 'Processor', 'computingskill' ) => __( 'Intel Core i7, 7th generation', 'computingskill' ),
			__( 'Graphics card', 'computingskill' ) => 'AMD Radeon R7 250, 2GB DDR3',
			__( 'Memory', 'computingskill' )    => '16GB RAM',
			__( 'Boot drive', 'computingskill' ) => '256GB SSD',
			__( 'Storage', 'computingskill' )   => __( '2TB external hard drive', 'computingskill' ),
		),
	);
}

/** URL of the author photo in the theme, or '' when there is none. */
function cs_site_author_photo() {
	foreach ( array( 'webp', 'jpg', 'png' ) as $ext ) {
		$rel = 'assets/img/author/ali-ahmad.' . $ext;
		if ( file_exists( CS_THEME_DIR . '/' . $rel ) ) {
			return get_template_directory_uri() . '/' . $rel;
		}
	}
	return '';
}

/**
 * schema.org Person node for the author. worksFor points at the publisher
 * Organization node when its @id is known.
 */
function cs_site_author_schema_node( $publisher_id = '' ) {
	$author = cs_site_author();
	$node   = array(
		'@type'    => 'Person',
		'@id'      => $author['id'],
		'name'     => $author['name'],
		'url'      => $author['url'],
		'jobTitle' => $author['role'],
	);
	if ( ! empty( $author['profiles'] ) ) {
		$node['sameAs'] = array_values( $author['profiles'] );
	}
	if ( ! empty( $author['image'] ) ) {
		$node['image'] = $author['image'];
	}
	if ( '' !== $publisher_id ) {
		$node['worksFor'] = array( '@id' => $publisher_id );
	}
	if ( ! empty( $author['bio'] ) ) {
		$node['description'] = wp_strip_all_tags( implode( ' ', $author['bio'] ) );
	}
	return $node;
}

/**
 * Adds a "Who runs Computing Skill" section to About Us, just above its
 * "Related Pages" heading (falling back to above the FAQ, then the end).
 * The page body lives in the database, so this is done as a content filter,
 * the same way inc/bottleneck.php corrects the Methodology page.
 */
function cs_about_author_section( $content ) {
	if ( ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() || 'about-us' !== get_post_field( 'post_name' ) ) {
		return $content;
	}
	if ( false !== strpos( $content, 'id="who-runs-computing-skill"' ) ) {
		return $content;
	}

	$author = cs_site_author();

	$html  = '<h2 id="who-runs-computing-skill">' . esc_html__( 'Who Runs Computing Skill', 'computingskill' ) . '</h2>';
	$html .= '<p>' . sprintf(
		/* translators: 1: author name (bold), 2: author role, lowercase, 3: author name */
		esc_html__( 'Computing Skill is an independent site run by %1$s, its %2$s. The “By %3$s” line at the top of each page links to the %4$s.', 'computingskill' ),
		'<strong>' . esc_html( $author['name'] ) . '</strong>',
		esc_html( strtolower( $author['role'] ) ),
		esc_html( $author['name'] ),
		'<a href="' . esc_url( $author['url'] ) . '">' . esc_html__( 'author page', 'computingskill' ) . '</a>'
	) . '</p>';
	foreach ( $author['bio'] as $line ) {
		$html .= '<p>' . esc_html( $line ) . '</p>';
	}
	if ( ! empty( $author['profiles'] ) ) {
		$links = array();
		foreach ( $author['profiles'] as $label => $url ) {
			$links[] = '<a href="' . esc_url( $url ) . '" rel="me noopener" target="_blank">' . esc_html( $label ) . '</a>';
		}
		$html .= '<p>' . sprintf(
			/* translators: 1: author name, 2: profile link(s) */
			esc_html__( 'Find %1$s on %2$s.', 'computingskill' ),
			esc_html( $author['name'] ),
			implode( ', ', $links )
		) . '</p>';
	}
	// P2: how the numbers are checked, in short (same points as the author page).
	$html .= '<p>' . sprintf(
		/* translators: %s: Methodology link */
		esc_html__( 'How pages are checked: hardware specs link to the manufacturer, game requirements link to the publisher, CPU and GPU performance comes from the site’s index of published review averages, and every formula is written out on the %s page. A page’s “Last updated” date changes only when its content does.', 'computingskill' ),
		'<a href="' . esc_url( home_url( '/methodology/' ) ) . '">' . esc_html__( 'Methodology', 'computingskill' ) . '</a>'
	) . '</p>';
	$html .= '<p>' . sprintf(
		/* translators: %s: contact page link */
		esc_html__( 'Everything described on this page, from estimates instead of benchmark claims to correcting errors once they are confirmed, applies to what is published here. Spotted a mistake? Send it through the %s page.', 'computingskill' ),
		'<a href="' . esc_url( home_url( '/contact/' ) ) . '">' . esc_html__( 'Contact', 'computingskill' ) . '</a>'
	) . '</p>';

	// Before the "Related Pages" heading (any inner markup), else before the
	// FAQ shortcode, else at the end.
	$patterns = array(
		'#<h([2-3])\b[^>]*>(?:(?!</h\1>).)*?Related\s+Pages(?:(?!</h\1>).)*?</h\1>#is',
		'#(?:<!-- wp:heading[^>]*-->\s*)?<h([2-3])\b[^>]*>(?:(?!</h\1>).)*?Frequently\s+Asked\s+Questions(?:(?!</h\1>).)*?</h\1>#is',
		'#\[cs_faq\b#',
	);
	foreach ( $patterns as $pattern ) {
		if ( preg_match( $pattern, $content, $m, PREG_OFFSET_CAPTURE ) ) {
			return substr_replace( $content, $html, $m[0][1], 0 );
		}
	}
	return $content . $html;
}
add_filter( 'the_content', 'cs_about_author_section', 9 );
