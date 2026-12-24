<?php
/**
 * vielbunt functions.php
 *
 * Stylesheets, Fonts, Datumserkennung für Termin-Posts und
 * die dynamsichen Blöcke (Hero, Schnellzugriff, Termine, Feed).
 * Keine Shortcodes, keine rohen HTML-Blöcke im Template, das hat
 * in der ersten Version alles zerlegt.
 *
 * @package vielbunt
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_stylesheet_directory() . '/inc/frontpage.php';
require_once get_stylesheet_directory() . '/inc/meta.php';
require_once get_stylesheet_directory() . '/inc/icons.php';
require_once get_stylesheet_directory() . '/inc/seo.php';
require_once get_stylesheet_directory() . '/inc/schema.php';
require_once get_stylesheet_directory() . '/inc/archive.php';
require_once get_stylesheet_directory() . '/inc/categorize.php';
require_once get_stylesheet_directory() . '/inc/thumbnails.php';
require_once get_stylesheet_directory() . '/inc/perf.php';
require_once get_stylesheet_directory() . '/inc/embeds.php';
require_once get_stylesheet_directory() . '/inc/topic-events.php';
require_once get_stylesheet_directory() . '/inc/kalender.php';
require_once get_stylesheet_directory() . '/inc/sports.php';
require_once get_stylesheet_directory() . '/inc/angebote.php';

/* Suchmaschinen: Archive raus aus Index und Sitemap, siehe inc/seo.php */
vbarchive_setup( 'vielbunt' );
vbseo_setup( array( 'toggle' => false, 'page_excerpt' => false ) );
require_once get_stylesheet_directory() . '/inc/deploy.php';
require_once get_stylesheet_directory() . '/inc/once.php';

/* Updates direkt aus GitHub, siehe inc/deploy.php und Design > Theme-Updates */
new Vielbunt_Theme_Deploy(
	array(
		'repo'      => 'vielbunt/vielbunt.org',
		'namespace' => 'vielbunt/v1',
		'prefix'    => 'vielbunt',
		'once'      => array(
			'2026-10-fancybox'    => array( 'FancyBox-Plugin abschalten (Theme hat jetzt eine eigene Lightbox)', 'vielbunt_once_disable_fancybox' ),
			'2026-10-autoptimize' => array( 'Autoptimize: Google Fonts entfernen, kein Preconnect zu Google', 'vielbunt_once_autoptimize_no_gfonts' ),
			'2026-10-beitragsseite' => array( 'Seite "Alle Beiträge" anlegen und als Beitragsseite setzen', 'vbarchive_once_posts_page' ),
			'2026-10-startseite-statisch' => array( 'Einstellungen > Lesen: statische Startseite, damit die Beitragsseite greift', 'vbarchive_once_static_front' ),
			'2026-10-kategorien-neu'   => array( 'Kategorien aufräumen (wie geprüft) und neue Themen-Kategorien', 'vielbunt_once_categories' ),
			'2026-10-beitragsbilder'   => array( 'Beitragsbilder aus dem ersten eigenen Bild im Text setzen', 'vielbunt_once_thumbs' ),
			'2026-10-menue'            => array( 'Menü: Beitragsübersicht verlinken', 'vielbunt_once_menu' ),
			'2026-10-menue-vereinsnews' => array( 'Menü: Vereinsnews unter Neuigkeiten', 'vielbunt_once_menu_vereinsnews' ),
			'2026-10-kategorien-runde2' => array( 'Kategorien Runde 2: Termin/News getrennt, Jugend (villaQ), Politik & Gesellschaft', 'vielbunt_once_categories_2' ),
			'2026-10-kachelbilder'      => array( 'Kachelgröße 600 px (ersetzt durch WebP-Schritt)', '__return_empty_string' ),
			'2026-10-wpo-cache'         => array( 'WP-Optimize: 7 Tage Cache, nachts vorladen, keine Handy-Kopie, "Kommende Termine" cachen', 'vbperf_once_wpo_settings' ),
			'2026-10-htaccess'          => array( '.htaccess: Cache-Dauer für JavaScript, Brotli', 'vbperf_once_htaccess' ),
			'2026-10-schraegstrich-weg' => array( '.htaccess: Schrägstrich-Regel wieder raus (Kurzlinks ohne / gingen kaputt)', 'vbperf_once_drop_slash_rule' ),
			'2026-10-webp'             => array( 'Bilder als WebP neu rechnen (Zwischengrößen, Original bleibt)', 'vbperf_once_webp' ),
			'2026-10-fediverse-follower' => array( 'ActivityPub: Follower-Liste nicht mehr öffentlich', 'vielbunt_once_hide_followers' ),
		),
	)
);

/* Hülle für den einmaligen Beitragsbild-Schritt (inc/thumbnails.php) */
function vielbunt_once_thumbs() {
	return vbthumb_once_backfill( 'vielbunt' );
}

/* Stylesheets laden */
function vielbunt_enqueue_styles() {
	wp_enqueue_style(
		'twentytwentyfive-style',
		get_template_directory_uri() . '/style.css',
		array(),
		wp_get_theme( get_template() )->get( 'Version' )
	);
	wp_enqueue_style(
		'vielbunt-style',
		get_stylesheet_uri(),
		array( 'twentytwentyfive-style' ),
		wp_get_theme()->get( 'Version' )
	);
	wp_enqueue_script(
		'vielbunt-nav',
		get_stylesheet_directory_uri() . '/assets/nav.js',
		array(),
		wp_get_theme()->get( 'Version' ),
		true
	);
	/* die Lightbox (ersetzt FancyBox) kommt nur noch auf Seiten mit Bildlinks, siehe inc/perf.php */
}
add_action( 'wp_enqueue_scripts', 'vielbunt_enqueue_styles' );

/* Follower*innen-Liste des Blog-Profils nicht mehr für alle abrufbar machen,
   die Zustellung an die Follower*innen läuft davon unabhängig weiter */
function vielbunt_once_hide_followers() {
	if ( ! defined( 'ACTIVITYPUB_PLUGIN_VERSION' ) && ! class_exists( '\Activitypub\Activitypub' ) ) {
		return 'ActivityPub nicht aktiv, nichts geändert';
	}
	$before = get_option( 'activitypub_hide_social_graph', '0' );
	update_option( 'activitypub_hide_social_graph', 1 );
	return 'Follower-Liste verborgen (vorher: ' . ( $before ? 'schon verborgen' : 'öffentlich' ) . ')';
}

/* Inline Spoilers und Rapidmail brauchen jQuery und laden bisher auf jeder
   Seite, gebraucht werden sie aber kaum. Wir merken uns beim Rendern, ob ein
   Spoiler oder ein Rapidmail-Formular vorkam (das Template läuft vor wp_head),
   und lassen die Dateien nur dann weg, wenn nichts davon auf der Seite ist.
   Wo ein Formular oder Spoiler steht, bleibt alles genau wie vorher. */
function vielbunt_merke_plugins( $out, $tag ) {
	if ( in_array( $tag, array( 'spoiler', 'spoilers', 'rm_form', 'rapidmail' ), true ) ) {
		$GLOBALS['vielbunt_braucht'][ 0 === strpos( $tag, 'spoiler' ) ? 'spoiler' : 'rapidmail' ] = true;
	}
	return $out;
}
add_filter( 'do_shortcode_tag', 'vielbunt_merke_plugins', 10, 2 );

