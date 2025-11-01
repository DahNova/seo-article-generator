<?php
/**
 * Article Generator
 *
 * Genera articoli usando OpenRouter API con supporto per:
 * - Google Gemini 2.0 Flash (con grounding/ricerca web)
 * - Claude Sonnet 4 / 3.5
 * - Altri modelli OpenRouter
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe Article Generator
 */
class SAG_Article_Generator {

	/**
	 * OpenRouter API endpoint
	 */
	private $api_endpoint = 'https://openrouter.ai/api/v1/chat/completions';

	/**
	 * API Key
	 */
	private $api_key;

	/**
	 * Database handler
	 */
	private $db;

	/**
	 * Web search handler
	 */
	private $web_search;

	/**
	 * Business DNA handler
	 */
	private $business_dna;

	/**
	 * Costruttore
	 */
	public function __construct() {
		$this->api_key      = sag_get_option( 'openrouter_api_key' );
		$this->db           = new SAG_Database();
		$this->web_search   = new SAG_Web_Search();
		$this->business_dna = new SAG_Business_DNA();
	}

	/**
	 * Genera articolo
	 *
	 * @param array $args Argomenti generazione
	 * @return array|WP_Error Risultato o errore
	 */
	public function generate_article( $args ) {
		// Valida argomenti
		$validation = $this->validate_args( $args );
		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		// Parse argomenti
		$defaults = array(
			'topic'           => '',
			'model'           => 'google/gemini-2.5-flash',
			'length'          => 'medium',
			'categories'      => array(),
			'tags'            => array(),
			'publish_status'  => 'draft',
			'scheduled_date'  => null,
			'use_web_search'  => true,
		);

		$args = wp_parse_args( $args, $defaults );

		sag_log_error( 'Inizio generazione articolo', $args );

		try {
			// Step 1: Genera contenuto con AI
			$ai_response = $this->call_openrouter_api( $args );

			if ( is_wp_error( $ai_response ) ) {
				sag_log_error( 'Errore API OpenRouter', $ai_response->get_error_message() );
				return $ai_response;
			}

			// Step 2: Estrai e valida dati
			$article_data = $this->parse_ai_response( $ai_response, $args );

			if ( is_wp_error( $article_data ) ) {
				sag_log_error( 'Errore parsing risposta', $article_data->get_error_message() );
				return $article_data;
			}

			// Step 3: Crea post WordPress
			$post_id = $this->create_wordpress_post( $article_data, $args );

			if ( is_wp_error( $post_id ) ) {
				sag_log_error( 'Errore creazione post', $post_id->get_error_message() );
				return $post_id;
			}

			// Step 4: Traccia in database
			$tracking_data = array(
				'post_id'        => $post_id,
				'topic'          => $args['topic'],
				'model'          => $args['model'],
				'status'         => $args['publish_status'],
				'scheduled_date' => $args['scheduled_date'],
				'word_count'     => $article_data['word_count'],
				'search_queries' => isset( $article_data['search_queries'] ) ? implode( ', ', $article_data['search_queries'] ) : null,
				'api_cost'       => $this->estimate_cost( $ai_response, $args['model'] ),
				'meta_data'      => array(
					'model_used'    => $args['model'],
					'length_preset' => $args['length'],
					'generation_time' => time(),
				),
			);

			$this->db->insert( $tracking_data );

			sag_log_error( 'Articolo generato con successo', array( 'post_id' => $post_id ) );

			return array(
				'success'      => true,
				'post_id'      => $post_id,
				'post_url'     => get_permalink( $post_id ),
				'edit_url'     => get_edit_post_link( $post_id, 'raw' ),
				'word_count'   => $article_data['word_count'],
				'status'       => $args['publish_status'],
				'article_data' => $article_data,
			);

		} catch ( Exception $e ) {
			sag_log_error( 'Eccezione durante generazione', $e->getMessage() );
			return new WP_Error( 'generation_error', $e->getMessage() );
		}
	}

