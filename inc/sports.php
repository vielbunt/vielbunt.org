<?php
/**
 * Block "vielbunt: Sportarten".
 *
 * Kacheln mit einheitlich großem Symbol, Name und dem nächsten Termin aus dem
 * vielbunt Kalender (inc/kalender.php). Welche Termine zu einer Sportart
 * gehören, erkennt der Block an Wörtern im Termintitel. Steht im Kalender
 * nichts, kommt der eingestellte Hinweis ("Termine nach Absprache").
 *
 * Sportarten, Links, Symbole und Suchwörter stehen im Editor in der
 * Seitenleiste vom Block.
 *
 * @package vielbunt
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function vielbunt_sports_colors() {
	return array( 'pink', 'blue', 'green', 'purple', 'orange', 'yellow', 'ink' );
}

function vielbunt_block_sports( $attributes = array() ) {
	$items = isset( $attributes['items'] ) && is_array( $attributes['items'] ) ? $attributes['items'] : array();
	$empty = isset( $attributes['empty'] ) && '' !== trim( $attributes['empty'] ) ? $attributes['empty'] : 'Termine nach Absprache';
	$rows  = array();
	foreach ( $items as $n => $item ) {
		$item = wp_parse_args( (array) $item, array( 'label' => '', 'url' => '', 'words' => '', 'color' => 'pink', 'imgId' => 0 ) );
		if ( '' === trim( $item['label'] ) ) {
			continue;
		}
		$next   = vielbunt_kalender_next( '' !== trim( $item['words'] ) ? $item['words'] : $item['label'] );
		$rows[] = array( 'item' => $item, 'next' => $next, 'sort' => array( $next ? $next['s'] : PHP_INT_MAX, $n ) );
	}
	if ( ! $rows ) {
		return '';
	}
	// was als Nächstes stattfindet, steht vorne, der Rest in der eingestellten Reihenfolge
	usort( $rows, static function ( $a, $b ) { return $a['sort'] <=> $b['sort']; } );

	$out = '<ul class="vb-sports">';
	foreach ( $rows as $row ) {
		$item  = $row['item'];
		$color = in_array( $item['color'], vielbunt_sports_colors(), true ) ? $item['color'] : 'pink';
		$img   = $item['imgId'] ? wp_get_attachment_image( (int) $item['imgId'], 'full', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : '';
		$name  = esc_html( $item['label'] );
		if ( '' !== trim( $item['url'] ) ) {
			$name = '<a href="' . esc_url( $item['url'] ) . '">' . $name . '</a>';
		}
		$out .= '<li class="vb-sports__item"><span class="vb-sports__icon" style="background:var(--wp--preset--color--' . esc_attr( $color ) . ')" aria-hidden="true">' . $img . '</span>'
			. '<span class="vb-sports__body"><strong class="vb-sports__name">' . $name . '</strong>'
			. ( $row['next']
				? '<span class="vb-sports__date"><span class="screen-reader-text">Nächster Termin: </span>' . esc_html( vielbunt_kalender_label( $row['next'] ) ) . '</span>'
				: '<span class="vb-sports__none">' . esc_html( $empty ) . '</span>' )
			. '</span></li>';
	}
	return $out . '</ul>';
}

function vielbunt_register_sports() {
	register_block_type(
		'vielbunt/sports',
		array(
			'api_version'     => 3,
			'attributes'      => array(
				'items' => array( 'type' => 'array', 'default' => array(), 'items' => array( 'type' => 'object' ) ),
				'empty' => array( 'type' => 'string', 'default' => '' ),
			),
			'render_callback' => 'vielbunt_block_sports',
		)
	);
}
add_action( 'init', 'vielbunt_register_sports' );