function vielbunt_merke_plugin_bloecke( $html, $block ) {
	$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
	if ( 0 === strpos( $name, 'inline-spoilers/' ) || false !== strpos( $html, 'spoiler-head' ) || false !== strpos( $html, 'spoiler-wrap' ) ) {
		$GLOBALS['vielbunt_braucht']['spoiler'] = true;
	}
	// emailsys = Rapidmails Formular-Server (z. B. Popup auf /netzwerk-newsletter/), da lassen wir lieber alles drin
	if ( 0 === strpos( $name, 'rapidmail' ) || false !== stripos( $html, 'rm-form' ) || false !== stripos( $html, 'rapidmail' ) || false !== strpos( $html, 'rm_widget' ) || false !== stripos( $html, 'emailsys' ) ) {
		$GLOBALS['vielbunt_braucht']['rapidmail'] = true;
	}
	return $html;
}
add_filter( 'render_block', 'vielbunt_merke_plugin_bloecke', 10, 2 );

function vielbunt_plugin_assets_nur_wo_noetig() {
	if ( is_admin() ) {
		return;
	}
	$braucht = isset( $GLOBALS['vielbunt_braucht'] ) ? $GLOBALS['vielbunt_braucht'] : array();
	// Rapidmail als klassisches Widget (Sidebar) zählt auch, falls doch mal eins aktiv ist
	if ( is_active_widget( false, false, 'rapidmail', true ) || is_active_widget( false, false, 'rm_widget', true ) ) {
		$braucht['rapidmail'] = true;
	}
	if ( empty( $braucht['spoiler'] ) ) {
		wp_dequeue_script( 'inline-spoilers-js' );
		wp_dequeue_style( 'inline-spoilers-css' );
	}
	// Das View-Skript des Spoiler-Blocks ruft jQuery auf, sagt das WordPress aber nicht.
	// Ohne die Abhängigkeit landet es vor jQuery ("e is not a function", Spoiler gehen nicht auf).
	$s = wp_scripts();
	if ( isset( $s->registered['inline-spoilers-block-view-script'] ) && ! in_array( 'jquery-core', $s->registered['inline-spoilers-block-view-script']->deps, true ) ) {
		$s->registered['inline-spoilers-block-view-script']->deps[] = 'jquery-core';
	}
	if ( empty( $braucht['rapidmail'] ) ) {
		wp_dequeue_script( 'rapidmail-widget-js' );
		wp_dequeue_style( 'rapidmail-widget-css' );
	}
}
add_action( 'wp_enqueue_scripts', 'vielbunt_plugin_assets_nur_wo_noetig', 100 );

// Eigene Klassen auch im Editor-Canvas sichtbar machen.
function vielbunt_editor_styles() {
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
}
add_action( 'after_setup_theme', 'vielbunt_editor_styles' );

/* Cera Pro per @font-face
   Wichtig: keine Schriftdateien im Theme-Ordner (Lizenz!), die liegen
   in der Mediathek unter /wp-content/uploads/2021/01/
   enqueue_block_assets läuft im Frontend und im Editor-Iframe,
   desswegen klappt die Vorschau auch dort */
/* Teilmengen (nur lateinische Zeichen, 18 statt 53 KB je Schnitt). Liegen wie
   die Originale in uploads/2021/01, Dateinamen mit -latin / -latin-ext. Solange
   sie dort nicht liegen, bleibt alles beim Alten (Originaldateien). */
function vielbunt_font_subsets_ready() {
	static $ready = null;
	if ( null === $ready ) {
		$dir   = WP_CONTENT_DIR . '/uploads/2021/01/';
		$ready = file_exists( $dir . 'Cera-Pro-Regular-latin.woff2' ) && file_exists( $dir . 'Cera-Pro-Bold-latin.woff2' )
			&& file_exists( $dir . 'Cera-Pro-Regular-Italic-latin.woff2' ) && file_exists( $dir . 'Cera-Pro-Bold-latin-ext.woff2' );
	}
	return $ready;
}

function vielbunt_font_face_css() {
	$base = content_url( '/uploads/2021/01' );
	if ( vielbunt_font_subsets_ready() ) {
		// Bereiche wie bei Google Fonts, plus Pfeile (→), ♥ und geometrische Formen, die Cera Pro auch hat
		$ranges = array(
			'latin-ext' => 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0300-036F,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF',
			'latin'     => 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2190-2199,U+2212,U+2215,U+25A0-25FF,U+2665,U+FEFF,U+FFFD',
		);
		$faces = array(
			array( 'normal', '400', 'Cera-Pro-Regular' ),
			array( 'italic', '400', 'Cera-Pro-Regular-Italic' ),
			array( 'normal', '800', 'Cera-Pro-Bold' ),
		);
		$css = '';
		foreach ( $faces as $f ) {
			foreach ( $ranges as $sub => $range ) {
				$css .= sprintf(
					'@font-face{font-family:"Cera Pro";font-style:%1$s;font-weight:%2$s;font-display:swap;src:url("%3$s/%4$s-%5$s.woff2") format("woff2");unicode-range:%6$s;}',
					$f[0],
					$f[1],
					esc_url( $base ),
					$f[2],
					$sub,
					$range
				);
			}
		}
		return $css;
	}

	$faces = array(
		array( 'normal', '400', 'Cera-Pro-Regular' ),
		array( 'italic', '400', 'Cera-Pro-Regular-Italic' ),
		array( 'normal', '800', 'Cera-Pro-Bold' ),
		array( 'italic', '800', 'Cera-Pro-Bold-Italic' ),
	);
	$css = '';
	foreach ( $faces as $f ) {
		$css .= sprintf(
			'@font-face{font-family:"Cera Pro";font-style:%1$s;font-weight:%2$s;font-display:swap;src:url("%3$s/%4$s.woff2") format("woff2"),url("%3$s/%4$s.woff") format("woff");}',
			$f[0],
			$f[1],
			esc_url( $base ),
			$f[2]
		);
	}
	return $css;
}
function vielbunt_enqueue_fonts() {
	wp_register_style( 'vielbunt-fonts', false );
	wp_enqueue_style( 'vielbunt-fonts' );
	wp_add_inline_style( 'vielbunt-fonts', vielbunt_font_face_css() );
}
add_action( 'enqueue_block_assets', 'vielbunt_enqueue_fonts' );

/* Normal und Fett gleich mit dem HTML anfordern, nicht erst nach dem CSS */
function vielbunt_preload_fonts( $resources ) {
	if ( is_admin() || ! vielbunt_font_subsets_ready() ) {
		return $resources;
	}
	foreach ( array( 'Cera-Pro-Regular', 'Cera-Pro-Bold' ) as $name ) {
		$resources[] = array(
			'href'        => content_url( '/uploads/2021/01/' . $name . '-latin.woff2' ),
			'as'          => 'font',
			'type'        => 'font/woff2',
			'crossorigin' => 'anonymous',
		);
	}
	return $resources;
}
add_filter( 'wp_preload_resources', 'vielbunt_preload_fonts' );

/* Datum aus dem Beitragstitel parsen
   "06.06.: Museumsbesuch"    -> 6. Juni, Titel "Museumsbesuch"
   "28.05. · 19:00 treffbunt" -> 28. Mai
   "01.06.-05.06.2026 Woche"  -> Startdatum 1. Juni, letzter Tag 5. Juni
   timestamp ist immer der Start, end_timestamp der letzte Tag (bei einem
   einzelnen Termin derselbe Tag). Vorbei ist ein Termin erst nach end_timestamp. */
