<?php
/**
 * 270 West importer. Usage:
 *   "$PHP" -c "$INI" wordpress/build/import.php --all
 *   "$PHP" -c "$INI" wordpress/build/import.php --pages --only=home
 *   "$PHP" -c "$INI" wordpress/build/import.php --refresh-resources=slug-a,slug-b   # re-seed named resources
 *   "$PHP" -c "$INI" wordpress/build/import.php --refresh-templates               # re-seed every Pro template
 *   "$PHP" -c "$INI" wordpress/build/import.php --refresh-templates=w270-single-story  # re-seed named templates only
 *   "$PHP" -c "$INI" wordpress/build/import.php --refresh-forms=checker           # re-apply a form + feed definition
 *   "$PHP" -c "$INI" wordpress/build/import.php --refresh-feeds=contact,booking    # re-apply only the Creatio feeds (forms untouched)
 */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 403 ); exit; } // never runnable over HTTP
$site = getenv( 'W270_SITE' ) ?: '/Users/Bryce/Local Sites/270-west/app/public';
define( 'WP_USE_THEMES', false );
$_SERVER['HTTP_HOST'] = getenv( 'W270_HOST' ) ?: '270-west.local';
require $site . '/wp-load.php';
wp_set_current_user( 1 );

const W270_OUT = __DIR__ . '/out';
// Source photos: the repo's img/ when running from the repo, else the theme's synced copy (server deploys).
define( 'W270_IMG', is_dir( __DIR__ . '/../../img' ) ? __DIR__ . '/../../img' : __DIR__ . '/../assets/img' );

/** Site paths per slug. Mirrors pages.py (parents before children). */
function w270_page_paths() {
	return [
		'home' => '/', 'services' => '/services/', 'claims' => '/services/claims/', 'appeals' => '/services/appeals/',
		'reassessment' => '/services/reassessment/', 'support' => '/services/support/', 'how-it-works' => '/how-it-works/',
		'about' => '/about/', 'resources' => '/resources/',
		'stories' => '/resources/stories/', 'guides' => '/resources/guides/', 'news' => '/resources/news/',
		'contact' => '/contact/', 'faq' => '/faq/', 'vac-status-checker' => '/vac-status-checker/', 'book-a-consult' => '/book-a-consult/',
		'privacy' => '/privacy/', 'terms' => '/terms/', 'accessibility' => '/accessibility/',
		'call-request-received' => '/call-request-received/', 'share-your-story' => '/share-your-story/',
		'vac-benefits-support-options' => '/vac-benefits-support-options/', 'why-270-west' => '/why-270-west/',
		'careers' => '/about/careers/',
		// Advertising landing pages: noindex, no site chrome, never linked from a menu.
		'vac-claim-help' => '/vac-claim-help/', 'vac-benefits-simplified' => '/vac-benefits-simplified/',
		'what-to-expect' => '/what-to-expect/',
		// Testimonial Campaign (Nov 2026): one landing page per ad theme.
		'vac-decision-review' => '/vac-decision-review/', 'vac-medical-documentation' => '/vac-medical-documentation/',
		'vac-benefits-where-to-start' => '/vac-benefits-where-to-start/',
		// Q2 2026 use cases: one landing page per situation.
		'vac-medical-questionnaire-specialist' => '/vac-medical-questionnaire-specialist/',
		'vac-claim-denied-missing-information' => '/vac-claim-denied-missing-information/',
		'injury-not-in-service-records-vac-claim' => '/injury-not-in-service-records-vac-claim/',
		'not-injured-enough-vac-benefits' => '/not-injured-enough-vac-benefits/', 'vac-benefits-support-choices' => '/vac-benefits-support-choices/', 'event-booking' => '/event-booking/',
		// Lead magnets (Dec 2026): a sign-up page and a thank-you page per guide.
		'vac-medical-paperwork-guide' => '/vac-medical-paperwork-guide/', 'vac-medical-paperwork-guide-sent' => '/vac-medical-paperwork-guide-sent/',
		'vac-applicant-statement-worksheet' => '/vac-applicant-statement-worksheet/', 'vac-applicant-statement-worksheet-sent' => '/vac-applicant-statement-worksheet-sent/',
	];
}

/** Slugs of the advertising landing pages, which the generator marks with "landing": true. */
function w270_landing_slugs() {
	return [ 'vac-claim-help', 'vac-benefits-simplified', 'what-to-expect',
		'vac-decision-review', 'vac-medical-documentation', 'vac-benefits-where-to-start',
		'vac-medical-questionnaire-specialist', 'vac-claim-denied-missing-information',
		'injury-not-in-service-records-vac-claim', 'not-injured-enough-vac-benefits', 'vac-benefits-support-choices',
		'event-booking',
		'vac-medical-paperwork-guide', 'vac-medical-paperwork-guide-sent', 'vac-applicant-statement-worksheet', 'vac-applicant-statement-worksheet-sent' ];
}

/**
 * The three resource archives. They stay in w270_page_paths() so menus and slug lookups resolve,
 * but they are template-driven pages created by w270_import_resources(), not generated from
 * pages.py, so the page importer has no JSON for them and must skip them.
 */
function w270_archive_slugs() {
	return [ 'stories', 'guides', 'news' ];
}

function w270_page_by_slug( $slug ) {
	$paths = w270_page_paths();
	$path  = trim( $paths[ $slug ] ?? $slug, '/' ) ?: 'home';
	$page  = get_page_by_path( $path, OBJECT, 'page' );
	return $page ?: null;
}

/** Menu definition items: [title, slug, classes, children]. */
function w270_menu_defs() {
	$services_children = [ [ 'All services', 'services', 'nav-overview' ], [ 'VAC Claims', 'claims' ], [ 'VAC Reviews &amp; Appeals', 'appeals' ], [ 'VAC Reassessments', 'reassessment' ], [ 'Ongoing Support', 'support' ] ];
	$resources_children = [ [ 'All resources', 'resources', 'nav-overview' ], [ 'Veteran Stories', 'stories' ], [ 'Guides', 'guides' ], [ 'News', 'news' ], [ 'FAQ', 'faq' ] ];
	// Guides and News are switched off for now (pages.py HIDDEN_FEATURES → w270_hidden_features).
	if ( in_array( 'library', (array) get_option( 'w270_hidden_features', [] ), true ) ) {
		$resources_children = array_values( array_filter( $resources_children, fn( $c ) => ! in_array( $c[1], [ 'guides', 'news' ], true ) ) );
	}
	$main = [
		[ 'Services', 'services', '', $services_children ],
		[ 'How It Works', 'how-it-works' ], [ 'About us', 'about' ],
		[ 'Resources', 'resources', '', $resources_children ], [ 'Contact Us', 'contact' ],
		[ 'Book a Free Call', 'book-a-consult', 'nav-cta' ],
	];
	return [
		'Primary' => [ 'location' => 'primary', 'items' => $main ],
		'Mobile'  => [ 'location' => 'mobile', 'items' => $main ],
		'Footer Explore' => [ 'location' => 'footer-explore', 'items' => [
			[ 'Services', 'services' ], [ 'How It Works', 'how-it-works' ], [ 'About us', 'about' ], [ 'Resources', 'resources' ], [ 'Contact Us', 'contact' ],
		] ],
		'Footer Services' => [ 'location' => 'footer-services', 'items' => [
			[ 'VAC Claims', 'claims' ], [ 'VAC Reviews &amp; Appeals', 'appeals' ], [ 'VAC Reassessments', 'reassessment' ], [ 'Ongoing Support', 'support' ],
		] ],
	];
}