	/**
	 * Chiama OpenRouter API
	 *
	 * @param array $args Argomenti
	 * @return array|WP_Error Risposta o errore
	 */
	private function call_openrouter_api( $args ) {
		if ( empty( $this->api_key ) ) {
			return new WP_Error( 'no_api_key', __( 'API Key OpenRouter non configurata', 'seo-article-generator' ) );
		}

		// Ottieni DNA e genera prompt
		$dna = sag_get_business_dna();
		$prompt = $this->web_search->generate_grounding_prompt( $args['topic'], $dna );

		// Prepara richiesta
		$model = $args['model'];
		$body = array(
			'model'    => $model,
			'messages' => array(
				array(
					'role'    => 'user',
					'content' => $prompt,
				),
			),
		);

		// Aggiungi parametri modello
		$body['temperature'] = 0.7;
		$body['max_tokens']  = $this->get_max_tokens_for_length( $args['length'] );

		// Per Gemini con grounding, aggiungi parametri specifici
		if ( strpos( $model, 'gemini' ) !== false && $args['use_web_search'] ) {
			$body['tools'] = array(
				array(
					'type' => 'google_search_retrieval',
				),
			);
		}

		$headers = array(
			'Authorization'  => 'Bearer ' . $this->api_key,
			'Content-Type'   => 'application/json',
			'HTTP-Referer'   => home_url(),
			'X-Title'        => get_bloginfo( 'name' ) . ' - SEO Article Generator',
		);

		// Chiamata API
		$response = wp_remote_post( $this->api_endpoint, array(
			'headers' => $headers,
			'body'    => wp_json_encode( $body ),
			'timeout' => 120, // 2 minuti timeout
		) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );

		if ( $status_code !== 200 ) {
			$error_data = json_decode( $response_body, true );
			$error_message = isset( $error_data['error']['message'] ) ? $error_data['error']['message'] : 'Errore API sconosciuto';

			return new WP_Error( 'api_error', sprintf(
				__( 'Errore OpenRouter API (codice %d): %s', 'seo-article-generator' ),
				$status_code,
				$error_message
			) );
		}

		$data = json_decode( $response_body, true );

		if ( empty( $data['choices'][0]['message']['content'] ) ) {
			return new WP_Error( 'empty_response', __( 'Risposta API vuota', 'seo-article-generator' ) );
		}

		return $data;
	}

	/**
	 * Parse risposta AI
	 *
	 * @param array $response Risposta API
	 * @param array $args Argomenti originali
	 * @return array|WP_Error Dati articolo o errore
	 */
	private function parse_ai_response( $response, $args ) {
		$content = $response['choices'][0]['message']['content'];

		// Estrai JSON dalla risposta (potrebbe essere wrappato in ```json```)
		if ( preg_match( '/```json\s*(.*?)\s*```/s', $content, $matches ) ) {
			$json_content = $matches[1];
		} elseif ( preg_match( '/\{.*\}/s', $content, $matches ) ) {
			$json_content = $matches[0];
		} else {
			// Se non c'è JSON, prova a strutturare il contenuto
			return $this->fallback_parse( $content, $args );
		}

		$article_data = json_decode( $json_content, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			// Fallback parsing
			return $this->fallback_parse( $content, $args );
		}

		// Valida dati essenziali
		if ( empty( $article_data['title'] ) || empty( $article_data['content'] ) ) {
			return $this->fallback_parse( $content, $args );
		}

		// Normalizza dati
		return array(
			'title'            => sanitize_text_field( $article_data['title'] ),
			'content'          => wp_kses_post( $article_data['content'] ),
			'excerpt'          => isset( $article_data['excerpt'] ) ? sanitize_text_field( $article_data['excerpt'] ) : '',
			'meta_description' => isset( $article_data['meta_description'] ) ? sanitize_text_field( $article_data['meta_description'] ) : '',
			'focus_keyword'    => isset( $article_data['focus_keyword'] ) ? sanitize_text_field( $article_data['focus_keyword'] ) : $args['topic'],
			'word_count'       => isset( $article_data['word_count'] ) ? (int) $article_data['word_count'] : sag_count_words( $article_data['content'] ),
			'search_queries'   => $this->web_search->generate_search_queries( $args['topic'] ),
		);
	}

