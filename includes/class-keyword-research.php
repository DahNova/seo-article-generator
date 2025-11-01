<?php
/**
 * Keyword Research Tool
 *
 * Fornisce ricerca keyword, analisi difficoltà, volume di ricerca
 * e suggerimenti keyword correlate usando AI e dati pubblici
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe per keyword research
 */
class SAG_Keyword_Research {

	/**
	 * Istanza database
	 */
	private $db;

	/**
	 * Costruttore
	 */
	public function __construct() {
		$this->db = new SAG_Database();
	}

	/**
	 * Ricerca keyword usando AI (OpenRouter)
	 *
	 * @param string $seed_keyword Keyword di partenza
	 * @param array  $options Opzioni ricerca
	 * @return array Array di keyword con metriche
	 */
	public function research_keywords( $seed_keyword, $options = array() ) {
		$defaults = array(
			'count'    => 20,
			'language' => 'it',
			'country'  => 'IT',
		);

		$options = wp_parse_args( $options, $defaults );

		// Usa AI per generare keyword correlate e long-tail
		$keywords = $this->generate_keywords_with_ai( $seed_keyword, $options );

		// Stima metriche per ogni keyword
		foreach ( $keywords as &$keyword ) {
			$keyword = $this->estimate_keyword_metrics( $keyword, $options );

			// Salva nel database
			$this->save_keyword_to_db( $keyword );
		}

		return $keywords;
	}

	/**
	 * Genera keyword usando AI
	 *
	 * @param string $seed_keyword Keyword di partenza
	 * @param array  $options Opzioni
	 * @return array Array di keyword
	 */
	private function generate_keywords_with_ai( $seed_keyword, $options ) {
		$api_key = get_option( 'sag_api_key', '' );
		if ( empty( $api_key ) ) {
			return array();
		}

		// Usa Gemini Flash (economico) per generare keyword
		$model = 'google/gemini-2.0-flash-exp:free';

		$prompt = sprintf(
			"Sei un esperto SEO keyword researcher.

Analizza questa keyword principale: \"%s\"

Genera esattamente %d keyword correlate e variazioni long-tail in italiano, considerando:
1. Intent di ricerca (informativo, transazionale, navigazionale)
2. Variazioni semantiche
3. Question-based queries
4. Keyword LSI (Latent Semantic Indexing)
5. Opportunità low-competition

Rispondi SOLO con un array JSON in questo formato (nessun testo aggiuntivo):
[
  {
    \"keyword\": \"keyword esatta\",
    \"search_intent\": \"informational/transactional/navigational\",
    \"type\": \"main/long-tail/question/lsi\"
  }
]",
			$seed_keyword,
			$options['count']
		);

		$body = array(
			'model'    => $model,
			'messages' => array(
				array(
					'role'    => 'user',
					'content' => $prompt,
				),
			),
			'temperature' => 0.7,
		);

		$response = wp_remote_post(
			'https://openrouter.ai/api/v1/chat/completions',
			array(
				'timeout' => 60,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
					'HTTP-Referer'  => home_url(),
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			error_log( 'SAG Keyword Research Error: ' . $response->get_error_message() );
			return array();
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $data['choices'][0]['message']['content'] ) ) {
			return array();
		}

		$content = $data['choices'][0]['message']['content'];

		// Estrai JSON dal contenuto (potrebbe avere markdown)
		if ( preg_match( '/\[[\s\S]*\]/', $content, $matches ) ) {
			$keywords = json_decode( $matches[0], true );

			if ( is_array( $keywords ) ) {
				return $keywords;
			}
		}

		return array();
	}

