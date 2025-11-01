<?php
/**
 * Web Search Integration
 *
 * Gestisce la ricerca web per la generazione articoli
 * Supporta sia ricerca integrata (Gemini grounding) che prompt-based
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe Web Search
 */
class SAG_Web_Search {

	/**
	 * Genera query di ricerca per topic
	 *
	 * @param string $topic Topic principale
	 * @param array  $dna Business DNA
	 * @return array Query di ricerca
	 */
	public function generate_search_queries( $topic, $dna = null ) {
		if ( null === $dna ) {
			$dna = sag_get_business_dna();
		}

		$queries = array();

		// Query principale
		$queries[] = $topic;

		// Query con contesto industria
		if ( ! empty( $dna['industry'] ) && $dna['industry'] !== 'generale' ) {
			$queries[] = $topic . ' ' . $dna['industry'];
		}

		// Query per informazioni recenti
		$queries[] = $topic . ' ' . date( 'Y' );

		// Query per guide/tutorial
		$queries[] = 'come ' . $topic;
		$queries[] = 'guida ' . $topic;

		// Query per statistiche
		$queries[] = $topic . ' statistiche';

		// Limita a 5 query
		return array_slice( array_unique( $queries ), 0, 5 );
	}

	/**
	 * Genera prompt con istruzioni ricerca per modelli senza grounding
	 *
	 * @param string $topic Topic
	 * @param array  $queries Query di ricerca
	 * @return string Prompt aggiuntivo
	 */
	public function generate_search_prompt( $topic, $queries ) {
		$queries_list = implode( "\n", array_map( function( $q ) {
			return "- {$q}";
		}, $queries ) );

		$prompt = "\n\n**RICERCA WEB RICHIESTA:**\n";
		$prompt .= "Prima di scrivere l'articolo, effettua ricerche web su questi topic:\n";
		$prompt .= $queries_list . "\n\n";
		$prompt .= "Cerca informazioni aggiornate, statistiche, tendenze recenti e best practice.\n";
		$prompt .= "Usa solo informazioni verificabili e cita fonti autorevoli quando possibile.\n";

		return $prompt;
	}

	/**
	 * Genera prompt di ricerca ottimizzato per Gemini grounding
	 *
	 * @param string $topic Topic
	 * @param array  $dna Business DNA
	 * @return string Prompt completo
	 */
	public function generate_grounding_prompt( $topic, $dna = null ) {
		if ( null === $dna ) {
			$dna = sag_get_business_dna();
		}

		// Data corrente
		$current_date = current_time( 'Y-m-d' );
		$current_year = current_time( 'Y' );
		$current_month = current_time( 'F Y' );

		$business_dna_obj = new SAG_Business_DNA();
		$system_prompt = $business_dna_obj->generate_system_prompt( $dna );

		$queries = $this->generate_search_queries( $topic, $dna );

		$prompt = $system_prompt . "\n\n";

		// DATA CORRENTE - MOLTO IMPORTANTE
		$prompt .= "⚠️ **DATA CORRENTE: {$current_date} ({$current_month})**\n";
		$prompt .= "⚠️ **ANNO CORRENTE: {$current_year}**\n\n";
		$prompt .= "🚨 REGOLE TEMPORALI OBBLIGATORIE:\n";
		$prompt .= "- Se il topic menziona un anno, usa {$current_year} o anni futuri, MAI anni passati\n";
		$prompt .= "- Per 'migliori X' o guide all'acquisto, usa '{$current_year}' non '2024' o anni precedenti\n";
		$prompt .= "- Cerca solo informazioni aggiornate a {$current_month}\n";
		$prompt .= "- Quando menzioni date nel contenuto, usa date recenti ({$current_year})\n\n";

		$prompt .= "**TOPIC ARTICOLO:** {$topic}\n\n";
		$prompt .= "**RICERCA WEB:**\n";
		$prompt .= "Effettua ricerche approfondite su:\n";

		foreach ( $queries as $query ) {
			$prompt .= "- {$query}\n";
		}

		$prompt .= "\n**ISTRUZIONI GENERAZIONE:**\n";
		$prompt .= "1. Cerca informazioni aggiornate a {$current_month} e verificate sul web\n";
		$prompt .= "2. Analizza le fonti più autorevoli e recenti (priorità a contenuti del {$current_year})\n";
		$prompt .= "3. Estrai dati, statistiche e tendenze attuali ({$current_year})\n";
		$prompt .= "4. Scrivi un articolo completo basato sulla ricerca\n";
		$prompt .= "5. RISPETTA le regole temporali: usa {$current_year}, non anni passati\n\n";

		$prompt .= "**STRUTTURA ARTICOLO:**\n";
		$prompt .= "Genera un articolo completo con:\n\n";
		$prompt .= "1. **Titolo SEO** (60-70 caratteri, include keyword principale)\n\n";
		$prompt .= "2. **Meta Description** (150-160 caratteri, accattivante e con keyword)\n\n";
		$prompt .= "3. **Introduzione** (2-3 paragrafi che introducono il topic e catturano l'attenzione)\n\n";
		$prompt .= "4. **Corpo articolo** con sezioni H2 e sottosezioni H3:\n";
		$prompt .= "   - Minimo 4-5 sezioni H2 principali\n";
		$prompt .= "   - Ogni sezione con 2-3 paragrafi ben sviluppati\n";
		$prompt .= "   - Usa sottosezioni H3 per approfondimenti\n";
		$prompt .= "   - Includi liste puntate per migliorare leggibilità\n";
		$prompt .= "   - Inserisci dati e statistiche dove rilevante\n\n";
		$prompt .= "5. **Conclusione** (2-3 paragrafi con riepilogo e call-to-action)\n\n";

		$prompt .= "**OTTIMIZZAZIONE SEO:**\n";
		$prompt .= "- Keyword principale: \"{$topic}\"\n";
		$prompt .= "- Usa la keyword nel titolo, primi 100 parole, heading e naturalmente nel testo\n";
		$prompt .= "- Densità keyword: 1-2%\n";
		$prompt .= "- Usa sinonimi e keyword correlate\n";
		$prompt .= "- Paragrafi brevi (3-4 frasi max)\n";
		$prompt .= "- Frasi chiare e dirette\n\n";

		$prompt .= "**FORMATO OUTPUT:**\n";
		$prompt .= "Fornisci l'output in questo formato JSON:\n";
		$prompt .= "```json\n";
		$prompt .= "{\n";
		$prompt .= '  "title": "Titolo SEO qui",' . "\n";
		$prompt .= '  "meta_description": "Meta description qui",' . "\n";
		$prompt .= '  "content": "Contenuto HTML completo con <h2>, <h3>, <p>, <ul>, <li>",' . "\n";
		$prompt .= '  "excerpt": "Breve riassunto articolo (155 caratteri)",' . "\n";
		$prompt .= '  "focus_keyword": "' . $topic . '",' . "\n";
		$prompt .= '  "word_count": numero_parole' . "\n";
		$prompt .= "}\n";
		$prompt .= "```\n\n";

		$prompt .= "Inizia la ricerca e genera l'articolo completo.";

		return $prompt;
	}

