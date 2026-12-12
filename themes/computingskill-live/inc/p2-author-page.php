<?php
/**
 * P2 (12 Dec 2026 audit, EEAT-01 + EEAT-02): the author page and honest dates.
 *
 * Author page: /author/ali-ahmad/. A normal WordPress page (slug
 * "ali-ahmad", content [cs_author_profile], Guide template) created once,
 * served at /author/ali-ahmad/:
 *  - parse_request maps the path /author/ali-ahmad/ to the page, so it
 *    works whatever the WordPress author base or the Edit Author Slug
 *    plugin does with real author archives;
 *  - page_link makes get_permalink() (canonical, sitemap, breadcrumbs,
 *    schema) return /author/ali-ahmad/;
 *  - /ali-ahmad/ 301s to it, and so does any real author archive
 *    (inc/redirects.php).
 * It is a page, not an R1 template post type, so it is indexable and in
 * the Rank Math page sitemap. A page an editor deletes is not recreated.
 *
 * Every fact on the page comes from cs_site_author() (inc/author.php):
 * only what Ali Ahmad has given. Photo, PC spec and extra profiles show
 * up as soon as they are filled in there; nothing is shown in their place.
 *
 * Dates: CS_P2_DATES_REV gives the pages that batch 1 and batch 2
 * (4 Dec 2026, theme 1.0.69/1.0.70) changed the date of that deploy,
 * where they still carry an older one. cs_set_page_modified() only moves
 * a date forward, so pages P1 re-dated on 12 Dec keep that date.
 *
 * @package ComputingSkill
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Bump when the author page text or its links change (purges cache). */
if ( ! defined( 'CS_P2_AUTHOR_REV' ) ) {
	define( 'CS_P2_AUTHOR_REV', '2026-12-12-p2b' ); // p2b: + graphics card, Facebook
}
/** Bump only with a change to cs_p2_batch_dated_pages(). */
if ( ! defined( 'CS_P2_DATES_REV' ) ) {
	define( 'CS_P2_DATES_REV', '2026-12-12-p2' );
}

/** Slug of the WordPress page that holds the profile. */
function cs_author_page_slug() {
	return 'ali-ahmad';
}

/** Public path of the author page, without slashes. */
function cs_author_page_path() {
	return 'author/ali-ahmad';
}

/** Public URL of the author page. */
function cs_author_page_url() {
	return home_url( '/' . cs_author_page_path() . '/' );
}

/** ID of the author page, 0 when it does not exist (yet). */
function cs_author_page_id() {
	static $id = null;
	if ( null === $id ) {
		$page = get_page_by_path( cs_author_page_slug() );
		$id   = ( $page && 'publish' === $page->post_status ) ? (int) $page->ID : 0;
	}
	return $id;
}

/** True on the author page itself. */
function cs_is_author_page() {
	$id = cs_author_page_id();
	return $id && is_page( $id );
}

/* ------------------------------------------------------------------ */
/* Page creation and URL                                               */
/* ------------------------------------------------------------------ */

function cs_author_page_create() {
	if ( wp_installing() || get_option( 'cs_author_page_created' ) ) {
		return;
	}
	if ( ! add_option( 'cs_author_page_lock', time(), '', 'no' ) ) {
		if ( time() - (int) get_option( 'cs_author_page_lock' ) > 300 ) {
			delete_option( 'cs_author_page_lock' );
		}
		return;
	}
	if ( ! get_page_by_path( cs_author_page_slug() ) ) {
		$ref = get_page_by_path( 'about-us' );
		$id  = wp_insert_post( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_name'      => cs_author_page_slug(),
			'post_title'     => cs_site_author()['name'],
			'post_author'    => $ref ? (int) $ref->post_author : 0,
			'post_content'   => '[cs_author_profile]',
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		), true );
		if ( is_wp_error( $id ) ) {
			delete_option( 'cs_author_page_lock' );
			return;
		}
		update_post_meta( $id, '_wp_page_template', 'page-templates/template-guide.php' );
	}
	update_option( 'cs_author_page_created', 1, true );
	delete_option( 'cs_author_page_lock' );
}
add_action( 'init', 'cs_author_page_create', 35 );

/**
 * /author/ali-ahmad/ -> the page. Runs after WordPress matched the
 * request, so it wins over the author-archive rule.
 *
 * @param WP $wp Current request.
 */