function w270_menu_item_args( $def, $parent_id ) {
	[ $title, $slug ] = $def;
	$classes = $def[2] ?? '';
	$page    = w270_page_by_slug( $slug );
	$args    = [
		'menu-item-title'     => $title,
		'menu-item-status'    => 'publish',
		'menu-item-parent-id' => $parent_id,
		'menu-item-classes'   => $classes,
	];
	if ( $page ) {
		$args += [ 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $page->ID ];
	} else {
		$args += [ 'menu-item-type' => 'custom', 'menu-item-url' => home_url( w270_page_paths()[ $slug ] ) ];
	}
	return $args;
}

function w270_import_menus() {
	$locations = [];
	foreach ( w270_menu_defs() as $name => $menu ) {
		$existing = wp_get_nav_menu_object( $name );
		$menu_id  = $existing ? $existing->term_id : wp_create_nav_menu( $name );
		foreach ( wp_get_nav_menu_items( $menu_id ) ?: [] as $old ) { wp_delete_post( $old->ID, true ); }
		foreach ( $menu['items'] as $def ) {
			$pid = wp_update_nav_menu_item( $menu_id, 0, w270_menu_item_args( $def, 0 ) );
			foreach ( $def[3] ?? [] as $child ) { wp_update_nav_menu_item( $menu_id, 0, w270_menu_item_args( $child, $pid ) ); }
		}
		$locations[ $menu['location'] ] = $menu_id;
		echo "menu {$name}: ok\n";
	}
	set_theme_mod( 'nav_menu_locations', $locations );
}

/**
 * TranslatePress: Canadian English + Canadian French at /fr/, switched only by the footer links (no floating
 * switcher, no flags — never a US flag), Google machine translation with a daily cap, and the company name kept
 * as written. Seed-once: applied only while French is not yet configured, so wp-admin changes are kept. The
 * Google API key is never set here; the client enters it in TranslatePress → Automatic Translation.
 */
function w270_import_translatepress() {
	if ( ! class_exists( 'TRP_Translate_Press' ) ) { echo "translatepress: not active — skipped\n"; return; }
	$s = get_option( 'trp_settings', [] );
	if ( in_array( 'fr_CA', (array) ( $s['translation-languages'] ?? [] ), true ) ) { echo "translatepress: already configured, left as-is\n"; return; }
	$s = array_merge( $s, [
		'default-language' => 'en_CA', 'translation-languages' => [ 'en_CA', 'fr_CA' ], 'publish-languages' => [ 'en_CA', 'fr_CA' ],
		'url-slugs' => [ 'en_CA' => 'en', 'fr_CA' => 'fr' ], 'native_or_english_name' => 'native_name', 'trp-ls-floater' => 'no',
		'shortcode-options' => 'full-names', 'menu-options' => 'full-names', 'floater-options' => 'full-names',
	] );
	$settings = TRP_Translate_Press::get_trp_instance()->get_component( 'settings' );
	update_option( 'trp_settings', method_exists( $settings, 'sanitize_settings' ) ? $settings->sanitize_settings( $s ) : $s );
	$ls = get_option( 'trp_language_switcher_settings', [] );
	$ls['floater']['enabled'] = false;
	foreach ( [ 'floater', 'shortcode', 'menu' ] as $k ) {
		foreach ( [ 'desktop', 'mobile' ] as $d ) { $ls[ $k ]['layoutCustomizer'][ $d ]['flagIconPosition'] = 'hide'; }
	}
	update_option( 'trp_language_switcher_settings', $ls );
	$mt = array_merge( (array) get_option( 'trp_machine_translation_settings', [] ), [
		'machine-translation' => 'yes', 'translation-engine' => 'google_translate_v2', 'block-crawlers' => 'yes',
		'machine_translation_limit_enabled' => 'yes', 'machine_translation_limit' => 300000, 'machine_translation_log' => 'no',
	] );
	update_option( 'trp_machine_translation_settings', $mt );
	$adv = (array) get_option( 'trp_advanced_settings', [] );
	$adv['exclude_words_from_auto_translate'] = [ 'words' => [ '270 West Consulting', '270 West' ] ];
	update_option( 'trp_advanced_settings', $adv );
	echo "translatepress: configured en_CA + fr_CA (/fr/), footer-only switching, Google MT (key to be added in wp-admin)\n";
}

function w270_import_settings() {
	update_option( 'blogname', '270 West Consulting' );
	update_option( 'blogdescription', 'VAC Claims Support for Canadian Veterans' );
	update_option( 'permalink_structure', '/%postname%/' );
	update_option( 'elementor_disable_color_schemes', 'yes' );
	update_option( 'elementor_disable_typography_schemes', 'yes' );
	$home = w270_page_by_slug( 'home' );
	if ( $home ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home->ID );
	}
	flush_rewrite_rules();
	echo "settings: ok\n";
}

/**
 * Yoast SEO (installed Oct 2026 for Organization, Article and breadcrumb schema). Titles are plain
 * %%title%% so the page titles the build writes stand (functions.php restates the resources'
 * seo_title for Yoast); resources are Articles; the taxonomy archives, which duplicate the template
 * pages, stay out of the index, as do the landing pages and the Calendly confirmation page.
 * Idempotent, and a no-op until the deploy script has installed the plugin.
 */