function vielbunt_parse_event_date( $title, $post = null ) {
	$title = trim( wp_strip_all_tags( $title ) );

	// "05.-09.10." (Zeitraum im selben Monat) -> Start 5. Oktober
	if ( preg_match( '/^\s*(\d{1,2})\.\s*[-\x{2013}]\s*\d{1,2}\.(\d{1,2})\.(\d{4}|\d{2}(?!\d))?/u', $title, $r ) ) {
		$m = array( $r[0], $r[1], $r[2], isset( $r[3] ) ? $r[3] : '' );
	} elseif ( ! preg_match( '/^\s*(\d{1,2})\.(\d{1,2})\.(?:\s*[-\x{2013}]\s*\d{1,2}\.\d{1,2}\.)?(\d{4}|\d{2}(?!\d))?/u', $title, $m ) ) {
		// "06.06.: Museumsbesuch", "28.05. · 19:00 treffbunt", "01.06.-05.06.2026 Woche", "15.08.26: villaQ"
		return null;
	}
	$day   = (int) $m[1];
	$month = (int) $m[2];
	if ( $month < 1 || $month > 12 || $day < 1 || $day > 31 ) {
		return null;
	}

	// Zeitraum ("26.10.-30.10.2026", "05.-09.10."): Tag und Monat vom letzten Tag.
	// Ein Wochenprogramm ist erst nach seinem letzten Tag vorbei, nicht schon
	// einen Tag nach dem Start.
	$end_day = $end_month = 0;
	$wraps   = false;
	if ( preg_match( '/^\s*\d{1,2}\.(?:\d{1,2}\.)?\s*[-\x{2013}]\s*(\d{1,2})\.(\d{1,2})\./u', $title, $e )
		&& $e[1] >= 1 && $e[1] <= 31 && $e[2] >= 1 && $e[2] <= 12 ) {
		$end_day   = (int) $e[1];
		$end_month = (int) $e[2];
		if ( $end_month < $month || ( $end_month === $month && $end_day < $day ) ) {
			// Ende liegt im Kalender vor dem Start: nur bei einem Jahreswechsel
			// (höchstens zwei Monate, z. B. Dezember bis Januar) glaubwürdig,
			// sonst ein Tippfehler im Titel
			if ( $end_month < $month && 12 - $month + $end_month <= 2 ) {
				$wraps = true;
			} else {
				$end_day = $end_month = 0;
			}
		}
	}

	if ( ! empty( $m[3] ) ) {
		$year = (int) $m[3];
		if ( $year < 100 ) {
			$year += 2000;
		}
		// das Jahr im Titel gehört zum letzten Datum: "29.12.-02.01.2027" fängt 2026 an
		if ( $wraps ) {
			$year--;
		}
	} else {
		// Veröffentlichungsdatum als Referenz nehmen, nicht das heutige Datum.
		// Sonst würde ein alter Post mit "22.10." vom Oktober 2025 plötzlich
		// als Oktober 2026 auftauchen sobald das datum in diesem Jahr vorbei ist.
		// Ausnahme: wenn das Datum vor der Veröffentlichung liegt (z.B. "03.01."
		// in einem Dezember-Post) dann muss es das Folgejahr sein.
		if ( $post && ! empty( $post->post_date ) ) {
			$ref_ts = strtotime( $post->post_date );
		} else {
			$ref_ts = current_time( 'timestamp' );
		}
		$year = (int) date( 'Y', $ref_ts );
		// Bei einem Zeitraum entscheidet sein letzter Tag, sonst landet ein
		// Wochenprogramm, das erst am Dienstag online geht, ausversehen im
		// nächsten Jahr.
		$try_ts = $end_day
			? mktime( 0, 0, 0, $end_month, $end_day, $year + (int) $wraps )
			: mktime( 0, 0, 0, $month, $day, $year );
		if ( $try_ts < ( $ref_ts - DAY_IN_SECONDS ) ) {
			$year++;
		}
	}

	$timestamp = mktime( 0, 0, 0, $month, $day, $year );
	if ( false === $timestamp ) {
		return null;
	}

	// letzter Tag: bei einem Zeitraum das Ende, sonst der Termin selbst
	$end_timestamp = $end_day ? max( $timestamp, mktime( 0, 0, 0, $end_month, $end_day, $year + (int) $wraps ) ) : $timestamp;

	$clean = preg_replace(
		'/^\s*\d{1,2}\.(?:\s*[-\x{2013}]\s*\d{1,2}\.)?\d{1,2}\.(?:\s*[-\x{2013}]\s*\d{1,2}\.\d{1,2}\.)?(?:\d{4}|\d{2}(?!\d))?\s*(?:[:\x{00B7}\-\x{2013}|]\s*)?/u',
		'',
		$title
	);
	$clean = preg_replace( '/^\s*\d{1,2}:\d{2}\s*(?:Uhr)?\s*(?:[:\x{00B7}\-\x{2013}|]\s*)?/u', '', $clean );

	return array(
		'timestamp'     => $timestamp,
		'end_timestamp' => $end_timestamp,
		'date_label'    => sprintf( '%02d.%02d.', $day, $month ),
		'clean_title'   => trim( $clean ),
	);
}

/* Titel-Index: nur ID, Titel und Datum der neuesten 300 Beiträge. Für die
   Datumserkennung reicht das, Inhalt, Meta und Kategorien laden wir nur für
   die Beiträge, die am Ende wirklich angezeigt werden (vielbunt_prime_posts).
   Einmal pro Seitenaufruf, Termine, Feed und "Kommende Termine" teilen sich das. */
function vielbunt_title_index( $limit = 300 ) {
	static $rows = null;
	if ( null === $rows ) {
		global $wpdb;
		$rows = $wpdb->get_results(
			"SELECT ID, post_title, post_date FROM {$wpdb->posts}
			 WHERE post_type = 'post' AND post_status = 'publish'
			 ORDER BY post_date DESC, ID DESC LIMIT 300"
		);
		$rows = is_array( $rows ) ? $rows : array();
	}
	return array_slice( $rows, 0, $limit );
}

