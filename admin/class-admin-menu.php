<?php
/**
 * Admin Menu e Pagine
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classe Admin Menu
 */
class SAG_Admin_Menu {

	/**
	 * Istanza singleton
	 */
	private static $instance = null;

	/**
	 * Ottieni istanza
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Costruttore
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'wp_ajax_sag_generate_article', array( $this, 'ajax_generate_article' ) );
		add_action( 'wp_ajax_sag_reanalyze_dna', array( $this, 'ajax_reanalyze_dna' ) );
		add_action( 'wp_ajax_sag_suggest_topics', array( $this, 'ajax_suggest_topics' ) );
		add_action( 'wp_ajax_sag_analyze_gaps', array( $this, 'ajax_analyze_gaps' ) );
		add_action( 'wp_ajax_sag_create_schedule', array( $this, 'ajax_create_schedule' ) );
		add_action( 'wp_ajax_sag_delete_queue_item', array( $this, 'ajax_delete_queue_item' ) );
		add_action( 'wp_ajax_sag_refresh_queue_trends', array( $this, 'ajax_refresh_queue_trends' ) );
	}

	/**
	 * Aggiungi menu admin
	 */
	public function add_admin_menu() {
		// Menu principale
		add_menu_page(
			__( 'SEO Articles', 'seo-article-generator' ),
			__( 'SEO Articles', 'seo-article-generator' ),
			'manage_options',
			'seo-article-generator',
			array( $this, 'render_dashboard_page' ),
			'dashicons-edit-large',
			30
		);

		// Sottomenu: Dashboard
		add_submenu_page(
			'seo-article-generator',
			__( 'Dashboard', 'seo-article-generator' ),
			__( 'Dashboard', 'seo-article-generator' ),
			'manage_options',
			'seo-article-generator',
			array( $this, 'render_dashboard_page' )
		);

		// Sottomenu: Genera Articolo
		add_submenu_page(
			'seo-article-generator',
			__( 'Genera Articolo', 'seo-article-generator' ),
			__( 'Genera Articolo', 'seo-article-generator' ),
			'manage_options',
			'sag-generate',
			array( $this, 'render_generate_page' )
		);

		// Sottomenu: Pianifica Articoli
		add_submenu_page(
			'seo-article-generator',
			__( 'Pianifica Articoli', 'seo-article-generator' ),
			__( 'Pianifica Articoli', 'seo-article-generator' ),
			'manage_options',
			'sag-schedule',
			array( $this, 'render_schedule_page' )
		);

		// Sottomenu: Business DNA
		add_submenu_page(
			'seo-article-generator',
			__( 'Business DNA', 'seo-article-generator' ),
			__( 'Business DNA', 'seo-article-generator' ),
			'manage_options',
			'sag-business-dna',
			array( $this, 'render_business_dna_page' )
		);

		// Sottomenu: Keyword Research
		add_submenu_page(
			'seo-article-generator',
			__( 'Keyword Research', 'seo-article-generator' ),
			__( 'Keyword Research', 'seo-article-generator' ),
			'manage_options',
			'sag-keyword-research',
			array( $this, 'render_keyword_research_page' )
		);

		// Sottomenu: Analytics
		add_submenu_page(
			'seo-article-generator',
			__( 'Analytics', 'seo-article-generator' ),
			__( 'Analytics', 'seo-article-generator' ),
			'manage_options',
			'sag-analytics',
			array( $this, 'render_analytics_page' )
		);

		// Sottomenu: Impostazioni
		add_submenu_page(
			'seo-article-generator',
			__( 'Impostazioni', 'seo-article-generator' ),
			__( 'Impostazioni', 'seo-article-generator' ),
			'manage_options',
			'sag-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue assets
	 */
	public function enqueue_assets( $hook ) {
		// Carica solo nelle nostre pagine
		if ( strpos( $hook, 'seo-article-generator' ) === false && strpos( $hook, 'sag-' ) === false ) {
			return;
		}

		// CSS
		wp_enqueue_style(
			'sag-admin',
			SAG_PLUGIN_URL . 'admin/assets/css/admin.css',
			array(),
			SAG_VERSION
		);

		// JS
		wp_enqueue_script(
			'sag-admin',
			SAG_PLUGIN_URL . 'admin/assets/js/admin.js',
			array( 'jquery' ),
			SAG_VERSION,
			true
		);

		// Chart.js per Analytics
		if ( isset( $_GET['page'] ) && 'sag-analytics' === $_GET['page'] ) {
			wp_enqueue_script(
				'chart-js',
				'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js',
				array(),
				'4.4.0',
				true
			);

			wp_enqueue_script(
				'sag-charts',
				SAG_PLUGIN_URL . 'admin/assets/js/charts.js',
				array( 'jquery', 'chart-js' ),
				SAG_VERSION,
				true
			);
		}

		// Localizza script
		wp_localize_script( 'sag-admin', 'sagAdmin', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'sag_ajax_nonce' ),
			'strings'  => array(
				'generating'       => __( 'Generazione in corso...', 'seo-article-generator' ),
				'success'          => __( 'Articolo generato con successo!', 'seo-article-generator' ),
				'error'            => __( 'Errore durante la generazione', 'seo-article-generator' ),
				'confirm_generate' => __( 'Generare l\'articolo?', 'seo-article-generator' ),
			),
		) );
	}

