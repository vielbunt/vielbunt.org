<?php
/**
 * vielbunt Kalender: die nächsten Termine aus dem Google-Kalender.
 *
 * Wir holen alle paar Stunden die gefilterte Kalenderdatei (ICS) von unserem
 * Kalender-Worker (Repo vielbunt/kiosk, Ordner worker/). Der hat interne,
 * private und abgesagte Termine schon rausgeworfen. Daraus rechnen wir eine
 * einfache Liste der kommenden Termine aus und merken sie in der Option
 * "vielbunt_kalender". Seiten lesen nur diese Option, beim Seitenaufruf wird
 * nie auf Google oder den Worker gewartet.
 *
 * Klappt das Abholen nicht, bleibt die alte Liste stehen. Ist sie älter als
 * 14 Tage, zeigen wir lieber gar keine Termine mehr als falsche.
 *
 * @package vielbunt
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'VIELBUNT_KALENDER_ICS', 'https://shy-recipe-d443.me-02a.workers.dev/' );
define( 'VIELBUNT_KALENDER_OPTION', 'vielbunt_kalender' );
define( 'VIELBUNT_KALENDER_TAGE', 300 );
define( 'VIELBUNT_KALENDER_STAND', 2 ); // hochzählen, wenn sich die Berechnung ändert, dann wird sofort neu geholt

/* Immer Darmstädter Zeit, egal was unter Einstellungen > Allgemein steht. Dort
   war ein fester Abstand (UTC+2) eingestellt, im Winter lagen Termine damit
   eine Stunde daneben. */
function vielbunt_kalender_tz() {
	static $tz = null;
	if ( null === $tz ) {
		$tz = new DateTimeZone( 'Europe/Berlin' );
	}
	return $tz;
}

/* ---------- ICS lesen ---------- */

/* "TZID=Europe/Berlin:20260923T193000", "VALUE=DATE:20270525", "20270113T170000Z" */
function vielbunt_ics_date( $params, $value ) {
	$tz = vielbunt_kalender_tz();
	if ( ! preg_match( '/^(\d{8})(?:T(\d{6})(Z)?)?$/', trim( $value ), $m ) ) {
		return null;
	}
	if ( empty( $m[2] ) ) {
		$d = DateTimeImmutable::createFromFormat( '!Ymd', $m[1], $tz );
		return $d ? array( $d, true ) : null;
	}
	$from = $tz;
	if ( ! empty( $m[3] ) ) {
		$from = new DateTimeZone( 'UTC' );
	} elseif ( preg_match( '/TZID="?([^;:"]+)/', $params, $z ) ) {
		try {
			$from = new DateTimeZone( $z[1] );
		} catch ( \Exception $e ) {
			$from = $tz;
		}
	}
	$d = DateTimeImmutable::createFromFormat( '!Ymd His', $m[1] . ' ' . $m[2], $from );
	return $d ? array( $d->setTimezone( $tz ), false ) : null;
}

function vielbunt_ics_events( $ics ) {
	$ics    = preg_replace( '/\r?\n[ \t]/', '', $ics ); // gefaltete Zeilen zusammensetzen
	$events = array();
	$pos    = 0;
	while ( false !== ( $a = strpos( $ics, 'BEGIN:VEVENT', $pos ) ) ) {
		$b = strpos( $ics, 'END:VEVENT', $a );
		if ( false === $b ) {
			break;
		}
		$pos = $b + 10;
		$e   = array( 'uid' => '', 'title' => '', 'start' => null, 'end' => null, 'allday' => false, 'rrule' => '', 'ex' => array(), 'rid' => null, 'cancelled' => false );
		foreach ( preg_split( '/\r?\n/', substr( $ics, $a, $b - $a ) ) as $line ) {
			if ( 0 === strpos( $line, 'BEGIN:VALARM' ) ) {
				break; // Erinnerungen haben eigene SUMMARY-Zeilen
			}
			if ( ! preg_match( '/^([A-Z-]+)((?:;[^:"]*(?:"[^"]*")?)*):(.*)$/', $line, $m ) ) {
				continue;
			}
			switch ( $m[1] ) {
				case 'UID':
					$e['uid'] = $m[3];
					break;
				case 'SUMMARY':
					$e['title'] = trim( preg_replace( '/\\\\([,;\\\\])/', '$1', str_ireplace( '\n', ' ', $m[3] ) ) );
					break;
				case 'DTSTART':
					$d = vielbunt_ics_date( $m[2], $m[3] );
					if ( $d ) {
						list( $e['start'], $e['allday'] ) = $d;
					}
					break;
				case 'DTEND':
					$d        = vielbunt_ics_date( $m[2], $m[3] );
					$e['end'] = $d ? $d[0] : null;
					break;
				case 'RRULE':
					$e['rrule'] = $m[3];
					break;
				case 'EXDATE':
					foreach ( explode( ',', $m[3] ) as $x ) {
						$d = vielbunt_ics_date( $m[2], $x );
						if ( $d ) {
							$e['ex'][ $d[0]->getTimestamp() ] = true;
						}
					}
					break;
				case 'RECURRENCE-ID':
					$d        = vielbunt_ics_date( $m[2], $m[3] );
					$e['rid'] = $d ? $d[0]->getTimestamp() : null;
					break;
				case 'STATUS':
					$e['cancelled'] = 'CANCELLED' === trim( $m[3] );
					break;
			}
		}
		if ( $e['start'] ) {
			$events[] = $e;
		}
	}
	return $events;
}