/* die angezeigten Beiträge auf einen Rutsch laden (Inhalt, Meta, Kategorien, Beitragsbilder) */
function vielbunt_prime_posts( $ids ) {
	$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
	if ( ! $ids ) { // leeres post__in hieße "alle Beiträge"
		return;
	}
	$q = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'post__in'            => $ids,
			'orderby'             => 'post__in',
			'posts_per_page'      => count( $ids ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	update_post_thumbnail_cache( $q );
}

function vielbunt_get_sorted_posts( $event_limit = 8, $feed_limit = 6 ) {
	$events_upcoming = array();
	$events_recent   = array(); // vergangene Events der letzten 14 Tage als Reserve
	$feed            = array();
	$today           = strtotime( 'today', current_time( 'timestamp' ) );

	foreach ( vielbunt_title_index( 150 ) as $row ) {
		$parsed = vielbunt_parse_event_date( $row->post_title, $row );
		if ( $parsed ) {
			// bei einem Zeitraum (Wochenprogramm) zählt der letzte Tag, nicht der Start
			if ( $parsed['end_timestamp'] >= $today ) {
				$events_upcoming[] = array( 'id' => (int) $row->ID, 'meta' => $parsed );
			} elseif ( $parsed['end_timestamp'] >= $today - 14 * DAY_IN_SECONDS ) {
				$events_recent[] = array( 'id' => (int) $row->ID, 'meta' => $parsed );
			}
		} else {
			$feed[] = (int) $row->ID;
		}
	}

	// aufsteigend sortieren, nächstes Event zuerst
	usort(
		$events_upcoming,
		static function ( $a, $b ) {
			return $a['meta']['timestamp'] <=> $b['meta']['timestamp'];
		}
	);

	// Wir wollen immer genau 8 oder genau 4 Kacheln (volle Reihen im
	// 4-Spalten-Grid, keine angebrochene zweite Reihe). Gibt es MEHR als 4
	// zukünftige Termine, streben wir 8 an; bei 4 oder weniger zeigen wir 4.
	// Fehlende Plätze füllen wir mit den jüngsten vergangenen Terminen
	// (max. 14 Tage alt). Reicht es damit nicht für eine volle 8er-Belegung,
	// fallen wir auf 4 zurück, damit nie eine angebrochene Reihe entsteht.
	$upcoming_count = count( $events_upcoming );
	$target         = ( $upcoming_count > 4 ) ? $event_limit : 4;

	// jüngste vergangene zuerst, damit sie als Füller in der richtigen
	// Reihenfolge bereitstehen
	usort(
		$events_recent,
		static function ( $a, $b ) {
			return $b['meta']['timestamp'] <=> $a['meta']['timestamp'];
		}
	);

	if ( $upcoming_count >= $target ) {
		// genug zukünftige, einfach die ersten $target nehmen
		$events = array_slice( $events_upcoming, 0, $target );
	} else {
		// mit vergangenen auf $target auffüllen
		$needed = $target - $upcoming_count;
		$events = array_merge( $events_upcoming, array_slice( $events_recent, 0, $needed ) );

		// Reicht es nicht für volle 8 Kacheln, auf 4 zurückfallen
		if ( $event_limit === $target && count( $events ) < $target ) {
			$target = 4;
			$needed = $target - $upcoming_count;
			$events = $events_upcoming;
			if ( $needed > 0 ) {
				$events = array_merge( $events, array_slice( $events_recent, 0, $needed ) );
			}
			$events = array_slice( $events, 0, $target );
		}
	}

	// nochmal chronologisch sortieren damit Fill-Events nicht komisch reinragen
	usort(
		$events,
		static function ( $a, $b ) {
			return $a['meta']['timestamp'] <=> $b['meta']['timestamp'];
		}
	);

	// erst jetzt die echten Beiträge laden, nur die angezeigten
	$feed = array_slice( $feed, 0, $feed_limit );
	vielbunt_prime_posts( array_merge( wp_list_pluck( $events, 'id' ), $feed ) );
	foreach ( $events as $k => $e ) {
		$events[ $k ]['post'] = get_post( $e['id'] );
	}

	return array(
		'events' => array_values( array_filter( $events, static function ( $e ) { return $e['post'] instanceof WP_Post; } ) ),
		'feed'   => array_values( array_filter( array_map( 'get_post', $feed ) ) ),
	);
}

/* Alle kommenden Termine für die Ansicht "Kommende Termine" auf der
   Beitragsseite (/beitraege/?ansicht=termine). Gleiche Datumserkennung wie
   auf der Startseite, nur ohne Begrenzung auf 8 Kacheln. */
function vielbunt_upcoming_events() {
	$today  = strtotime( 'today', current_time( 'timestamp' ) );
	$events = array();
	foreach ( vielbunt_title_index( 300 ) as $row ) {
		$parsed = vielbunt_parse_event_date( $row->post_title, $row );
		if ( $parsed && $parsed['end_timestamp'] >= $today ) {
			$events[] = array( 'id' => (int) $row->ID, 'badge' => $parsed['date_label'], 'ts' => $parsed['timestamp'] );
		}
	}
	usort(
		$events,
		static function ( $a, $b ) {
			return $a['ts'] <=> $b['ts'];
		}
	);
	vielbunt_prime_posts( wp_list_pluck( $events, 'id' ) );
	$out = array();
	foreach ( $events as $e ) {
		$post = get_post( $e['id'] );
		if ( $post instanceof WP_Post ) {
			$out[] = array( 'post' => $post, 'badge' => $e['badge'], 'ts' => $e['ts'] );
		}
	}
	return $out;
}

function vielbunt_archive_views( $views ) {
	$views['termine'] = array(
		'label'    => 'Kommende Termine',
		'callback' => 'vielbunt_upcoming_events',
	);
	return $views;
}
add_filter( 'vbarchive_views', 'vielbunt_archive_views' );

/* WP-Optimize cached Adressen mit ?-Parametern sonst gar nicht, "Kommende
   Termine" wurde deshalb jedes Mal neu gebaut (1,5 bis 2 s). "ansicht" darf
   jetzt in den Cache, als eigene Datei im Ordner von /beitraege/, die beim
   Veröffentlichen und kurz nach Mitternacht mit geleert wird. Greift, sobald
   WP-Optimize seine Einstellungen neu schreibt (einmaliger Schritt oben). */
function vielbunt_wpo_ansicht( $vars ) {
	$vars[] = 'ansicht';
	return array_values( array_unique( $vars ) );
}
add_filter( 'wpo_cache_query_variables', 'vielbunt_wpo_ansicht' );

/* unbekannte Ansichten zurück auf die normale Beitragsseite, sonst könnte
   jede*r mit ?ansicht=irgendwas beliebig viele Cache-Dateien anlegen */
function vielbunt_unknown_view() {
	if ( is_home() && isset( $_GET['ansicht'] ) && ! vbarchive_current_view() ) { // phpcs:ignore WordPress.Security.NonceVerification
		$url = vbarchive_posts_page_url();
		if ( $url ) {
			wp_safe_redirect( $url, 301 );
			exit;
		}
	}
}
add_action( 'template_redirect', 'vielbunt_unknown_view' );

function vielbunt_card_color( $index ) {
	$colors = array( 'pink', 'blue', 'green', 'purple', 'orange', 'ink' );
	return $colors[ $index % count( $colors ) ];
}

/* Icon-Set als Inline-SVG, Farbe kommt von currentColor */
function vielbunt_icon( $name ) {
	$o = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">';
	$c = '</svg>';
	$paths = array(
		'community' => '<circle cx="9" cy="7" r="3"/><path d="M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/><circle cx="17.5" cy="7.5" r="2"/><path d="M21 21v-1a3 3 0 0 0-3-3"/>',
		'flag'      => '<path d="M5 21V4"/><path d="M5 4h13l-2.5 4L18 12H5"/>',
		'coffee'    => '<path d="M4 9h13v4a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4z"/><path d="M17 10h2a2 2 0 0 1 0 4h-2"/><path d="M7 3v2.5M11 3v2.5"/>',
		'run'       => '<circle cx="15" cy="5" r="2"/><path d="M9.5 8.5 14 11l1 4 3.5 2.5"/><path d="M8 21l2.5-5L8 13l-3 2"/>',
		'heart'     => '<path d="M12 20s-6.5-4-8.5-8.2A4.6 4.6 0 0 1 12 6.5a4.6 4.6 0 0 1 8.5 5.3C18.5 16 12 20 12 20z"/>',
		'smile'     => '<circle cx="12" cy="12" r="9"/><path d="M9 10h.01M15 10h.01M8.5 14.5a4 4 0 0 0 7 0"/>',
		'chat'      => '<path d="M4 5h13a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H9l-4 3v-3a2 2 0 0 1-1-2V7a2 2 0 0 1 2-2z"/>',
		'hand'      => '<path d="M8 13V6.5a1.5 1.5 0 0 1 3 0V11M11 11V5a1.5 1.5 0 0 1 3 0v6M14 11V6.5a1.5 1.5 0 0 1 3 0V14a6 6 0 0 1-6 6 6 6 0 0 1-5.2-3l-2-3.4a1.5 1.5 0 0 1 2.5-1.6L8 13"/>',
		'calendar'  => '<rect x="4" y="5" width="16" height="16"/><path d="M4 10h16M8 3v4M16 3v4"/>',
		'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
	);
	if ( 'heart-fill' === $name ) {
		return '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 20s-6.5-4-8.5-8.2A4.6 4.6 0 0 1 12 6.5a4.6 4.6 0 0 1 8.5 5.3C18.5 16 12 20 12 20z"/></svg>';
	}
	$p = isset( $paths[ $name ] ) ? $paths[ $name ] : '';
	return $o . $p . $c;
}

/* Dynamische Blöcke */

/* Hero-Standards, auch als Platzhalter in der Editor-Seitenleiste */
function vielbunt_hero_defaults() {
	return array(
		'kicker'    => apply_filters( 'vielbunt_hero_kicker', 'QUEERE COMMUNITY DARMSTADT' ),
		'title'     => apply_filters( 'vielbunt_hero_title', 'Schön, dass du da bist.' ),
		'lead'      => apply_filters( 'vielbunt_hero_lead', 'Ob Beratung, Begegnung oder einfach abhängen. Bei vielbunt ist Platz für dich. Komm vorbei im Queeren Zentrum Darmstadt.' ),
		'btn1Label' => 'Mitmachen',
		'btn1Url'   => home_url( '/mitmachen/' ),
		'btn2Label' => 'Zum Queeren Zentrum',
		'btn2Url'   => home_url( '/queeres-zentrum-darmstadt/das-queere-zentrum/' ),
	);
}

/* Hero-Foto als echtes <img> statt CSS-Hintergrund: der Browser findet es
   sofort im HTML, holt es mit hoher Priorität und sucht sich per srcset die
   passende Größe aus. Mehr als 1024 px sieht unter dem pinken Schleier eh
   niemand, und 1024 ist dieselbe Datei wie bei der Kachel. Ohne Bild oder bei
   gelöschtem Anhang bleibt es beim Verlauf wie vorher. */
function vielbunt_hero_media( $hero ) {
	$id = (int) $hero['bgId'];
	if ( ! $id && '' !== $hero['bgUrl'] ) {
		$id = (int) attachment_url_to_postid( $hero['bgUrl'] );
	}
	if ( $id ) {
		$cap = static function () {
			return 1024;
		};
		add_filter( 'max_srcset_image_width', $cap );
		$img = wp_get_attachment_image(
			$id,
			'large',
			false,
			array(
				'class'         => 'vb-hero__media',
				'alt'           => '',
				'aria-hidden'   => 'true',
				'sizes'         => '100vw',
				'loading'       => false,
				'fetchpriority' => 'high',
				'decoding'      => 'async',
			)
		);
		remove_filter( 'max_srcset_image_width', $cap );
		if ( $img ) {
			return $img;
		}
	}
	$bg    = vielbunt_frontpage_image( $hero['bgId'], $hero['bgUrl'], 'large' );
	$media = '' !== $bg ? 'url(' . esc_url( $bg ) . ')' : apply_filters( 'vielbunt_hero_media', 'linear-gradient(120deg,#2a2350,#5a2b6b)' );
	return '<div class="vb-hero__media" aria-hidden="true" style="background-image:' . esc_attr( $media ) . '"></div>';
}

/* Hero. Inhalte kommen aus der Option vielbunt_frontpage (inc/frontpage.php),
   leere Felder fallen auf die Standards oben zurück. */
function vielbunt_block_hero( $attributes = array() ) {
	$data = vielbunt_frontpage_for_render( $attributes );
	$hero = $data['hero'];
	foreach ( vielbunt_hero_defaults() as $key => $default ) {
		if ( '' === $hero[ $key ] ) {
			$hero[ $key ] = $default;
		}
	}
	$kicker = $hero['kicker'];
	$title  = $hero['title'];
	$lead   = $hero['lead'];
	$btn1_l = $hero['btn1Label'];
	$btn1_u = $hero['btn1Url'];
	$btn2_l = $hero['btn2Label'];
	$btn2_u = $hero['btn2Url'];

	$media_html = vielbunt_hero_media( $hero );

	ob_start();
	?>
	<section class="vb-hero">
		<?php echo $media_html; // phpcs:ignore WordPress.Security.EscapeOutput -- in vielbunt_hero_media() escaped ?>
		<div class="vb-bars-anim" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
		<div class="vb-hero__text">
			<?php if ( $kicker ) : ?><p class="vb-kicker"><?php echo esc_html( $kicker ); ?></p><?php endif; ?>
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php if ( $lead ) : ?><p class="vb-lead"><?php echo esc_html( $lead ); ?></p><?php endif; ?>
			<div class="vb-hero__btns">
				<a class="vb-btn-solid" href="<?php echo esc_url( $btn1_u ); ?>"><?php echo esc_html( $btn1_l ); ?> <?php echo vielbunt_icon( 'arrow' ); ?></a>
				<a class="vb-btn-ghost" href="<?php echo esc_url( $btn2_u ); ?>"><?php echo esc_html( $btn2_l ); ?></a>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/* Schnellzugriff: Farben und Icons stehen fest hier, Beschriftung, URL und
   Bild kommen pro Kachel aus der Option vielbunt_frontpage */
function vielbunt_default_tiles() {
	return array(
		array( 'Queeres Zentrum',      '/queeres-zentrum-darmstadt/das-queere-zentrum/', 'pink',   'community' ),
		array( 'Christopher Street Day', '/csd-darmstadt/',                              'green',  'flag' ),
		array( 'Treffbunt',            '/aktivitaeten/treffbunt/',                       'yellow', 'coffee' ),
		array( 'vielbunt sport*',      '/aktivitaeten/sport/',                           'blue',   'run' ),
		array( 'Refugees welcome',     '/aktivitaeten/refugees-welcome/',                'purple', 'heart' ),
		array( 'Jugendzentrum villaQ', '/aktivitaeten/villaq/',                          'orange', 'smile' ),
		array( 'Beratung',             '/queeres-zentrum-darmstadt/beratung/',           'green',  'chat' ),
		array( 'Gruppen & Events',     '/gruppen-events/',                               'pink',   'calendar' ),
	);
}

/* Kachelbild: die Kacheln sind 170 bis 300 px breit und liegen unter 78 %
   Farbe. Als <img> mit srcset reicht meist die 300er- oder 768er-Datei statt
   1024 px oder sogar dem Original (transvilla.jpg hatte 2 MB). Niedrige
   Priorität, damit das Hero-Foto zuerst kommt. */
function vielbunt_tile_image( $id, $url ) {
	$id = (int) $id;
	if ( ! $id && '' !== (string) $url ) {
		$id = (int) attachment_url_to_postid( $url );
	}
	if ( $id ) {
		$img = wp_get_attachment_image(
			$id,
			'medium_large',
			false,
			array(
				'class'         => 'vb-tile__bg',
				'alt'           => '',
				'aria-hidden'   => 'true',
				'sizes'         => '(max-width: 781px) calc(50vw - 28px), 300px',
				'loading'       => 'lazy',
				'fetchpriority' => 'low',
				'decoding'      => 'async',
			)
		);
		if ( $img ) {
			return $img;
		}
	}
	if ( '' !== (string) $url ) { // nur eine Adresse ohne Anhang: wie bisher als Hintergrund
		return sprintf( '<span class="vb-tile__bg" style="background-image:url(%s)"></span>', esc_url( $url ) );
	}
	return '';
}

function vielbunt_block_quicklinks( $attributes = array() ) {
	$tiles = vielbunt_default_tiles();
	$hex = array(
		'pink' => '#E6175F', 'green' => '#41B73D', 'yellow' => '#FFCB03',
		'blue' => '#13A3DC', 'purple' => '#6546B4', 'orange' => '#F59C00',
	);

	$data    = vielbunt_frontpage_for_render( $attributes );
	$saved   = $data['quicklinks'];
	$heading = '' !== $saved['heading'] ? $saved['heading'] : 'Schnellzugriff';

	$grid = '<div class="vb-grid vb-grid--quick">';
	foreach ( $tiles as $i => $t ) {
		list( $label, $url, $color, $icon ) = $t;
		$override = $saved['tiles'][ $i ];
		if ( '' !== $override['label'] ) {
			$label = $override['label'];
		}
		if ( '' !== $override['url'] ) {
			$url = $override['url'];
		}
		$hexc = $hex[ $color ];

		// Optionales Kachel-Hintergrundbild (im Editor je Kachel wählbar).
		// Bild + Farb-Schleier (damit Icon und Text lesbar bleiben).
		$layers  = vielbunt_tile_image( $override['imgId'], $override['imgUrl'] );
		$img_url = '' !== $layers;
		if ( $img_url ) {
			$layers .= sprintf( '<span class="vb-tile__shade" style="background:%s"></span>', esc_attr( $hexc ) );
		}

		$grid .= sprintf(
			'<a class="vb-tile is-%1$s%2$s" href="%3$s" style="background:%4$s">%5$s<span class="vb-tile__icon">%6$s</span><span class="vb-tile__label">%7$s</span></a>',
			esc_attr( $color ),
			$img_url ? ' has-img' : '',
			esc_url( preg_match( '#^(https?:)?//#i', $url ) ? $url : home_url( $url ) ),
			esc_attr( $hexc ),
			$layers,
			vielbunt_icon( $icon ),
			esc_html( $label )
		);
	}
	$grid .= '</div>';

	return sprintf(
		'<section class="vb-quick"><div class="vb-quick__inner"><h2 class="vb-quick__title">%1$s</h2>%2$s</div></section>',
		esc_html( $heading ),
		$grid
	);
}

/* Aktuelle Termine */
// Sharepic holen: erstmal Beitragsbild, sonst erstes img im Content
function vielbunt_event_image( $post ) {
	$thumb = get_the_post_thumbnail_url( $post, 'large' );
	if ( $thumb ) {
		return $thumb;
	}
	if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $post->post_content, $m ) ) {
		return $m[1];
	}
	return '';
}