	/**
	 * Registra impostazioni
	 */
	public function register_settings() {
		register_setting( 'sag_settings', 'sag_settings', array(
			'sanitize_callback' => array( $this, 'sanitize_settings' ),
		) );
	}

	/**
	 * Sanitizza impostazioni
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		if ( isset( $input['openrouter_api_key'] ) ) {
			$sanitized['openrouter_api_key'] = sanitize_text_field( $input['openrouter_api_key'] );
		}

		if ( isset( $input['default_model'] ) ) {
			$sanitized['default_model'] = sanitize_text_field( $input['default_model'] );
		}

		if ( isset( $input['default_length'] ) ) {
			$sanitized['default_length'] = sanitize_text_field( $input['default_length'] );
		}

		if ( isset( $input['auto_publish'] ) ) {
			$sanitized['auto_publish'] = (bool) $input['auto_publish'];
		}

		return $sanitized;
	}

	/**
	 * Render dashboard page
	 */
	public function render_dashboard_page() {
		require_once SAG_PLUGIN_DIR . 'admin/pages/dashboard.php';
	}

	/**
	 * Render generate page
	 */
	public function render_generate_page() {
		require_once SAG_PLUGIN_DIR . 'admin/pages/generate-article.php';
	}

	/**
	 * Render schedule page
	 */
	public function render_schedule_page() {
		require_once SAG_PLUGIN_DIR . 'admin/pages/schedule.php';
	}

	/**
	 * Render business DNA page
	 */
	public function render_business_dna_page() {
		require_once SAG_PLUGIN_DIR . 'admin/pages/business-dna.php';
	}

	/**
	 * Render settings page
	 */
	public function render_settings_page() {
		require_once SAG_PLUGIN_DIR . 'admin/pages/settings.php';
	}

	/**
	 * Render keyword research page
	 */
	public function render_keyword_research_page() {
		require_once SAG_PLUGIN_DIR . 'admin/pages/keyword-research.php';
	}

	/**
	 * Render analytics page
	 */
	public function render_analytics_page() {
		require_once SAG_PLUGIN_DIR . 'admin/pages/analytics.php';
	}

