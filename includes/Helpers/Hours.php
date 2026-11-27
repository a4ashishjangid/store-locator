<?php

namespace StoreLocator\Helpers;

defined( 'ABSPATH' ) || exit;

class Hours {

	/**
	 * Standard days of the week in order.
	 *
	 * @return array
	 */
	public static function get_days() {
		return [
			'monday'    => __( 'Monday', 'store-locator' ),
			'tuesday'   => __( 'Tuesday', 'store-locator' ),
			'wednesday' => __( 'Wednesday', 'store-locator' ),
			'thursday'  => __( 'Thursday', 'store-locator' ),
			'friday'    => __( 'Friday', 'store-locator' ),
			'saturday'  => __( 'Saturday', 'store-locator' ),
			'sunday'    => __( 'Sunday', 'store-locator' ),
		];
	}

	/**
	 * Formats raw hours array or string for a store.
	 *
	 * @param int|array $store_or_id
	 * @return array
	 */
	public static function get_store_hours( $store_or_id ) {
		$post_id = is_numeric( $store_or_id ) ? (int) $store_or_id : ( isset( $store_or_id['id'] ) ? (int) $store_or_id['id'] : 0 );
		if ( ! $post_id ) {
			return [];
		}

		$raw = get_post_meta( $post_id, '_store_hours', true );
		if ( is_string( $raw ) && ! empty( $raw ) ) {
			$decoded = json_decode( $raw, true );
			if ( json_last_error() === JSON_ERROR_NONE && is_array( $decoded ) ) {
				$raw = $decoded;
			}
		}

		if ( ! is_array( $raw ) ) {
			$raw = [];
		}

		$formatted = [];
		foreach ( self::get_days() as $key => $label ) {
			$day_data = isset( $raw[ $key ] ) ? $raw[ $key ] : [];
			$is_closed = ! empty( $day_data['closed'] );
			$open      = isset( $day_data['open'] ) ? trim( $day_data['open'] ) : '';
			$close     = isset( $day_data['close'] ) ? trim( $day_data['close'] ) : '';

			if ( $is_closed ) {
				$display = __( 'Closed', 'store-locator' );
			} elseif ( ! empty( $open ) && ! empty( $close ) ) {
				$display = self::format_time( $open ) . ' - ' . self::format_time( $close );
			} elseif ( ! empty( $open ) ) {
				$display = self::format_time( $open );
			} else {
				$display = __( 'Closed', 'store-locator' );
			}

			$formatted[ $key ] = [
				'label'     => $label,
				'open'      => $open,
				'close'     => $close,
				'closed'    => $is_closed,
				'formatted' => $display,
			];
		}

		return $formatted;
	}

	/**
	 * Formats a 24h or 12h time string nicely (e.g. "08:00" -> "8:00am").
	 *
	 * @param string $time
	 * @return string
	 */
	public static function format_time( $time ) {
		$time = trim( $time );
		if ( empty( $time ) ) {
			return '';
		}

		$timestamp = strtotime( $time );
		if ( false === $timestamp ) {
			return $time;
		}

		return date_i18n( 'g:ia', $timestamp );
	}

	/**
	 * Get current day key (lowercase: monday..sunday) based on WP timezone.
	 *
	 * @return string
	 */
	public static function get_current_day_key() {
		$timezone = wp_timezone();
		$now      = new \DateTime( 'now', $timezone );
		return strtolower( $now->format( 'l' ) );
	}

	/**
	 * Get today's hours display string (e.g. "8:00am - 5:00pm" or "Closed").
	 *
	 * @param int $post_id
	 * @return string
	 */
	public static function get_today_display( $post_id ) {
		$hours = self::get_store_hours( $post_id );
		$today_key = self::get_current_day_key();

		if ( isset( $hours[ $today_key ]['formatted'] ) ) {
			return $hours[ $today_key ]['formatted'];
		}

		return __( 'Closed', 'store-locator' );
	}
}