function w270_import_yoast() {
	if ( ! defined( 'WPSEO_VERSION' ) ) { echo "yoast: not active — skipped\n"; return; }
	$set = [
		'company_or_person'           => 'company',
		'company_name'                => '270 West Consulting',
		'company_alternate_name'      => '270 West',
		'title-home-wpseo'            => '%%title%%',
		'title-page'                  => '%%title%%',
		'title-post'                  => '%%title%%',
		'separator'                   => 'sc-mdash',
		'title-resource'              => '%%title%% %%sep%% %%sitename%%', // stories and guides do not name the company themselves
		'schema-page-type-resource'   => 'WebPage',
		'schema-article-type-resource' => 'Article',
		'noindex-tax-resource_type'   => true,
		'noindex-tax-resource_topic'  => true,
		'noindex-tax-news_category'   => true,
	];
	$logo = w270_media_id( '270west-horizontal-dark.png' );
	if ( $logo ) {
		$set['company_logo_id'] = $logo;
		$set['company_logo']    = wp_get_attachment_url( $logo );
	}
	update_option( 'wpseo_titles', array_merge( (array) get_option( 'wpseo_titles', [] ), $set ) );
	$noindex = get_posts( [ 'post_type' => 'page', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_w270_landing' ] );
	foreach ( [ 'call-request-received', 'share-your-story' ] as $slug ) { if ( $p = w270_page_by_slug( $slug ) ) { $noindex[] = $p->ID; } }
	foreach ( $noindex as $pid ) { update_post_meta( $pid, '_yoast_wpseo_meta-robots-noindex', '1' ); }
	echo "yoast: configured (logo #{$logo}, " . count( $noindex ) . " pages noindex)\n";
}

function w270_media_id( $name ) {
	$ids = get_posts( [ 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_270w_source', 'meta_value' => $name, 'fields' => 'ids', 'numberposts' => 1 ] );
	return $ids ? (int) $ids[0] : 0;
}

function w270_import_media() {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	// Top-level photos, the community logos in img/events/ and the raster brand logo in img/brand/ (for
	// Yoast's Organization schema), matched by file name like the rest.
	foreach ( array_merge( glob( W270_IMG . '/*.{jpg,jpeg,png}', GLOB_BRACE ), glob( W270_IMG . '/events/*.{jpg,jpeg,png}', GLOB_BRACE ), glob( W270_IMG . '/brand/*.png' ) ) as $file ) {
		$name = basename( $file );
		if ( w270_media_id( $name ) ) { echo "media {$name}: exists\n"; continue; }
		$tmp = wp_tempnam( $name );
		copy( $file, $tmp );
		$id = media_handle_sideload( [ 'name' => $name, 'tmp_name' => $tmp ], 0 );
		if ( is_wp_error( $id ) ) { echo "media {$name}: ERROR " . $id->get_error_message() . "\n"; $GLOBALS['w270_failed'] = true; continue; }
		update_post_meta( $id, '_270w_source', $name );
		echo "media {$name}: #{$id}\n";
	}
}

/** Replace generator markers: __W270_ASSETS__ and __W270_FORM__ in strings, {"__media__": file} in image settings, site paths in link settings. */
function w270_resolve( array $elements, string $assets ) {
	foreach ( $elements as &$el ) {
		foreach ( $el['settings'] as $k => &$v ) {
			if ( is_string( $v ) ) {
				$v = str_replace( '__W270_ASSETS__', $assets, $v );
				$v = w270_form_shortcodes( $v );
			} elseif ( is_array( $v ) && isset( $v['__media__'] ) ) {
				$id = w270_media_id( $v['__media__'] );
				if ( ! $id ) { throw new RuntimeException( "media not imported: {$v['__media__']}" ); }
				if ( ! empty( $v['alt'] ) && ! get_post_meta( $id, '_wp_attachment_image_alt', true ) ) {
					update_post_meta( $id, '_wp_attachment_image_alt', $v['alt'] );
				}
				$v = [ 'id' => $id, 'url' => wp_get_attachment_url( $id ) ];
			} elseif ( is_array( $v ) && isset( $v['url'] ) && is_string( $v['url'] ) ) {
				// Image widgets pointed at a theme asset (the SVG brand marks) and site-relative links.
				$v['url'] = str_replace( '__W270_ASSETS__', $assets, $v['url'] );
				if ( str_starts_with( $v['url'], '/' ) ) { $v['url'] = home_url( $v['url'] ); }
			}
		}
		unset( $v );
		if ( ! empty( $el['elements'] ) ) { $el['elements'] = w270_resolve( $el['elements'], $assets ); }
	}
	return $elements;
}

function w270_import_pages( $only = null ) {
	$assets = get_stylesheet_directory_uri() . '/assets';
	foreach ( array_keys( w270_page_paths() ) as $slug ) {
		if ( $only && $only !== $slug ) { continue; }
		if ( in_array( $slug, w270_archive_slugs(), true ) ) { continue; }
		try {
			$file = W270_OUT . "/{$slug}.json";
			if ( ! file_exists( $file ) ) { throw new RuntimeException( "missing {$file} (run generate.py)" ); }
			$def = json_decode( file_get_contents( $file ), true, 512, JSON_THROW_ON_ERROR );
			$parent_id = 0;
			if ( $def['parent'] ) {
				$parent = w270_page_by_slug( $def['parent'] );
				if ( ! $parent ) { throw new RuntimeException( "parent {$def['parent']} not imported yet" ); }
				$parent_id = $parent->ID;
			}
			$existing = w270_page_by_slug( $slug );
			$post = [
				'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $def['title'], 'post_name' => $slug,
				'post_parent' => $parent_id, 'post_excerpt' => $def['excerpt'], 'post_content' => '',
			];
			$pid = $existing ? wp_update_post( $post + [ 'ID' => $existing->ID ], true ) : wp_insert_post( $post, true );
			if ( is_wp_error( $pid ) ) { throw new RuntimeException( $pid->get_error_message() ); }
			$elements = w270_resolve( $def['elements'], $assets );
			if ( function_exists( 'w270_resolve_placeholders' ) ) { $elements = w270_resolve_placeholders( $elements ); }
			update_post_meta( $pid, '_elementor_edit_mode', 'builder' );
			update_post_meta( $pid, '_elementor_template_type', 'wp-page' );
			update_post_meta( $pid, '_elementor_version', ELEMENTOR_VERSION );
			update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $elements, JSON_UNESCAPED_UNICODE ) ) );
			update_post_meta( $pid, '_elementor_page_settings', $def['page_settings'] );
			if ( ! empty( $def['landing'] ) ) {
				update_post_meta( $pid, '_w270_landing', 1 );
			} else {
				delete_post_meta( $pid, '_w270_landing' );
			}
			delete_post_meta( $pid, '_elementor_css' );
			echo "page {$slug}: #{$pid} " . get_permalink( $pid ) . "\n";
		} catch ( Throwable $e ) {
			echo "page {$slug}: ERROR " . $e->getMessage() . "\n";
			$GLOBALS['w270_failed'] = true;
		}
	}
}

function w270_import_kit() {
	$kit  = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
	$typo = fn( $id, $title, $family, $weight, $style = 'normal' ) => [
		'_id' => $id, 'title' => $title, 'typography_typography' => 'custom',
		'typography_font_family' => $family, 'typography_font_weight' => $weight, 'typography_font_style' => $style,
	];
	$kit->update_settings( [
		'system_colors' => [
			[ '_id' => 'primary', 'title' => 'Primary', 'color' => '#1A3A3F' ],
			[ '_id' => 'secondary', 'title' => 'Secondary', 'color' => '#4E757B' ],
			[ '_id' => 'text', 'title' => 'Text', 'color' => '#1A3A3F' ],
			[ '_id' => 'accent', 'title' => 'Accent', 'color' => '#A22222' ],
		],
		'custom_colors' => [
			[ '_id' => 'w270blu', 'title' => 'Pale blue', 'color' => '#A0B5C1' ],
			[ '_id' => 'w270tan', 'title' => 'Taupe', 'color' => '#ACA698' ],
			[ '_id' => 'w270snd', 'title' => 'Light warm grey', 'color' => '#DEE0DD' ],
			[ '_id' => 'w270bkg', 'title' => 'Page background', 'color' => '#F2F1EE' ],
		],
		'system_typography' => [
			$typo( 'primary', 'Primary', 'Inter Tight', '500' ),
			$typo( 'secondary', 'Secondary', 'Crimson Text', '400' ),
			$typo( 'text', 'Text', 'Inter Tight', '400' ),
			$typo( 'accent', 'Accent', 'Inter Tight', '600' ),
		],
		'custom_typography' => [ $typo( 'w270srf', 'Editorial serif italic', 'Crimson Text', '400', 'italic' ) ],
		'container_width' => [ 'unit' => 'px', 'size' => 1400, 'sizes' => [] ],
		'container_padding' => [ 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true ],
		'space_between_widgets' => [ 'unit' => 'px', 'size' => 0, 'column' => '0', 'row' => '0', 'isLinked' => true ],
	] );
	echo "kit: ok\n";
}

/** Replace __W270_MEDIA__:<file> markers with Media Library URLs. */
function w270_media_urls( $html ) {
	return preg_replace_callback( '/__W270_MEDIA__:([\w.-]+)/', function ( $m ) {
		$id = w270_media_id( $m[1] );
		if ( ! $id ) { throw new RuntimeException( "media not imported: {$m[1]}" ); }
		return wp_get_attachment_url( $id );
	}, $html );
}

/**
 * Imports the team's exported Gravity Forms and records key -> form id in the w270_form_ids
 * option. Forms that already exist are left untouched: they are the client's to edit in wp-admin,
 * unlike our generated pages, so re-running the importer must never clobber their changes.
 */
function w270_import_forms( array $refresh = [] ) {
	if ( ! class_exists( 'GFAPI' ) ) {
		echo "forms: Gravity Forms not active — skipped\n";
		return;
	}
	$export = json_decode( file_get_contents( __DIR__ . '/gravity-forms.json' ), true, 512, JSON_THROW_ON_ERROR );
	$by_title = [];
	foreach ( GFAPI::get_forms( null ) as $f ) { $by_title[ $f['title'] ] = (int) $f['id']; }
	$ids = [];
	foreach ( $export['forms'] as $key => $form ) {
		// Site addresses in notifications and confirmations (the lead magnets' PDF links and
		// thank-you redirects) are written as placeholders so one definition serves every host.
		$form  = json_decode( strtr( wp_json_encode( $form ), [
			'__W270_HOME__'  => untrailingslashit( home_url() ),
			// WP-CLI runs without HTTPS, so the theme URL takes the home URL's scheme.
			'__W270_THEME__' => untrailingslashit( set_url_scheme( get_stylesheet_directory_uri(), wp_parse_url( home_url(), PHP_URL_SCHEME ) ) ),
		] ), true );
		$title = $form['title'];
		if ( isset( $by_title[ $title ] ) ) {
			$ids[ $key ] = $by_title[ $title ];
			if ( in_array( $key, $refresh, true ) ) {
				// --refresh-forms=<key>: an explicit request to re-apply the repo's definition.
				$form['id'] = $ids[ $key ];
				$r = GFAPI::update_form( $form );
				echo is_wp_error( $r ) ? "form {$key}: ERROR " . $r->get_error_message() . "\n" : "form {$key}: #{$ids[$key]} refreshed from the repo\n";
				if ( is_wp_error( $r ) ) { $GLOBALS['w270_failed'] = true; }
				// The export carries no is_active, and update_form() reads that as inactive: an inactive
				// form answers every submission with "form not found" (the checker was dark this way).
				GFAPI::update_form_property( $ids[ $key ], 'is_active', '1' );
				continue;
			}
			echo "form {$key}: #{$ids[$key]} already present, left as-is\n";
			continue;
		}
		unset( $form['id'] );
		$id = GFAPI::add_form( $form );
		if ( is_wp_error( $id ) ) {
			echo "form {$key}: ERROR " . $id->get_error_message() . "\n";
			$GLOBALS['w270_failed'] = true;
			continue;
		}
		$ids[ $key ] = (int) $id;
		GFAPI::update_form_property( $id, 'is_active', '1' );
		echo "form {$key}: #{$id} created ({$title})\n";
	}
	update_option( 'w270_form_ids', $ids );
	w270_import_form_feeds( $refresh );
}

/**
 * Creates the Creatio webhook feeds transcribed from the production site. Like the forms
 * themselves, an existing feed with the same name is left alone — the endpoint and the Creatio
 * column mapping belong to the client, and a re-run must not overwrite a change they made.
 */
function w270_import_form_feeds( array $refresh = [] ) {
	if ( ! class_exists( 'GFAPI' ) ) { return; }
	$file = __DIR__ . '/gravity-forms-feeds.json';
	if ( ! file_exists( $file ) ) { return; }
	$export = json_decode( file_get_contents( $file ), true, 512, JSON_THROW_ON_ERROR );
	$ids    = get_option( 'w270_form_ids', [] );
	foreach ( $export['feeds'] as $key => $def ) {
		if ( empty( $ids[ $key ] ) ) {
			echo "feed {$key}: form not imported — skipped\n";
			continue;
		}
		$form_id = (int) $ids[ $key ];
		$addon   = $def['addon'];
		if ( ! in_array( $addon, array_map( fn( $a ) => $a->get_slug(), GFAddOn::get_registered_addons( true ) ), true ) ) {
			echo "feed {$key}: {$addon} not active — skipped\n";
			$GLOBALS['w270_failed'] = true;
			continue;
		}
		foreach ( GFAPI::get_feeds( null, $form_id, $addon, null ) ?: [] as $existing ) {
			if ( rgars( $existing, 'meta/feedName' ) === $def['meta']['feedName'] ) {
				if ( in_array( $key, $refresh, true ) ) {
					GFAPI::update_feed( $existing['id'], $def['meta'], $form_id );
					echo "feed {$key}: #{$existing['id']} refreshed from the repo\n";
				} else {
					echo "feed {$key}: #{$existing['id']} already present, left as-is\n";
				}
				continue 2;
			}
		}
		$id = GFAPI::add_feed( $form_id, $def['meta'], $addon );
		if ( is_wp_error( $id ) ) {
			echo "feed {$key}: ERROR " . $id->get_error_message() . "\n";
			$GLOBALS['w270_failed'] = true;
			continue;
		}
		echo "feed {$key}: #{$id} created ({$def['meta']['feedName']} -> " . wp_parse_url( $def['meta']['requestURL'], PHP_URL_HOST ) . ")\n";
	}
}

/** Replace __W270_FORM__:<key> markers with the Gravity Forms shortcode for that form. */
function w270_form_shortcodes( $html ) {
	return preg_replace_callback( '/__W270_FORM__:(\w+)/', function ( $m ) {
		$ids = get_option( 'w270_form_ids', [] );
		if ( empty( $ids[ $m[1] ] ) ) { throw new RuntimeException( "form not imported: {$m[1]} (is Gravity Forms active?)" ); }
		return '[gravityform id="' . (int) $ids[ $m[1] ] . '" title="false" description="false" ajax="true"]';
	}, $html );
}

function w270_import_resources( array $refresh = [] ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$plugin = '270west-content/270west-content.php';
	if ( ! is_plugin_active( $plugin ) ) {
		$r = activate_plugin( $plugin );
		if ( is_wp_error( $r ) ) { echo "resources: cannot activate plugin: " . $r->get_error_message() . "\n"; $GLOBALS['w270_failed'] = true; return; }
		echo "plugin 270west-content: activated\n";
	}
	if ( function_exists( 'w270c_migrate_legacy_resources' ) ) {
		$moved = w270c_migrate_legacy_resources();
		if ( $moved ) { echo "migrated {$moved} legacy resource(s) to the resource post type\n"; }
	}
	$acf = function_exists( 'update_field' );
	if ( ! $acf ) { echo "acf: missing — fields skipped (install ACF Pro and re-run --resources)\n"; }
	$seed    = json_decode( file_get_contents( __DIR__ . '/seed-resources.json' ), true, 512, JSON_THROW_ON_ERROR );
	$article = json_decode( file_get_contents( W270_OUT . '/seed-article.json' ), true, 512, JSON_THROW_ON_ERROR );

	$topics = [];
	foreach ( $seed['topics'] as $name ) {
		$t = term_exists( $name, 'resource_topic' );
		if ( ! $t ) { $t = wp_insert_term( $name, 'resource_topic' ); if ( is_wp_error( $t ) ) { throw new RuntimeException( $t->get_error_message() ); } }
		$topics[ $name ] = (int) $t['term_id'];
	}
	echo 'topics: ' . implode( ', ', array_keys( $topics ) ) . "\n";

	$ids = [];
	foreach ( $seed['resources'] as $r ) {
		try {
			$is_article = $r['slug'] === $article['slug'];
			// The one resource with real body copy takes its summary from the prototype article
			// itself, so the two cannot drift apart; the rest use the seed file.
			$summary    = ( $is_article && ! empty( $article['summary'] ) ) ? $article['summary'] : $r['summary'];
			// The seed's "type" is the sub-type, not a WP post type. Accept both the legacy
			// singular names and the plural term slugs the seed moves to in Task 6.
			$subtype    = W270C_LEGACY_SUBTYPES[ $r['type'] ] ?? $r['type'];
			// Scoped to live statuses and oldest-first: WordPress strips the __trashed suffix
			// when a post is restored, so a revived duplicate could otherwise share this slug
			// and be mistaken for the canonical row.
			$found      = get_posts( [
				'post_type'   => 'resource',
				'name'        => $r['slug'],
				'post_status' => [ 'publish', 'draft', 'pending', 'private' ],
				'numberposts' => 1,
				'orderby'     => 'ID',
				'order'       => 'ASC',
			] );
			$existing   = $found ? $found[0] : null;
			// Body copy: the prototype article for the one seeded from it, a file under build/content/
			// when the seed names one, otherwise a placeholder the editor replaces in wp-admin.
			if ( $is_article ) {
				$content = w270_media_urls( $article['content'] );
			} elseif ( ! empty( $r['content'] ) ) {
				$content = w270_media_urls( file_get_contents( __DIR__ . '/content/' . $r['content'] ) );
			} else {
				$content = '<p>Content coming soon.</p>';
			}
			if ( $existing && in_array( $r['slug'], $refresh, true ) ) {
				// --refresh-resources=<slug>: an explicit request to re-seed copy from the repo.
				// Only what the seed defines is rewritten; taxonomy, image and other fields stay.
				$ids[ $r['slug'] ] = $existing->ID;
				$u = wp_update_post( [ 'ID' => $existing->ID, 'post_title' => $r['title'], 'post_excerpt' => $summary, 'post_content' => $content ], true );
				if ( is_wp_error( $u ) ) { throw new RuntimeException( $u->get_error_message() ); }
				update_post_meta( $existing->ID, 'summary', $summary );
				update_post_meta( $existing->ID, 'seo_h1', $r['seo_h1'] ?? '' );
				update_post_meta( $existing->ID, 'seo_title', $r['seo_title'] ?? '' );
				// Stories: the card and page fields come from the seed too (quote, name, rank, number).
				foreach ( [ 'pull_quote', 'veteran_name', 'veteran_role', 'duration', 'story_number', 'video_url' ] as $k ) {
					if ( isset( $r[ $k ] ) ) { update_post_meta( $existing->ID, $k, $r[ $k ] ); }
				}
				if ( isset( $r['order'] ) ) { wp_update_post( [ 'ID' => $existing->ID, 'menu_order' => (int) $r['order'] ] ); }
				if ( ! empty( $r['image'] ) && ( $mid = w270_media_id( $r['image'] ) ) ) { set_post_thumbnail( $existing->ID, $mid ); }
				if ( $acf ) {
					update_field( 'field_270w_summary', $summary, $existing->ID );
					update_field( 'field_270w_seo_h1', $r['seo_h1'] ?? '', $existing->ID );
					update_field( 'field_270w_seo_title', $r['seo_title'] ?? '', $existing->ID );
				}
				echo "resource {$r['slug']}: #{$existing->ID} refreshed from the seed\n";
				continue;
			}
			if ( $existing ) {
				// Seed-once: resource content belongs to wp-admin from here on, so a re-run
				// must not overwrite an edit or resurrect a field value someone cleared.
				$ids[ $r['slug'] ] = $existing->ID;
				echo "resource {$r['slug']}: #{$existing->ID} already present, left as-is\n";
				continue;
			}
			$post = [
				'post_type' => 'resource', 'post_status' => $r['status'] ?? 'publish', 'post_title' => $r['title'], 'post_name' => $r['slug'],
				'post_excerpt' => $summary, 'menu_order' => (int) $r['order'],
				'post_content' => $content,
			];
			// News entries carry their own publication date; everything else uses "now".
			if ( ! empty( $r['date'] ) ) { $post['post_date'] = $r['date'] . ' 09:00:00'; }
			$pid = wp_insert_post( $post, true );
			if ( is_wp_error( $pid ) ) { throw new RuntimeException( $pid->get_error_message() ); }
			wp_set_object_terms( $pid, $subtype, 'resource_type', false );
			if ( ! empty( $r['topic'] ) ) { wp_set_object_terms( $pid, [ $topics[ $r['topic'] ] ], 'resource_topic' ); }
			if ( ! empty( $r['news_category'] ) ) { wp_set_object_terms( $pid, $r['news_category'], 'news_category', false ); }
			foreach ( [ 'pull_quote', 'veteran_name', 'veteran_role', 'duration', 'story_number', 'video_url', 'external_link' ] as $k ) {
				if ( isset( $r[ $k ] ) ) { update_post_meta( $pid, $k, $r[ $k ] ); }
			}
			if ( ! empty( $r['image'] ) && ( $mid = w270_media_id( $r['image'] ) ) ) { set_post_thumbnail( $pid, $mid ); }
			// Plain post meta first so the theme renders without ACF; update_field() below
			// overwrites these with ACF's own values (same meta keys) when the plugin is present.
			update_post_meta( $pid, 'summary', $summary );
			update_post_meta( $pid, 'featured', empty( $r['featured'] ) ? 0 : 1 );
			update_post_meta( $pid, 'seo_h1', $r['seo_h1'] ?? '' );
			update_post_meta( $pid, 'seo_title', $r['seo_title'] ?? '' );
			if ( 'guides' === $subtype ) {
				update_post_meta( $pid, 'show_toc', 1 );
				if ( $is_article ) {
					update_post_meta( $pid, 'callout', [ 'label' => $article['callout_label'], 'text' => $article['callout_text'] ] );
				}
			}
			if ( 'checklists' === $subtype && ! empty( $r['items'] ) ) {
				update_post_meta( $pid, 'items', array_map( fn( $i ) => [ 'item' => $i, 'note' => '' ], $r['items'] ) );
			}
			if ( $acf ) {
				update_field( 'field_270w_summary', $summary, $pid );
				update_field( 'field_270w_featured', empty( $r['featured'] ) ? 0 : 1, $pid );
				update_field( 'field_270w_seo_h1', $r['seo_h1'] ?? '', $pid );
				update_field( 'field_270w_seo_title', $r['seo_title'] ?? '', $pid );
				if ( 'guides' === $subtype ) {
					update_field( 'field_270w_show_toc', 1, $pid );
					if ( $is_article ) {
						update_field( 'field_270w_callout', [ 'field_270w_callout_label' => $article['callout_label'], 'field_270w_callout_text' => $article['callout_text'] ], $pid );
					}
				}
				if ( 'checklists' === $subtype && ! empty( $r['items'] ) ) {
					update_field( 'field_270w_items', array_map( fn( $i ) => [ 'field_270w_item' => $i, 'field_270w_item_note' => '' ], $r['items'] ), $pid );
				}
			}
			$ids[ $r['slug'] ] = $pid;
			echo "resource {$r['type']}/{$r['slug']}: #{$pid}\n";
		} catch ( Throwable $e ) {
			echo "resource {$r['slug']}: ERROR " . $e->getMessage() . "\n";
			$GLOBALS['w270_failed'] = true;
		}
	}
	foreach ( $seed['resources'] as $r ) {
		if ( empty( $r['related'] ) || empty( $ids[ $r['slug'] ] ) ) { continue; }
		$related = array_values( array_filter( array_map( fn( $s ) => $ids[ $s ] ?? 0, $r['related'] ) ) );
		update_post_meta( $ids[ $r['slug'] ], 'related_resources', $related );
		if ( $acf ) { update_field( 'field_270w_related', $related, $ids[ $r['slug'] ] ); }
	}

	// /resources/ renders the approved prototype hub (Stories / Guides / News previews) from its
	// generated Elementor content, like every other page. template-resources.php predates that
	// redesign and would replace the content with the older "browse by topic" archive, so the
	// override is cleared rather than assigned. The child archives at /resources/{stories,guides,news}/
	// carry the topic filtering, and the CPT singles keep their own single-*.php templates.
	$page = w270_page_by_slug( 'resources' );
	if ( $page ) {
		delete_post_meta( $page->ID, '_wp_page_template' );
		echo "resources page: prototype hub content\n";
	}
	// Legacy clean-up: the article used to be generated as a page before it became a resource.
	$old = get_page_by_path( 'resources/vac-benefits-programs-guide', OBJECT, 'page' );
	if ( $old ) { wp_trash_post( $old->ID ); echo "old article page #{$old->ID}: trashed\n"; }

	// The three archives are template-driven pages. Created once, then left to wp-admin like
	// every other piece of resource content. The hero copy is the prototype's (guides.html,
	// stories.html, news.html): the H1 is the SEO heading, the lead is the marketing line.
	$archives = [
		'stories' => [ 'Veteran Stories', 'resources/stories', [ 'stories' ], 'stories', 'none', [
			'hero_h1'   => 'Canadian veteran stories about the VAC claims process',
			'hero_lead' => 'Real veterans. Real stories.',
			'hero_sub'  => 'Veterans share what their service meant, what brought them to the VAC process and what it was like to navigate the steps involved – from organizing appointments and information to understanding decisions and accessing help afterward. Each story is shared with permission.',
		] ],
		'guides'  => [ 'Guides', 'resources/guides', [ 'guides', 'checklists', 'explainers' ], 'library', 'topic', [
			'hero_h1'   => 'VAC guides and checklists for Canadian veterans',
			'hero_lead' => 'Know what VAC needs before you apply.',
			'hero_sub'  => 'Free explainers and checklists on Veterans Affairs Canada programs, paperwork and timelines, whether you work with us or not.',
		] ],
		'news'    => [ 'News', 'resources/news', [ 'news' ], 'news', 'news_category', [
			'hero_h1'   => '270 West news and updates for Canadian veterans',
			'hero_lead' => "What we are working on.",
			'hero_sub'  => "Where you will find us, new guides as they are published, and updates from the team.",
		] ],
	];
	$parent = w270_page_by_slug( 'resources' );
	foreach ( $archives as $slug => [ $title, $path, $types, $layout, $filter, $hero ] ) {
		$page = get_page_by_path( $path, OBJECT, 'page' );
		if ( ! $page ) {
			$pid = wp_insert_post( [
				'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title,
				'post_name' => $slug, 'post_parent' => $parent ? $parent->ID : 0,
			], true );
			if ( is_wp_error( $pid ) ) { echo "archive {$slug}: ERROR " . $pid->get_error_message() . "\n"; $GLOBALS['w270_failed'] = true; continue; }
			echo "archive {$slug}: #{$pid} created\n";
		} else {
			$pid = $page->ID;
			echo "archive {$slug}: #{$pid} already present, settings refreshed\n";
		}
		// Hero copy is content: seed it only where the field is empty, so an edit made in
		// wp-admin is never overwritten, while a page that predates these fields gets a real H1
		// instead of falling back to its SEO title.
		foreach ( $hero as $key => $value ) {
			if ( '' === (string) get_post_meta( $pid, $key, true ) ) { update_post_meta( $pid, $key, $value ); }
		}
		update_post_meta( $pid, 'archive_types', $types );
		update_post_meta( $pid, 'archive_layout', $layout );
		update_post_meta( $pid, 'archive_filter', $filter );
		$page_file = W270_OUT . "/archive-{$slug}.json";
		if ( class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) && file_exists( $page_file ) ) {
			// With Pro the archive is an Elementor page: hero text, Taxonomy Filter and a Loop Grid
			// over the sub-types, editable in wp-admin. Seeded once (or with --refresh-templates).
			$already = get_post_meta( $pid, '_elementor_data', true );
			if ( $already && empty( $GLOBALS['w270_refresh_templates'] ) ) {
				echo "archive {$slug}: Elementor content left as-is\n";
			} else {
				$def = json_decode( file_get_contents( $page_file ), true, 512, JSON_THROW_ON_ERROR );
				$elements = w270_resolve_placeholders( w270_resolve( $def['elements'], get_stylesheet_directory_uri() . '/assets' ) );
				update_post_meta( $pid, '_elementor_edit_mode', 'builder' );
				update_post_meta( $pid, '_elementor_template_type', 'wp-page' );
				update_post_meta( $pid, '_elementor_version', ELEMENTOR_VERSION );
				update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $elements, JSON_UNESCAPED_UNICODE ) ) );
				update_post_meta( $pid, '_elementor_page_settings', [ 'hide_title' => 'yes' ] );
				delete_post_meta( $pid, '_elementor_css' );
				delete_post_meta( $pid, '_wp_page_template' );
				echo "archive {$slug}: Elementor content seeded (Loop Grid)\n";
			}
		} else {
			// Without Pro the PHP template lists the sub-types.
			update_post_meta( $pid, '_wp_page_template', 'template-resource-archive.php' );
			delete_post_meta( $pid, '_elementor_data' );
			delete_post_meta( $pid, '_elementor_edit_mode' );
		}
	}

	// ACF Local JSON groups are invisible in the Field Groups list until they exist in the
	// database; without this they sit under "Sync available" and look like nothing was installed.
	// The presence test queries the database directly: acf_get_field_group() answers from Local
	// JSON first and reports ID 0 even when a row exists, which would re-import on every deploy.
	if ( function_exists( 'acf_get_local_json_files' ) && function_exists( 'acf_import_field_group' ) ) {
		$synced = 0;
		foreach ( acf_get_local_json_files() as $key => $file ) {
			$group = json_decode( file_get_contents( $file ), true );
			if ( ! $group ) { continue; }
			$in_db = get_posts( [ 'post_type' => 'acf-field-group', 'name' => $key, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ] );
			if ( $in_db ) {
				// Present already: re-import only when the JSON is newer than the stored copy (the
				// same test ACF's own "Sync available" uses), so field-group edits ship with a deploy.
				$stored = (int) get_post_meta( $in_db[0], '_acf_modified', true ) ?: (int) strtotime( get_post_field( 'post_modified_gmt', $in_db[0] ) );
				if ( (int) ( $group['modified'] ?? 0 ) <= $stored ) { continue; }
				$group['ID'] = $in_db[0];
			}
			acf_import_field_group( $group );
			$synced++;
		}
		if ( $synced ) { echo "acf: synced {$synced} field group(s) into the database\n"; }
	}

	flush_rewrite_rules();
}

