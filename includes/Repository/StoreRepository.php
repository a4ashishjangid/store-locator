<?php

namespace StoreLocator\Repository;

defined( 'ABSPATH' ) || exit;

class StoreRepository {

	public function get_all_stores( $country = '' ) {
		$args = [
			'post_type'      => 'store',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'orderby'        => 'title',
			'order'          => 'ASC'
		];

		$country_clause = $this->get_country_meta_query( $country );
		if ( ! empty( $country_clause ) ) {
			$args['meta_query'] = [ $country_clause ];
		}

		$query = new \WP_Query( $args );
		return $this->format_stores( $query->posts );
	}

	public function get_paginated_stores( $page = 1, $per_page = 10, $country = '' ) {
		$args = [
			'post_type'      => 'store',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'post_status'    => 'publish',
			'orderby'        => 'title',
			'order'          => 'ASC'
		];

		$country_clause = $this->get_country_meta_query( $country );
		if ( ! empty( $country_clause ) ) {
			$args['meta_query'] = [ $country_clause ];
		}

		$query = new \WP_Query( $args );
		return [
			'stores'      => $this->format_stores( $query->posts ),
			'total_pages' => $query->max_num_pages,
			'total_posts' => $query->found_posts
		];
	}

	public function search_stores( $search_query, $limit = 20, $country = '' ) {
		$country_clause = $this->get_country_meta_query( $country );

		// 1. Search by Post Title (Priority)
		$args_title = [
			'post_type'      => 'store',
			'posts_per_page' => $limit,
			'post_status'    => 'publish',
			's'              => $search_query,
		];
		if ( ! empty( $country_clause ) ) {
			$args_title['meta_query'] = [ $country_clause ];
		}
		$query_title = new \WP_Query( $args_title );
		$results_title = $query_title->posts;

		// 2. Search by Address Meta Fields
		$meta_fields_query = [
			'relation' => 'OR',
			[ 'key' => '_store_street',   'value' => $search_query, 'compare' => 'LIKE' ],
			[ 'key' => '_store_suburb',   'value' => $search_query, 'compare' => 'LIKE' ],
			[ 'key' => '_store_state',    'value' => $search_query, 'compare' => 'LIKE' ],
			[ 'key' => '_store_postcode', 'value' => $search_query, 'compare' => 'LIKE' ],
		];
		if ( empty( $country ) ) {
			$meta_fields_query[] = [ 'key' => '_store_country', 'value' => $search_query, 'compare' => 'LIKE' ];
		}

		$args_meta = [
			'post_type'      => 'store',
			'posts_per_page' => $limit,
			'post_status'    => 'publish',
			'meta_query'     => ! empty( $country_clause )
				? [ 'relation' => 'AND', $country_clause, $meta_fields_query ]
				: $meta_fields_query,
		];
		$query_meta = new \WP_Query( $args_meta );
		$results_meta = $query_meta->posts;

		// Combine results: Title matches first, then Meta matches
		$combined_results = array_merge( $results_title, $results_meta );

		// Remove duplicates based on Post ID
		$unique_results = [];
		$seen_ids = [];
		foreach ( $combined_results as $post ) {
			if ( ! in_array( $post->ID, $seen_ids, true ) ) {
				$unique_results[] = $post;
				$seen_ids[]       = $post->ID;
			}
		}

		if ( $limit > 0 && count( $unique_results ) > $limit ) {
			$unique_results = array_slice( $unique_results, 0, $limit );
		}

		return $this->format_stores( $unique_results );
	}