function vielbunt_block_events( $attributes = array() ) {
	$limit = isset( $attributes['limit'] ) ? (int) $attributes['limit'] : 8;
	$data  = vielbunt_get_sorted_posts( $limit, 0 );
	$items = $data['events'];

	if ( empty( $items ) ) {
		return '<p class="vb-empty">' . esc_html__( 'Aktuell sind keine Termine eingetragen.', 'vielbunt' ) . '</p>';
	}

	$out = '<div class="vb-grid vb-grid--events">';
	$i   = 0;
	foreach ( $items as $item ) {
		$post  = $item['post'];
		$meta  = $item['meta'];
		$title = '' !== $meta['clean_title'] ? $meta['clean_title'] : get_the_title( $post );
		$url   = get_permalink( $post );
		// Sharepic vorhanden: Originalbild unverändert zeigen, kein Overlay.
		// Alt-Text = Datum + Titel (für Screenreader).
		$alt = trim( $meta['date_label'] . ' ' . $title );
		$tag = vbperf_card_image( $post, $alt, '(max-width: 781px) calc(50vw - 28px), 300px' );
		$img = '' === $tag ? vielbunt_event_image( $post ) : '';

		if ( '' !== $tag ) {
			// Beitragsbild mit srcset, Handys holen sich die 600er-Datei statt 1024 px
			$out .= '<a class="vb-card vb-card--img" href="' . esc_url( $url ) . '">' . $tag . '</a>';
		} elseif ( $img ) {
			// nur ein Bild im Text, kein Beitragsbild: wie bisher
			$out .= sprintf(
				'<a class="vb-card vb-card--img" href="%1$s"><img src="%2$s" alt="%3$s" loading="lazy" /></a>',
				esc_url( $url ),
				esc_url( $img ),
				esc_attr( $alt )
			);
		} else {
			// Kein Bild: farbige Kachel mit Datum + Titel (bisherige Variante).
			$color = vielbunt_card_color( $i );
			$out  .= sprintf(
				'<a class="vb-card is-%1$s" href="%2$s" style="background:var(--wp--preset--color--%1$s)"><span class="vb-card__date" style="color:var(--wp--preset--color--%1$s)">%3$s</span><span class="vb-card__title">%4$s</span></a>',
				esc_attr( $color ),
				esc_url( $url ),
				esc_html( $meta['date_label'] ),
				esc_html( $title )
			);
		}
		$i++;
	}
	$out .= '</div>';
	return $out;
}

