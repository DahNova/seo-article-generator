<?php
/**
 * Topic Suggester
 *
 * Suggerisce topic intelligenti basati su:
 * - Business DNA
 * - Articoli già scritti (evita duplicati)
 * - Gap analysis
 * - Ricerca SERP per tendenze
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe Topic Suggester
 */
class SAG_Topic_Suggester {

	/**
	 * Business DNA handler
	 */
	private $business_dna;

	/**
	 * Costruttore
	 */
	public function __construct() {
		$this->business_dna = new SAG_Business_DNA();
	}

	/**
	 * Suggerisci topic intelligenti
	 *
	 * @param array $args Argomenti
	 * @return array|WP_Error Topic suggeriti o errore
	 */
	public function suggest_topics( $args = array() ) {
		$defaults = array(
			'count'            => 10,
			'include_trends'   => true,
			'exclude_existing' => true,
			'focus_area'       => null, // Topic specifico da espandere
		);

		$args = wp_parse_args( $args, $defaults );

		if ( ! sag_is_configured() ) {
			return new WP_Error( 'no_api_key', __( 'API Key non configurata', 'seo-article-generator' ) );
		}

		// Ottieni DNA e articoli esistenti
		$dna = sag_get_business_dna();
		$existing_articles = $this->get_existing_article_titles();

		// Genera prompt per AI
		$prompt = $this->build_suggestion_prompt( $dna, $existing_articles, $args );

		// Chiamata OpenRouter con Gemini (ha ricerca web)
		$response = $this->call_ai_for_suggestions( $prompt );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		// Parse suggerimenti
		$suggestions = $this->parse_suggestions( $response );

		// Se richiesto, arricchisci con dati SERP
		if ( $args['include_trends'] && ! empty( $suggestions ) ) {
			$suggestions = $this->enrich_with_serp_data( $suggestions, $dna );
		}

		return $suggestions;
	}

	/**
	 * Ottieni titoli articoli esistenti
	 *
	 * @param int $limit Limite articoli
	 * @return array Titoli
	 */
	private function get_existing_article_titles( $limit = 100 ) {
		$args = array(
			'post_type'      => 'post',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
			'posts_per_page' => $limit,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
		);

		$posts = get_posts( $args );
		$titles = array();

		foreach ( $posts as $post_id ) {
			$titles[] = get_the_title( $post_id );
		}

		return $titles;
	}