	public function get_nearest_stores( $lat, $lng, $limit = 10, $country = '' ) {
		$radius_limit = (int) \StoreLocator\Helpers\Config::get( 'search_radius', 50 );
		$country_clause = $this->get_country_meta_query( $country );

		// 1. Optimize with SQL bounding box constraint if radius limit is set
		if ( $radius_limit > 0 ) {
			$lat_delta = $radius_limit / 111.045;
			$lng_delta = $radius_limit / ( 111.045 * max( cos( deg2rad( $lat ) ), 0.01 ) );

			$lat_min = $lat - $lat_delta;
			$lat_max = $lat + $lat_delta;
			$lng_min = $lng - $lng_delta;
			$lng_max = $lng + $lng_delta;

			$geo_conditions = [
				'relation' => 'AND',
				[
					'key'     => '_store_latitude',
					'value'   => [ $lat_min, $lat_max ],
					'type'    => 'DECIMAL(10,6)',
					'compare' => 'BETWEEN',
				],
				[
					'key'     => '_store_longitude',
					'value'   => [ $lng_min, $lng_max ],
					'type'    => 'DECIMAL(10,6)',
					'compare' => 'BETWEEN',
				],
			];

			$args = [
				'post_type'      => 'store',
				'posts_per_page' => 100, // Candidate window for distance sorting
				'post_status'    => 'publish',
				'meta_query'     => ! empty( $country_clause )
					? [ 'relation' => 'AND', $country_clause, $geo_conditions ]
					: $geo_conditions,
			];

			$query = new \WP_Query( $args );
			$stores = $this->format_stores( $query->posts );

			// If bounding box returned no stores, fallback to candidate window in this country
			if ( empty( $stores ) ) {
				$fallback_args = [
					'post_type'      => 'store',
					'posts_per_page' => 200,
					'post_status'    => 'publish',
				];
				if ( ! empty( $country_clause ) ) {
					$fallback_args['meta_query'] = [ $country_clause ];
				}
				$fallback_query = new \WP_Query( $fallback_args );
				$stores = $this->format_stores( $fallback_query->posts );
			}
		} else {
			$fallback_args = [
				'post_type'      => 'store',
				'posts_per_page' => 200,
				'post_status'    => 'publish',
			];
			if ( ! empty( $country_clause ) ) {
				$fallback_args['meta_query'] = [ $country_clause ];
			}
			$fallback_query = new \WP_Query( $fallback_args );
			$stores = $this->format_stores( $fallback_query->posts );
		}

		$nearest = [];

		foreach ( $stores as $store ) {
			if ( ! empty( $store['lat'] ) && ! empty( $store['lng'] ) ) {
				$distance = $this->calculate_distance( $lat, $lng, (float) $store['lat'], (float) $store['lng'] );
				
				// Only add if there's no limit (0) or if it's within the configured radius
				if ( $radius_limit === 0 || $distance <= $radius_limit ) {
					$store['distance'] = round( $distance, 1 );
					$nearest[] = $store;
				}
			}
		}

		// Sort by distance (closest first)
		usort( $nearest, function( $a, $b ) {
			return $a['distance'] <=> $b['distance'];
		} );

		// Return only the closest ones up to the limit
		return array_slice( $nearest, 0, $limit );
	}