/* News-Feed (Beiträge ohne Datum im Titel) */
function vielbunt_block_feed( $attributes = array() ) {
	$limit = isset( $attributes['limit'] ) ? (int) $attributes['limit'] : 6;
	$data  = vielbunt_get_sorted_posts( 0, $limit );
	$items = $data['feed'];

	if ( empty( $items ) ) {
		return '<p class="vb-empty">' . esc_html__( 'Noch keine Beiträge.', 'vielbunt' ) . '</p>';
	}

	$out = '<div class="vb-feed">';
	foreach ( $items as $post ) {
		$url     = get_permalink( $post );
		$cats    = get_the_category( $post->ID );
		$cat     = ! empty( $cats ) ? $cats[0]->name : '';
		$excerpt = wp_trim_words( wp_strip_all_tags( $post->post_excerpt ? $post->post_excerpt : $post->post_content ), 24 );
		/* medium statt 72x72: das wäre die quadratisch beschnittene Thumbnail-Größe, Sharepics sind 4:5 */
		$thumb   = get_the_post_thumbnail( $post, 'medium', array( 'alt' => '', 'loading' => 'lazy' ) );

		$out .= '<article class="vb-feed__row">';
		if ( $thumb ) {
			/* Titel verlinkt schon, Bildlink nicht doppelt vorlesen */
			$out .= '<a class="vb-feed__thumb" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $thumb . '</a>';
		}
		$out .= '<div class="vb-feed__body">';
		if ( $cat ) {
			$out .= '<span class="vb-feed__cat">' . esc_html( $cat ) . '</span>';
		}
		$out .= '<h4 class="vb-feed__title"><a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h4>';
		$out .= '<p class="vb-feed__excerpt">' . esc_html( $excerpt ) . '</p>';
		$out .= '<p class="vb-feed__meta">' . esc_html( get_the_date( '', $post ) ) . '</p>';
		$out .= '</div></article>';
	}
	$out .= '</div>';
	return $out;
}