	/**
	 * Fallback parsing se JSON non disponibile
	 *
	 * @param string $content Contenuto grezzo
	 * @param array  $args Argomenti
	 * @return array Dati articolo
	 */
	private function fallback_parse( $content, $args ) {
		// Estrai titolo (prima riga o primo H1)
		$title = $args['topic'];

		if ( preg_match( '/<h1[^>]*>(.*?)<\/h1>/i', $content, $matches ) ) {
			$title = wp_strip_all_tags( $matches[1] );
		} elseif ( preg_match( '/^#\s+(.+)$/m', $content, $matches ) ) {
			$title = trim( $matches[1] );
		} elseif ( preg_match( '/^(.+)$/m', $content, $matches ) ) {
			$first_line = trim( $matches[1] );
			if ( strlen( $first_line ) < 100 ) {
				$title = $first_line;
			}
		}

		// Pulisci contenuto
		$clean_content = $content;

		// Converti markdown in HTML se necessario
		if ( strpos( $clean_content, '##' ) !== false ) {
			$clean_content = $this->markdown_to_html( $clean_content );
		}

		// Estrai excerpt (primi 155 caratteri)
		$excerpt = wp_trim_words( wp_strip_all_tags( $clean_content ), 25, '...' );

		return array(
			'title'            => sanitize_text_field( $title ),
			'content'          => wp_kses_post( $clean_content ),
			'excerpt'          => $excerpt,
			'meta_description' => substr( $excerpt, 0, 160 ),
			'focus_keyword'    => $args['topic'],
			'word_count'       => sag_count_words( $clean_content ),
			'search_queries'   => $this->web_search->generate_search_queries( $args['topic'] ),
		);
	}

	/**
	 * Converti markdown base in HTML
	 *
	 * @param string $markdown Markdown
	 * @return string HTML
	 */
	private function markdown_to_html( $markdown ) {
		// Conversioni base
		$html = $markdown;

		// Headers
		$html = preg_replace( '/^### (.+)$/m', '<h3>$1</h3>', $html );
		$html = preg_replace( '/^## (.+)$/m', '<h2>$1</h2>', $html );
		$html = preg_replace( '/^# (.+)$/m', '<h1>$1</h1>', $html );

		// Bold
		$html = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html );

		// Italic
		$html = preg_replace( '/\*(.+?)\*/', '<em>$1</em>', $html );

		// Liste
		$html = preg_replace_callback( '/^(\s*)[-*]\s+(.+)$/m', function( $matches ) {
			return $matches[1] . '<li>' . $matches[2] . '</li>';
		}, $html );

		// Wrap liste in <ul>
		$html = preg_replace( '/(<li>.*<\/li>)/s', '<ul>$1</ul>', $html );

		// Paragrafi (linee doppie)
		$lines = explode( "\n\n", $html );
		$paragraphs = array();

		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( empty( $line ) ) {
				continue;
			}

			// Se non è già un tag HTML
			if ( ! preg_match( '/^<(h[1-6]|ul|ol|li|div)/', $line ) ) {
				$line = '<p>' . $line . '</p>';
			}

