<?php
/**
 * Google Search Console Integration
 *
 * Gestisce l'integrazione con Google Search Console API
 * per importare dati performance e identificare opportunità SEO
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe per integrazione Google Search Console
 */
class SAG_GSC_Integration {

	/**
	 * Istanza database
	 */
	private $db;

	/**
	 * Google OAuth2 Client ID
	 */
	private $client_id;

	/**
	 * Google OAuth2 Client Secret
	 */
	private $client_secret;

	/**
	 * Google OAuth2 Redirect URI
	 */
	private $redirect_uri;

	/**
	 * Costruttore
	 */
	public function __construct() {
		$this->db = new SAG_Database();

		// Configurazione OAuth2 (da settings)
		$this->client_id     = get_option( 'sag_gsc_client_id', '' );
		$this->client_secret = get_option( 'sag_gsc_client_secret', '' );
		$this->redirect_uri  = admin_url( 'admin.php?page=seo-article-generator-settings&gsc_callback=1' );
	}

	/**
	 * Verifica se RankMath PRO è attivo e ha dati GSC
	 *
	 * @return bool
	 */
	public function is_rankmath_available() {
		// Verifica se RankMath è attivo
		if ( ! defined( 'RANK_MATH_VERSION' ) ) {
			return false;
		}

		// Verifica se ha modulo Analytics
		if ( ! class_exists( 'RankMath\\Analytics\\Analytics' ) ) {
			return false;
		}

		// Verifica se tabella GSC esiste
		global $wpdb;
		$table_name = $wpdb->prefix . 'rank_math_analytics_gsc';
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) === $table_name;

		if ( ! $table_exists ) {
			return false;
		}