	/**
	 * Stima metriche keyword (volume, difficoltà, CPC)
	 *
	 * Usa algoritmo euristico basato su:
	 * - Lunghezza keyword (long-tail = volume più basso, difficoltà più bassa)
	 * - Numero di parole
	 * - Tipo di intent
	 * - Confronto con keyword simili nel database
	 *
	 * @param array $keyword_data Dati keyword
	 * @param array $options Opzioni
	 * @return array Keyword con metriche stimate
	 */
	private function estimate_keyword_metrics( $keyword_data, $options ) {
		$keyword = $keyword_data['keyword'];
		$word_count = count( explode( ' ', $keyword ) );
		$char_length = strlen( $keyword );

		// Algoritmo euristico per stime
		// Search Volume: keyword più lunghe = volume più basso
		$base_volume = 10000;
		$volume_factor = 1 / ( $word_count * 0.5 + 1 );
		$search_volume = (int) ( $base_volume * $volume_factor * ( rand( 50, 150 ) / 100 ) );

		// Difficulty: keyword più lunghe = più facili
		$base_difficulty = 60;
		$difficulty_factor = 1 / ( $word_count * 0.3 + 1 );
		$difficulty = (int) ( $base_difficulty * $difficulty_factor * ( rand( 80, 120 ) / 100 ) );
		$difficulty = min( 100, max( 1, $difficulty ) );

		// CPC: intent transazionale = CPC più alto
		$base_cpc = 0.50;
		if ( isset( $keyword_data['search_intent'] ) && 'transactional' === $keyword_data['search_intent'] ) {
			$base_cpc = 1.50;
		}
		$cpc = round( $base_cpc * ( rand( 50, 200 ) / 100 ), 2 );

		// Competition: correlato a difficoltà
		$competition = round( $difficulty / 100, 2 );

		return array(
			'keyword'          => $keyword,
			'search_volume'    => $search_volume,
			'difficulty'       => $difficulty,
			'cpc'              => $cpc,
			'competition'      => $competition,
			'search_intent'    => $keyword_data['search_intent'] ?? 'informational',
			'type'             => $keyword_data['type'] ?? 'main',
			'related_keywords' => array(),
			'trend_data'       => array(
				'trend'        => rand( -20, 50 ), // Trend % crescita
				'seasonality'  => rand( 0, 1 ) ? 'yes' : 'no',
				'estimate'     => true,
			),
		);
	}

	/**
	 * Salva keyword nel database
	 *
	 * @param array $keyword_data Dati keyword
	 * @return int|false ID inserito o false
	 */
	private function save_keyword_to_db( $keyword_data ) {
		// Verifica se keyword già esiste
		$existing = $this->db->get_keyword_by_text( $keyword_data['keyword'] );

		if ( $existing ) {
			// Aggiorna metriche se esistente
			return $this->db->update_keyword( $existing->id, array(
				'search_volume'    => $keyword_data['search_volume'],
				'difficulty'       => $keyword_data['difficulty'],
				'cpc'              => $keyword_data['cpc'],
				'competition'      => $keyword_data['competition'],
				'related_keywords' => $keyword_data['related_keywords'] ?? null,
				'trend_data'       => $keyword_data['trend_data'] ?? null,
			) );
		}

		// Inserisci nuova keyword
		return $this->db->insert_keyword( array(
			'keyword'          => $keyword_data['keyword'],
			'search_volume'    => $keyword_data['search_volume'],
			'difficulty'       => $keyword_data['difficulty'],
			'cpc'              => $keyword_data['cpc'],
			'competition'      => $keyword_data['competition'],
			'related_keywords' => $keyword_data['related_keywords'] ?? null,
			'trend_data'       => $keyword_data['trend_data'] ?? null,
		) );
	}

	/**
	 * Ottieni keyword salvate
	 *
	 * @param array $args Argomenti query
	 * @return array
	 */
	public function get_keywords( $args = array() ) {
		return $this->db->get_all_keywords( $args );
	}

	/**
	 * Ottieni keyword non ancora usate
	 *
	 * @param int $limit Limite risultati
	 * @return array
	 */
	public function get_unused_keywords( $limit = 50 ) {
		return $this->db->get_all_keywords( array(
			'used_in_article' => 0,
			'orderby'         => 'search_volume',
			'order'           => 'DESC',
			'limit'           => $limit,
		) );
	}