/* Logo in zwei Varianten:
   'color' für den Header, 'white-claim' für den Footer.
   Inline eingebunden damit CSS die Größe steuern kann. */
function vielbunt_block_logo( $attributes = array() ) {
	$variant = ( isset( $attributes['variant'] ) && 'white-claim' === $attributes['variant'] ) ? 'white-claim' : 'color';
	$white   = ( 'white-claim' === $variant );

	$file = $white ? 'logo-white.svg' : 'logo-color.svg';
	$path = get_stylesheet_directory() . '/assets/logo/' . $file;
	$svg  = is_readable( $path ) ? file_get_contents( $path ) : '';

	// XML-Deklaration raus sonst mag der Browser das inline nicht
	$svg = preg_replace( '/<\?xml.*?\?>/is', '', $svg );
	$svg = preg_replace( '/<!DOCTYPE.*?>/is', '', $svg );
	$svg = trim( $svg );

	$claim = $white ? '<span class="vb-logo__claim">Queere Community Darmstadt</span>' : '';

	return sprintf(
		'<a class="vb-logo-link vb-logo--%1$s" href="%2$s" aria-label="vielbunt – Startseite">%3$s%4$s</a>',
		esc_attr( $variant ),
		esc_url( home_url( '/' ) ),
		$svg,
		$claim
	);
}

/* Post-Hero für single/page: Beitragsbild mit pinkem Overlay wie auf der Startseite.
   Kein Bild vorhanden? Dann halt vollflächig pink. */