/* ---------- Serientermine ausrechnen ---------- */

/**
 * Startzeiten einer Serie zwischen $from und $to. Kann alles, was in Google
 * Kalender normal einstellbar ist: täglich, wöchentlich, monatlich, jährlich,
 * mit INTERVAL, COUNT, UNTIL, BYDAY (auch "3SU", "-1FR"), BYSETPOS,
 * BYMONTHDAY und BYMONTH.
 */
function vielbunt_rrule_starts( DateTimeImmutable $start, $rrule, $from, $to, $allday = false ) {
	$r = array();
	foreach ( explode( ';', $rrule ) as $part ) {
		$kv = explode( '=', $part, 2 );
		if ( 2 === count( $kv ) ) {
			$r[ strtoupper( $kv[0] ) ] = $kv[1];
		}
	}
	$freq     = isset( $r['FREQ'] ) ? $r['FREQ'] : '';
	$interval = max( 1, isset( $r['INTERVAL'] ) ? (int) $r['INTERVAL'] : 1 );
	$count    = isset( $r['COUNT'] ) ? (int) $r['COUNT'] : 0;
	$until    = PHP_INT_MAX;
	if ( ! empty( $r['UNTIL'] ) ) {
		$u = vielbunt_ics_date( '', $r['UNTIL'] );
		if ( $u ) {
			// nur ein Datum: der ganze Tag zählt noch
			$until = $u[1] ? $u[0]->modify( '+1 day' )->getTimestamp() - 1 : $u[0]->getTimestamp();
		}
	}
	$days    = array( 'MO' => 1, 'TU' => 2, 'WE' => 3, 'TH' => 4, 'FR' => 5, 'SA' => 6, 'SU' => 7 );
	$byday   = array();
	foreach ( array_filter( explode( ',', isset( $r['BYDAY'] ) ? $r['BYDAY'] : '' ) ) as $d ) {
		if ( preg_match( '/^([+-]?\d+)?(MO|TU|WE|TH|FR|SA|SU)$/', $d, $m ) ) {
			$byday[] = array( (int) $m[1], $days[ $m[2] ] );
		}
	}
	$list    = static function ( $key ) use ( $r ) {
		return empty( $r[ $key ] ) ? array() : array_map( 'intval', explode( ',', $r[ $key ] ) );
	};
	$setpos  = $list( 'BYSETPOS' );
	$mdays   = $list( 'BYMONTHDAY' );
	$months  = $list( 'BYMONTH' );
	$h       = (int) $start->format( 'G' );
	$i       = (int) $start->format( 'i' );
	$s       = (int) $start->format( 's' );
	$first   = $start->getTimestamp();
	$wkst    = isset( $r['WKST'], $days[ $r['WKST'] ] ) ? $days[ $r['WKST'] ] : 1;

	// Tage eines Monats, die zur Regel passen
	$month_days = static function ( $y, $mo ) use ( $byday, $mdays, $start ) {
		$one  = $start->setDate( $y, $mo, 1 );
		$last = (int) $one->format( 't' );
		$dow1 = (int) $one->format( 'N' );
		$out  = array();
		if ( $byday ) {
			foreach ( $byday as $bd ) {
				$hits = array();
				for ( $d = 1 + ( $bd[1] - $dow1 + 7 ) % 7; $d <= $last; $d += 7 ) {
					$hits[] = $d;
				}
				if ( $bd[0] > 0 ) {
					$hits = isset( $hits[ $bd[0] - 1 ] ) ? array( $hits[ $bd[0] - 1 ] ) : array();
				} elseif ( $bd[0] < 0 ) {
					$k    = count( $hits ) + $bd[0];
					$hits = isset( $hits[ $k ] ) ? array( $hits[ $k ] ) : array();
				}
				$out = array_merge( $out, $hits );
			}
			if ( $mdays ) {
				$out = array_intersect( $out, $mdays );
			}
		} else {
			foreach ( $mdays ? $mdays : array( (int) $start->format( 'j' ) ) as $d ) {
				$d = $d < 0 ? $last + $d + 1 : $d;
				if ( $d >= 1 && $d <= $last ) {
					$out[] = $d;
				}
			}
		}
		$out = array_unique( $out );
		sort( $out );
		return $out;
	};

	$starts = array();
	$n      = 0;
	$y0     = (int) $start->format( 'Y' );
	$m0     = (int) $start->format( 'n' );
	$week0  = $start->modify( '-' . ( ( (int) $start->format( 'N' ) - $wkst + 7 ) % 7 ) . ' days' );
	for ( $k = 0; $k < 20000; $k++ ) {
		$set = array();
		if ( 'DAILY' === $freq ) {
			$set[] = $start->modify( '+' . ( $k * $interval ) . ' days' );
		} elseif ( 'WEEKLY' === $freq ) {
			$week = $week0->modify( '+' . ( $k * $interval * 7 ) . ' days' );
			$want = $byday ? wp_list_pluck( $byday, 1 ) : array( (int) $start->format( 'N' ) );
			for ( $d = 0; $d < 7; $d++ ) {
				$day = $week->modify( '+' . $d . ' days' );
				if ( in_array( (int) $day->format( 'N' ), $want, true ) ) {
					$set[] = $day;
				}
			}
		} elseif ( 'MONTHLY' === $freq ) {
			$mm = $m0 - 1 + $k * $interval;
			$y  = $y0 + intdiv( $mm, 12 );
			$mo = $mm % 12 + 1;
			foreach ( $month_days( $y, $mo ) as $d ) {
				$set[] = $start->setDate( $y, $mo, $d );
			}
		} elseif ( 'YEARLY' === $freq ) {
			$y = $y0 + $k * $interval;
			foreach ( $months ? $months : array( $m0 ) as $mo ) {
				foreach ( $month_days( $y, $mo ) as $d ) {
					$set[] = $start->setDate( $y, $mo, $d );
				}
			}
		} else {
			return array( $first );
		}
		if ( $months && 'YEARLY' !== $freq ) {
			$set = array_values( array_filter( $set, static function ( $d ) use ( $months ) { return in_array( (int) $d->format( 'n' ), $months, true ); } ) );
		}
		if ( $setpos ) {
			$pick = array();
			foreach ( $setpos as $p ) {
				$idx = $p > 0 ? $p - 1 : count( $set ) + $p;
				if ( isset( $set[ $idx ] ) ) {
					$pick[] = $set[ $idx ];
				}
			}
			$set = $pick;
		}
		foreach ( $set as $d ) {
			$ts = $d->setTime( $h, $i, $s )->getTimestamp(); // Uhrzeit bleibt über die Zeitumstellung gleich
			if ( $ts < $first ) {
				continue;
			}
			$n++;
			if ( $ts > $until || ( $count && $n > $count ) || $ts > $to ) {
				return $starts;
			}
			if ( $ts >= $from ) {
				$starts[] = $ts;
			}
		}
	}
	return $starts;
}