function cs_author_page_parse_request( $wp ) {
	if ( trim( (string) $wp->request, '/' ) !== cs_author_page_path() ) {
		return;
	}
	$id = cs_author_page_id();
	if ( ! $id ) {
		return;
	}
	$keep = array();
	foreach ( array( 'preview', 'preview_id', 'preview_nonce' ) as $key ) {
		if ( isset( $wp->query_vars[ $key ] ) ) {
			$keep[ $key ] = $wp->query_vars[ $key ];
		}
	}
	$wp->query_vars = array_merge( array( 'page_id' => $id ), $keep );
}
add_action( 'parse_request', 'cs_author_page_parse_request', 20 );

/** get_permalink() of the page = /author/ali-ahmad/. */
function cs_author_page_link( $link, $post_id ) {
	if ( (int) $post_id && (int) $post_id === cs_author_page_id() ) {
		return cs_author_page_url();
	}
	return $link;
}
add_filter( 'page_link', 'cs_author_page_link', 10, 2 );

/** The page's own slug URL (/ali-ahmad/) 301s to /author/ali-ahmad/. */
function cs_author_page_redirect_slug() {
	if ( ! cs_is_author_page() || is_preview() ) {
		return;
	}
	global $wp;
	if ( trim( (string) $wp->request, '/' ) === cs_author_page_path() ) {
		return;
	}
	wp_safe_redirect( cs_author_page_url(), 301 );
	exit;
}
add_action( 'template_redirect', 'cs_author_page_redirect_slug', 4 );

/** Author page: no "Related" context box, short description. */
function cs_author_page_description( $desc ) {
	if ( ! cs_is_author_page() ) {
		return $desc;
	}
	$author = cs_site_author();
	return sprintf(
		/* translators: 1: author name, 2: role */
		__( '%1$s, %2$s of Computing Skill: background, why the site exists, how its calculators and guides are checked, and how to get in touch.', 'computingskill' ),
		$author['name'],
		strtolower( $author['role'] )
	);
}
add_filter( 'rank_math/frontend/description', 'cs_author_page_description', 30 );

/* ------------------------------------------------------------------ */
/* Profile                                                             */
/* ------------------------------------------------------------------ */

/** Photo URL, or '' when no photo has been added. */
function cs_author_photo_url() {
	$author = cs_site_author();
	return isset( $author['image'] ) ? (string) $author['image'] : '';
}