			$paragraphs[] = $line;
		}

		return implode( "\n\n", $paragraphs );
	}

	/**
	 * Crea post WordPress
	 *
	 * @param array $article_data Dati articolo
	 * @param array $args Argomenti
	 * @return int|WP_Error Post ID o errore
	 */
	private function create_wordpress_post( $article_data, $args ) {
		// Determina status
		$post_status = $args['publish_status'];
		if ( 'scheduled' === $post_status && ! empty( $args['scheduled_date'] ) ) {
			$post_status = 'future';
		}

		// Prepara dati post
		$post_data = array(
			'post_title'   => $article_data['title'],
			'post_content' => $article_data['content'],
			'post_excerpt' => $article_data['excerpt'],
			'post_status'  => $post_status,
			'post_type'    => 'post',
			'post_author'  => get_current_user_id(),
		);

		// Aggiungi data programmata se necessaria
		if ( 'future' === $post_status && ! empty( $args['scheduled_date'] ) ) {
			$post_data['post_date']     = $args['scheduled_date'];
			$post_data['post_date_gmt'] = get_gmt_from_date( $args['scheduled_date'] );
		}

		// Crea post
		$post_id = wp_insert_post( $post_data, true );

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		// Aggiungi categorie
		if ( ! empty( $args['categories'] ) ) {
			wp_set_post_categories( $post_id, $args['categories'] );
		}

		// Aggiungi tag
		if ( ! empty( $args['tags'] ) ) {
			wp_set_post_tags( $post_id, $args['tags'] );
		}

		// Aggiungi meta description
		if ( ! empty( $article_data['meta_description'] ) ) {
			update_post_meta( $post_id, '_sag_meta_description', $article_data['meta_description'] );
		}

		// Aggiungi focus keyword
		if ( ! empty( $article_data['focus_keyword'] ) ) {
			update_post_meta( $post_id, '_sag_focus_keyword', $article_data['focus_keyword'] );
		}

		// Se RankMath attivo, aggiungi meta per RankMath
		if ( sag_is_rankmath_active() ) {
			update_post_meta( $post_id, 'rank_math_focus_keyword', $article_data['focus_keyword'] );
			update_post_meta( $post_id, 'rank_math_description', $article_data['meta_description'] );
		}

		// Marca come generato da AI
		update_post_meta( $post_id, '_sag_generated', true );
		update_post_meta( $post_id, '_sag_model', $args['model'] );
		update_post_meta( $post_id, '_sag_generation_date', current_time( 'mysql' ) );

		return $post_id;
	}

	/**
	 * Valida argomenti
	 *
	 * @param array $args Argomenti
	 * @return bool|WP_Error True o errore
	 */
	private function validate_args( $args ) {
		if ( empty( $args['topic'] ) ) {
			return new WP_Error( 'missing_topic', __( 'Topic richiesto', 'seo-article-generator' ) );
		}

		if ( empty( $this->api_key ) ) {
			return new WP_Error( 'missing_api_key', __( 'Configura API Key OpenRouter nelle impostazioni', 'seo-article-generator' ) );
		}

		return true;
	}

	/**
	 * Ottieni max tokens per lunghezza
	 *
	 * @param string $length Lunghezza (short/medium/long)
	 * @return int Max tokens
	 */
	private function get_max_tokens_for_length( $length ) {
		$tokens = array(
			'short'  => 2000,  // ~800-1000 parole
			'medium' => 4000,  // ~1500-2000 parole
			'long'   => 8000,  // ~3000-4000 parole
		);

		return isset( $tokens[ $length ] ) ? $tokens[ $length ] : $tokens['medium'];
	}

	/**
	 * Stima costo API
	 *
	 * @param array  $response Risposta API
	 * @param string $model Modello usato
	 * @return float Costo stimato
	 */
	private function estimate_cost( $response, $model ) {
		// Se la risposta include usage, usa quello
		if ( isset( $response['usage'] ) ) {
			$prompt_tokens = isset( $response['usage']['prompt_tokens'] ) ? $response['usage']['prompt_tokens'] : 0;
			$completion_tokens = isset( $response['usage']['completion_tokens'] ) ? $response['usage']['completion_tokens'] : 0;

			// Prezzi approssimativi per milione di token
			$prices = array(
				// Google Gemini
				'google/gemini-2.5-flash'          => array( 'input' => 0.075, 'output' => 0.30 ),
				'google/gemini-2.0-flash-001'      => array( 'input' => 0.075, 'output' => 0.30 ),
				// Anthropic Claude
				'anthropic/claude-3.7-sonnet'      => array( 'input' => 3.00, 'output' => 15.00 ),
				'anthropic/claude-sonnet-4.5'      => array( 'input' => 3.00, 'output' => 15.00 ),
				// OpenAI GPT
				'openai/gpt-4.1'                   => array( 'input' => 2.00, 'output' => 8.00 ),
				'openai/gpt-4.1-mini'              => array( 'input' => 0.40, 'output' => 1.60 ),
				'openai/gpt-5-nano'                => array( 'input' => 0.05, 'output' => 0.40 ),
				// Meta Llama
				'meta-llama/llama-3.1-8b-instruct' => array( 'input' => 0.02, 'output' => 0.03 ),
			);

			$price = isset( $prices[ $model ] ) ? $prices[ $model ] : array( 'input' => 0, 'output' => 0 );

			$cost = ( $prompt_tokens / 1000000 * $price['input'] ) + ( $completion_tokens / 1000000 * $price['output'] );

			return round( $cost, 4 );
		}

		return 0.0;
	}
}
