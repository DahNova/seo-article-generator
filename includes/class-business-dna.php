<?php
/**
 * Business DNA Analyzer
 *
 * Analizza il sito per estrarre il "DNA" del business:
 * - Settore/industria
 * - Tono e stile di scrittura
 * - Topic principali
 * - Keywords ricorrenti
 * - Target audience
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe Business DNA
 */
class SAG_Business_DNA {

	/**
	 * Esegui analisi iniziale
	 *
	 * @param bool $force Forza analisi anche se già eseguita
	 * @param bool $use_ai Usa AI per analisi avanzata (default: true se API key configurata)
	 * @return array DNA generato
	 */
	public function initial_analysis( $force = false, $use_ai = null ) {
		$existing = sag_get_business_dna();

		// Se già analizzato e non forzato, ritorna esistente
		if ( ! $force && ! empty( $existing['last_analysis'] ) ) {
			return $existing;
		}

		// Determina se usare AI
		if ( null === $use_ai ) {
			$use_ai = sag_is_configured();
		}

		// Se API configurata, usa analisi AI avanzata
		if ( $use_ai && sag_is_configured() ) {
			$dna = $this->ai_powered_analysis();
		} else {
			// Fallback su analisi base
			$dna = array(
				'industry'        => $this->detect_industry(),
				'tone'            => $this->detect_tone(),
				'target_audience' => $this->detect_audience(),
				'main_topics'     => $this->extract_main_topics(),
				'keywords'        => $this->extract_keywords(),
				'writing_style'   => $this->detect_writing_style(),
				'language'        => get_locale(),
				'analyzed_posts'  => $this->get_analyzed_posts_count(),
				'last_analysis'   => current_time( 'mysql' ),
			);
		}

		// Salva DNA
		sag_update_business_dna( $dna );

		return $dna;
	}

	/**
	 * Analisi DNA potenziata con AI
	 *
	 * @return array DNA generato
	 */
	private function ai_powered_analysis() {
		$posts = $this->get_sample_posts( 30 );

		// Estrai titoli e info articoli
		$articles_data = array();
		foreach ( $posts as $post ) {
			$articles_data[] = array(
				'title'      => $post->post_title,
				'excerpt'    => wp_trim_words( $post->post_excerpt ? $post->post_excerpt : $post->post_content, 30 ),
				'categories' => wp_get_post_categories( $post->ID, array( 'fields' => 'names' ) ),
				'tags'       => wp_get_post_tags( $post->ID, array( 'fields' => 'names' ) ),
			);
		}

		// Prepara prompt per AI
		$site_name = get_bloginfo( 'name' );
		$site_description = get_bloginfo( 'description' );

		$prompt = "Analizza questo sito web e identifica il suo Business DNA.\n\n";
		$prompt .= "**Sito:** {$site_name}\n";
		$prompt .= "**Descrizione:** {$site_description}\n\n";
		$prompt .= "**Ultimi 30 articoli pubblicati:**\n\n";

		foreach ( $articles_data as $i => $article ) {
			$prompt .= ( $i + 1 ) . ". **{$article['title']}**\n";
			if ( ! empty( $article['excerpt'] ) ) {
				$prompt .= "   Excerpt: {$article['excerpt']}\n";
			}
			if ( ! empty( $article['categories'] ) ) {
				$prompt .= "   Categorie: " . implode( ', ', $article['categories'] ) . "\n";
			}
			if ( ! empty( $article['tags'] ) ) {
				$prompt .= "   Tag: " . implode( ', ', $article['tags'] ) . "\n";
			}
			$prompt .= "\n";
		}

		$prompt .= "\n**Analizza e fornisci un JSON con:**\n\n";
		$prompt .= "```json\n{\n";
		$prompt .= '  "industry": "settore principale (es: tecnologia, marketing, finanza, salute, ecc)",'."\n";
		$prompt .= '  "tone": "tono di scrittura (professionale, informale, tecnico, amichevole, autoritario)",'."\n";
		$prompt .= '  "target_audience": "descrizione del pubblico target (chi sono i lettori ideali)",'."\n";
		$prompt .= '  "main_topics": ["topic1", "topic2", "topic3", "..."],'."\n";
		$prompt .= '  "keywords": ["keyword1", "keyword2", "..."],'."\n";
		$prompt .= '  "writing_style": "descrizione dello stile (es: articoli approfonditi, guide pratiche, ecc)",'."\n";
		$prompt .= '  "content_patterns": "pattern ricorrenti nei contenuti",'."\n";
		$prompt .= '  "unique_angle": "angolazione unica/differenziatore del sito"'."\n";
		$prompt .= "}\n```\n\n";
		$prompt .= "Fornisci SOLO il JSON, nessun altro testo.";

		// Chiamata OpenRouter
		$api_key = sag_get_option( 'openrouter_api_key' );

		$response = wp_remote_post( 'https://openrouter.ai/api/v1/chat/completions', array(
			'timeout' => 60,
			'headers' => array(
				'Authorization'  => 'Bearer ' . $api_key,
				'Content-Type'   => 'application/json',
				'HTTP-Referer'   => home_url(),
				'X-Title'        => get_bloginfo( 'name' ) . ' - Business DNA Analysis',
			),
			'body' => wp_json_encode( array(
				'model'       => 'google/gemini-2.5-flash',
				'messages'    => array(
					array(
						'role'    => 'user',
						'content' => $prompt,
					),
				),
				'temperature' => 0.3,
			) ),
		) );

		if ( is_wp_error( $response ) ) {
			sag_log_error( 'Errore analisi AI Business DNA', $response->get_error_message() );
			// Fallback su analisi base
			return $this->basic_analysis();
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['choices'][0]['message']['content'] ) ) {
			sag_log_error( 'Risposta AI vuota per Business DNA' );
			return $this->basic_analysis();
		}