	/**
	 * Estrai informazioni da risposta con grounding
	 *
	 * @param string $response Risposta AI
	 * @return array Dati estratti
	 */
	public function extract_grounding_info( $response ) {
		// Estrai fonti/citazioni se presenti
		$sources = array();

		// Pattern per URL
		preg_match_all( '/https?:\/\/[^\s<>"]+/', $response, $matches );

		if ( ! empty( $matches[0] ) ) {
			$sources = array_unique( $matches[0] );
		}

		return array(
			'sources'     => $sources,
			'has_sources' => ! empty( $sources ),
		);
	}

	/**
	 * Valida risultati ricerca
	 *
	 * @param array $data Dati articolo
	 * @return bool True se valido
	 */
	public function validate_search_results( $data ) {
		// Verifica campi essenziali
		if ( empty( $data['content'] ) || strlen( $data['content'] ) < 500 ) {
			return false;
		}

		if ( empty( $data['title'] ) || strlen( $data['title'] ) < 20 ) {
			return false;
		}

		return true;
	}

	/**
	 * Stima qualità contenuto basato su ricerca
	 *
	 * @param string $content Contenuto
	 * @param array  $sources Fonti
	 * @return array Score e feedback
	 */
	public function estimate_content_quality( $content, $sources = array() ) {
		$score = 0;
		$feedback = array();

		// Lunghezza
		$word_count = sag_count_words( $content );
		if ( $word_count > 1000 ) {
			$score += 20;
			$feedback[] = 'Lunghezza adeguata';
		} elseif ( $word_count > 500 ) {
			$score += 10;
			$feedback[] = 'Lunghezza media';
		} else {
			$feedback[] = 'Contenuto troppo breve';
		}

		// Struttura heading
		$h2_count = substr_count( $content, '<h2' );
		$h3_count = substr_count( $content, '<h3' );

		if ( $h2_count >= 4 ) {
			$score += 20;
			$feedback[] = 'Buona struttura heading';
		} elseif ( $h2_count >= 2 ) {
			$score += 10;
			$feedback[] = 'Struttura heading base';
		} else {
			$feedback[] = 'Pochi heading';
		}

		// Liste
		if ( strpos( $content, '<ul>' ) !== false || strpos( $content, '<ol>' ) !== false ) {
			$score += 10;
			$feedback[] = 'Contiene liste';
		}

		// Paragrafi
		$p_count = substr_count( $content, '<p>' );
		if ( $p_count >= 8 ) {
			$score += 10;
			$feedback[] = 'Ben paragrafeato';
		}

		// Fonti
		if ( count( $sources ) > 0 ) {
			$score += 20;
			$feedback[] = 'Include fonti';
		}

		// Numeri e statistiche
		if ( preg_match( '/\d+%|\d+\s*(mila|milioni|miliardi)/', $content ) ) {
			$score += 10;
			$feedback[] = 'Include dati statistici';
		}

		// Leggibilità (frasi brevi)
		$sentences = preg_split( '/[.!?]+/', wp_strip_all_tags( $content ) );
		$avg_words_per_sentence = $word_count / max( count( $sentences ), 1 );

		if ( $avg_words_per_sentence < 20 ) {
			$score += 10;
			$feedback[] = 'Buona leggibilità';
		}

		return array(
			'score'    => min( $score, 100 ),
			'feedback' => $feedback,
		);
	}
}
