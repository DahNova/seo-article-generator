<?php
/**
 * Funzioni helper
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ottieni impostazioni plugin
 *
 * @param string $key Chiave impostazione (opzionale)
 * @param mixed  $default Valore default
 * @return mixed Valore impostazione
 */
function sag_get_option( $key = null, $default = false ) {
	$options = get_option( 'sag_settings', array() );

	if ( null === $key ) {
		return $options;
	}

	return isset( $options[ $key ] ) ? $options[ $key ] : $default;
}

/**
 * Aggiorna impostazione plugin
 *
 * @param string $key Chiave
 * @param mixed  $value Valore
 * @return bool True se successo
 */
function sag_update_option( $key, $value ) {
	$options = get_option( 'sag_settings', array() );
	$options[ $key ] = $value;
	return update_option( 'sag_settings', $options );
}

/**
 * Ottieni Business DNA
 *
 * @return array DNA del sito
 */
function sag_get_business_dna() {
	return get_option( 'sag_business_dna', array(
		'industry'        => '',
		'tone'            => 'professional',
		'target_audience' => '',
		'main_topics'     => array(),
		'keywords'        => array(),
		'writing_style'   => '',
		'language'        => 'it',
		'analyzed_posts'  => 0,
		'last_analysis'   => null,
	) );
}

/**
 * Aggiorna Business DNA
 *
 * @param array $dna Dati DNA
 * @return bool True se successo
 */
function sag_update_business_dna( $dna ) {
	return update_option( 'sag_business_dna', $dna );
}

/**
 * Formatta costo API
 *
 * @param float $cost Costo
 * @return string Costo formattato
 */
function sag_format_cost( $cost ) {
	return '$' . number_format( $cost, 4 );
}

/**
 * Formatta numero parole
 *
 * @param int $words Numero parole
 * @return string Parole formattate
 */
function sag_format_word_count( $words ) {
	if ( $words >= 1000 ) {
		return number_format( $words / 1000, 1 ) . 'k';
	}
	return number_format( $words );
}

/**
 * Ottieni badge status
 *
 * @param string $status Status
 * @return string HTML badge
 */
function sag_get_status_badge( $status ) {
	$colors = array(
		'publish'   => 'green',
		'draft'     => 'gray',
		'scheduled' => 'blue',
		'pending'   => 'orange',
		'failed'    => 'red',
	);

	$labels = array(
		'publish'   => __( 'Pubblicato', 'seo-article-generator' ),
		'draft'     => __( 'Bozza', 'seo-article-generator' ),
		'scheduled' => __( 'Programmato', 'seo-article-generator' ),
		'pending'   => __( 'In attesa', 'seo-article-generator' ),
		'failed'    => __( 'Fallito', 'seo-article-generator' ),
	);

	$color = isset( $colors[ $status ] ) ? $colors[ $status ] : 'gray';
	$label = isset( $labels[ $status ] ) ? $labels[ $status ] : $status;

	return sprintf(
		'<span class="sag-badge sag-badge-%s">%s</span>',
		esc_attr( $color ),
		esc_html( $label )
	);
}

/**
 * Ottieni badge SEO score
 *
 * @param int $score Score (0-100)
 * @return string HTML badge
 */
function sag_get_seo_score_badge( $score ) {
	if ( null === $score ) {
		return '<span class="sag-badge sag-badge-gray">N/A</span>';
	}

	$color = 'gray';
	if ( $score >= 80 ) {
		$color = 'green';
	} elseif ( $score >= 60 ) {
		$color = 'orange';
	} elseif ( $score > 0 ) {
		$color = 'red';
	}

	return sprintf(
		'<span class="sag-badge sag-badge-%s">%d/100</span>',
		esc_attr( $color ),
		(int) $score
	);
}

/**
 * Sanitizza topic
 *
 * @param string $topic Topic
 * @return string Topic sanitizzato
 */
function sag_sanitize_topic( $topic ) {
	return sanitize_text_field( trim( $topic ) );
}

/**
 * Valida API key OpenRouter
 *
 * @param string $api_key API key
 * @return bool True se valida
 */
function sag_validate_api_key( $api_key ) {
	// Verifica formato base (sk-or-...)
	if ( empty( $api_key ) ) {
		return false;
	}

	// OpenRouter keys iniziano con sk-or-v1-
	if ( strpos( $api_key, 'sk-or-' ) !== 0 ) {
		return false;
	}

	return true;
}

/**
 * Log errore
 *
 * @param string $message Messaggio
 * @param mixed  $data Dati aggiuntivi
 */