/** [cs_author_profile]: the author page body. */
function cs_author_profile_shortcode() {
	$author = cs_site_author();
	$page   = function ( $slug ) {
		$p = get_page_by_path( $slug );
		return ( $p && 'publish' === $p->post_status ) ? get_permalink( $p ) : home_url( '/' . $slug . '/' );
	};
	$photo  = cs_author_photo_url();

	$html = '<div class="cs-author-card">';
	if ( $photo ) {
		$html .= '<img class="cs-author-photo" src="' . esc_url( $photo ) . '" alt="' . esc_attr( $author['name'] ) . '" width="160" height="160" loading="eager" decoding="async">';
	}
	$html .= '<div class="cs-author-card-text">';
	$html .= '<p class="cs-author-name"><strong>' . esc_html( $author['name'] ) . '</strong></p>';
	$html .= '<p class="cs-author-role">' . esc_html( sprintf(
		/* translators: %s: role */
		__( '%s, Computing Skill', 'computingskill' ),
		$author['role']
	) ) . '</p>';
	if ( ! empty( $author['profiles'] ) ) {
		$links = array();
		foreach ( $author['profiles'] as $label => $url ) {
			$links[] = '<a href="' . esc_url( $url ) . '" rel="me noopener" target="_blank">' . esc_html( $label ) . '</a>';
		}
		$html .= '<p class="cs-author-links">' . implode( ' · ', $links ) . '</p>';
	}
	$html .= '</div></div>';

	// About.
	$html .= '<h2 id="about">' . esc_html( sprintf( /* translators: %s: author name */ __( 'About %s', 'computingskill' ), $author['name'] ) ) . '</h2>';
	foreach ( $author['bio'] as $line ) {
		$html .= '<p>' . esc_html( $line ) . '</p>';
	}

	// His own PC, only when he has given it.
	if ( ! empty( $author['pc'] ) ) {
		$html .= '<h2 id="my-pc">' . esc_html( sprintf( /* translators: %s: author name */ __( 'The PC %s uses', 'computingskill' ), $author['name'] ) ) . '</h2>';
		$html .= '<div class="cs-table-wrap"><table class="cs-author-pc"><tbody>';
		foreach ( $author['pc'] as $part => $value ) {
			$html .= '<tr><th scope="row">' . esc_html( $part ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
		}
		$html .= '</tbody></table></div>';
	}

	// What he built here.
	$html .= '<h2 id="what-i-built">' . esc_html( sprintf( /* translators: %s: author name */ __( 'What %s builds and writes here', 'computingskill' ), $author['name'] ) ) . '</h2>';
	$html .= '<p>' . esc_html( sprintf( /* translators: %s: author name */ __( '%s writes and maintains every calculator, tool and guide on Computing Skill. The most used ones:', 'computingskill' ), $author['name'] ) ) . '</p>';
	$top = array(
		'can-i-run-it'             => __( 'Can I Run It?', 'computingskill' ),
		'fps-calculator'           => __( 'FPS Calculator', 'computingskill' ),
		'pc-bottleneck-calculator' => __( 'PC Bottleneck Calculator', 'computingskill' ),
		'psu-calculator'           => __( 'PSU Calculator', 'computingskill' ),
		'pc-upgrade-calculator'    => __( 'PC Upgrade Calculator', 'computingskill' ),
		'ram-calculator'           => __( 'RAM Calculator', 'computingskill' ),
		'gpu-vram-calculator'      => __( 'GPU VRAM Calculator', 'computingskill' ),
		'gpu-tier-list'            => __( 'GPU Tier List', 'computingskill' ),
	);
	$html .= '<ul>';
	foreach ( $top as $slug => $label ) {
		if ( get_page_by_path( $slug ) ) {
			$html .= '<li><a href="' . esc_url( $page( $slug ) ) . '">' . esc_html( $label ) . '</a></li>';
		}
	}
	$html .= '</ul>';
	$hubs = array(
		'calculators'    => __( 'all calculators', 'computingskill' ),
		'computer-tools' => __( 'computer tools', 'computingskill' ),
		'guides'         => __( 'guides', 'computingskill' ),
		'comparisons'    => __( 'comparisons', 'computingskill' ),
		'blog'           => __( 'blog', 'computingskill' ),
	);
	$hub_links = array();
	foreach ( $hubs as $slug => $label ) {
		$hub_links[] = '<a href="' . esc_url( $page( $slug ) ) . '">' . esc_html( $label ) . '</a>';
	}
	$html .= '<p>' . sprintf(
		/* translators: %s: list of hub links */
		esc_html__( 'Browse the rest: %s.', 'computingskill' ),
		implode( ', ', $hub_links )
	) . '</p>';

	// How the numbers are checked (what the site really does; no lab claims).
	$html .= '<h2 id="how-i-check">' . esc_html__( 'How the numbers are checked', 'computingskill' ) . '</h2>';
	$html .= '<ul>';
	$html .= '<li>' . esc_html__( 'Hardware specs (cores, clocks, board power, VRAM) come from the manufacturer’s own pages, linked as sources on the part and comparison pages.', 'computingskill' ) . '</li>';
	$html .= '<li>' . esc_html__( 'Game requirements come from the publisher’s own listing, linked on every game page.', 'computingskill' ) . '</li>';
	$html .= '<li>' . esc_html__( 'CPU and GPU performance comes from the site’s gaming-performance index, placed from published third-party review averages. It is an estimate, not a benchmark run on this site.', 'computingskill' ) . '</li>';
	$html .= '<li>' . sprintf(
		/* translators: %s: Methodology link */
		esc_html__( 'Every formula is written out on the %s page, so any result can be worked out by hand.', 'computingskill' ),
		'<a href="' . esc_url( $page( 'methodology' ) ) . '">' . esc_html__( 'Methodology', 'computingskill' ) . '</a>'
	) . '</li>';
	$html .= '<li>' . esc_html__( 'When a page’s content changes, its “Last updated” date changes with it, and only then.', 'computingskill' ) . '</li>';
	$html .= '</ul>';
	$html .= '<p>' . sprintf(
		/* translators: 1: Editorial Policy link, 2: About Us link */
		esc_html__( 'More on the rules every page follows: %1$s and %2$s.', 'computingskill' ),
		'<a href="' . esc_url( $page( 'editorial-policy' ) ) . '">' . esc_html__( 'Editorial Policy', 'computingskill' ) . '</a>',
		'<a href="' . esc_url( $page( 'about-us' ) ) . '">' . esc_html__( 'About Us', 'computingskill' ) . '</a>'
	) . '</p>';

	// Contact.
	$html .= '<h2 id="contact">' . esc_html__( 'Contact', 'computingskill' ) . '</h2>';
	$html .= '<p>' . sprintf(
		/* translators: %s: Contact page link */
		esc_html__( 'Found a wrong number, a missing part or a broken tool? Send it through the %s page. Confirmed errors are fixed and the page is re-dated.', 'computingskill' ),
		'<a href="' . esc_url( $page( 'contact' ) ) . '">' . esc_html__( 'Contact', 'computingskill' ) . '</a>'
	) . '</p>';

	return $html;
}
add_shortcode( 'cs_author_profile', 'cs_author_profile_shortcode' );

/* ------------------------------------------------------------------ */
/* One-time jobs                                                       */
/* ------------------------------------------------------------------ */

/**
 * Pages whose visible content batch 1/2 changed on 4 Dec 2026 (theme
 * 1.0.69/1.0.70, deployed 20:33-20:50 UTC) but which still showed an
 * older "Last updated" date on 12 Dec. Game pages (batch 1 RAM/SSD text)
 * and /fps-calculator/ were already re-dated by P1, so the forward-only
 * date setter skips them. Titles alone (batch 2 /fps-calculator/) do not
 * count as a content change.
 *
 * @return array slug => post type
 */
function cs_p2_batch_dated_pages() {
	return array(
		'can-i-run-it'              => 'page', // Batch 1 scope line + FAQ, batch 2 RAM FAQ.
		'pc-upgrade-calculator'     => 'page', // Batch 2 "One change at a time" table.
		'gta-6-system-requirements' => 'page', // Batch 1 GTA V SSD/RAM cells.
		'low-gpu-usage-in-games'    => 'page', // Batch 2 RAM stutter sentence.
	);
}

function cs_p2_dates_run() {
	if ( wp_installing() || get_option( 'cs_p2_dates_rev' ) === CS_P2_DATES_REV || ! function_exists( 'cs_set_page_modified' ) ) {
		return;
	}
	if ( ! add_option( 'cs_p2_dates_lock', time(), '', 'no' ) ) {
		if ( time() - (int) get_option( 'cs_p2_dates_lock' ) > 300 ) {
			delete_option( 'cs_p2_dates_lock' );
		}
		return;
	}
	$ids = array();
	foreach ( cs_p2_batch_dated_pages() as $slug => $type ) {
		$post = get_page_by_path( $slug, OBJECT, $type );
		if ( $post && 'publish' === $post->post_status && cs_set_page_modified( $post->ID, '2026-12-04 20:50:00' ) ) {
			$ids[] = $post->ID;
		}
	}
	// About Us gained the author-page link and the "how pages are checked"
	// lines in this push: dated now.
	$about = get_page_by_path( 'about-us' );
	if ( $about && 'publish' === $about->post_status && cs_set_page_modified( $about->ID, current_time( 'mysql', true ) ) ) {
		$ids[] = $about->ID;
	}
	if ( class_exists( '\RankMath\Sitemap\Cache' ) && method_exists( '\RankMath\Sitemap\Cache', 'invalidate_storage' ) ) {
		\RankMath\Sitemap\Cache::invalidate_storage();
	}
	update_option( 'cs_p2_dates_rev', CS_P2_DATES_REV, true );
	delete_option( 'cs_p2_dates_lock' );
}
add_action( 'init', 'cs_p2_dates_run', 42 );

/**
 * Once per CS_P2_AUTHOR_REV: every byline now links to the author page, so
 * the whole page cache is purged once (no page is re-dated for a link).
 */
function cs_p2_author_rev_run() {
	if ( wp_installing() || ! get_option( 'cs_author_page_created' ) || get_option( 'cs_p2_author_rev' ) === CS_P2_AUTHOR_REV ) {
		return;
	}
	update_option( 'cs_p2_author_rev', CS_P2_AUTHOR_REV, true );
	if ( class_exists( '\RankMath\Sitemap\Cache' ) && method_exists( '\RankMath\Sitemap\Cache', 'invalidate_storage' ) ) {
		\RankMath\Sitemap\Cache::invalidate_storage();
	}
	if ( function_exists( 'cs_llms_write' ) ) {
		cs_llms_write();
	}
	do_action( 'litespeed_purge_all' );
}
add_action( 'init', 'cs_p2_author_rev_run', 43 );
