<?php
/**
 * Article Scheduler
 *
 * Gestisce la pianificazione automatica degli articoli:
 * - Auto-selezione topic trending
 * - Queue management
 * - Generazione batch programmata
 * - Check SERP periodici
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe Scheduler
 */
class SAG_Scheduler {

	/**
	 * Nome tabella queue
	 */
	private $queue_table;

	/**
	 * Topic Suggester
	 */
	private $suggester;

	/**
	 * Article Generator
	 */
	private $generator;

	/**
	 * Costruttore
	 */
	public function __construct() {
		global $wpdb;
		$this->queue_table = $wpdb->prefix . 'sag_article_queue';
		$this->suggester   = new SAG_Topic_Suggester();
		$this->generator   = new SAG_Article_Generator();
	}

	/**
	 * Crea piano di pubblicazione automatico
	 *
	 * @param array $args Argomenti pianificazione
	 * @return array|WP_Error Risultato o errore
	 */
	public function create_auto_schedule( $args ) {
		$defaults = array(
			'frequency'      => 'daily',     // daily, weekly, custom
			'articles_count' => 30,          // Quanti articoli pianificare
			'start_date'     => current_time( 'mysql' ),
			'model'          => 'google/gemini-2.5-flash',
			'length'         => 'medium',
			'categories'     => array(),
			'auto_trending'  => true,        // Auto-seleziona topic trending
		);

		$args = wp_parse_args( $args, $defaults );

		sag_log_error( 'Scheduler: create_auto_schedule called', $args );

		if ( ! sag_is_configured() ) {
			sag_log_error( 'Scheduler: Plugin not configured' );
			return new WP_Error( 'not_configured', __( 'Plugin non configurato', 'seo-article-generator' ) );
		}

		// Step 1: Genera topic trending
		sag_log_error( 'Scheduler: Generating trending topics', array( 'count' => $args['articles_count'] ) );
		$topics = $this->generate_trending_topics( $args['articles_count'] );

		if ( is_wp_error( $topics ) ) {
			sag_log_error( 'Scheduler: Error generating topics', array( 'error' => $topics->get_error_message() ) );
			return $topics;
		}

		sag_log_error( 'Scheduler: Topics generated', array( 'count' => count( $topics ) ) );

		// Step 2: Calcola date di pubblicazione
		$schedule_dates = $this->calculate_schedule_dates( $args['start_date'], $args['frequency'], count( $topics ) );

		// Step 3: Inserisci nella queue
		$queued = 0;
		foreach ( $topics as $i => $topic_data ) {
			$queue_id = $this->add_to_queue( array(
				'topic'          => $topic_data['topic'],
				'model'          => $args['model'],
				'length'         => $args['length'],
				'categories'     => $args['categories'],
				'scheduled_date' => $schedule_dates[ $i ],
				'priority'       => $topic_data['score'] >= 80 ? 10 : 5,
				'topic_score'    => $topic_data['score'],
				'trend_data'     => wp_json_encode( $topic_data ),
			) );

			if ( $queue_id ) {
				$queued++;
			}
		}

		sag_log_error( 'Scheduler: Queue populated', array( 'queued' => $queued, 'total_topics' => count( $topics ) ) );

		return array(
			'success'       => true,
			'queued_count'  => $queued,
			'topics'        => $topics,
			'schedule'      => $schedule_dates,
		);
	}

	/**
	 * Genera topic trending
	 *
	 * @param int $count Numero topic
	 * @return array|WP_Error Topic o errore
	 */
	private function generate_trending_topics( $count ) {
		// Usa Topic Suggester con focus su trending
		sag_log_error( 'Scheduler: Calling Topic Suggester', array( 'count' => $count ) );

		$suggestions = $this->suggester->suggest_topics( array(
			'count'            => $count,
			'include_trends'   => true,
			'exclude_existing' => true,
		) );

		if ( is_wp_error( $suggestions ) ) {
			sag_log_error( 'Scheduler: Topic Suggester returned error', array( 'error' => $suggestions->get_error_message() ) );
			return $suggestions;
		}

		sag_log_error( 'Scheduler: Topic Suggester returned', array( 'total_suggestions' => count( $suggestions ) ) );

		// Rimuovi market insights dalla lista
		if ( isset( $suggestions['_market_insights'] ) ) {
			unset( $suggestions['_market_insights'] );
		}

		// Filtra solo topic con score >= 50
		$filtered = array_filter( $suggestions, function( $topic ) {
			return isset( $topic['score'] ) && $topic['score'] >= 50;
		} );

		sag_log_error( 'Scheduler: Topics filtered', array(
			'before_filter' => count( $suggestions ),
			'after_filter' => count( $filtered ),
			'filtered_topics' => array_column( $filtered, 'topic' )
		) );

		return array_values( $filtered );
	}

