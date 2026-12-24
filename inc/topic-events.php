<?php
/**
 * Block "vielbunt: Termine zu einem Thema".
 *
 * Zeigt auf einer Seite automatisch die kommenden Termine, die dazu passen,
 * z. B. auf "vielbunt sport* tanzen" nur die Tanzkurse. Gepflegt wird nichts
 * doppelt: Die Termine kommen aus den normalen Beiträgen, das Datum aus dem
 * Beitragstitel (gleiche Erkennung wie auf der Startseite). Nach dem letzten
 * Tag verschwindet ein Termin von selbst.
 *
 * Ein Beitrag passt, wenn er in der gewählten Kategorie liegt UND eines der
 * Suchwörter im Titel vorkommt. Bleibt eins von beiden leer, zählt nur das
 * andere. Ist beides leer, zeigt der Block nichts an.
 *
 * @package vielbunt
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* "Tanz, Salsa" -> array( 'tanz', 'salsa' ) */
function vielbunt_topic_words( $words ) {
	return array_values( array_filter( array_map( 'trim', explode( ',', mb_strtolower( (string) $words ) ) ), 'strlen' ) );
}

function vielbunt_topic_title_matches( $title, $words ) {
	if ( ! $words ) {
		return true;
	}
	$title = mb_strtolower( wp_strip_all_tags( html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ) ) );
	foreach ( $words as $word ) {
		if ( false !== mb_strpos( $title, $word ) ) {
			return true;
		}
	}
	return false;
}

function vielbunt_topic_events( $words, $category, $limit ) {
	$words = vielbunt_topic_words( $words );
	if ( ! $words && ! $category ) {
		return array();
	}
	$out = array();
	foreach ( vielbunt_upcoming_events() as $event ) {
		if ( ! vielbunt_topic_title_matches( $event['post']->post_title, $words ) ) {
			continue;
		}
		if ( $category && ! has_category( $category, $event['post'] ) ) {
			continue;
		}
		$out[] = $event;
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

function vielbunt_block_topic_events( $attributes = array() ) {
	$a = wp_parse_args( $attributes, array( 'words' => '', 'category' => 0, 'limit' => 6, 'button' => '', 'empty' => '' ) );

	$events = vielbunt_topic_events( $a['words'], (int) $a['category'], max( 1, (int) $a['limit'] ) );
	if ( ! $events ) {
		$empty = '' !== trim( $a['empty'] ) ? $a['empty'] : 'Gerade steht kein Termin fest.';
		return '<p class="vb-topic__empty">' . esc_html( $empty ) . '</p>';
	}

	$button = '' !== trim( $a['button'] ) ? $a['button'] : 'Alle Infos';
	$out    = '<ul class="vb-topic">';
	foreach ( $events as $event ) {
		$post   = $event['post'];
		$parsed = vielbunt_parse_event_date( $post->post_title, $post );
		$title  = '' !== $parsed['clean_title'] ? $parsed['clean_title'] : get_the_title( $post );
		$date   = date_i18n( 'l, j. F Y', $parsed['timestamp'] );
		if ( $parsed['end_timestamp'] > $parsed['timestamp'] ) {
			$date = date_i18n( 'j. F', $parsed['timestamp'] ) . ' bis ' . date_i18n( 'j. F Y', $parsed['end_timestamp'] );
		}
		$img  = vbperf_card_image( $post, '', '120px' );
		$out .= '<li class="vb-topic__item">'
			. ( $img ? '<span class="vb-topic__img">' . $img . '</span>' : '' )
			. '<div class="vb-topic__body"><span class="vb-topic__date">' . esc_html( $date ) . '</span>'
			. '<a class="vb-topic__title" href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( $title ) . '</a>'
			. '<span class="vb-topic__more" aria-hidden="true">' . esc_html( $button ) . '</span></div></li>';
	}
	return $out . '</ul>';
}

function vielbunt_register_topic_events() {
	register_block_type(
		'vielbunt/topic-events',
		array(
			'api_version'     => 3,
			'attributes'      => array(
				'words'    => array( 'type' => 'string', 'default' => '' ),
				'category' => array( 'type' => 'number', 'default' => 0 ),
				'limit'    => array( 'type' => 'number', 'default' => 6 ),
				'button'   => array( 'type' => 'string', 'default' => '' ),
				'empty'    => array( 'type' => 'string', 'default' => '' ),
			),
			'render_callback' => 'vielbunt_block_topic_events',
		)
	);
}
add_action( 'init', 'vielbunt_register_topic_events' );