	/**
	 * AJAX: Genera articolo
	 */
	public function ajax_generate_article() {
		check_ajax_referer( 'sag_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array(
				'message' => __( 'Permessi insufficienti', 'seo-article-generator' ),
			) );
		}

		// Ottieni parametri
		$topic = isset( $_POST['topic'] ) ? sanitize_text_field( $_POST['topic'] ) : '';
		$model = isset( $_POST['model'] ) ? sanitize_text_field( $_POST['model'] ) : 'google/gemini-2.5-flash';
		$length = isset( $_POST['length'] ) ? sanitize_text_field( $_POST['length'] ) : 'medium';
		$categories = isset( $_POST['categories'] ) ? array_map( 'intval', (array) $_POST['categories'] ) : array();
		$tags = isset( $_POST['tags'] ) ? sanitize_text_field( $_POST['tags'] ) : '';
		$publish_status = isset( $_POST['publish_status'] ) ? sanitize_text_field( $_POST['publish_status'] ) : 'draft';
		$scheduled_date = isset( $_POST['scheduled_date'] ) ? sanitize_text_field( $_POST['scheduled_date'] ) : null;

		// Valida
		if ( empty( $topic ) ) {
			wp_send_json_error( array(
				'message' => __( 'Topic richiesto', 'seo-article-generator' ),
			) );
		}

		// Genera articolo
		$generator = new SAG_Article_Generator();

		$result = $generator->generate_article( array(
			'topic'          => $topic,
			'model'          => $model,
			'length'         => $length,
			'categories'     => $categories,
			'tags'           => explode( ',', $tags ),
			'publish_status' => $publish_status,
			'scheduled_date' => $scheduled_date,
		) );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array(
				'message' => $result->get_error_message(),
			) );
		}

		wp_send_json_success( $result );
	}

	/**
	 * AJAX: Ri-analizza DNA
	 */
	public function ajax_reanalyze_dna() {
		check_ajax_referer( 'sag_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array(
				'message' => __( 'Permessi insufficienti', 'seo-article-generator' ),
			) );
		}

		$business_dna = new SAG_Business_DNA();
		$dna = $business_dna->initial_analysis( true );

		wp_send_json_success( array(
			'dna'     => $dna,
			'message' => __( 'Business DNA aggiornato con successo', 'seo-article-generator' ),
		) );
	}

	/**
	 * AJAX: Suggerisci topic
	 */
	public function ajax_suggest_topics() {
		check_ajax_referer( 'sag_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array(
				'message' => __( 'Permessi insufficienti', 'seo-article-generator' ),
			) );
		}

		$count = isset( $_POST['count'] ) ? intval( $_POST['count'] ) : 10;
		$focus_area = isset( $_POST['focus_area'] ) ? sanitize_text_field( $_POST['focus_area'] ) : null;

		$suggester = new SAG_Topic_Suggester();

		$suggestions = $suggester->suggest_topics( array(
			'count'            => $count,
			'include_trends'   => true,
			'exclude_existing' => true,
			'focus_area'       => $focus_area,
		) );

		if ( is_wp_error( $suggestions ) ) {
			wp_send_json_error( array(
				'message' => $suggestions->get_error_message(),
			) );
		}

		wp_send_json_success( array(
			'suggestions' => $suggestions,
			'message'     => __( 'Topic suggeriti con successo', 'seo-article-generator' ),
		) );
	}

	/**
	 * AJAX: Analizza gap
	 */
	public function ajax_analyze_gaps() {
		check_ajax_referer( 'sag_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array(
				'message' => __( 'Permessi insufficienti', 'seo-article-generator' ),
			) );
		}

		$suggester = new SAG_Topic_Suggester();
		$gaps = $suggester->analyze_content_gaps();

		wp_send_json_success( array(
			'gaps'    => $gaps,
			'message' => __( 'Gap analysis completata', 'seo-article-generator' ),
		) );
	}

	/**
	 * AJAX: Crea pianificazione
	 */
	public function ajax_create_schedule() {
		check_ajax_referer( 'sag_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array(
				'message' => __( 'Permessi insufficienti', 'seo-article-generator' ),
			) );
		}

		$frequency = isset( $_POST['frequency'] ) ? sanitize_text_field( $_POST['frequency'] ) : 'daily';
		$count = isset( $_POST['count'] ) ? intval( $_POST['count'] ) : 30;
		$model = isset( $_POST['model'] ) ? sanitize_text_field( $_POST['model'] ) : 'google/gemini-2.5-flash';
		$length = isset( $_POST['length'] ) ? sanitize_text_field( $_POST['length'] ) : 'medium';
		$categories = isset( $_POST['categories'] ) ? array_map( 'intval', (array) $_POST['categories'] ) : array();

		sag_log_error( 'AJAX Create Schedule Request', array(
			'frequency'  => $frequency,
			'count'      => $count,
			'model'      => $model,
			'length'     => $length,
			'categories' => $categories,
		) );

		$scheduler = new SAG_Scheduler();

		$result = $scheduler->create_auto_schedule( array(
			'frequency'      => $frequency,
			'articles_count' => $count,
			'model'          => $model,
			'length'         => $length,
			'categories'     => $categories,
			'auto_trending'  => true,
		) );

		if ( is_wp_error( $result ) ) {
			sag_log_error( 'AJAX Create Schedule Error', array(
				'error' => $result->get_error_message(),
			) );
			wp_send_json_error( array(
				'message' => $result->get_error_message(),
			) );
		}

		sag_log_error( 'AJAX Create Schedule Success', array(
			'queued_count' => $result['queued_count'],
			'topics_count' => count( $result['topics'] ),
		) );

		wp_send_json_success( array(
			'result'  => $result,
			'message' => sprintf( __( '%d articoli pianificati con successo!', 'seo-article-generator' ), $result['queued_count'] ),
		) );
	}

	/**
	 * AJAX: Elimina item queue
	 */
	public function ajax_delete_queue_item() {
		check_ajax_referer( 'sag_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array(
				'message' => __( 'Permessi insufficienti', 'seo-article-generator' ),
			) );
		}

		$id = isset( $_POST['id'] ) ? intval( $_POST['id'] ) : 0;

		if ( ! $id ) {
			wp_send_json_error( array(
				'message' => __( 'ID non valido', 'seo-article-generator' ),
			) );
		}

		$scheduler = new SAG_Scheduler();
		$result = $scheduler->delete_queue_item( $id );

		if ( ! $result ) {
			wp_send_json_error( array(
				'message' => __( 'Errore eliminazione', 'seo-article-generator' ),
			) );
		}

		wp_send_json_success( array(
			'message' => __( 'Articolo eliminato dalla queue', 'seo-article-generator' ),
		) );
	}

	/**
	 * AJAX: Refresh trend queue
	 */
	public function ajax_refresh_queue_trends() {
		check_ajax_referer( 'sag_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array(
				'message' => __( 'Permessi insufficienti', 'seo-article-generator' ),
			) );
		}

		$scheduler = new SAG_Scheduler();
		$result = $scheduler->refresh_trending_topics();

		wp_send_json_success( array(
			'updated' => $result['updated'],
			'message' => sprintf( __( '%d topic aggiornati con dati SERP recenti', 'seo-article-generator' ), $result['updated'] ),
		) );
	}
}