		// Verifica se ha dati
		$has_data = $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name}" ) > 0;

		return $has_data;
	}

	/**
	 * Ottieni dati GSC da RankMath
	 *
	 * @param array $args Argomenti query
	 * @return array|false Dati GSC o false
	 */
	public function fetch_rankmath_gsc_data( $args = array() ) {
		if ( ! $this->is_rankmath_available() ) {
			return false;
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'rank_math_analytics_gsc';

		$defaults = array(
			'days'   => 30,
			'limit'  => 1000,
			'offset' => 0,
		);

		$args = wp_parse_args( $args, $defaults );

		// Query dati RankMath
		$date_from = date( 'Y-m-d', strtotime( "-{$args['days']} days" ) );

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					query,
					page,
					SUM(impressions) as impressions,
					SUM(clicks) as clicks,
					AVG(ctr) as ctr,
					AVG(position) as position,
					MIN(created) as date_start,
					MAX(created) as date_end
				FROM {$table_name}
				WHERE created >= %s
				GROUP BY query, page
				ORDER BY impressions DESC
				LIMIT %d OFFSET %d",
				$date_from,
				$args['limit'],
				$args['offset']
			)
		);

		return $results;
	}

	/**
	 * Importa dati da RankMath nel nostro database
	 *
	 * @param array $args Argomenti
	 * @return array Risultati import
	 */
	public function import_from_rankmath( $args = array() ) {
		if ( ! $this->is_rankmath_available() ) {
			return array(
				'success' => false,
				'error'   => 'RankMath PRO non disponibile o senza dati GSC',
			);
		}

		$rankmath_data = $this->fetch_rankmath_gsc_data( $args );

		if ( empty( $rankmath_data ) ) {
			return array(
				'success' => false,
				'error'   => 'Nessun dato disponibile in RankMath',
			);
		}

		$imported = 0;
		$skipped  = 0;

		foreach ( $rankmath_data as $row ) {
			// Trova post_id dalla URL
			$post_id = url_to_postid( $row->page );

			// Verifica se già esiste questo record
			global $wpdb;
			$gsc_table = $wpdb->prefix . 'sag_gsc_data';
			$exists = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$gsc_table}
					WHERE query = %s
					AND date_start = %s
					AND date_end = %s
					LIMIT 1",
					$row->query,
					$row->date_start,
					$row->date_end
				)
			);

			if ( $exists ) {
				$skipped++;
				continue;
			}

			// Salva dati
			$saved = $this->db->insert_gsc_data( array(
				'post_id'     => $post_id > 0 ? $post_id : null,
				'query'       => $row->query,
				'impressions' => (int) $row->impressions,
				'clicks'      => (int) $row->clicks,
				'ctr'         => (float) $row->ctr,
				'position'    => (float) $row->position,
				'date_start'  => $row->date_start,
				'date_end'    => $row->date_end,
			) );

			if ( $saved ) {
				$imported++;
			} else {
				$skipped++;
			}
		}

		return array(
			'success'  => true,
			'imported' => $imported,
			'skipped'  => $skipped,
			'total'    => count( $rankmath_data ),
		);
	}

	/**
	 * Ottieni metriche aggregate da RankMath
	 *
	 * @param int $days Numero di giorni
	 * @return object|false
	 */
	public function get_rankmath_aggregate_metrics( $days = 30 ) {
		if ( ! $this->is_rankmath_available() ) {
			return false;
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'rank_math_analytics_gsc';
		$date_from = date( 'Y-m-d', strtotime( "-{$days} days" ) );

		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT
					SUM(impressions) as total_impressions,
					SUM(clicks) as total_clicks,
					AVG(ctr) as avg_ctr,
					AVG(position) as avg_position
				FROM {$table_name}
				WHERE created >= %s",
				$date_from
			)
		);
	}

	/**
	 * Ottieni trend giornaliero da RankMath
	 *
	 * @param int $days Numero di giorni
	 * @return array
	 */
	public function get_rankmath_daily_trend( $days = 30 ) {
		if ( ! $this->is_rankmath_available() ) {
			return array();
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'rank_math_analytics_gsc';
		$date_from = date( 'Y-m-d', strtotime( "-{$days} days" ) );

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					DATE(created) as date,
					SUM(impressions) as impressions,
					SUM(clicks) as clicks,
					AVG(ctr) as ctr,
					AVG(position) as position
				FROM {$table_name}
				WHERE created >= %s
				GROUP BY DATE(created)
				ORDER BY date ASC",
				$date_from
			)
		);

		return $results;
	}

	/**
	 * Verifica se GSC è connesso
	 *
	 * @return bool
	 */
	public function is_connected() {
		$access_token = get_option( 'sag_gsc_access_token', '' );
		return ! empty( $access_token );
	}

	/**
	 * Ottieni URL per OAuth2 autorizzazione
	 *
	 * @return string URL autorizzazione
	 */
	public function get_authorization_url() {
		if ( empty( $this->client_id ) ) {
			return '';
		}

		$params = array(
			'client_id'     => $this->client_id,
			'redirect_uri'  => $this->redirect_uri,
			'response_type' => 'code',
			'scope'         => 'https://www.googleapis.com/auth/webmasters.readonly',
			'access_type'   => 'offline',
			'prompt'        => 'consent',
		);

		return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query( $params );
	}

	/**
	 * Scambia authorization code per access token
	 *
	 * @param string $code Authorization code
	 * @return bool True se successo
	 */
	public function exchange_code_for_token( $code ) {
		if ( empty( $this->client_id ) || empty( $this->client_secret ) ) {
			return false;
		}

		$response = wp_remote_post(
			'https://oauth2.googleapis.com/token',
			array(
				'body' => array(
					'code'          => $code,
					'client_id'     => $this->client_id,
					'client_secret' => $this->client_secret,
					'redirect_uri'  => $this->redirect_uri,
					'grant_type'    => 'authorization_code',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			error_log( 'SAG GSC Token Exchange Error: ' . $response->get_error_message() );
			return false;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! empty( $data['access_token'] ) ) {
			update_option( 'sag_gsc_access_token', $data['access_token'] );
			update_option( 'sag_gsc_refresh_token', $data['refresh_token'] ?? '' );
			update_option( 'sag_gsc_token_expires', time() + ( $data['expires_in'] ?? 3600 ) );
			return true;
		}

		return false;
	}

	/**
	 * Refresh access token
	 *
	 * @return bool True se successo
	 */
	private function refresh_access_token() {
		$refresh_token = get_option( 'sag_gsc_refresh_token', '' );

		if ( empty( $refresh_token ) || empty( $this->client_id ) || empty( $this->client_secret ) ) {
			return false;
		}

		$response = wp_remote_post(
			'https://oauth2.googleapis.com/token',
			array(
				'body' => array(
					'client_id'     => $this->client_id,
					'client_secret' => $this->client_secret,
					'refresh_token' => $refresh_token,
					'grant_type'    => 'refresh_token',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			error_log( 'SAG GSC Token Refresh Error: ' . $response->get_error_message() );
			return false;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! empty( $data['access_token'] ) ) {
			update_option( 'sag_gsc_access_token', $data['access_token'] );
			update_option( 'sag_gsc_token_expires', time() + ( $data['expires_in'] ?? 3600 ) );
			return true;
		}

		return false;
	}

	/**
	 * Ottieni access token valido
	 *
	 * @return string|false Access token o false
	 */
	private function get_valid_access_token() {
		$access_token = get_option( 'sag_gsc_access_token', '' );
		$expires      = get_option( 'sag_gsc_token_expires', 0 );

		// Verifica se token è scaduto
		if ( time() >= $expires - 300 ) { // Refresh 5 minuti prima della scadenza
			if ( ! $this->refresh_access_token() ) {
				return false;
			}
			$access_token = get_option( 'sag_gsc_access_token', '' );
		}

		return $access_token;
	}

	/**
	 * Disconnetti GSC
	 */
	public function disconnect() {
		delete_option( 'sag_gsc_access_token' );
		delete_option( 'sag_gsc_refresh_token' );
		delete_option( 'sag_gsc_token_expires' );
		delete_option( 'sag_gsc_site_url' );
	}

	/**
	 * Ottieni lista siti disponibili
	 *
	 * @return array|false Array di siti o false
	 */
	public function get_sites() {
		$access_token = $this->get_valid_access_token();

		if ( ! $access_token ) {
			return false;
		}

		$response = wp_remote_get(
			'https://www.googleapis.com/webmasters/v3/sites',
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $access_token,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			error_log( 'SAG GSC Get Sites Error: ' . $response->get_error_message() );
			return false;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		return $data['siteEntry'] ?? array();
	}

	/**
	 * Importa dati performance da GSC
	 *
	 * @param array $args Argomenti query
	 * @return array|false Dati performance o false
	 */
	public function fetch_performance_data( $args = array() ) {
		$access_token = $this->get_valid_access_token();
		$site_url     = get_option( 'sag_gsc_site_url', '' );

		if ( ! $access_token || ! $site_url ) {
			return false;
		}

		$defaults = array(
			'startDate'  => date( 'Y-m-d', strtotime( '-30 days' ) ),
			'endDate'    => date( 'Y-m-d', strtotime( '-1 day' ) ),
			'dimensions' => array( 'query', 'page' ),
			'rowLimit'   => 1000,
		);

		$args = wp_parse_args( $args, $defaults );

		$body = array(
			'startDate'  => $args['startDate'],
			'endDate'    => $args['endDate'],
			'dimensions' => $args['dimensions'],
			'rowLimit'   => $args['rowLimit'],
		);

		$url = sprintf(
			'https://www.googleapis.com/webmasters/v3/sites/%s/searchAnalytics/query',
			rawurlencode( $site_url )
		);

		$response = wp_remote_post(
			$url,
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $access_token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			error_log( 'SAG GSC Fetch Performance Error: ' . $response->get_error_message() );
			return false;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		return $data['rows'] ?? array();
	}

	/**
	 * Importa e salva dati nel database
	 *
	 * @param array $args Argomenti query
	 * @return array Risultati import
	 */
	public function import_and_save_data( $args = array() ) {
		$performance_data = $this->fetch_performance_data( $args );

		if ( ! $performance_data ) {
			return array(
				'success' => false,
				'error'   => 'Impossibile recuperare dati da GSC',
			);
		}

		$imported = 0;
		$skipped  = 0;

		$date_start = $args['startDate'] ?? date( 'Y-m-d', strtotime( '-30 days' ) );
		$date_end   = $args['endDate'] ?? date( 'Y-m-d', strtotime( '-1 day' ) );

		foreach ( $performance_data as $row ) {
			$query = $row['keys'][0] ?? '';
			$page  = $row['keys'][1] ?? '';

			if ( empty( $query ) ) {
				$skipped++;
				continue;
			}

			// Trova post_id dalla URL
			$post_id = url_to_postid( $page );

			// Salva dati
			$saved = $this->db->insert_gsc_data( array(
				'post_id'     => $post_id > 0 ? $post_id : null,
				'query'       => $query,
				'impressions' => $row['impressions'] ?? 0,
				'clicks'      => $row['clicks'] ?? 0,
				'ctr'         => $row['ctr'] ?? 0,
				'position'    => $row['position'] ?? 0,
				'date_start'  => $date_start,
				'date_end'    => $date_end,
			) );

			if ( $saved ) {
				$imported++;
			} else {
				$skipped++;
			}
		}

		return array(
			'success'  => true,
			'imported' => $imported,
			'skipped'  => $skipped,
			'total'    => count( $performance_data ),
		);
	}

	/**
	 * Ottieni opportunità di ottimizzazione
	 * (query con alte impressioni ma basso CTR o posizione bassa)
	 *
	 * @param int $limit Limite risultati
	 * @return array
	 */
	public function get_optimization_opportunities( $limit = 20 ) {
		return $this->db->get_gsc_opportunities( $limit );
	}

	/**
	 * Ottieni performance per post specifico
	 *
	 * @param int $post_id ID post
	 * @return array
	 */
	public function get_post_performance( $post_id ) {
		$data = $this->db->get_gsc_data_by_post( $post_id );

		// Calcola metriche aggregate
		$totals = array(
			'total_impressions' => 0,
			'total_clicks'      => 0,
			'avg_ctr'           => 0,
			'avg_position'      => 0,
			'top_queries'       => array(),
		);

		$ctr_sum = 0;
		$pos_sum = 0;

		foreach ( $data as $row ) {
			$totals['total_impressions'] += $row->impressions;
			$totals['total_clicks']      += $row->clicks;
			$ctr_sum += $row->ctr;
			$pos_sum += $row->position;
		}

		if ( count( $data ) > 0 ) {
			$totals['avg_ctr']      = round( $ctr_sum / count( $data ), 4 );
			$totals['avg_position'] = round( $pos_sum / count( $data ), 2 );
		}

		// Top 10 query
		usort( $data, function( $a, $b ) {
			return $b->clicks - $a->clicks;
		} );

		$totals['top_queries'] = array_slice( $data, 0, 10 );

		return $totals;
	}

	/**
	 * Genera topic suggestions basati su query GSC
	 *
	 * @param int $limit Limite suggerimenti
	 * @return array
	 */
	public function get_topic_suggestions_from_gsc( $limit = 10 ) {
		// Ottieni opportunità (alte impressioni, basso CTR, posizione bassa)
		$opportunities = $this->get_optimization_opportunities( $limit * 2 );

		$suggestions = array();

		foreach ( $opportunities as $opp ) {
			// Verifica se abbiamo già un articolo su questo topic
			$existing_posts = get_posts( array(
				'post_type'   => 'post',
				'post_status' => 'any',
				's'           => $opp->query,
				'numberposts' => 1,
			) );

			// Se post_id è null, significa che non abbiamo ancora contenuto per questa query
			if ( ! $opp->post_id || empty( $existing_posts ) ) {
				$suggestions[] = array(
					'topic'       => $opp->query,
					'impressions' => $opp->impressions,
					'clicks'      => $opp->clicks,
					'ctr'         => $opp->ctr,
					'position'    => $opp->position,
					'opportunity_score' => ( $opp->impressions / 100 ) * ( 1 - $opp->ctr ) * ( $opp->position / 10 ),
					'reason'      => sprintf(
						'Alto potenziale: %d impressioni, CTR %.2f%%, posizione %.1f',
						$opp->impressions,
						$opp->ctr * 100,
						$opp->position
					),
				);
			}

			if ( count( $suggestions ) >= $limit ) {
				break;
			}
		}

		return $suggestions;
	}

	/**
	 * Ottieni statistiche GSC globali
	 *
	 * @return array
	 */
	public function get_stats() {
		// Prova prima con RankMath
		if ( $this->is_rankmath_available() ) {
			$metrics = $this->get_rankmath_aggregate_metrics( 30 );
			if ( $metrics ) {
				return array(
					'total_impressions' => (int) ( $metrics->total_impressions ?? 0 ),
					'total_clicks'      => (int) ( $metrics->total_clicks ?? 0 ),
					'avg_ctr'           => (float) ( $metrics->avg_ctr ?? 0 ),
					'avg_position'      => (float) ( $metrics->avg_position ?? 0 ),
					'source'            => 'rankmath',
				);
			}
		}

		// Fallback: usa nostri dati
		$metrics = $this->db->get_gsc_aggregate_metrics();

		return array(
			'total_impressions' => (int) ( $metrics->total_impressions ?? 0 ),
			'total_clicks'      => (int) ( $metrics->total_clicks ?? 0 ),
			'avg_ctr'           => (float) ( $metrics->avg_ctr ?? 0 ),
			'avg_position'      => (float) ( $metrics->avg_position ?? 0 ),
			'source'            => 'local',
		);
	}

	/**
	 * Ottieni dati per grafici performance nel tempo
	 *
	 * @param int $days Numero di giorni
	 * @return array
	 */
	public function get_performance_chart_data( $days = 30 ) {
		// Prova prima con RankMath
		if ( $this->is_rankmath_available() ) {
			$results = $this->get_rankmath_daily_trend( $days );

			if ( ! empty( $results ) ) {
				$chart_data = array(
					'labels'      => array(),
					'impressions' => array(),
					'clicks'      => array(),
					'ctr'         => array(),
					'position'    => array(),
				);

				foreach ( $results as $row ) {
					$chart_data['labels'][]      = $row->date;
					$chart_data['impressions'][] = (int) $row->impressions;
					$chart_data['clicks'][]      = (int) $row->clicks;
					$chart_data['ctr'][]         = round( (float) $row->ctr * 100, 2 );
					$chart_data['position'][]    = round( (float) $row->position, 1 );
				}

				return $chart_data;
			}
		}

		// Fallback: usa nostri dati
		global $wpdb;
		$gsc_table = $wpdb->prefix . 'sag_gsc_data';

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					date_start,
					SUM(impressions) as total_impressions,
					SUM(clicks) as total_clicks,
					AVG(ctr) as avg_ctr,
					AVG(position) as avg_position
				FROM {$gsc_table}
				WHERE date_start >= DATE_SUB(CURDATE(), INTERVAL %d DAY)
				GROUP BY date_start
				ORDER BY date_start ASC",
				$days
			)
		);

		$chart_data = array(
			'labels'      => array(),
			'impressions' => array(),
			'clicks'      => array(),
			'ctr'         => array(),
			'position'    => array(),
		);

		foreach ( $results as $row ) {
			$chart_data['labels'][]      = $row->date_start;
			$chart_data['impressions'][] = (int) $row->total_impressions;
			$chart_data['clicks'][]      = (int) $row->total_clicks;
			$chart_data['ctr'][]         = round( (float) $row->avg_ctr * 100, 2 );
			$chart_data['position'][]    = round( (float) $row->avg_position, 1 );
		}

		return $chart_data;
	}
}