	/**
	 * Calcola date di pianificazione
	 *
	 * @param string $start_date Data inizio
	 * @param string $frequency Frequenza
	 * @param int    $count Numero articoli
	 * @return array Date
	 */
	private function calculate_schedule_dates( $start_date, $frequency, $count ) {
		$dates = array();
		$current = strtotime( $start_date );

		$interval = array(
			'daily'   => DAY_IN_SECONDS,
			'weekly'  => WEEK_IN_SECONDS,
			'custom'  => DAY_IN_SECONDS * 3, // ogni 3 giorni
		);

		$seconds = isset( $interval[ $frequency ] ) ? $interval[ $frequency ] : $interval['daily'];

		for ( $i = 0; $i < $count; $i++ ) {
			$dates[] = date( 'Y-m-d H:i:s', $current );
			$current += $seconds;
		}

		return $dates;
	}

	/**
	 * Aggiungi articolo alla queue
	 *
	 * @param array $data Dati articolo
	 * @return int|false ID queue o false
	 */
	public function add_to_queue( $data ) {
		global $wpdb;

		$defaults = array(
			'topic'          => '',
			'model'          => 'google/gemini-2.5-flash',
			'length'         => 'medium',
			'categories'     => array(),
			'tags'           => array(),
			'scheduled_date' => current_time( 'mysql' ),
			'status'         => 'pending',
			'priority'       => 5,
			'topic_score'    => 0,
			'trend_data'     => null,
			'created_date'   => current_time( 'mysql' ),
		);

		$data = wp_parse_args( $data, $defaults );

		// Serializza array
		if ( is_array( $data['categories'] ) ) {
			$data['categories'] = maybe_serialize( $data['categories'] );
		}
		if ( is_array( $data['tags'] ) ) {
			$data['tags'] = maybe_serialize( $data['tags'] );
		}

		$result = $wpdb->insert(
			$this->queue_table,
			$data,
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
		);

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Ottieni articoli da processare
	 *
	 * @param int $limit Limite
	 * @return array Articoli
	 */
	public function get_pending_articles( $limit = 5 ) {
		global $wpdb;

		$current_time = current_time( 'mysql' );

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->queue_table}
				WHERE status = 'pending'
				AND scheduled_date <= %s
				ORDER BY priority DESC, scheduled_date ASC
				LIMIT %d",
				$current_time,
				$limit
			)
		);

		// Deserializza dati
		foreach ( $results as $item ) {
			if ( $item->categories ) {
				$item->categories = maybe_unserialize( $item->categories );
			}
			if ( $item->tags ) {
				$item->tags = maybe_unserialize( $item->tags );
			}
			if ( $item->trend_data ) {
				$item->trend_data = json_decode( $item->trend_data, true );
			}
		}

		return $results;
	}

	/**
	 * Processa queue (chiamato da cron)
	 *
	 * @return array Risultati
	 */
	public function process_queue() {
		$pending = $this->get_pending_articles( 5 );

		$results = array(
			'processed' => 0,
			'success'   => 0,
			'failed'    => 0,
			'articles'  => array(),
		);

		foreach ( $pending as $item ) {
			$results['processed']++;

			// Marca come processing
			$this->update_queue_status( $item->id, 'processing' );

			// Genera articolo
			$result = $this->generator->generate_article( array(
				'topic'          => $item->topic,
				'model'          => $item->model,
				'length'         => $item->length,
				'categories'     => is_array( $item->categories ) ? $item->categories : array(),
				'tags'           => is_array( $item->tags ) ? $item->tags : array(),
				'publish_status' => 'draft', // Salva sempre come bozza per sicurezza
			) );

			if ( is_wp_error( $result ) ) {
				// Errore
				$this->update_queue_status( $item->id, 'failed', array(
					'error_message' => $result->get_error_message(),
					'retry_count'   => $item->retry_count + 1,
				) );

				$results['failed']++;
				sag_log_error( 'Errore generazione queue', array(
					'queue_id' => $item->id,
					'topic'    => $item->topic,
					'error'    => $result->get_error_message(),
				) );
			} else {
				// Successo
				$this->update_queue_status( $item->id, 'completed', array(
					'post_id'        => $result['post_id'],
					'processed_date' => current_time( 'mysql' ),
				) );

				$results['success']++;
				$results['articles'][] = array(
					'queue_id' => $item->id,
					'post_id'  => $result['post_id'],
					'topic'    => $item->topic,
				);

				sag_log_error( 'Articolo generato da queue', array(
					'queue_id' => $item->id,
					'post_id'  => $result['post_id'],
					'topic'    => $item->topic,
				) );
			}
		}

		return $results;
	}

	/**
	 * Aggiorna status queue
	 *
	 * @param int    $id ID queue
	 * @param string $status Nuovo status
	 * @param array  $extra_data Dati extra
	 * @return bool True se successo
	 */
	private function update_queue_status( $id, $status, $extra_data = array() ) {
		global $wpdb;

		$data = array_merge( array( 'status' => $status ), $extra_data );

		$result = $wpdb->update(
			$this->queue_table,
			$data,
			array( 'id' => $id ),
			null,
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Ottieni statistiche queue
	 *
	 * @return array Stats
	 */
	public function get_queue_stats() {
		global $wpdb;

		return array(
			'pending'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->queue_table} WHERE status = 'pending'" ),
			'processing' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->queue_table} WHERE status = 'processing'" ),
			'completed'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->queue_table} WHERE status = 'completed'" ),
			'failed'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->queue_table} WHERE status = 'failed'" ),
		);
	}

	/**
	 * Ottieni tutti gli item della queue
	 *
	 * @param array $args Argomenti query
	 * @return array Items
	 */
	public function get_queue_items( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'status'  => null,
			'limit'   => 50,
			'offset'  => 0,
			'orderby' => 'scheduled_date',
			'order'   => 'ASC',
		);

		$args = wp_parse_args( $args, $defaults );

		$where = '';
		if ( $args['status'] ) {
			$where = $wpdb->prepare( ' WHERE status = %s', $args['status'] );
		}

		$query = sprintf(
			"SELECT * FROM {$this->queue_table} %s ORDER BY %s %s LIMIT %d OFFSET %d",
			$where,
			$args['orderby'],
			$args['order'],
			$args['limit'],
			$args['offset']
		);

		$results = $wpdb->get_results( $query );

		// Deserializza
		foreach ( $results as $item ) {
			if ( $item->categories ) {
				$item->categories = maybe_unserialize( $item->categories );
			}
			if ( $item->tags ) {
				$item->tags = maybe_unserialize( $item->tags );
			}
			if ( $item->trend_data ) {
				$item->trend_data = json_decode( $item->trend_data, true );
			}
		}

		return $results;
	}

	/**
	 * Elimina item dalla queue
	 *
	 * @param int $id ID item
	 * @return bool True se successo
	 */
	public function delete_queue_item( $id ) {
		global $wpdb;

		$result = $wpdb->delete(
			$this->queue_table,
			array( 'id' => $id ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Check SERP e aggiorna topic trending
	 *
	 * @return array Aggiornamenti
	 */
	public function refresh_trending_topics() {
		// Ottieni topic pending dalla queue
		$pending = $this->get_queue_items( array(
			'status' => 'pending',
			'limit'  => 20,
		) );

		if ( empty( $pending ) ) {
			return array( 'updated' => 0 );
		}

		// Ri-valuta topic con check SERP
		$updated = 0;

		foreach ( $pending as $item ) {
			// Ri-suggerisci solo questo topic specifico per update
			$fresh_suggestions = $this->suggester->suggest_topics( array(
				'count'            => 1,
				'focus_area'       => $item->topic,
				'include_trends'   => true,
				'exclude_existing' => false,
			) );

			if ( ! is_wp_error( $fresh_suggestions ) && ! empty( $fresh_suggestions[0] ) ) {
				$fresh = $fresh_suggestions[0];

				// Aggiorna trend_data e score
				global $wpdb;
				$wpdb->update(
					$this->queue_table,
					array(
						'topic_score' => $fresh['score'],
						'trend_data'  => wp_json_encode( $fresh ),
						'priority'    => $fresh['score'] >= 80 ? 10 : 5,
					),
					array( 'id' => $item->id ),
					array( '%d', '%s', '%d' ),
					array( '%d' )
				);

				$updated++;
			}
		}

		return array( 'updated' => $updated );
	}
}