/**
 * Elementor Pro Theme Builder templates (header, footer), generated from the prototype's chrome.
 * Seed-once like resources: created if absent, then owned by wp-admin. --refresh-templates
 * (deploy: W270_SG_REFRESH_TEMPLATES=1) re-seeds them from the repo.
 */
/** Template post ID by slug, for __W270_TPL__ placeholders (loop grids name their loop item). */
function w270_template_id( $slug ) {
	$found = get_posts( [ 'post_type' => 'elementor_library', 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ] );
	return $found ? (int) $found[0] : 0;
}

/** Resolves __W270_TPL__:<slug> and __W270_TERM__:<taxonomy>:<slug> placeholders anywhere in element settings. */
function w270_resolve_placeholders( $value ) {
	if ( is_array( $value ) ) { return array_map( 'w270_resolve_placeholders', $value ); }
	if ( is_string( $value ) && str_starts_with( $value, '__W270_TPL__:' ) ) {
		$id = w270_template_id( substr( $value, 13 ) );
		if ( ! $id ) { throw new RuntimeException( "template placeholder {$value} did not resolve" ); }
		return (string) $id;
	}
	if ( is_string( $value ) && str_starts_with( $value, '__W270_TERM__:' ) ) {
		[ $tax, $slug ] = explode( ':', substr( $value, 14 ), 2 );
		$term = get_term_by( 'slug', $slug, $tax );
		if ( ! $term ) { throw new RuntimeException( "term placeholder {$value} did not resolve" ); }
		return (string) $term->term_id;
	}
	return $value;
}

