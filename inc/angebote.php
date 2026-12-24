<?php
/**
 * Block "vielbunt: Angebote".
 *
 * Übersicht über Gruppen und Veranstaltungen. Pro Angebot reicht im Editor ein
 * Name, ein Satz und das Suchwort aus den Beitragstiteln, z. B. "sapphic space".
 * Bild, Datum und Link kommen aus den Ankündigungen selbst, eine eigene
 * Unterseite braucht ein Angebot nicht.
 *
 * Reihenfolge beim Datum: angekündigter Beitrag, sonst der vielbunt Kalender
 * (inc/kalender.php), sonst der letzte vergangene Termin.
 *
 * "Alle Ankündigungen" führt zur Suche nur in Beitragstiteln:
 * /?s=Sapphic+Space&nur=titel
 *
 * @package vielbunt
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function vielbunt_titelsuche_url( $term ) {
	return add_query_arg( array( 's' => rawurlencode( $term ), 'nur' => 'titel' ), home_url( '/' ) );
}

/* ?nur=titel: nur Beiträge, nur im Titel suchen, neuste zuerst */
function vielbunt_titelsuche( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() || ! isset( $_GET['nur'] ) || 'titel' !== $_GET['nur'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$query->set( 'post_type', 'post' );
	$query->set( 'search_columns', array( 'post_title' ) );
	$query->set( 'orderby', 'date' );
	$query->set( 'order', 'DESC' );
}
add_action( 'pre_get_posts', 'vielbunt_titelsuche' );

/* "24. Dezember" oder bei Wochenprogrammen "14. bis 18. Dezember" */
function vielbunt_angebot_datum( $hit, $format ) {
	if ( gmdate( 'Ymd', $hit['end'] ) <= gmdate( 'Ymd', $hit['ts'] ) ) {
		return date_i18n( $format, $hit['ts'] );
	}
	$same = gmdate( 'Ym', $hit['end'] ) === gmdate( 'Ym', $hit['ts'] );
	return date_i18n( $same ? 'j.' : 'j. F', $hit['ts'] ) . ' bis ' . date_i18n( 'j. F', $hit['end'] );
}

/* Nächste und letzte Ankündigung zu den Suchwörtern: array( 'next' => ..., 'last' => ... ) */
function vielbunt_angebot_posts( $words ) {
	$words = vielbunt_topic_words( $words );
	$found = array( 'next' => null, 'last' => null );
	if ( ! $words ) {
		return $found;
	}
	$today = strtotime( 'today', current_time( 'timestamp' ) );
	foreach ( vielbunt_title_index( 300 ) as $row ) {
		if ( ! vielbunt_topic_title_matches( $row->post_title, $words ) || preg_match( '/abgesagt|entfällt|fällt aus|geschlossen|pause/iu', $row->post_title ) ) {
			continue;
		}
		$parsed = vielbunt_parse_event_date( $row->post_title, $row );
		if ( ! $parsed ) {
			continue;
		}
		$hit = array( 'id' => (int) $row->ID, 'ts' => $parsed['timestamp'], 'end' => $parsed['end_timestamp'] );
		if ( $hit['end'] >= $today ) {
			if ( ! $found['next'] || $hit['ts'] < $found['next']['ts'] ) {
				$found['next'] = $hit;
			}
		} elseif ( ! $found['last'] || $hit['ts'] > $found['last']['ts'] ) {
			$found['last'] = $hit;
		}
	}
	return $found;
}

function vielbunt_block_angebote( $attributes = array() ) {
	$items = isset( $attributes['items'] ) && is_array( $attributes['items'] ) ? $attributes['items'] : array();
	$rows  = array();
	$ids   = array();
	foreach ( $items as $n => $item ) {
		$item = wp_parse_args( (array) $item, array( 'label' => '', 'text' => '', 'words' => '', 'search' => '', 'url' => '', 'color' => 'pink' ) );
		if ( '' === trim( $item['label'] ) ) {
			continue;
		}
		$posts = vielbunt_angebot_posts( $item['words'] );
		$cal   = '' !== trim( $item['words'] ) ? vielbunt_kalender_next( $item['words'] ) : null;
		// Zeitpunkt als Datum vergleichen, die Beitragszeiten sind Ortszeit ohne Zone
		$pday = $posts['next'] ? gmdate( 'Y-m-d', $posts['next']['ts'] ) : '';
		$cday = $cal ? wp_date( 'Y-m-d', $cal['s'], vielbunt_kalender_tz() ) : '';
		$date = '';
		if ( $pday ) {
			$date = $cday === $pday ? vielbunt_kalender_label( $cal ) : vielbunt_angebot_datum( $posts['next'], 'D, j. F' );
		} elseif ( $cday ) {
			$date = vielbunt_kalender_label( $cal );
		}
		$shown = $posts['next'] ? $posts['next'] : $posts['last'];
		if ( $shown ) {
			$ids[] = $shown['id'];
		}
		$sort   = $pday ? $pday : ( $cday ? $cday : '9999' );
		$rows[] = compact( 'item', 'posts', 'shown', 'date' ) + array( 'sort' => array( $sort, $n ) );
	}
	if ( ! $rows ) {
		return '';
	}
	vielbunt_prime_posts( $ids );
	// was als Nächstes ansteht zuerst, der Rest in der eingestellten Reihenfolge
	usort( $rows, static function ( $a, $b ) { return $a['sort'] <=> $b['sort']; } );

	$out = '<ul class="vb-angebote">';
	foreach ( $rows as $row ) {
		$item  = $row['item'];
		$color = in_array( $item['color'], vielbunt_sports_colors(), true ) ? $item['color'] : 'pink';
		$img   = $row['shown'] ? vbperf_card_image( get_post( $row['shown']['id'] ), '', '130px' ) : '';
		if ( ! $img && '' !== trim( $item['url'] ) ) { // sonst das Beitragsbild der Info-Seite
			$pid = url_to_postid( home_url( wp_make_link_relative( trim( $item['url'] ) ) ) );
			$img = $pid ? vbperf_card_image( get_post( $pid ), '', '130px' ) : '';
		}
		$term  = '' !== trim( $item['search'] ) ? trim( $item['search'] ) : trim( strtok( $item['words'], ',' ) );
		$list  = $row['shown'] && '' !== $term ? vielbunt_titelsuche_url( $term ) : '';
		$page  = trim( $item['url'] );
		$main  = $row['posts']['next'] ? get_permalink( $row['posts']['next']['id'] ) : ( $list ? $list : $page );
		// Sharepics (Hochformat) nie anschneiden. Steht der nächste Termin nur im Kalender,
		// trägt das letzte Sharepic noch das alte Datum, dann nur blass als Hintergrund.
		$class = 'vb-angebote__img';
		if ( preg_match( '/width="(\d+)" height="(\d+)"/', $img, $m ) && $m[2] > $m[1] ) {
			$class .= ' is-sharepic';
		}
		if ( $row['date'] && ! $row['posts']['next'] ) {
			$class .= ' is-old';
		}
		$name  = esc_html( $item['label'] );
		if ( $main ) {
			$name = '<a href="' . esc_url( $main ) . '">' . $name . '</a>';
		}
		if ( $row['date'] ) {
			$when = '<span class="vb-angebote__date"><span class="screen-reader-text">Nächster Termin: </span>' . esc_html( $row['date'] ) . '</span>';
		} elseif ( $row['posts']['last'] ) {
			$when = '<span class="vb-angebote__last">Zuletzt: ' . esc_html( vielbunt_angebot_datum( $row['posts']['last'], 'j. F' ) ) . '</span>';
		} else {
			$when = '';
		}
		$links = '';
		if ( $list && $list !== $main ) {
			$links .= '<a href="' . esc_url( $list ) . '">Ankündigungen<span class="screen-reader-text"> zu ' . esc_html( $item['label'] ) . '</span></a>';
		}
		if ( $page && $page !== $main ) {
			$links .= '<a href="' . esc_url( $page ) . '">Infos<span class="screen-reader-text"> zu ' . esc_html( $item['label'] ) . '</span></a>';
		}
		$out .= '<li class="vb-angebote__item"><span class="' . $class . '" style="background:var(--wp--preset--color--' . esc_attr( $color ) . ')" aria-hidden="true">' . ( $img ? $img : '<i></i><i></i><i></i><i></i><i></i>' ) . '</span>'
			. '<div class="vb-angebote__body">' . $when . '<h3 class="vb-angebote__name">' . $name . '</h3>'
			. ( '' !== trim( $item['text'] ) ? '<p class="vb-angebote__text">' . esc_html( $item['text'] ) . '</p>' : '' )
			. ( $links ? '<p class="vb-angebote__links">' . $links . '</p>' : '' )
			. '</div></li>';
	}
	return $out . '</ul>';
}

function vielbunt_register_angebote() {
	register_block_type(
		'vielbunt/angebote',
		array(
			'api_version'     => 3,
			'attributes'      => array(
				'items' => array( 'type' => 'array', 'default' => array(), 'items' => array( 'type' => 'object' ) ),
			),
			'render_callback' => 'vielbunt_block_angebote',
		)
	);
}
add_action( 'init', 'vielbunt_register_angebote' );
