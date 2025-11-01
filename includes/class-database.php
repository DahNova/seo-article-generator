<?php
/**
 * Gestione database e tracking articoli
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe per gestione database
 */
class SAG_Database {

	/**
	 * Nome tabella tracking
	 */
	private $table_name;

	/**
	 * Costruttore
	 */
	public function __construct() {
		global $wpdb;
		$this->table_name = $wpdb->prefix . 'sag_generated_articles';
	}

	/**
	 * Crea tabelle database
	 */
	public function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// Tabella tracking articoli generati
		$sql = "CREATE TABLE IF NOT EXISTS {$this->table_name} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			post_id bigint(20) NOT NULL,
			topic varchar(255) NOT NULL,
			model varchar(100) NOT NULL,
			status varchar(50) NOT NULL,
			scheduled_date datetime DEFAULT NULL,
			generated_date datetime NOT NULL,
			word_count int(11) DEFAULT 0,
			search_queries text DEFAULT NULL,
			api_cost decimal(10,4) DEFAULT 0.0000,
			seo_score int(11) DEFAULT NULL,
			meta_data longtext DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY post_id (post_id),
			KEY status (status),
			KEY generated_date (generated_date)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		// Tabella queue pianificazione articoli
		$queue_table = $wpdb->prefix . 'sag_article_queue';
		$sql_queue = "CREATE TABLE IF NOT EXISTS {$queue_table} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			topic varchar(255) NOT NULL,
			model varchar(100) NOT NULL,
			length varchar(50) DEFAULT 'medium',
			categories longtext DEFAULT NULL,
			tags longtext DEFAULT NULL,
			scheduled_date datetime NOT NULL,
			status varchar(50) DEFAULT 'pending',
			priority int(11) DEFAULT 5,
			topic_score int(11) DEFAULT 0,
			trend_data longtext DEFAULT NULL,
			created_date datetime NOT NULL,
			processed_date datetime DEFAULT NULL,
			post_id bigint(20) DEFAULT NULL,
			error_message text DEFAULT NULL,
			retry_count int(11) DEFAULT 0,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY scheduled_date (scheduled_date),
			KEY priority (priority)
		) $charset_collate;";

		dbDelta( $sql_queue );

		// Tabella keyword research
		$keywords_table = $wpdb->prefix . 'sag_keywords';
		$sql_keywords = "CREATE TABLE IF NOT EXISTS {$keywords_table} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			keyword varchar(255) NOT NULL,
			search_volume int(11) DEFAULT 0,
			difficulty int(11) DEFAULT 0,
			cpc decimal(10,2) DEFAULT 0.00,
			competition decimal(3,2) DEFAULT 0.00,
			related_keywords longtext DEFAULT NULL,
			trend_data longtext DEFAULT NULL,
			created_date datetime NOT NULL,
			updated_date datetime DEFAULT NULL,
			used_in_article tinyint(1) DEFAULT 0,
			post_id bigint(20) DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY keyword (keyword),
			KEY used_in_article (used_in_article),
			KEY search_volume (search_volume),
			KEY difficulty (difficulty)
		) $charset_collate;";

		dbDelta( $sql_keywords );

		// Tabella Google Search Console data
		$gsc_table = $wpdb->prefix . 'sag_gsc_data';
		$sql_gsc = "CREATE TABLE IF NOT EXISTS {$gsc_table} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			post_id bigint(20) DEFAULT NULL,
			query varchar(255) NOT NULL,
			impressions int(11) DEFAULT 0,
			clicks int(11) DEFAULT 0,
			ctr decimal(5,4) DEFAULT 0.0000,
			position decimal(5,2) DEFAULT 0.00,
			date_start date NOT NULL,
			date_end date NOT NULL,
			created_date datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY post_id (post_id),
			KEY query (query),
			KEY date_start (date_start),
			KEY impressions (impressions),
			KEY clicks (clicks)
		) $charset_collate;";

		dbDelta( $sql_gsc );
	}

	/**
	 * Inserisci nuovo record
	 *
	 * @param array $data Dati da inserire
	 * @return int|false ID inserito o false
	 */
	public function insert( $data ) {
		global $wpdb;

		$defaults = array(
			'post_id'        => 0,
			'topic'          => '',
			'model'          => '',
			'status'         => 'draft',
			'scheduled_date' => null,
			'generated_date' => current_time( 'mysql' ),
			'word_count'     => 0,
			'search_queries' => null,
			'api_cost'       => 0.0000,
			'seo_score'      => null,
			'meta_data'      => null,
		);

		$data = wp_parse_args( $data, $defaults );

		// Serializza meta_data se è array
		if ( is_array( $data['meta_data'] ) ) {
			$data['meta_data'] = maybe_serialize( $data['meta_data'] );
		}

		$result = $wpdb->insert(
			$this->table_name,
			$data,
			array(
				'%d', // post_id
				'%s', // topic
				'%s', // model
				'%s', // status
				'%s', // scheduled_date
				'%s', // generated_date
				'%d', // word_count
				'%s', // search_queries
				'%f', // api_cost
				'%d', // seo_score
				'%s', // meta_data
			)
		);

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Aggiorna record
	 *
	 * @param int   $id ID record
	 * @param array $data Dati da aggiornare
	 * @return bool True se successo
	 */
	public function update( $id, $data ) {
		global $wpdb;

		// Serializza meta_data se è array
		if ( isset( $data['meta_data'] ) && is_array( $data['meta_data'] ) ) {
			$data['meta_data'] = maybe_serialize( $data['meta_data'] );
		}

		$result = $wpdb->update(
			$this->table_name,
			$data,
			array( 'id' => $id ),
			null,
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Ottieni record per ID
	 *
	 * @param int $id ID record
	 * @return object|null Record o null
	 */
	public function get( $id ) {
		global $wpdb;

		$record = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$this->table_name} WHERE id = %d",
				$id
			)
		);

		if ( $record && $record->meta_data ) {
			$record->meta_data = maybe_unserialize( $record->meta_data );
		}

		return $record;
	}

	/**
	 * Ottieni record per post_id
	 *
	 * @param int $post_id ID post WordPress
	 * @return object|null Record o null
	 */
	public function get_by_post_id( $post_id ) {
		global $wpdb;

		$record = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$this->table_name} WHERE post_id = %d",
				$post_id
			)
		);

		if ( $record && $record->meta_data ) {
			$record->meta_data = maybe_unserialize( $record->meta_data );
		}

		return $record;
	}

	/**
	 * Ottieni tutti i record
	 *
	 * @param array $args Argomenti query
	 * @return array Array di record
	 */
	public function get_all( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'orderby' => 'generated_date',
			'order'   => 'DESC',
			'limit'   => 50,
			'offset'  => 0,
			'status'  => null,
		);

		$args = wp_parse_args( $args, $defaults );

		$where = '';
		if ( $args['status'] ) {
			$where = $wpdb->prepare( ' WHERE status = %s', $args['status'] );
		}

		$query = sprintf(
			"SELECT * FROM {$this->table_name} %s ORDER BY %s %s LIMIT %d OFFSET %d",
			$where,
			$args['orderby'],
			$args['order'],
			$args['limit'],
			$args['offset']
		);

		$results = $wpdb->get_results( $query );

		// Deserializza meta_data
		foreach ( $results as $record ) {
			if ( $record->meta_data ) {
				$record->meta_data = maybe_unserialize( $record->meta_data );
			}
		}

		return $results;
	}

	/**
	 * Conta record
	 *
	 * @param string $status Status (opzionale)
	 * @return int Conteggio
	 */
	public function count( $status = null ) {
		global $wpdb;

		if ( $status ) {
			return (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$this->table_name} WHERE status = %s",
					$status
				)
			);
		}

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$this->table_name}" );
	}

	/**
	 * Elimina record
	 *
	 * @param int $id ID record
	 * @return bool True se successo
	 */
	public function delete( $id ) {
		global $wpdb;

		$result = $wpdb->delete(
			$this->table_name,
			array( 'id' => $id ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Ottieni statistiche
	 *
	 * @return array Statistiche
	 */
	public function get_stats() {
		global $wpdb;

		$stats = array(
			'total'          => $this->count(),
			'published'      => $this->count( 'publish' ),
			'draft'          => $this->count( 'draft' ),
			'scheduled'      => $this->count( 'scheduled' ),
			'total_words'    => 0,
			'total_cost'     => 0,
			'avg_seo_score'  => 0,
			'recent_articles' => array(),
		);

		// Totale parole e costi
		$totals = $wpdb->get_row(
			"SELECT
				SUM(word_count) as total_words,
				SUM(api_cost) as total_cost,
				AVG(seo_score) as avg_seo_score
			FROM {$this->table_name}"
		);

		if ( $totals ) {
			$stats['total_words']   = (int) $totals->total_words;
			$stats['total_cost']    = (float) $totals->total_cost;
			$stats['avg_seo_score'] = (int) $totals->avg_seo_score;
		}

		// Ultimi 5 articoli
		$stats['recent_articles'] = $this->get_all( array( 'limit' => 5 ) );

		return $stats;
	}

	/**
	 * Ottieni articoli da pubblicare
	 *
	 * @return array Array di record
	 */
	public function get_scheduled_articles() {
		global $wpdb;

		$current_time = current_time( 'mysql' );

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table_name}
				WHERE status = 'scheduled'
				AND scheduled_date <= %s
				ORDER BY scheduled_date ASC",
				$current_time
			)
		);

		// Deserializza meta_data
		foreach ( $results as $record ) {
			if ( $record->meta_data ) {
				$record->meta_data = maybe_unserialize( $record->meta_data );
			}
		}

		return $results;
	}

	/**
	 * ====================
	 * KEYWORD RESEARCH METHODS
	 * ====================
	 */

	/**
	 * Inserisci keyword
	 *
	 * @param array $data Dati keyword
	 * @return int|false ID inserito o false
	 */
	public function insert_keyword( $data ) {
		global $wpdb;

		$defaults = array(
			'keyword'           => '',
			'search_volume'     => 0,
			'difficulty'        => 0,
			'cpc'               => 0.00,
			'competition'       => 0.00,
			'related_keywords'  => null,
			'trend_data'        => null,
			'created_date'      => current_time( 'mysql' ),
			'updated_date'      => null,
			'used_in_article'   => 0,
			'post_id'           => null,
		);

		$data = wp_parse_args( $data, $defaults );

		// Serializza array
		if ( is_array( $data['related_keywords'] ) ) {
			$data['related_keywords'] = maybe_serialize( $data['related_keywords'] );
		}
		if ( is_array( $data['trend_data'] ) ) {
			$data['trend_data'] = maybe_serialize( $data['trend_data'] );
		}

		$keywords_table = $wpdb->prefix . 'sag_keywords';
		$result = $wpdb->insert(
			$keywords_table,
			$data,
			array( '%s', '%d', '%d', '%f', '%f', '%s', '%s', '%s', '%s', '%d', '%d' )
		);

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Ottieni keyword per ID
	 *
	 * @param int $id ID keyword
	 * @return object|null
	 */
	public function get_keyword( $id ) {
		global $wpdb;
		$keywords_table = $wpdb->prefix . 'sag_keywords';

		$keyword = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$keywords_table} WHERE id = %d", $id )
		);

		if ( $keyword ) {
			if ( $keyword->related_keywords ) {
				$keyword->related_keywords = maybe_unserialize( $keyword->related_keywords );
			}
			if ( $keyword->trend_data ) {
				$keyword->trend_data = maybe_unserialize( $keyword->trend_data );
			}
		}

		return $keyword;
	}

	/**
	 * Ottieni keyword per testo
	 *
	 * @param string $keyword_text Testo keyword
	 * @return object|null
	 */
	public function get_keyword_by_text( $keyword_text ) {
		global $wpdb;
		$keywords_table = $wpdb->prefix . 'sag_keywords';

		$keyword = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$keywords_table} WHERE keyword = %s", $keyword_text )
		);

		if ( $keyword ) {
			if ( $keyword->related_keywords ) {
				$keyword->related_keywords = maybe_unserialize( $keyword->related_keywords );
			}
			if ( $keyword->trend_data ) {
				$keyword->trend_data = maybe_unserialize( $keyword->trend_data );
			}
		}

		return $keyword;
	}

	/**
	 * Ottieni tutte le keyword
	 *
	 * @param array $args Argomenti query
	 * @return array
	 */
	public function get_all_keywords( $args = array() ) {
		global $wpdb;
		$keywords_table = $wpdb->prefix . 'sag_keywords';

		$defaults = array(
			'orderby'         => 'search_volume',
			'order'           => 'DESC',
			'limit'           => 100,
			'offset'          => 0,
			'used_in_article' => null,
		);

		$args = wp_parse_args( $args, $defaults );

		$where = '';
		if ( null !== $args['used_in_article'] ) {
			$where = $wpdb->prepare( ' WHERE used_in_article = %d', $args['used_in_article'] );
		}

		$query = sprintf(
			"SELECT * FROM {$keywords_table} %s ORDER BY %s %s LIMIT %d OFFSET %d",
			$where,
			$args['orderby'],
			$args['order'],
			$args['limit'],
			$args['offset']
		);

		$results = $wpdb->get_results( $query );

		foreach ( $results as $keyword ) {
			if ( $keyword->related_keywords ) {
				$keyword->related_keywords = maybe_unserialize( $keyword->related_keywords );
			}
			if ( $keyword->trend_data ) {
				$keyword->trend_data = maybe_unserialize( $keyword->trend_data );
			}
		}

		return $results;
	}

	/**
	 * Aggiorna keyword
	 *
	 * @param int   $id ID keyword
	 * @param array $data Dati da aggiornare
	 * @return bool
	 */
	public function update_keyword( $id, $data ) {
		global $wpdb;
		$keywords_table = $wpdb->prefix . 'sag_keywords';

		// Serializza array
		if ( isset( $data['related_keywords'] ) && is_array( $data['related_keywords'] ) ) {
			$data['related_keywords'] = maybe_serialize( $data['related_keywords'] );
		}
		if ( isset( $data['trend_data'] ) && is_array( $data['trend_data'] ) ) {
			$data['trend_data'] = maybe_serialize( $data['trend_data'] );
		}

		$data['updated_date'] = current_time( 'mysql' );

		$result = $wpdb->update(
			$keywords_table,
			$data,
			array( 'id' => $id ),
			null,
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Marca keyword come usata
	 *
	 * @param int $keyword_id ID keyword
	 * @param int $post_id ID post
	 * @return bool
	 */
	public function mark_keyword_used( $keyword_id, $post_id ) {
		return $this->update_keyword( $keyword_id, array(
			'used_in_article' => 1,
			'post_id'         => $post_id,
		) );
	}

	/**
	 * ====================
	 * GOOGLE SEARCH CONSOLE METHODS
	 * ====================
	 */

	/**
	 * Inserisci dati GSC
	 *
	 * @param array $data Dati GSC
	 * @return int|false ID inserito o false
	 */
	public function insert_gsc_data( $data ) {
		global $wpdb;

		$defaults = array(
			'post_id'      => null,
			'query'        => '',
			'impressions'  => 0,
			'clicks'       => 0,
			'ctr'          => 0.0000,
			'position'     => 0.00,
			'date_start'   => date( 'Y-m-d', strtotime( '-30 days' ) ),
			'date_end'     => date( 'Y-m-d' ),
			'created_date' => current_time( 'mysql' ),
		);

		$data = wp_parse_args( $data, $defaults );

		$gsc_table = $wpdb->prefix . 'sag_gsc_data';
		$result = $wpdb->insert(
			$gsc_table,
			$data,
			array( '%d', '%s', '%d', '%d', '%f', '%f', '%s', '%s', '%s' )
		);

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Ottieni dati GSC per post
	 *
	 * @param int $post_id ID post
	 * @return array
	 */
	public function get_gsc_data_by_post( $post_id ) {
		global $wpdb;
		$gsc_table = $wpdb->prefix . 'sag_gsc_data';

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$gsc_table}
				WHERE post_id = %d
				ORDER BY clicks DESC",
				$post_id
			)
		);
	}

	/**
	 * Ottieni tutti i dati GSC
	 *
	 * @param array $args Argomenti query
	 * @return array
	 */
	public function get_all_gsc_data( $args = array() ) {
		global $wpdb;
		$gsc_table = $wpdb->prefix . 'sag_gsc_data';

		$defaults = array(
			'orderby' => 'impressions',
			'order'   => 'DESC',
			'limit'   => 100,
			'offset'  => 0,
			'post_id' => null,
		);

		$args = wp_parse_args( $args, $defaults );

		$where = '';
		if ( $args['post_id'] ) {
			$where = $wpdb->prepare( ' WHERE post_id = %d', $args['post_id'] );
		}

		$query = sprintf(
			"SELECT * FROM {$gsc_table} %s ORDER BY %s %s LIMIT %d OFFSET %d",
			$where,
			$args['orderby'],
			$args['order'],
			$args['limit'],
			$args['offset']
		);

		return $wpdb->get_results( $query );
	}

	/**
	 * Ottieni opportunità GSC (alto impression, basso CTR)
	 *
	 * @param int $limit Limite risultati
	 * @return array
	 */
	public function get_gsc_opportunities( $limit = 20 ) {
		global $wpdb;
		$gsc_table = $wpdb->prefix . 'sag_gsc_data';

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$gsc_table}
				WHERE impressions > 100
				AND ctr < 0.02
				AND position > 10
				ORDER BY impressions DESC
				LIMIT %d",
				$limit
			)
		);
	}

	/**
	 * Ottieni metriche aggregate GSC
	 *
	 * @param int $post_id ID post (opzionale)
	 * @return object
	 */
	public function get_gsc_aggregate_metrics( $post_id = null ) {
		global $wpdb;
		$gsc_table = $wpdb->prefix . 'sag_gsc_data';

		$where = '';
		if ( $post_id ) {
			$where = $wpdb->prepare( ' WHERE post_id = %d', $post_id );
		}

		return $wpdb->get_row(
			"SELECT
				SUM(impressions) as total_impressions,
				SUM(clicks) as total_clicks,
				AVG(ctr) as avg_ctr,
				AVG(position) as avg_position
			FROM {$gsc_table} {$where}"
		);
	}
}