		$ai_response = $body['choices'][0]['message']['content'];

		// Estrai JSON
		if ( preg_match( '/```json\s*(.*?)\s*```/s', $ai_response, $matches ) ) {
			$json_content = $matches[1];
		} elseif ( preg_match( '/\{.*\}/s', $ai_response, $matches ) ) {
			$json_content = $matches[0];
		} else {
			$json_content = $ai_response;
		}

		$ai_dna = json_decode( $json_content, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			sag_log_error( 'Errore parsing JSON Business DNA', $ai_response );
			return $this->basic_analysis();
		}

		// Merge con dati base
		return array(
			'industry'         => ! empty( $ai_dna['industry'] ) ? $ai_dna['industry'] : 'generale',
			'tone'             => ! empty( $ai_dna['tone'] ) ? $ai_dna['tone'] : 'professionale',
			'target_audience'  => ! empty( $ai_dna['target_audience'] ) ? $ai_dna['target_audience'] : 'pubblico generale',
			'main_topics'      => ! empty( $ai_dna['main_topics'] ) ? $ai_dna['main_topics'] : array(),
			'keywords'         => ! empty( $ai_dna['keywords'] ) ? $ai_dna['keywords'] : array(),
			'writing_style'    => ! empty( $ai_dna['writing_style'] ) ? $ai_dna['writing_style'] : 'articoli informativi',
			'content_patterns' => ! empty( $ai_dna['content_patterns'] ) ? $ai_dna['content_patterns'] : '',
			'unique_angle'     => ! empty( $ai_dna['unique_angle'] ) ? $ai_dna['unique_angle'] : '',
			'language'         => get_locale(),
			'analyzed_posts'   => count( $posts ),
			'last_analysis'    => current_time( 'mysql' ),
			'analysis_method'  => 'ai_powered',
		);
	}

	/**
	 * Analisi base (fallback senza AI)
	 *
	 * @return array DNA
	 */
	private function basic_analysis() {
		return array(
			'industry'        => $this->detect_industry(),
			'tone'            => $this->detect_tone(),
			'target_audience' => $this->detect_audience(),
			'main_topics'     => $this->extract_main_topics(),
			'keywords'        => $this->extract_keywords(),
			'writing_style'   => $this->detect_writing_style(),
			'language'        => get_locale(),
			'analyzed_posts'  => $this->get_analyzed_posts_count(),
			'last_analysis'   => current_time( 'mysql' ),
			'analysis_method' => 'basic',
		);
	}

	/**
	 * Rileva industria/settore
	 *
	 * @return string Industria
	 */
	private function detect_industry() {
		// Analizza categorie principali
		$categories = get_categories( array(
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => 5,
			'hide_empty' => true,
		) );

		$category_names = array();
		foreach ( $categories as $category ) {
			$category_names[] = $category->name;
		}

		// Analizza site description
		$site_description = get_bloginfo( 'description' );

		// Combina informazioni
		$context = implode( ', ', $category_names ) . '. ' . $site_description;

		// Industrie comuni (semplificato)
		$industries = array(
			'tecnologia'     => array( 'tech', 'software', 'programmazione', 'web', 'app', 'digital' ),
			'marketing'      => array( 'marketing', 'seo', 'social', 'pubblicità', 'advertising' ),
			'finanza'        => array( 'finanza', 'investimenti', 'trading', 'economia', 'business' ),
			'salute'         => array( 'salute', 'benessere', 'fitness', 'medicina', 'nutrizione' ),
			'educazione'     => array( 'educazione', 'formazione', 'corsi', 'tutorial', 'learning' ),
			'lifestyle'      => array( 'lifestyle', 'moda', 'viaggi', 'cucina', 'casa' ),
			'e-commerce'     => array( 'shop', 'negozio', 'prodotti', 'vendita', 'store' ),
		);

		$context_lower = strtolower( $context );
		$scores = array();

		foreach ( $industries as $industry => $keywords ) {
			$score = 0;
			foreach ( $keywords as $keyword ) {
				if ( strpos( $context_lower, $keyword ) !== false ) {
					$score++;
				}
			}
			$scores[ $industry ] = $score;
		}

		arsort( $scores );
		$detected = key( $scores );

		return $scores[ $detected ] > 0 ? $detected : 'generale';
	}

	/**
	 * Rileva tono di scrittura
	 *
	 * @return string Tono
	 */
	private function detect_tone() {
		$posts = $this->get_sample_posts( 10 );

		if ( empty( $posts ) ) {
			return 'professionale';
		}

		// Analizza contenuto
		$all_content = '';
		foreach ( $posts as $post ) {
			$all_content .= ' ' . $post->post_title . ' ' . $post->post_content;
		}

		$content_lower = strtolower( $all_content );

		// Indicatori di tono informale
		$informal_indicators = array( '!', 'ciao', 'hey', 'wow', '😊', 'emoji' );
		$informal_count = 0;

		foreach ( $informal_indicators as $indicator ) {
			$informal_count += substr_count( $content_lower, $indicator );
		}

		// Se più di 10 indicatori informali, considera informale
		return $informal_count > 10 ? 'informale' : 'professionale';
	}

	/**
	 * Rileva target audience
	 *
	 * @return string Audience
	 */
	private function detect_audience() {
		// Basato su industria e tono
		$industry = $this->detect_industry();

		$audiences = array(
			'tecnologia'  => 'professionisti IT e sviluppatori',
			'marketing'   => 'marketer e imprenditori',
			'finanza'     => 'investitori e professionisti finanziari',
			'salute'      => 'persone interessate a salute e benessere',
			'educazione'  => 'studenti e professionisti in formazione',
			'lifestyle'   => 'pubblico generale interessato a lifestyle',
			'e-commerce'  => 'consumatori e acquirenti online',
			'generale'    => 'pubblico generale',
		);

		return isset( $audiences[ $industry ] ) ? $audiences[ $industry ] : 'pubblico generale';
	}

	/**
	 * Estrai topic principali
	 *
	 * @return array Topic
	 */
	private function extract_main_topics() {
		// Ottieni categorie e tag più usati
		$categories = get_categories( array(
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => 10,
			'hide_empty' => true,
		) );

		$tags = get_tags( array(
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => 15,
			'hide_empty' => true,
		) );

		$topics = array();

		foreach ( $categories as $category ) {
			$topics[] = $category->name;
		}

		foreach ( $tags as $tag ) {
			if ( count( $topics ) < 15 ) {
				$topics[] = $tag->name;
			}
		}

		return array_unique( $topics );
	}

	/**
	 * Estrai keywords principali
	 *
	 * @return array Keywords
	 */
	private function extract_keywords() {
		$posts = $this->get_sample_posts( 20 );

		if ( empty( $posts ) ) {
			return array();
		}

		// Estrai parole comuni
		$all_words = array();

		foreach ( $posts as $post ) {
			$content = $post->post_title . ' ' . $post->post_content;
			$content = wp_strip_all_tags( $content );
			$content = strtolower( $content );

			// Rimuovi punteggiatura
			$content = preg_replace( '/[^\w\s]/', ' ', $content );

			$words = explode( ' ', $content );

			foreach ( $words as $word ) {
				$word = trim( $word );

				// Ignora parole troppo corte o comuni
				if ( strlen( $word ) < 4 || $this->is_stopword( $word ) ) {
					continue;
				}

				if ( ! isset( $all_words[ $word ] ) ) {
					$all_words[ $word ] = 0;
				}

				$all_words[ $word ]++;
			}
		}

		// Ordina per frequenza
		arsort( $all_words );

		// Prendi top 20
		$keywords = array_slice( array_keys( $all_words ), 0, 20 );

		return $keywords;
	}

	/**
	 * Rileva stile di scrittura
	 *
	 * @return string Stile
	 */
	private function detect_writing_style() {
		$posts = $this->get_sample_posts( 10 );

		if ( empty( $posts ) ) {
			return 'articoli informativi e ben strutturati';
		}

		// Analizza lunghezza media
		$total_words = 0;
		$count = 0;

		foreach ( $posts as $post ) {
			$words = sag_count_words( $post->post_content );
			$total_words += $words;
			$count++;
		}

		$avg_words = $count > 0 ? $total_words / $count : 0;

		// Determina stile
		if ( $avg_words > 1500 ) {
			return 'articoli approfonditi e dettagliati';
		} elseif ( $avg_words > 800 ) {
			return 'articoli di media lunghezza, informativi';
		} else {
			return 'articoli brevi e concisi';
		}
	}

	/**
	 * Ottieni post di esempio per analisi
	 *
	 * @param int $limit Limite
	 * @return array Post
	 */
	private function get_sample_posts( $limit = 20 ) {
		$args = array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		$query = new WP_Query( $args );

		return $query->posts;
	}

	/**
	 * Conta post analizzati
	 *
	 * @return int Conteggio
	 */
	private function get_analyzed_posts_count() {
		return wp_count_posts( 'post' )->publish;
	}

	/**
	 * Verifica se è stopword
	 *
	 * @param string $word Parola
	 * @return bool True se stopword
	 */
	private function is_stopword( $word ) {
		$stopwords = array(
			'il', 'lo', 'la', 'i', 'gli', 'le', 'un', 'uno', 'una',
			'di', 'a', 'da', 'in', 'con', 'su', 'per', 'tra', 'fra',
			'come', 'più', 'anche', 'non', 'sono', 'stato', 'essere',
			'avere', 'questo', 'quello', 'che', 'chi', 'cui',
			'the', 'and', 'for', 'are', 'but', 'not', 'you', 'all',
			'can', 'her', 'was', 'one', 'our', 'out', 'has', 'been',
		);

		return in_array( $word, $stopwords, true );
	}

	/**
	 * Genera prompt system da DNA
	 *
	 * @param array $dna DNA (opzionale, usa quello salvato se non fornito)
	 * @return string Prompt system
	 */
	public function generate_system_prompt( $dna = null ) {
		if ( null === $dna ) {
			$dna = sag_get_business_dna();
		}

		$prompt = "Sei un esperto copywriter SEO specializzato nel settore {$dna['industry']}.\n\n";

		$prompt .= "**Profilo del sito:**\n";
		$prompt .= "- Settore: {$dna['industry']}\n";
		$prompt .= "- Tono: {$dna['tone']}\n";
		$prompt .= "- Target audience: {$dna['target_audience']}\n";
		$prompt .= "- Stile: {$dna['writing_style']}\n";
		$prompt .= "- Lingua: italiano\n\n";

		if ( ! empty( $dna['main_topics'] ) ) {
			$topics = implode( ', ', array_slice( $dna['main_topics'], 0, 10 ) );
			$prompt .= "**Topic principali del sito:** {$topics}\n\n";
		}

		if ( ! empty( $dna['keywords'] ) ) {
			$keywords = implode( ', ', array_slice( $dna['keywords'], 0, 15 ) );
			$prompt .= "**Keywords ricorrenti:** {$keywords}\n\n";
		}

		$prompt .= "**Istruzioni:**\n";
		$prompt .= "1. Scrivi articoli SEO-ottimizzati in italiano\n";
		$prompt .= "2. Usa un tono {$dna['tone']}\n";
		$prompt .= "3. Mantieni coerenza con lo stile del sito\n";
		$prompt .= "4. Includi heading H2 e H3 ben strutturati\n";
		$prompt .= "5. Ottimizza per la keyword principale\n";
		$prompt .= "6. Includi paragrafi brevi e leggibili\n";
		$prompt .= "7. Usa liste puntate quando appropriato\n";
		$prompt .= "8. Scrivi una meta description accattivante\n";

		return $prompt;
	}

	/**
	 * Valida DNA
	 *
	 * @param array $dna DNA da validare
	 * @return bool True se valido
	 */
	public function validate( $dna ) {
		$required = array( 'industry', 'tone', 'target_audience' );

		foreach ( $required as $field ) {
			if ( empty( $dna[ $field ] ) ) {
				return false;
			}
		}

		return true;
	}
}