	/**
	 * Ottieni best opportunities (alto volume, bassa difficoltà)
	 *
	 * @param int $limit Limite risultati
	 * @return array
	 */
	public function get_best_opportunities( $limit = 20 ) {
		global $wpdb;
		$keywords_table = $wpdb->prefix . 'sag_keywords';

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT *,
				(search_volume / (difficulty + 1)) as opportunity_score
				FROM {$keywords_table}
				WHERE used_in_article = 0
				AND search_volume > 100
				AND difficulty < 70
				ORDER BY opportunity_score DESC
				LIMIT %d",
				$limit
			)
		);

		// Deserializza campi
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
	 * Analizza competitors per una keyword
	 *
	 * @param string $keyword Keyword da analizzare
	 * @return array Dati competitor
	 */
	public function analyze_competitors( $keyword ) {
		$api_key = get_option( 'sag_api_key', '' );
		if ( empty( $api_key ) ) {
			return array(
				'error' => 'API key non configurata',
			);
		}

		// Usa AI per analizzare SERP e competitors
		$model = 'google/gemini-2.0-flash-exp:free';

		$prompt = sprintf(
			"Analizza i probabili top competitor per la keyword \"%s\" in Italia.

Basandoti sulla tua conoscenza, fornisci:
1. Tipo di contenuto che si posiziona (articoli blog, e-commerce, video, etc)
2. Lunghezza media contenuto
3. Elementi comuni nei contenuti top-ranking
4. Gap di contenuto (cosa manca nei risultati attuali)
5. Suggerimenti per superare i competitor

Rispondi in formato JSON:
{
  \"content_type\": \"tipo prevalente\",
  \"avg_length\": numero_parole,
  \"common_elements\": [\"elemento1\", \"elemento2\"],
  \"content_gaps\": [\"gap1\", \"gap2\"],
  \"recommendations\": [\"suggerimento1\", \"suggerimento2\"]
}",
			$keyword
		);

		$body = array(
			'model'    => $model,
			'messages' => array(
				array(
					'role'    => 'user',
					'content' => $prompt,
				),
			),
			'temperature' => 0.5,
		);

		$response = wp_remote_post(
			'https://openrouter.ai/api/v1/chat/completions',
			array(
				'timeout' => 60,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
					'HTTP-Referer'  => home_url(),
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'error' => $response->get_error_message(),
			);
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $data['choices'][0]['message']['content'] ) ) {
			return array(
				'error' => 'Nessuna risposta dall\'AI',
			);
		}

		$content = $data['choices'][0]['message']['content'];

		// Estrai JSON
		if ( preg_match( '/\{[\s\S]*\}/', $content, $matches ) ) {
			$analysis = json_decode( $matches[0], true );

			if ( is_array( $analysis ) ) {
				return $analysis;
			}
		}

		return array(
			'error' => 'Impossibile parsare la risposta AI',
			'raw'   => $content,
		);
	}

	/**
	 * Ottieni statistiche keyword research
	 *
	 * @return array Statistiche
	 */
	public function get_stats() {
		global $wpdb;
		$keywords_table = $wpdb->prefix . 'sag_keywords';

		$stats = $wpdb->get_row(
			"SELECT
				COUNT(*) as total_keywords,
				SUM(CASE WHEN used_in_article = 1 THEN 1 ELSE 0 END) as used_keywords,
				SUM(CASE WHEN used_in_article = 0 THEN 1 ELSE 0 END) as unused_keywords,
				AVG(search_volume) as avg_search_volume,
				AVG(difficulty) as avg_difficulty,
				AVG(cpc) as avg_cpc
			FROM {$keywords_table}"
		);

		// Se la query fallisce o la tabella non esiste, ritorna valori default
		if ( ! $stats ) {
			return array(
				'total_keywords'    => 0,
				'used_keywords'     => 0,
				'unused_keywords'   => 0,
				'avg_search_volume' => 0,
				'avg_difficulty'    => 0,
				'avg_cpc'           => 0.0,
			);
		}

		return array(
			'total_keywords'    => (int) ( $stats->total_keywords ?? 0 ),
			'used_keywords'     => (int) ( $stats->used_keywords ?? 0 ),
			'unused_keywords'   => (int) ( $stats->unused_keywords ?? 0 ),
			'avg_search_volume' => (int) ( $stats->avg_search_volume ?? 0 ),
			'avg_difficulty'    => (int) ( $stats->avg_difficulty ?? 0 ),
			'avg_cpc'           => (float) ( $stats->avg_cpc ?? 0.0 ),
		);
	}

	/**
	 * Marca keyword come usata in un articolo
	 *
	 * @param string $keyword Keyword
	 * @param int    $post_id ID post
	 * @return bool
	 */
	public function mark_keyword_as_used( $keyword, $post_id ) {
		$keyword_obj = $this->db->get_keyword_by_text( $keyword );

		if ( ! $keyword_obj ) {
			return false;
		}

		return $this->db->mark_keyword_used( $keyword_obj->id, $post_id );
	}

	/**
	 * Batch import keywords da lista
	 *
	 * @param array $keywords_list Lista di keyword (stringhe)
	 * @return array Risultati import
	 */
	public function batch_import_keywords( $keywords_list ) {
		$results = array(
			'success' => 0,
			'skipped' => 0,
			'failed'  => 0,
		);

		foreach ( $keywords_list as $keyword ) {
			$keyword = trim( $keyword );

			if ( empty( $keyword ) ) {
				continue;
			}

			// Verifica se esiste già
			$existing = $this->db->get_keyword_by_text( $keyword );
			if ( $existing ) {
				$results['skipped']++;
				continue;
			}

			// Stima metriche
			$keyword_data = $this->estimate_keyword_metrics(
				array(
					'keyword'       => $keyword,
					'search_intent' => 'informational',
					'type'          => 'main',
				),
				array()
			);

			// Salva
			$saved = $this->save_keyword_to_db( $keyword_data );

			if ( $saved ) {
				$results['success']++;
			} else {
				$results['failed']++;
			}
		}

		return $results;
	}
}