	/**
	 * Fetches distinct countries from published stores with transient caching.
	 *
	 * @return array Array of countries, each with 'code', 'name', and 'count'.
	 */
	public function get_active_countries() {
		$cached = get_transient( 'sl_frontend_countries' );
		if ( false !== $cached && is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;
		$results = $wpdb->get_results(
			"SELECT pm.meta_value as country_name, COUNT(p.ID) as store_count
			 FROM {$wpdb->postmeta} pm
			 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key = '_store_country' 
			   AND pm.meta_value != ''
			   AND p.post_status = 'publish'
			   AND p.post_type = 'store'
			 GROUP BY pm.meta_value
			 ORDER BY store_count DESC, pm.meta_value ASC"
		);

		$countries = [];
		foreach ( $results as $row ) {
			$raw_name = trim( $row->country_name );
			if ( empty( $raw_name ) ) {
				continue;
			}
			$clean_name = $this->clean_country_name( $raw_name );
			$code       = $this->country_name_to_iso( $raw_name );

			if ( ! isset( $countries[ $code ] ) ) {
				$countries[ $code ] = [
					'code'  => $code,
					'name'  => $clean_name,
					'count' => (int) $row->store_count,
				];
			} else {
				$countries[ $code ]['count'] += (int) $row->store_count;
			}
		}

		$country_list = array_values( $countries );

		// Fallback if no countries found in postmeta
		if ( empty( $country_list ) ) {
			$country_list = [
				[ 'code' => 'au', 'name' => 'Australia', 'count' => 0 ]
			];
		}

		// Cache for 24 hours
		set_transient( 'sl_frontend_countries', $country_list, DAY_IN_SECONDS );

		return $country_list;
	}

	/**
	 * Builds a meta_query clause for a given country code.
	 *
	 * @param string $country_code
	 * @return array
	 */
	public function get_country_meta_query( $country_code ) {
		if ( empty( $country_code ) || $country_code === 'all' ) {
			return [];
		}
		$country_code = strtolower( trim( $country_code ) );
		$clauses = [
			[ 'key' => '_store_country', 'value' => $country_code, 'compare' => '=' ]
		];

		if ( $country_code === 'au' ) {
			$clauses[] = [ 'key' => '_store_country', 'value' => 'Australia', 'compare' => 'LIKE' ];
		} elseif ( $country_code === 'nz' ) {
			$clauses[] = [ 'key' => '_store_country', 'value' => 'Zealand', 'compare' => 'LIKE' ];
		} elseif ( $country_code === 'gb' || $country_code === 'uk' ) {
			$clauses[] = [ 'key' => '_store_country', 'value' => 'Kingdom', 'compare' => 'LIKE' ];
			$clauses[] = [ 'key' => '_store_country', 'value' => 'UK', 'compare' => '=' ];
		} elseif ( $country_code === 'us' ) {
			$clauses[] = [ 'key' => '_store_country', 'value' => 'United States', 'compare' => 'LIKE' ];
			$clauses[] = [ 'key' => '_store_country', 'value' => 'USA', 'compare' => '=' ];
		} elseif ( $country_code === 'ca' ) {
			$clauses[] = [ 'key' => '_store_country', 'value' => 'Canada', 'compare' => 'LIKE' ];
		} else {
			$clauses[] = [ 'key' => '_store_country', 'value' => $country_code, 'compare' => 'LIKE' ];
		}

		return [
			'relation' => 'OR',
			...$clauses
		];
	}

	/**
	 * Normalizes country names for display (e.g. cleans Nominatim's "New Zealand / Aotearoa").
	 */
	public function clean_country_name( $name ) {
		if ( stripos( $name, 'Zealand' ) !== false ) {
			return 'New Zealand';
		}
		if ( stripos( $name, 'Australia' ) !== false ) {
			return 'Australia';
		}
		if ( stripos( $name, 'United Kingdom' ) !== false || strtolower( trim( $name ) ) === 'uk' ) {
			return 'United Kingdom';
		}
		if ( stripos( $name, 'United States' ) !== false || strtolower( trim( $name ) ) === 'usa' ) {
			return 'United States';
		}
		if ( stripos( $name, 'Canada' ) !== false ) {
			return 'Canada';
		}
		$parts = explode( '/', $name );
		return trim( $parts[0] );
	}

	/**
	 * Maps country name string to standard 2-letter ISO code.
	 */
	public function country_name_to_iso( $name ) {
		$lc = strtolower( $name );
		if ( strpos( $lc, 'australia' ) !== false ) return 'au';
		if ( strpos( $lc, 'zealand' ) !== false )   return 'nz';
		if ( strpos( $lc, 'kingdom' ) !== false || $lc === 'uk' || strpos( $lc, 'britain' ) !== false ) return 'gb';
		if ( strpos( $lc, 'united states' ) !== false || $lc === 'usa' || $lc === 'us' ) return 'us';
		if ( strpos( $lc, 'canada' ) !== false )    return 'ca';
		return substr( preg_replace( '/[^a-z]/', '', $lc ), 0, 2 );
	}

	private function calculate_distance( $lat1, $lon1, $lat2, $lon2, $unit = 'K' ) {
		$theta = $lon1 - $lon2;
		$dist = sin( deg2rad( $lat1 ) ) * sin( deg2rad( $lat2 ) ) +  cos( deg2rad( $lat1 ) ) * cos( deg2rad( $lat2 ) ) * cos( deg2rad( $theta ) );
		$dist = acos( min( max( $dist, -1.0 ), 1.0 ) );
		$dist = rad2deg( $dist );
		$miles = $dist * 60 * 1.1515;
		$unit = strtoupper( $unit );

		if ( $unit == "K" ) {
			return ( $miles * 1.609344 );
		} else if ( $unit == "N" ) {
			return ( $miles * 0.8684 );
		} else {
			return $miles;
		}
	}

	private function format_stores( $posts ) {
		$provider  = \StoreLocator\Helpers\Config::get( 'location_provider', 'internal' );
		$formatted = [];
		foreach ( $posts as $post ) {
			$meta = get_post_custom( $post->ID );
			$get = function( $key ) use ( $meta ) {
				return isset( $meta[ $key ][0] ) ? $meta[ $key ][0] : '';
			};

			$thumbnail_id = get_post_thumbnail_id( $post->ID );
			$image_url    = $thumbnail_id ? wp_get_attachment_image_url( $thumbnail_id, 'medium' ) : '';

			$street   = $get( '_store_street' );
			$suburb   = $get( '_store_suburb' );
			$state    = $get( '_store_state' );
			$postcode = $get( '_store_postcode' );
			$country  = $get( '_store_country' );
			$lat      = $get( '_store_latitude' );
			$lng      = $get( '_store_longitude' );

			$address_parts = array_filter( [ $street, $suburb, $state, $postcode, $country ] );
			$full_address  = implode( ', ', $address_parts );

			if ( $provider === 'osm' && ! empty( $lat ) && ! empty( $lng ) ) {
				$directions_url = 'https://www.openstreetmap.org/?mlat=' . rawurlencode( $lat ) . '&mlon=' . rawurlencode( $lng ) . '#map=16/' . rawurlencode( $lat ) . '/' . rawurlencode( $lng );
			} elseif ( ! empty( $lat ) && ! empty( $lng ) ) {
				$directions_url = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $lat . ',' . $lng );
			} else {
				$directions_url = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $full_address );
			}

			$store_item = [
				'id'             => $post->ID,
				'title'          => $post->post_title,
				'street'         => $street,
				'suburb'         => $suburb,
				'state'          => $state,
				'postcode'       => $postcode,
				'country'        => $country,
				'full_address'   => $full_address,
				'lat'            => $lat,
				'lng'            => $lng,
				'phone'          => $get( '_store_phone' ),
				'email'          => $get( '_store_email' ),
				'website'        => $get( '_store_website' ),
				'premium'        => $get( '_store_premium' ),
				'image'          => $image_url,
				'hours_today'    => \StoreLocator\Helpers\Hours::get_today_display( $post->ID ),
				'hours'          => \StoreLocator\Helpers\Hours::get_store_hours( $post->ID ),
				'directions_url' => $directions_url,
			];

			$formatted[] = apply_filters( 'store_locator_formatted_store', $store_item, $post );
		}
		return $formatted;
	}
}
