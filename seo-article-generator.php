<?php
/**
 * Plugin Name: SEO Article Generator
 * Plugin URI: https://github.com/yourusername/seo-article-generator
 * Description: Plugin per la generazione automatica di articoli SEO usando OpenRouter AI (Gemini/Claude) con ricerca web integrata
 * Version: 1.0.0
 * Author: Claudio Novaglio
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: seo-article-generator
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Definisci costanti del plugin
define( 'SAG_VERSION', '1.0.0' );
define( 'SAG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SAG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SAG_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Classe principale del plugin
 */
class SEO_Article_Generator {

	/**
	 * Istanza singleton
	 */
	private static $instance = null;

	/**
	 * Ottieni istanza singleton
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
		$this->load_dependencies();
		$this->init_hooks();
	}

	/**
	 * Carica dipendenze
	 */
	private function load_dependencies() {
		// Carica file helper
		require_once SAG_PLUGIN_DIR . 'includes/functions.php';

		// Carica classi core
		require_once SAG_PLUGIN_DIR . 'includes/class-database.php';
		require_once SAG_PLUGIN_DIR . 'includes/class-business-dna.php';
		require_once SAG_PLUGIN_DIR . 'includes/class-web-search.php';
		require_once SAG_PLUGIN_DIR . 'includes/class-article-generator.php';
		require_once SAG_PLUGIN_DIR . 'includes/class-topic-suggester.php';
		require_once SAG_PLUGIN_DIR . 'includes/class-scheduler.php';
		require_once SAG_PLUGIN_DIR . 'includes/class-keyword-research.php';
		require_once SAG_PLUGIN_DIR . 'includes/class-gsc-integration.php';

		// Carica admin solo se necessario
		if ( is_admin() ) {
			require_once SAG_PLUGIN_DIR . 'admin/class-admin-menu.php';
		}
	}

	/**
	 * Inizializza hooks
	 */
	private function init_hooks() {
		// Hook di attivazione e disattivazione
		register_activation_hook( __FILE__, array( $this, 'activate' ) );
		register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

		// Inizializza componenti
		add_action( 'plugins_loaded', array( $this, 'init' ) );

		// Carica traduzioni
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Attivazione plugin
	 */
	public function activate() {
		// Avvia output buffering per catturare output indesiderato
		ob_start();

		try {
			// Assicurati che le dipendenze siano caricate
			if ( ! class_exists( 'SAG_Database' ) ) {
				require_once SAG_PLUGIN_DIR . 'includes/functions.php';
				require_once SAG_PLUGIN_DIR . 'includes/class-database.php';
			}

			// Crea tabelle database
			$database = new SAG_Database();
			$database->create_tables();

			// NON eseguire analisi Business DNA durante attivazione
			// Verrà fatta automaticamente al primo accesso alle impostazioni
			// Questo evita problemi se l'API non è ancora configurata

			// Imposta versione
			update_option( 'sag_version', SAG_VERSION );

			// Imposta flag prima attivazione
			if ( ! get_option( 'sag_first_activation' ) ) {
				update_option( 'sag_first_activation', current_time( 'mysql' ) );
			}

			// Flush rewrite rules
			flush_rewrite_rules();

		} catch ( Exception $e ) {
			// Log errore se debug attivo
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'SAG Activation Error: ' . $e->getMessage() );
			}
		}

		// Pulisci output buffer
		ob_end_clean();
	}

	/**
	 * Disattivazione plugin
	 */
	public function deactivate() {
		// Rimuovi scheduled events
		wp_clear_scheduled_hook( 'sag_publish_scheduled_articles' );

		// Flush rewrite rules
		flush_rewrite_rules();
	}

	/**
	 * Inizializza plugin
	 */
	public function init() {
		// Verifica e crea tabelle se non esistono (safety check)
		$this->check_and_create_tables();

		// Inizializza admin menu se in admin
		if ( is_admin() ) {
			SAG_Admin_Menu::get_instance();
		}

		// Registra scheduled event per pubblicazione articoli
		if ( ! wp_next_scheduled( 'sag_publish_scheduled_articles' ) ) {
			wp_schedule_event( time(), 'hourly', 'sag_publish_scheduled_articles' );
		}

		// Registra scheduled event per processare queue
		if ( ! wp_next_scheduled( 'sag_process_article_queue' ) ) {
			wp_schedule_event( time(), 'hourly', 'sag_process_article_queue' );
		}

		// Registra scheduled event per refresh topic trending (ogni 12 ore)
		if ( ! wp_next_scheduled( 'sag_refresh_trending_topics' ) ) {
			wp_schedule_event( time(), 'twicedaily', 'sag_refresh_trending_topics' );
		}

		// Hook per pubblicare articoli programmati
		add_action( 'sag_publish_scheduled_articles', array( $this, 'publish_scheduled_articles' ) );

		// Hook per processare queue
		add_action( 'sag_process_article_queue', array( $this, 'process_article_queue' ) );

		// Hook per refresh trending topics
		add_action( 'sag_refresh_trending_topics', array( $this, 'refresh_trending_topics' ) );
	}

	/**
	 * Pubblica articoli programmati
	 */
	public function publish_scheduled_articles() {
		$db = new SAG_Database();
		$scheduled_articles = $db->get_scheduled_articles();

		foreach ( $scheduled_articles as $article ) {
			// Aggiorna status post a publish
			$result = wp_update_post( array(
				'ID'          => $article->post_id,
				'post_status' => 'publish',
			), true );

			if ( ! is_wp_error( $result ) ) {
				// Aggiorna tracking
				$db->update( $article->id, array(
					'status' => 'publish',
				) );

				sag_log_error( 'Articolo pubblicato automaticamente', array( 'post_id' => $article->post_id ) );
			} else {
				sag_log_error( 'Errore pubblicazione automatica', array(
					'post_id' => $article->post_id,
					'error'   => $result->get_error_message(),
				) );
			}
		}
	}

	/**
	 * Processa queue articoli
	 */
	public function process_article_queue() {
		$scheduler = new SAG_Scheduler();
		$results = $scheduler->process_queue();

		sag_log_error( 'Queue processata', $results );
	}

	/**
	 * Refresh topic trending
	 */
	public function refresh_trending_topics() {
		$scheduler = new SAG_Scheduler();
		$results = $scheduler->refresh_trending_topics();

		sag_log_error( 'Topic trending aggiornati', $results );
	}

	/**
	 * Verifica e crea tabelle se non esistono
	 */
	private function check_and_create_tables() {
		global $wpdb;

		// Controlla se la tabella principale esiste
		$table_name = $wpdb->prefix . 'sag_generated_articles';
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) === $table_name;

		// Se non esiste, crea tutte le tabelle
		if ( ! $table_exists ) {
			$database = new SAG_Database();
			$database->create_tables();

			// Imposta versione
			update_option( 'sag_version', SAG_VERSION );
		}
	}

	/**
	 * Carica traduzioni
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'seo-article-generator',
			false,
			dirname( SAG_PLUGIN_BASENAME ) . '/languages/'
		);
	}
}

/**
 * Inizializza plugin
 */
function sag_init() {
	return SEO_Article_Generator::get_instance();
}

// Avvia il plugin
sag_init();