function vielbunt_block_post_hero( $attributes = array() ) {
	$post_id = get_queried_object_id();
	if ( ! $post_id ) {
		return '';
	}

	$media_html = vbperf_post_hero_media( $post_id, 'linear-gradient(135deg,#c0104a,#e6175f)' );

	$title  = get_the_title( $post_id );
	$kicker = '';
	if ( is_singular( 'post' ) ) {
		$cats = get_the_category( $post_id );
		$kicker = ! empty( $cats ) ? $cats[0]->name : 'Beitrag';
	}

	ob_start();
	?>
	<section class="vb-hero vb-hero--post">
		<?php echo $media_html; // phpcs:ignore WordPress.Security.EscapeOutput -- in vbperf_post_hero_media() escaped ?>
		<div class="vb-bars-anim" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
		<div class="vb-hero__text">
			<?php if ( $kicker ) : ?>
			<p class="vb-kicker"><?php echo esc_html( $kicker ); ?></p>
			<?php endif; ?>
			<h1><?php echo esc_html( $title ); ?></h1>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/* Footer-Links */
function vielbunt_block_footerlinks( $attributes = array() ) {
	$links = array(
		array( 'Datenschutzerklärung', 'https://www.vielbunt.org/datenschutzerklaerung/' ),
		array( 'Impressum',            'https://www.vielbunt.org/impressum/' ),
		array( 'Kontakt',              'https://www.vielbunt.org/kontakt-zu-vielbunt/' ),
		array( 'vielbunt Shop',        'https://shop.spreadshirt.de/vielbunt/' ),
		array( 'Spenden',              'https://www.vielbunt.org/spenden/' ),
		array( 'Karriere',             'https://vielbunt.jacando.io/career/' ),
	);
	$out = '<nav class="vb-footerlinks" aria-label="' . esc_attr__( 'Rechtliches und mehr', 'vielbunt' ) . '">';
	foreach ( $links as $l ) {
		$out .= sprintf( '<a href="%1$s">%2$s</a>', esc_url( $l[1] ), esc_html( $l[0] ) );
	}
	$out .= '</nav>';
	return $out;
}

/* ──────────────────────────────────────────────────────────────
   Spendenkampagne: Zielmesser + Spenden-Button (Donorbox)
   Gesteuert über den Customizer (Design → Anpassen → "Spendenkampagne").
   Auf vielbunt.org ist die Kampagne standardmäßig DEAKTIVIERT und leer –
   die Startseite bleibt also wie bisher. Die Möglichkeit, eine Kampagne
   einzublenden, steht aber bereit (gleiches Verhalten wie csd-darmstadt.de):
   einfach im Customizer aktivieren und die Donorbox-Einbettungscodes
   einfügen. Der Block rendert nur etwas, wenn aktiviert UND ein Code da ist.
   ────────────────────────────────────────────────────────────── */
function vielbunt_block_campaign( $attributes = array() ) {
	if ( ! get_theme_mod( 'vielbunt_campaign_enable', false ) ) {
		return '';
	}

	$meter  = get_theme_mod( 'vielbunt_campaign_meter',  '' );
	$button = get_theme_mod( 'vielbunt_campaign_button', '' );

	if ( '' === trim( (string) $meter ) && '' === trim( (string) $button ) ) {
		return '';
	}

	$heading = get_theme_mod( 'vielbunt_campaign_heading', '' );
	$text    = get_theme_mod( 'vielbunt_campaign_text', '' );

	ob_start();
	?>
	<section class="vb-campaign">
		<div class="vb-campaign__inner">
			<?php if ( '' !== trim( (string) $heading ) ) : ?>
				<h2 class="vb-campaign__title"><?php echo esc_html( $heading ); ?></h2>
			<?php endif; ?>
			<?php if ( '' !== trim( (string) $text ) ) : ?>
				<p class="vb-campaign__text"><?php echo esc_html( $text ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== trim( (string) $meter ) ) : ?>
				<div class="vb-campaign__meter"><?php echo $meter; // phpcs:ignore WordPress.Security.EscapeOutput -- Donorbox-Einbettung, beim Speichern per Capability gefiltert ?></div>
			<?php endif; ?>
			<?php if ( '' !== trim( (string) $button ) ) : ?>
				<div class="vb-campaign__cta"><?php echo $button; // phpcs:ignore WordPress.Security.EscapeOutput -- s. o. ?></div>
			<?php endif; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/* Die Kampagne hängen wir per render_block-Filter direkt an den Hero-Block an.
   Das ist zuverlässiger als ein Block-Kommentar im front-page-Template: Sobald
   das Template einmal im Site-Editor angepasst wurde, liegt es in der Datenbank
   und Änderungen an der Theme-Datei werden ignoriert. Über den Hero-Block als
   Anker erscheint die Kampagne dagegen immer an der richtigen Stelle. (Solange
   die Kampagne im Customizer deaktiviert ist, gibt der Filter nichts aus.) */
function vielbunt_render_campaign_after_hero( $block_content, $block ) {
	if ( ! empty( $block['blockName'] ) && 'vielbunt/hero' === $block['blockName'] && is_front_page() ) {
		$block_content .= vielbunt_block_campaign();
	}
	return $block_content;
}
add_filter( 'render_block', 'vielbunt_render_campaign_after_hero', 10, 2 );

/* Customizer: Sektion "Spendenkampagne" */
function vielbunt_campaign_sanitize_bool( $value ) {
	return (bool) $value;
}

/* Roh-HTML-Einbettung (Donorbox liefert <script> + Custom-Elements).
   Gleiches Muster wie das Custom-HTML-Widget im Core: Wer Roh-HTML darf,
   behält den Code 1:1, alle anderen bekommen wp_kses_post. */
function vielbunt_campaign_sanitize_embed( $value ) {
	if ( current_user_can( 'unfiltered_html' ) ) {
		return $value;
	}
	return wp_kses_post( $value );
}

function vielbunt_customize_campaign( $wp_customize ) {
	$wp_customize->add_section( 'vielbunt_campaign', array(
		'title'       => __( 'Spendenkampagne', 'vielbunt' ),
		'priority'    => 130,
		'description' => __( 'Zielmesser (Fortschrittsbalken) und Spenden-Button von Donorbox auf der Startseite. Standardmäßig aus. Zum Aktivieren ankreuzen und die Einbettungscodes aus Donorbox (Kampagne → „Ziel-Messer" bzw. „Spenden-Button") einfügen.', 'vielbunt' ),
	) );

	$wp_customize->add_setting( 'vielbunt_campaign_enable', array(
		'default'           => false,
		'type'              => 'theme_mod',
		'sanitize_callback' => 'vielbunt_campaign_sanitize_bool',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'vielbunt_campaign_enable', array(
		'section' => 'vielbunt_campaign',
		'type'    => 'checkbox',
		'label'   => __( 'Kampagne auf der Startseite anzeigen', 'vielbunt' ),
	) );

	$wp_customize->add_setting( 'vielbunt_campaign_heading', array(
		'default'           => '',
		'type'              => 'theme_mod',
		'sanitize_callback' => 'sanitize_text_field',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'vielbunt_campaign_heading', array(
		'section' => 'vielbunt_campaign',
		'type'    => 'text',
		'label'   => __( 'Überschrift', 'vielbunt' ),
	) );

	$wp_customize->add_setting( 'vielbunt_campaign_text', array(
		'default'           => '',
		'type'              => 'theme_mod',
		'sanitize_callback' => 'sanitize_textarea_field',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'vielbunt_campaign_text', array(
		'section' => 'vielbunt_campaign',
		'type'    => 'textarea',
		'label'   => __( 'Einleitungstext (optional)', 'vielbunt' ),
	) );

	$wp_customize->add_setting( 'vielbunt_campaign_meter', array(
		'default'           => '',
		'type'              => 'theme_mod',
		'sanitize_callback' => 'vielbunt_campaign_sanitize_embed',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'vielbunt_campaign_meter', array(
		'section'     => 'vielbunt_campaign',
		'type'        => 'textarea',
		'label'       => __( 'Zielmesser – Einbettungscode', 'vielbunt' ),
		'description' => __( 'Kompletten Code aus Donorbox („Ziel-Messer" → Code einbetten) hier einfügen.', 'vielbunt' ),
	) );

	$wp_customize->add_setting( 'vielbunt_campaign_button', array(
		'default'           => '',
		'type'              => 'theme_mod',
		'sanitize_callback' => 'vielbunt_campaign_sanitize_embed',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'vielbunt_campaign_button', array(
		'section'     => 'vielbunt_campaign',
		'type'        => 'textarea',
		'label'       => __( 'Spenden-Button – Einbettungscode', 'vielbunt' ),
		'description' => __( 'Kompletten Code aus Donorbox („Spenden-Button" → Code einbetten) hier einfügen. Leer lassen, um keinen Button anzuzeigen.', 'vielbunt' ),
	) );
}
add_action( 'customize_register', 'vielbunt_customize_campaign' );

/* Blöcke registrieren */
function vielbunt_register_blocks() {
	$common = array( 'api_version' => 3 );

	// Hero und Schnellzugriff halten ihre Inhalte in der Option vielbunt_frontpage,
	// nicht in Block-Attributen. "preview" schickt nur die Editor-Seitenleiste,
	// das landet nie im Template.
	$preview = array( 'preview' => array( 'type' => 'object' ) );
	register_block_type( 'vielbunt/hero', array_merge( $common, array(
		'attributes'      => $preview,
		'render_callback' => 'vielbunt_block_hero',
	) ) );
	register_block_type( 'vielbunt/quicklinks', array_merge( $common, array(
		'attributes'      => $preview,
		'render_callback' => 'vielbunt_block_quicklinks',
	) ) );
	register_block_type( 'vielbunt/events', array_merge( $common, array(
		'attributes'      => array( 'limit' => array( 'type' => 'number', 'default' => 8 ) ),
		'render_callback' => 'vielbunt_block_events',
	) ) );
	register_block_type( 'vielbunt/feed', array_merge( $common, array(
		'attributes'      => array( 'limit' => array( 'type' => 'number', 'default' => 6 ) ),
		'render_callback' => 'vielbunt_block_feed',
	) ) );
	register_block_type( 'vielbunt/logo', array_merge( $common, array(
		'attributes'      => array( 'variant' => array( 'type' => 'string', 'default' => 'color' ) ),
		'render_callback' => 'vielbunt_block_logo',
	) ) );
	register_block_type( 'vielbunt/footerlinks', array_merge( $common, array(
		'render_callback' => 'vielbunt_block_footerlinks',
	) ) );
	register_block_type( 'vielbunt/post-hero', array_merge( $common, array(
		'render_callback' => 'vielbunt_block_post_hero',
		'uses_context'    => array( 'postId', 'postType' ),
	) ) );
	// Hinweis: Die Spendenkampagne ist KEIN platzierbarer Block – sie wird per
	// render_block-Filter automatisch hinter den Hero gehängt (s. o.).
}
add_action( 'init', 'vielbunt_register_blocks' );

/* Editor-Script laden */
function vielbunt_block_editor_assets() {
	wp_enqueue_script(
		'vielbunt-blocks',
		get_stylesheet_directory_uri() . '/assets/editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-i18n', 'wp-block-editor', 'wp-components', 'wp-core-data' ),
		wp_get_theme()->get( 'Version' ),
		true
	);
	wp_add_inline_script(
		'vielbunt-blocks',
		'window.vielbuntFrontpage = ' . wp_json_encode( vielbunt_frontpage_editor_data() ) . ';',
		'before'
	);
}
add_action( 'enqueue_block_editor_assets', 'vielbunt_block_editor_assets' );

/* WP rendert manchmal „&“ in Navtiteln als literals „&“.
   Dieser Filter repariert das, betrifft nur den Nav-Block. */
function vielbunt_fix_nav_entities( $content, $block ) {
	if ( isset( $block['blockName'] ) && 'core/navigation' === $block['blockName'] ) {
		$content = str_replace( '\u0026', '&', $content );
	}
	return $content;
}
add_filter( 'render_block', 'vielbunt_fix_nav_entities', 10, 2 );

/* oEmbed-Vorschau: charset im <head> der Embed-Vorlage setzen.
   Ohne diese Deklaration interpretiert der Browser Umlaute im
   eingebetteten Iframe falsch (Mojibake). Früh (-100) ausgeben,
   damit es vor allem anderen im <head> steht. */
add_action( 'embed_head', function () {
	echo '<meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '" />' . "\n";
}, -100 );