/* ICS -> sortierte Liste array( 's' => Start, 'd' => ganztägig, 't' => Titel ) */
function vielbunt_kalender_list( $ics, $from, $to ) {
	$events = vielbunt_ics_events( $ics );
	$moved  = array(); // einzeln verschobene oder geänderte Termine einer Serie
	foreach ( $events as $e ) {
		if ( null !== $e['rid'] ) {
			$moved[ $e['uid'] ][ $e['rid'] ] = true;
		}
	}
	$out = array();
	foreach ( $events as $e ) {
		if ( $e['cancelled'] || '' === $e['title'] ) {
			continue;
		}
		$starts = ( $e['rrule'] && null === $e['rid'] )
			? vielbunt_rrule_starts( $e['start'], $e['rrule'], $from, $to, $e['allday'] )
			: array( $e['start']->getTimestamp() );
		foreach ( $starts as $ts ) {
			if ( $ts < $from || $ts > $to || isset( $e['ex'][ $ts ] ) ) {
				continue;
			}
			if ( null === $e['rid'] && isset( $moved[ $e['uid'] ][ $ts ] ) ) {
				continue;
			}
			$out[] = array( 's' => $ts, 'd' => $e['allday'] ? 1 : 0, 't' => $e['title'] );
		}
	}
	usort( $out, static function ( $a, $b ) { return array( $a['s'], $a['t'] ) <=> array( $b['s'], $b['t'] ); } );
	return $out;
}

/* ---------- Abholen (Cron) ---------- */