function w270_import_templates( $refresh = false ) {
	if ( ! class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) { echo "templates: Elementor Pro not active, skipped\n"; return; }
	$source  = \Elementor\Plugin::$instance->templates_manager->get_source( 'local' );
	$manager = \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager();
	$assets  = get_stylesheet_directory_uri() . '/assets';
	// Loop items first: singles and archives refer to them by slug.
	$files = glob( W270_OUT . '/tpl-*.json' );
	usort( $files, fn( $a, $b ) => strcmp( ( str_contains( $a, 'tpl-w270-card' ) ? '0' : '1' ) . $a, ( str_contains( $b, 'tpl-w270-card' ) ? '0' : '1' ) . $b ) );
	foreach ( $files as $file ) {
		try {
			$def      = json_decode( file_get_contents( $file ), true, 512, JSON_THROW_ON_ERROR );
			$found    = get_posts( [ 'post_type' => 'elementor_library', 'name' => $def['slug'], 'post_status' => 'any', 'numberposts' => 1 ] );
			$existing = $found ? $found[0] : null;
			// $refresh: true re-seeds every template; an array names the ones to re-seed (header/footer stay).
			$again = true === $refresh || ( is_array( $refresh ) && in_array( $def['slug'], $refresh, true ) );
			if ( $existing && ! $again ) { echo "template {$def['slug']}: #{$existing->ID} already present, left as-is\n"; continue; }
			$elements = w270_resolve_placeholders( w270_resolve( $def['elements'], $assets ) );
			if ( $existing ) {
				$id = $existing->ID;
				$r  = $source->update_item( [ 'id' => $id, 'title' => $def['title'], 'content' => $elements ] );
			} else {
				$r  = $source->save_item( [ 'title' => $def['title'], 'type' => $def['type'], 'content' => $elements, 'page_settings' => [] ] );
				$id = $r;
			}
			if ( is_wp_error( $r ) ) { throw new RuntimeException( $r->get_error_message() ); }
			if ( ! $existing ) { wp_update_post( [ 'ID' => $id, 'post_name' => $def['slug'] ] ); }
			// Display conditions: everywhere, except the advertising landing pages, which carry
			// their own header and footer inside the page.
			$conditions = [];
			foreach ( $def['conditions'] as $c ) {
				// 'in_resource_type:stories' → the term ID Pro's In-Taxonomy condition wants.
				$parts = array_pad( explode( '/', $c ), 4, '' );
				if ( str_contains( $parts[2], ':' ) ) {
					[ $sub, $slug ] = explode( ':', $parts[2], 2 );
					$term = get_term_by( 'slug', $slug, substr( $sub, 3 ) );
					if ( ! $term ) { throw new RuntimeException( "condition {$c}: no term {$slug}" ); }
					$parts[2] = $sub;
					$parts[3] = (string) $term->term_id;
				}
				$conditions[] = $parts;
			}
			if ( ! empty( $def['exclude_landing'] ) ) {
				foreach ( w270_landing_slugs() as $slug ) {
					$p = w270_page_by_slug( $slug );
					if ( $p ) { $conditions[] = [ 'exclude', 'singular', 'page', (string) $p->ID ]; }
				}
			}
			if ( 'loop-item' !== $def['type'] ) { $manager->save_conditions( $id, $conditions ); }
			delete_post_meta( $id, '_elementor_css' );
			echo "template {$def['slug']}: #{$id} " . ( $existing ? 'refreshed' : 'created' ) . ' (' . count( $conditions ) . " conditions)\n";
		} catch ( Throwable $e ) {
			echo 'template ' . basename( $file ) . ': ERROR ' . $e->getMessage() . "\n";
			$GLOBALS['w270_failed'] = true;
		}
	}
}