	/**
	 * Costruisci prompt per suggerimenti
	 *
	 * @param array $dna Business DNA
	 * @param array $existing_titles Titoli esistenti
	 * @param array $args Argomenti
	 * @return string Prompt
	 */
	private function build_suggestion_prompt( $dna, $existing_titles, $args ) {
		// Data corrente
		$current_date = current_time( 'Y-m-d' );
		$current_year = current_time( 'Y' );
		$current_month = current_time( 'F Y' );

		$prompt = "Sei un esperto SEO copywriter. Devi suggerire topic per articoli di blog.\n\n";

		// DATA CORRENTE - MOLTO IMPORTANTE
		$prompt .= "⚠️ **DATA CORRENTE: {$current_date} ({$current_month})**\n";
		$prompt .= "⚠️ **ANNO CORRENTE: {$current_year}**\n\n";
		$prompt .= "🚨 REGOLE TEMPORALI OBBLIGATORIE:\n";
		$prompt .= "- NON usare MAI anni passati nei titoli (es. NON scrivere '2024' se siamo nel {$current_year})\n";
		$prompt .= "- Se menzioni un anno, usa {$current_year} o anni futuri\n";
		$prompt .= "- Per guide all'acquisto usa '{$current_year}' o ometti l'anno\n";
		$prompt .= "- Per topic evergreen, NON includere l'anno nel titolo\n";
		$prompt .= "- Se parli di 'migliori X', usa '{$current_year}' non anni precedenti\n\n";

		// Business DNA
		$prompt .= "**BUSINESS DNA:**\n";
		$prompt .= "- Settore: {$dna['industry']}\n";
		$prompt .= "- Tono: {$dna['tone']}\n";
		$prompt .= "- Target Audience: {$dna['target_audience']}\n";
		$prompt .= "- Stile: {$dna['writing_style']}\n";

		if ( ! empty( $dna['main_topics'] ) ) {
			$topics = is_array( $dna['main_topics'] ) ? implode( ', ', array_slice( $dna['main_topics'], 0, 10 ) ) : $dna['main_topics'];
			$prompt .= "- Topic principali: {$topics}\n";
		}

		if ( ! empty( $dna['unique_angle'] ) ) {
			$prompt .= "- Angolazione unica: {$dna['unique_angle']}\n";
		}

		$prompt .= "\n";

		// Articoli esistenti
		if ( ! empty( $existing_titles ) && $args['exclude_existing'] ) {
			$prompt .= "**ARTICOLI GIÀ PUBBLICATI (da NON ripetere):**\n";
			foreach ( array_slice( $existing_titles, 0, 50 ) as $i => $title ) {
				$prompt .= ( $i + 1 ) . ". {$title}\n";
			}
			$prompt .= "\n";
		}

		// Focus area
		if ( ! empty( $args['focus_area'] ) ) {
			$prompt .= "**FOCUS AREA:** {$args['focus_area']}\n";
			$prompt .= "Concentrati su topic correlati a questo tema specifico.\n\n";
		}

		// Richiesta con ricerca web
		$prompt .= "**COMPITO:**\n";
		$prompt .= "1. EFFETTUA RICERCHE WEB per identificare:\n";
		$prompt .= "   - Trend attuali nel settore {$dna['industry']} (aggiornati a {$current_month})\n";
		$prompt .= "   - Topic popolari su Google (alti volumi di ricerca)\n";
		$prompt .= "   - Domande frequenti degli utenti\n";
		$prompt .= "   - Gap content (cosa manca nel mio blog)\n\n";

		$prompt .= "2. GENERA {$args['count']} topic per articoli che:\n";
		$prompt .= "   - Siano rilevanti per il mio pubblico\n";
		$prompt .= "   - NON siano già stati trattati\n";
		$prompt .= "   - Abbiano potenziale SEO (volumi di ricerca)\n";
		$prompt .= "   - Siano attuali e trending per {$current_year}\n";
		$prompt .= "   - Forniscano valore unico\n";
		$prompt .= "   - RISPETTINO le regole temporali (usa {$current_year}, non anni passati)\n\n";

		$prompt .= "**OUTPUT (JSON):**\n";
		$prompt .= "```json\n{\n";
		$prompt .= '  "suggestions": ['."\n";
		$prompt .= '    {'."\n";
		$prompt .= '      "topic": "Titolo topic proposto (ricorda: usa '.$current_year.' se menzioni un anno)",'."\n";
		$prompt .= '      "rationale": "Perché questo topic è rilevante (1-2 frasi)",'."\n";
		$prompt .= '      "search_volume": "low/medium/high",'."\n";
		$prompt .= '      "difficulty": "easy/medium/hard",'."\n";
		$prompt .= '      "trend": "stable/growing/declining",'."\n";
		$prompt .= '      "gap_type": "missing_content/outdated_info/new_trend/user_question"'."\n";
		$prompt .= '    }'."\n";
		$prompt .= '  ],'."\n";
		$prompt .= '  "market_insights": "Breve analisi del mercato/trend attuali per '.$current_year.' (2-3 frasi)"'."\n";
		$prompt .= "}\n```\n\n";
		$prompt .= "Fornisci SOLO il JSON, nessun altro testo.";

		return $prompt;
	}

	/**
	 * Chiama AI per suggerimenti
	 *
	 * @param string $prompt Prompt
	 * @return string|WP_Error Risposta o errore
	 */
	private function call_ai_for_suggestions( $prompt ) {
		$api_key = sag_get_option( 'openrouter_api_key' );

		$response = wp_remote_post( 'https://openrouter.ai/api/v1/chat/completions', array(
			'timeout' => 90,
			'headers' => array(
				'Authorization'  => 'Bearer ' . $api_key,
				'Content-Type'   => 'application/json',
				'HTTP-Referer'   => home_url(),
				'X-Title'        => get_bloginfo( 'name' ) . ' - Topic Suggestions',
			),
			'body' => wp_json_encode( array(
				'model'       => 'google/gemini-2.5-flash', // Ha ricerca web integrata
				'messages'    => array(
					array(
						'role'    => 'user',
						'content' => $prompt,
					),
				),
				'temperature' => 0.7,
			) ),
		) );

		if ( is_wp_error( $response ) ) {
			sag_log_error( 'Errore API topic suggestions', $response->get_error_message() );
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['choices'][0]['message']['content'] ) ) {
			return new WP_Error( 'empty_response', __( 'Risposta API vuota', 'seo-article-generator' ) );
		}