function vielbunt_kalender_refresh() {
	$res = wp_remote_get( VIELBUNT_KALENDER_ICS, array( 'timeout' => 20 ) );
	$ics = is_wp_error( $res ) ? '' : (string) wp_remote_retrieve_body( $res );
	if ( 200 !== (int) wp_remote_retrieve_response_code( $res ) || false === strpos( $ics, 'BEGIN:VCALENDAR' ) || false === strpos( $ics, 'END:VCALENDAR' ) ) {
		return false; // alte Liste behalten
	}
	$from = ( new DateTimeImmutable( 'today', vielbunt_kalender_tz() ) )->getTimestamp();
	$list = vielbunt_kalender_list( $ics, $from, $from + VIELBUNT_KALENDER_TAGE * DAY_IN_SECONDS );
	$old  = get_option( VIELBUNT_KALENDER_OPTION, array() );
	update_option( VIELBUNT_KALENDER_OPTION, array( 'stand' => VIELBUNT_KALENDER_STAND, 'zeit' => time(), 'termine' => $list ), false );
	// nur Kommendes vergleichen, sonst würde jeder neue Tag die Seiten neu bauen
	$upcoming = static function ( $l ) use ( $from ) {
		return array_values( array_filter( (array) $l, static function ( $t ) use ( $from ) { return $t['s'] >= $from && $t['s'] < $from + 60 * DAY_IN_SECONDS; } ) );
	};
	if ( function_exists( 'vbperf_purge_listing_pages' ) && $upcoming( isset( $old['termine'] ) ? $old['termine'] : array() ) !== $upcoming( $list ) ) {
		vbperf_purge_listing_pages();
	}
	return true;
}
add_action( 'vielbunt_kalender_refresh', 'vielbunt_kalender_refresh' );

function vielbunt_kalender_interval( $schedules ) {
	$schedules['vielbunt_3h'] = array( 'interval' => 3 * HOUR_IN_SECONDS, 'display' => 'Alle 3 Stunden (vielbunt Kalender)' );
	return $schedules;
}
add_filter( 'cron_schedules', 'vielbunt_kalender_interval' ); // phpcs:ignore WordPress.WP.CronInterval

function vielbunt_kalender_schedule() {
	if ( ! wp_next_scheduled( 'vielbunt_kalender_refresh' ) ) {
		wp_schedule_event( time(), 'vielbunt_3h', 'vielbunt_kalender_refresh' );
		return;
	}
	$data = get_option( VIELBUNT_KALENDER_OPTION, array() );
	if ( ! empty( $data['termine'] ) && ( empty( $data['stand'] ) || VIELBUNT_KALENDER_STAND !== $data['stand'] ) && ! get_transient( 'vielbunt_kalender_neu' ) ) {
		set_transient( 'vielbunt_kalender_neu', 1, 10 * MINUTE_IN_SECONDS );
		wp_clear_scheduled_hook( 'vielbunt_kalender_refresh' );
		wp_schedule_event( time(), 'vielbunt_3h', 'vielbunt_kalender_refresh' );
	}
}
add_action( 'init', 'vielbunt_kalender_schedule', 30 );

/* ---------- Nachschlagen ---------- */

/* Nächster Termin, in dessen Titel ein Wort mit einem der Suchwörter ANFÄNGT.
   "laufen" findet also "laufen*", aber nicht "Schlittschuhlaufen". */
function vielbunt_kalender_next( $words, $now = null ) {
	$data = get_option( VIELBUNT_KALENDER_OPTION, array() );
	$now  = null === $now ? time() : $now;
	if ( empty( $data['termine'] ) || $data['zeit'] < $now - 14 * DAY_IN_SECONDS ) {
		return null;
	}
	$words = vielbunt_topic_words( $words );
	if ( ! $words ) {
		return null;
	}
	$rx    = '/(?<![\p{L}\p{N}])(?:' . implode( '|', array_map( static function ( $w ) { return preg_quote( $w, '/' ); }, $words ) ) . ')/iu';
	$today = ( new DateTimeImmutable( '@' . $now ) )->setTimezone( vielbunt_kalender_tz() )->setTime( 0, 0 )->getTimestamp();
	foreach ( $data['termine'] as $t ) {
		if ( $t['s'] < $today || ! preg_match( $rx, $t['t'] ) || preg_match( '/abgesagt|entfällt|fällt aus|treffen der ag|leitungstreffen/iu', $t['t'] ) ) {
			continue;
		}
		return $t;
	}
	return null;
}

function vielbunt_kalender_label( $t ) {
	$label = wp_date( 'D, j. F', $t['s'], vielbunt_kalender_tz() );
	if ( wp_date( 'Y', $t['s'], vielbunt_kalender_tz() ) !== wp_date( 'Y', null, vielbunt_kalender_tz() ) && $t['s'] > time() + 90 * DAY_IN_SECONDS ) {
		$label .= wp_date( ' Y', $t['s'], vielbunt_kalender_tz() );
	}
	return $t['d'] ? $label : $label . ', ' . wp_date( 'G:i', $t['s'], vielbunt_kalender_tz() ) . ' Uhr';
}