function sag_log_error( $message, $data = null ) {
	if ( ! WP_DEBUG || ! WP_DEBUG_LOG ) {
		return;
	}

	$log_message = sprintf( '[SEO Article Generator] %s', $message );

	if ( $data ) {
		$log_message .= ' - ' . print_r( $data, true );
	}

	error_log( $log_message );
}

/**
 * Verifica se RankMath è attivo
 *
 * @return bool True se attivo
 */
function sag_is_rankmath_active() {
	return class_exists( 'RankMath' );
}

/**
 * Ottieni score RankMath per post
 *
 * @param int $post_id ID post
 * @return int|null Score o null
 */
function sag_get_rankmath_score( $post_id ) {
	if ( ! sag_is_rankmath_active() ) {
		return null;
	}

	$score = get_post_meta( $post_id, 'rank_math_seo_score', true );

	return $score ? (int) $score : null;
}

/**
 * Genera slug da topic
 *
 * @param string $topic Topic
 * @return string Slug
 */
function sag_generate_slug( $topic ) {
	return sanitize_title( $topic );
}

/**
 * Conta parole in testo
 *
 * @param string $text Testo
 * @return int Numero parole
 */
function sag_count_words( $text ) {
	// Rimuovi tag HTML
	$text = wp_strip_all_tags( $text );

	// Conta parole
	return str_word_count( $text );
}

/**
 * Verifica se plugin è configurato
 *
 * @return bool True se configurato
 */
function sag_is_configured() {
	$api_key = sag_get_option( 'openrouter_api_key' );
	return ! empty( $api_key ) && sag_validate_api_key( $api_key );
}

/**
 * Ottieni modelli disponibili
 *
 * @return array Array modelli
 */
function sag_get_available_models() {
	return array(
		// Google Gemini - Con ricerca web integrata
		'google/gemini-2.5-flash' => array(
			'name'        => 'Google Gemini 2.5 Flash',
			'description' => 'Ultima versione Gemini, veloce con ricerca web integrata',
			'cost'        => '$0.075-0.30 / 1M tokens',
			'has_search'  => true,
		),
		'google/gemini-2.0-flash-001' => array(
			'name'        => 'Google Gemini 2.0 Flash',
			'description' => 'Veloce ed efficiente, supporta ricerca web',
			'cost'        => '$0.075-0.30 / 1M tokens',
			'has_search'  => true,
		),

		// Anthropic Claude - Qualità premium
		'anthropic/claude-3.7-sonnet' => array(
			'name'        => 'Claude 3.7 Sonnet',
			'description' => 'Reasoning avanzato, eccellente per coding e problem-solving',
			'cost'        => '$3 input / $15 output per 1M tokens',
			'has_search'  => false,
		),
		'anthropic/claude-sonnet-4.5' => array(
			'name'        => 'Claude Sonnet 4.5',
			'description' => 'Top tier Claude, instruction following eccezionale',
			'cost'        => '$3 input / $15 output per 1M tokens',
			'has_search'  => false,
		),

		// OpenAI GPT - Bilanciati
		'openai/gpt-4.1' => array(
			'name'        => 'GPT-4.1',
			'description' => 'Flagship model con 1M context window, ottimo per coding',
			'cost'        => '$2 input / $8 output per 1M tokens',
			'has_search'  => false,
		),
		'openai/gpt-4.1-mini' => array(
			'name'        => 'GPT-4.1 Mini',
			'description' => 'Performance competitiva a costo ridotto, bassa latenza',
			'cost'        => '$0.40 input / $1.60 output per 1M tokens',
			'has_search'  => false,
		),
		'openai/gpt-5-nano' => array(
			'name'        => 'GPT-5 Nano',
			'description' => 'Velocissimo e economico, ideale per real-time',
			'cost'        => '$0.05 input / $0.40 output per 1M tokens',
			'has_search'  => false,
		),

		// Meta Llama - Open source economico
		'meta-llama/llama-3.1-8b-instruct' => array(
			'name'        => 'Llama 3.1 8B Instruct',
			'description' => 'Veloce, efficiente e molto economico',
			'cost'        => '$0.02 input / $0.03 output per 1M tokens',
			'has_search'  => false,
		),
	);
}

/**
 * Ottieni info modello
 *
 * @param string $model_id ID modello
 * @return array|null Info modello
 */
function sag_get_model_info( $model_id ) {
	$models = sag_get_available_models();
	return isset( $models[ $model_id ] ) ? $models[ $model_id ] : null;
}

/**
 * Verifica se modello supporta ricerca web
 *
 * @param string $model_id ID modello
 * @return bool True se supporta
 */
function sag_model_has_search( $model_id ) {
	$info = sag_get_model_info( $model_id );
	return $info && ! empty( $info['has_search'] );
}