		return $body['choices'][0]['message']['content'];
	}

	/**
	 * Parse suggerimenti da risposta AI
	 *
	 * @param string $ai_response Risposta AI
	 * @return array Suggerimenti
	 */
	private function parse_suggestions( $ai_response ) {
		// Estrai JSON
		if ( preg_match( '/```json\s*(.*?)\s*```/s', $ai_response, $matches ) ) {
			$json_content = $matches[1];
		} elseif ( preg_match( '/\{.*\}/s', $ai_response, $matches ) ) {
			$json_content = $matches[0];
		} else {
			$json_content = $ai_response;
		}

		$data = json_decode( $json_content, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			sag_log_error( 'Errore parsing JSON suggestions', $ai_response );
			return array();
		}

		$suggestions = array();

		if ( ! empty( $data['suggestions'] ) ) {
			foreach ( $data['suggestions'] as $suggestion ) {
				$suggestions[] = array(
					'topic'         => $suggestion['topic'],
					'rationale'     => $suggestion['rationale'],
					'search_volume' => $suggestion['search_volume'],
					'difficulty'    => $suggestion['difficulty'],
					'trend'         => isset( $suggestion['trend'] ) ? $suggestion['trend'] : 'stable',
					'gap_type'      => isset( $suggestion['gap_type'] ) ? $suggestion['gap_type'] : 'missing_content',
					'score'         => $this->calculate_topic_score( $suggestion ),
				);
			}
		}

		// Aggiungi market insights se presenti
		if ( ! empty( $data['market_insights'] ) ) {
			$suggestions['_market_insights'] = $data['market_insights'];
		}

		// Ordina per score
		usort( $suggestions, function( $a, $b ) {
			if ( ! isset( $a['score'] ) || ! isset( $b['score'] ) ) {
				return 0;
			}
			return $b['score'] - $a['score'];
		} );

		return $suggestions;
	}

	/**
	 * Calcola score del topic
	 *
	 * @param array $suggestion Suggerimento
	 * @return int Score (0-100)
	 */
	private function calculate_topic_score( $suggestion ) {
		$score = 50; // Base

		// Search volume
		if ( isset( $suggestion['search_volume'] ) ) {
			switch ( $suggestion['search_volume'] ) {
				case 'high':
					$score += 20;
					break;
				case 'medium':
					$score += 10;
					break;
				case 'low':
					$score += 5;
					break;
			}
		}

		// Difficulty
		if ( isset( $suggestion['difficulty'] ) ) {
			switch ( $suggestion['difficulty'] ) {
				case 'easy':
					$score += 15;
					break;
				case 'medium':
					$score += 10;
					break;
				case 'hard':
					$score += 5;
					break;
			}
		}

		// Trend
		if ( isset( $suggestion['trend'] ) ) {
			switch ( $suggestion['trend'] ) {
				case 'growing':
					$score += 15;
					break;
				case 'stable':
					$score += 5;
					break;
				case 'declining':
					$score -= 10;
					break;
			}
		}

		return min( 100, max( 0, $score ) );
	}

	/**
	 * Arricchisci con dati SERP (opzionale)
	 *
	 * @param array $suggestions Suggerimenti
	 * @param array $dna Business DNA
	 * @return array Suggerimenti arricchiti
	 */
	private function enrich_with_serp_data( $suggestions, $dna ) {
		// Per ora ritorna così com'è
		// TODO: Implementare integrazione con SerpAPI o Google Search API
		return $suggestions;
	}

	/**
	 * Analizza gap nel contenuto
	 *
	 * @return array Gap trovati
	 */
	public function analyze_content_gaps() {
		$dna = sag_get_business_dna();
		$existing_titles = $this->get_existing_article_titles();

		// Usa AI per identificare gap
		$prompt = "Analizza i gap di contenuto di questo blog.\n\n";
		$prompt .= "**Settore:** {$dna['industry']}\n";
		$prompt .= "**Topic principali del sito:** " . ( is_array( $dna['main_topics'] ) ? implode( ', ', $dna['main_topics'] ) : $dna['main_topics'] ) . "\n\n";
		$prompt .= "**Articoli esistenti:**\n";

		foreach ( array_slice( $existing_titles, 0, 50 ) as $i => $title ) {
			$prompt .= ( $i + 1 ) . ". {$title}\n";
		}

		$prompt .= "\n**Identifica i GAP:**\n";
		$prompt .= "Quali topic importanti nel settore {$dna['industry']} mancano?\n";
		$prompt .= "Fornisci una lista di 5-10 gap content critici.\n\n";
		$prompt .= "Formato: JSON array di stringhe.\n";
		$prompt .= '["gap 1", "gap 2", ...]';

		$response = $this->call_ai_for_suggestions( $prompt );

		if ( is_wp_error( $response ) ) {
			return array();
		}

		// Parse risposta
		$gaps = json_decode( $response, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			// Prova estrazione diversa
			if ( preg_match( '/\[(.*?)\]/s', $response, $matches ) ) {
				$gaps = json_decode( '[' . $matches[1] . ']', true );
			}
		}

		return is_array( $gaps ) ? $gaps : array();
	}
}