/** Re-saves the header/footer display conditions (structure, not content): landing-page exclusions need page IDs. */
function w270_refresh_chrome_conditions() {
	if ( ! class_exists( '\\ElementorPro\\Modules\\ThemeBuilder\\Module' ) ) { return; }
	$manager = \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager();
	foreach ( [ 'w270-header', 'w270-footer' ] as $slug ) {
		$id = w270_template_id( $slug );
		if ( ! $id ) { continue; }
		$conditions = [ [ 'include', 'general', '', '' ] ];
		foreach ( w270_landing_slugs() as $lp ) {
			$p = w270_page_by_slug( $lp );
			if ( $p ) { $conditions[] = [ 'exclude', 'singular', 'page', (string) $p->ID ]; }
		}
		$manager->save_conditions( $id, $conditions );
	}
	echo "templates: header/footer conditions refreshed\n";
}

function w270_main( $argv ) {
	$flags = array_fill_keys( array_map( fn( $a ) => explode( '=', ltrim( $a, '-' ) )[0], array_slice( $argv, 1 ) ), true );
	$only  = null;
	$refresh = [];
	$refresh_forms = [];
	$refresh_feeds = [];
	$refresh_tpl = null;
	foreach ( $argv as $a ) {
		if ( str_starts_with( $a, '--only=' ) ) { $only = substr( $a, 7 ); }
		if ( str_starts_with( $a, '--refresh-resources=' ) ) { $refresh = array_filter( explode( ',', substr( $a, 20 ) ) ); }
		if ( str_starts_with( $a, '--refresh-forms=' ) ) { $refresh_forms = array_filter( explode( ',', substr( $a, 16 ) ) ); }
		if ( str_starts_with( $a, '--refresh-feeds=' ) ) { $refresh_feeds = array_filter( explode( ',', substr( $a, 16 ) ) ); }
		if ( str_starts_with( $a, '--refresh-templates=' ) ) { $refresh_tpl = array_values( array_filter( explode( ',', substr( $a, 20 ) ) ) ); }
	}
	$all = isset( $flags['all'] );
	// Sections switched off in pages.py (generate.py writes out/features.json); read before pages and menus.
	if ( file_exists( W270_OUT . '/features.json' ) ) {
		$hidden = (array) ( json_decode( (string) file_get_contents( W270_OUT . '/features.json' ), true )['hidden'] ?? [] );
		update_option( 'w270_hidden_features', array_values( $hidden ) );
		echo 'hidden features: ' . ( $hidden ? implode( ', ', $hidden ) : 'none' ) . "\n";
	}
	if ( $all || isset( $flags['media'] ) ) { function_exists( 'w270_import_media' ) && w270_import_media(); }
	if ( $all || isset( $flags['forms'] ) || $refresh_forms ) { w270_import_forms( $refresh_forms ); }
	// --refresh-feeds=<key,…>: re-apply those Creatio webhook feeds from the repo (e.g. a changed Creatio
	// event type) without re-applying the forms themselves, which wp-admin may have edited since.
	if ( $refresh_feeds && ! $refresh_forms ) { w270_import_form_feeds( $refresh_feeds ); }
	// Templates before pages: the Resources hub's Loop Grids name their loop-item templates.
	// --refresh-templates re-seeds all templates (and the archive pages); --refresh-templates=a,b only those.
	$tpl_refresh = $refresh_tpl ?? isset( $flags['refresh-templates'] );
	$GLOBALS['w270_refresh_templates'] = true === $tpl_refresh;
	if ( $all || isset( $flags['templates'] ) || isset( $flags['refresh-templates'] ) ) { w270_import_templates( $tpl_refresh ); }
	if ( $all || isset( $flags['pages'] ) ) { function_exists( 'w270_import_pages' ) && w270_import_pages( $only ); }
	if ( $all || isset( $flags['menus'] ) ) { w270_import_menus(); }
	if ( $all || isset( $flags['resources'] ) || $refresh || isset( $flags['refresh-templates'] ) ) { w270_import_resources( $refresh ); }
	// The header/footer exclude the landing pages by ID, which only exist once pages are imported.
	// --chrome alone re-applies just these exclusions, e.g. after seeding a new landing page with --pages --only=<slug>.
	if ( $all || isset( $flags['templates'] ) || isset( $flags['refresh-templates'] ) || isset( $flags['chrome'] ) ) { w270_refresh_chrome_conditions(); }
	if ( $all || isset( $flags['kit'] ) ) { function_exists( 'w270_import_kit' ) && w270_import_kit(); }
	if ( $all || isset( $flags['settings'] ) ) { w270_import_settings(); }
	if ( $all || isset( $flags['settings'] ) ) { w270_import_translatepress(); }
	if ( $all || isset( $flags['settings'] ) ) { w270_import_yoast(); }
	if ( class_exists( '\Elementor\Plugin' ) ) { \Elementor\Plugin::$instance->files_manager->clear_cache(); }
	if ( ! empty( $GLOBALS['w270_failed'] ) ) { fwrite( STDERR, "IMPORT FAILED\n" ); exit( 1 ); }
}
w270_main( $argv );
