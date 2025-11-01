<?php
/**
 * Settings Page
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Gestisci disconnessione GSC
if ( isset( $_GET['gsc_disconnect'] ) && check_admin_referer( 'sag_gsc_disconnect', 'nonce' ) ) {
	$gsc = new SAG_GSC_Integration();
	$gsc->disconnect();
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Google Search Console disconnesso!', 'seo-article-generator' ) . '</p></div>';
}

// Gestisci callback OAuth GSC
if ( isset( $_GET['gsc_callback'] ) && isset( $_GET['code'] ) ) {
	$gsc = new SAG_GSC_Integration();
	if ( $gsc->exchange_code_for_token( sanitize_text_field( $_GET['code'] ) ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Google Search Console connesso con successo!', 'seo-article-generator' ) . '</p></div>';
	} else {
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Errore durante la connessione a Google Search Console', 'seo-article-generator' ) . '</p></div>';
	}
}

// Gestisci import dati GSC da OAuth
if ( isset( $_POST['sag_import_gsc'] ) && check_admin_referer( 'sag_import_gsc', 'sag_gsc_nonce' ) ) {
	$gsc = new SAG_GSC_Integration();
	$result = $gsc->import_and_save_data();

	if ( $result['success'] ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . sprintf( esc_html__( 'Importati %d record GSC!', 'seo-article-generator' ), $result['imported'] ) . '</p></div>';
	} else {
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $result['error'] ?? 'Errore durante l\'import' ) . '</p></div>';
	}
}

// Gestisci import dati da RankMath
if ( isset( $_POST['sag_import_rankmath'] ) && check_admin_referer( 'sag_import_rankmath', 'sag_rankmath_nonce' ) ) {
	$gsc = new SAG_GSC_Integration();
	$result = $gsc->import_from_rankmath();

	if ( $result['success'] ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . sprintf( esc_html__( 'Importati %d record da RankMath! (%d già presenti)', 'seo-article-generator' ), $result['imported'], $result['skipped'] ) . '</p></div>';
	} else {
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $result['error'] ?? 'Errore durante l\'import da RankMath' ) . '</p></div>';
	}
}

// Salva impostazioni (con redirect per proper feedback)
if ( isset( $_POST['sag_save_settings'] ) && check_admin_referer( 'sag_save_settings', 'sag_settings_nonce' ) ) {
	$settings = array(
		'openrouter_api_key' => sanitize_text_field( $_POST['openrouter_api_key'] ),
		'default_model'      => sanitize_text_field( $_POST['default_model'] ),
		'default_length'     => sanitize_text_field( $_POST['default_length'] ),
		'auto_publish'       => isset( $_POST['auto_publish'] ),
	);

	// Salva impostazioni GSC
	if ( isset( $_POST['gsc_client_id'] ) ) {
		update_option( 'sag_gsc_client_id', sanitize_text_field( $_POST['gsc_client_id'] ) );
	}
	if ( isset( $_POST['gsc_client_secret'] ) ) {
		update_option( 'sag_gsc_client_secret', sanitize_text_field( $_POST['gsc_client_secret'] ) );
	}
	if ( isset( $_POST['gsc_site_url'] ) ) {
		update_option( 'sag_gsc_site_url', esc_url_raw( $_POST['gsc_site_url'] ) );
	}

	// Valida e salva API key
	if ( ! empty( $settings['openrouter_api_key'] ) && ! sag_validate_api_key( $settings['openrouter_api_key'] ) ) {
		// API key non valida
		$redirect_url = add_query_arg( 'settings-updated', 'error', admin_url( 'admin.php?page=sag-settings' ) );
	} else {
		// Salva impostazioni
		update_option( 'sag_settings', $settings );
		$redirect_url = add_query_arg( 'settings-updated', 'success', admin_url( 'admin.php?page=sag-settings' ) );
	}

	// Redirect per evitare re-submission
	wp_safe_redirect( $redirect_url );
	exit;
}

// Mostra notice basata su query param
if ( isset( $_GET['settings-updated'] ) ) {
	if ( 'success' === $_GET['settings-updated'] ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Impostazioni salvate con successo!', 'seo-article-generator' ) . '</p></div>';
	} elseif ( 'error' === $_GET['settings-updated'] ) {
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'API Key non valida. Deve iniziare con "sk-or-"', 'seo-article-generator' ) . '</p></div>';
	}
}

// Ottieni impostazioni correnti
$api_key = sag_get_option( 'openrouter_api_key', '' );
$default_model = sag_get_option( 'default_model', 'google/gemini-2.5-flash' );
$default_length = sag_get_option( 'default_length', 'medium' );
$auto_publish = sag_get_option( 'auto_publish', false );
$models = sag_get_available_models();

// Testa API key se configurata
$api_key_valid = ! empty( $api_key ) && sag_validate_api_key( $api_key );

// Google Search Console
$gsc = new SAG_GSC_Integration();
$gsc_connected = $gsc->is_connected();
$gsc_client_id = get_option( 'sag_gsc_client_id', '' );
$gsc_client_secret = get_option( 'sag_gsc_client_secret', '' );
$gsc_site_url = get_option( 'sag_gsc_site_url', get_site_url() );
$rankmath_available = $gsc->is_rankmath_available();
?>

<div class="wrap sag-settings-page">
	<h1><?php esc_html_e( 'Impostazioni SEO Article Generator', 'seo-article-generator' ); ?></h1>

	<form method="post" action="">
		<?php wp_nonce_field( 'sag_save_settings', 'sag_settings_nonce' ); ?>

		<!-- API Settings -->
		<div class="sag-form-section">
			<h2><?php esc_html_e( 'Configurazione API', 'seo-article-generator' ); ?></h2>

			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="openrouter_api_key"><?php esc_html_e( 'OpenRouter API Key', 'seo-article-generator' ); ?> *</label>
					</th>
					<td>
						<input type="text"
							   id="openrouter_api_key"
							   name="openrouter_api_key"
							   value="<?php echo esc_attr( $api_key ); ?>"
							   class="regular-text"
							   placeholder="sk-or-v1-...">

						<?php if ( $api_key_valid ) : ?>
							<span class="sag-badge sag-badge-green"><?php esc_html_e( 'Valida', 'seo-article-generator' ); ?></span>
						<?php elseif ( ! empty( $api_key ) ) : ?>
							<span class="sag-badge sag-badge-red"><?php esc_html_e( 'Non valida', 'seo-article-generator' ); ?></span>
						<?php endif; ?>

						<p class="description">
							<?php
							printf(
								/* translators: %s: URL */
								esc_html__( 'Ottieni la tua API key su %s', 'seo-article-generator' ),
								'<a href="https://openrouter.ai/keys" target="_blank">OpenRouter.ai</a>'
							);
							?>
						</p>
					</td>
				</tr>
			</table>

			<!-- Info Box OpenRouter -->
			<div class="sag-info-card">
				<h3><?php esc_html_e( 'Come ottenere OpenRouter API Key', 'seo-article-generator' ); ?></h3>
				<ol>
					<li><?php esc_html_e( 'Vai su', 'seo-article-generator' ); ?> <a href="https://openrouter.ai" target="_blank">OpenRouter.ai</a></li>
					<li><?php esc_html_e( 'Crea un account gratuito', 'seo-article-generator' ); ?></li>
					<li><?php esc_html_e( 'Vai alla sezione "Keys" nel tuo account', 'seo-article-generator' ); ?></li>
					<li><?php esc_html_e( 'Genera una nuova API key', 'seo-article-generator' ); ?></li>
					<li><?php esc_html_e( 'Copia la key (inizia con "sk-or-") e incollala qui sopra', 'seo-article-generator' ); ?></li>
				</ol>
				<p>
					<strong><?php esc_html_e( 'Nota:', 'seo-article-generator' ); ?></strong>
					<?php esc_html_e( 'OpenRouter offre alcuni modelli gratuiti come Gemini 2.0 Flash. Per altri modelli dovrai aggiungere credito al tuo account.', 'seo-article-generator' ); ?>
				</p>
			</div>
		</div>

		<!-- Default Settings -->
		<div class="sag-form-section">
			<h2><?php esc_html_e( 'Impostazioni Predefinite', 'seo-article-generator' ); ?></h2>

			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="default_model"><?php esc_html_e( 'Modello AI Predefinito', 'seo-article-generator' ); ?></label>
					</th>
					<td>
						<select id="default_model" name="default_model" class="regular-text">
							<?php foreach ( $models as $model_id => $model_info ) : ?>
								<option value="<?php echo esc_attr( $model_id ); ?>"
										<?php selected( $default_model, $model_id ); ?>>
									<?php echo esc_html( $model_info['name'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'Modello selezionato di default nel form di generazione', 'seo-article-generator' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="default_length"><?php esc_html_e( 'Lunghezza Predefinita', 'seo-article-generator' ); ?></label>
					</th>
					<td>
						<select id="default_length" name="default_length" class="regular-text">
							<option value="short" <?php selected( $default_length, 'short' ); ?>>
								<?php esc_html_e( 'Corto (800-1000 parole)', 'seo-article-generator' ); ?>
							</option>
							<option value="medium" <?php selected( $default_length, 'medium' ); ?>>
								<?php esc_html_e( 'Medio (1500-2000 parole)', 'seo-article-generator' ); ?>
							</option>
							<option value="long" <?php selected( $default_length, 'long' ); ?>>
								<?php esc_html_e( 'Lungo (3000+ parole)', 'seo-article-generator' ); ?>
							</option>
						</select>
					</td>
				</tr>
			</table>
		</div>

		<!-- Model Comparison -->
		<div class="sag-form-section">
			<h2><?php esc_html_e( 'Confronto Modelli', 'seo-article-generator' ); ?></h2>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Modello', 'seo-article-generator' ); ?></th>
						<th><?php esc_html_e( 'Descrizione', 'seo-article-generator' ); ?></th>
						<th><?php esc_html_e( 'Costo', 'seo-article-generator' ); ?></th>
						<th><?php esc_html_e( 'Ricerca Web', 'seo-article-generator' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $models as $model_id => $model_info ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $model_info['name'] ); ?></strong></td>
							<td><?php echo esc_html( $model_info['description'] ); ?></td>
							<td><code><?php echo esc_html( $model_info['cost'] ); ?></code></td>
							<td>
								<?php if ( $model_info['has_search'] ) : ?>
									<span class="sag-badge sag-badge-green">✓ Integrata</span>
								<?php else : ?>
									<span class="sag-badge sag-badge-gray">✗</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<p class="description">
				<?php esc_html_e( '💡 Consiglio: Usa Gemini 2.0 Flash per iniziare (gratuito e con ricerca web integrata)', 'seo-article-generator' ); ?>
			</p>
		</div>

		<!-- Google Search Console -->
		<div class="sag-form-section">
			<h2><?php esc_html_e( 'Google Search Console', 'seo-article-generator' ); ?></h2>

			<!-- RankMath PRO Integration (Priorità) -->
			<?php if ( $rankmath_available ) : ?>
				<div style="background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin-bottom: 20px;">
					<h3 style="margin-top: 0; color: #155724;">
						✅ <?php esc_html_e( 'RankMath PRO Rilevato!', 'seo-article-generator' ); ?>
					</h3>
					<p style="margin-bottom: 10px;">
						<?php esc_html_e( 'Ottimo! RankMath PRO è attivo e ha dati Google Search Console. Useremo automaticamente i dati di RankMath per le analytics.', 'seo-article-generator' ); ?>
					</p>
					<form method="post" action="" style="margin-top: 15px;">
						<?php wp_nonce_field( 'sag_import_rankmath', 'sag_rankmath_nonce' ); ?>
						<button type="submit" name="sag_import_rankmath" class="button button-primary">
							<?php esc_html_e( '📥 Importa Dati da RankMath (Ultimi 30 giorni)', 'seo-article-generator' ); ?>
						</button>
						<p class="description" style="margin-top: 10px;">
							<?php esc_html_e( 'Clicca per copiare i dati GSC da RankMath nel database del plugin. Questo permette funzionalità avanzate come Topic Suggestions basati su performance reali.', 'seo-article-generator' ); ?>
						</p>
					</form>
				</div>
			<?php else : ?>
				<div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin-bottom: 20px;">
					<h4 style="margin-top: 0; color: #856404;">
						💡 <?php esc_html_e( 'Consiglio: Usa RankMath PRO', 'seo-article-generator' ); ?>
					</h4>
					<p>
						<?php esc_html_e( 'Se hai RankMath PRO con Google Search Console già connesso, il plugin lo rileverà automaticamente e userà quei dati. Altrimenti, puoi configurare manualmente OAuth2 qui sotto.', 'seo-article-generator' ); ?>
					</p>
				</div>
			<?php endif; ?>

			<h3><?php esc_html_e( 'Connessione Manuale Google OAuth2', 'seo-article-generator' ); ?></h3>
			<p class="description"><?php esc_html_e( '(Opzionale se hai RankMath PRO)', 'seo-article-generator' ); ?></p>

			<table class="form-table">
				<tr>
					<th scope="row">
						<?php esc_html_e( 'Status Connessione OAuth', 'seo-article-generator' ); ?>
					</th>
					<td>
						<?php if ( $gsc_connected ) : ?>
							<span class="sag-badge sag-badge-green">✓ Connesso</span>
							<a href="<?php echo wp_nonce_url( admin_url( 'admin.php?page=sag-settings&gsc_disconnect=1' ), 'sag_gsc_disconnect', 'nonce' ); ?>"
							   class="button button-secondary">
								<?php esc_html_e( 'Disconnetti', 'seo-article-generator' ); ?>
							</a>
						<?php else : ?>
							<span class="sag-badge sag-badge-gray">✗ Non connesso</span>
						<?php endif; ?>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="gsc_client_id"><?php esc_html_e( 'Google OAuth Client ID', 'seo-article-generator' ); ?></label>
					</th>
					<td>
						<input type="text"
							   id="gsc_client_id"
							   name="gsc_client_id"
							   value="<?php echo esc_attr( $gsc_client_id ); ?>"
							   class="regular-text"
							   placeholder="123456789-abc.apps.googleusercontent.com">
						<p class="description">
							<?php
							printf(
								esc_html__( 'Crea credenziali OAuth2 su %s', 'seo-article-generator' ),
								'<a href="https://console.cloud.google.com/apis/credentials" target="_blank">Google Cloud Console</a>'
							);
							?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="gsc_client_secret"><?php esc_html_e( 'Google OAuth Client Secret', 'seo-article-generator' ); ?></label>
					</th>
					<td>
						<input type="password"
							   id="gsc_client_secret"
							   name="gsc_client_secret"
							   value="<?php echo esc_attr( $gsc_client_secret ); ?>"
							   class="regular-text">
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="gsc_site_url"><?php esc_html_e( 'URL Sito GSC', 'seo-article-generator' ); ?></label>
					</th>
					<td>
						<input type="url"
							   id="gsc_site_url"
							   name="gsc_site_url"
							   value="<?php echo esc_attr( $gsc_site_url ); ?>"
							   class="regular-text">
						<p class="description">
							<?php esc_html_e( 'L\'URL del sito configurato in Google Search Console', 'seo-article-generator' ); ?>
						</p>
					</td>
				</tr>

				<?php if ( ! empty( $gsc_client_id ) && ! empty( $gsc_client_secret ) && ! $gsc_connected ) : ?>
				<tr>
					<th scope="row">
						<?php esc_html_e( 'Connessione', 'seo-article-generator' ); ?>
					</th>
					<td>
						<a href="<?php echo esc_url( $gsc->get_authorization_url() ); ?>"
						   class="button button-primary">
							<?php esc_html_e( 'Connetti a Google Search Console', 'seo-article-generator' ); ?>
						</a>
						<p class="description">
							<?php esc_html_e( 'Salva prima le credenziali, poi clicca per autorizzare l\'accesso', 'seo-article-generator' ); ?>
						</p>
					</td>
				</tr>
				<?php endif; ?>
			</table>

			<?php if ( $gsc_connected ) : ?>
				<h3><?php esc_html_e( 'Importa Dati Performance', 'seo-article-generator' ); ?></h3>
				<form method="post" action="" style="margin-top: 15px;">
					<?php wp_nonce_field( 'sag_import_gsc', 'sag_gsc_nonce' ); ?>
					<p>
						<button type="submit" name="sag_import_gsc" class="button button-secondary">
							<?php esc_html_e( 'Importa Ultimi 30 Giorni', 'seo-article-generator' ); ?>
						</button>
					</p>
					<p class="description">
						<?php esc_html_e( 'Importa dati di impressioni, click, CTR e posizione da Google Search Console', 'seo-article-generator' ); ?>
					</p>
				</form>
			<?php endif; ?>

			<div class="sag-info-box" style="margin-top: 20px; padding: 15px; background: #f0f6fc; border-left: 4px solid #2271b1;">
				<h4><?php esc_html_e( 'ℹ️ Come configurare Google Search Console:', 'seo-article-generator' ); ?></h4>
				<ol>
					<li><?php esc_html_e( 'Vai su Google Cloud Console e crea un nuovo progetto', 'seo-article-generator' ); ?></li>
					<li><?php esc_html_e( 'Abilita l\'API "Search Console API"', 'seo-article-generator' ); ?></li>
					<li><?php esc_html_e( 'Crea credenziali OAuth 2.0', 'seo-article-generator' ); ?></li>
					<li><?php printf( esc_html__( 'Aggiungi questo URI di reindirizzamento: %s', 'seo-article-generator' ), '<code>' . admin_url( 'admin.php?page=sag-settings&gsc_callback=1' ) . '</code>' ); ?></li>
					<li><?php esc_html_e( 'Copia Client ID e Client Secret qui sopra', 'seo-article-generator' ); ?></li>
					<li><?php esc_html_e( 'Salva le impostazioni e clicca "Connetti a Google Search Console"', 'seo-article-generator' ); ?></li>
				</ol>
			</div>
		</div>

		<!-- Advanced Settings -->
		<div class="sag-form-section">
			<h2><?php esc_html_e( 'Impostazioni Avanzate', 'seo-article-generator' ); ?></h2>

			<table class="form-table">
				<tr>
					<th scope="row">
						<?php esc_html_e( 'Debug', 'seo-article-generator' ); ?>
					</th>
					<td>
						<p class="description">
							<?php
							printf(
								/* translators: %s: PHP constant */
								esc_html__( 'Per abilitare il debug, aggiungi %s al tuo wp-config.php', 'seo-article-generator' ),
								'<code>define(\'WP_DEBUG\', true);</code>'
							);
							?>
						</p>
						<p class="description">
							<?php esc_html_e( 'Gli errori verranno salvati nel file debug.log', 'seo-article-generator' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>

		<p class="submit">
			<input type="submit"
				   name="sag_save_settings"
				   class="button button-primary"
				   value="<?php esc_attr_e( 'Salva Impostazioni', 'seo-article-generator' ); ?>">
		</p>
	</form>

	<!-- System Status -->
	<div class="sag-form-section">
		<h2><?php esc_html_e( 'Status Sistema', 'seo-article-generator' ); ?></h2>

		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'WordPress Version:', 'seo-article-generator' ); ?></th>
				<td><code><?php echo esc_html( get_bloginfo( 'version' ) ); ?></code></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'PHP Version:', 'seo-article-generator' ); ?></th>
				<td>
					<code><?php echo esc_html( PHP_VERSION ); ?></code>
					<?php if ( version_compare( PHP_VERSION, '7.4', '<' ) ) : ?>
						<span class="sag-badge sag-badge-orange"><?php esc_html_e( 'Consigliato 7.4+', 'seo-article-generator' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Plugin Version:', 'seo-article-generator' ); ?></th>
				<td><code><?php echo esc_html( SAG_VERSION ); ?></code></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Database Tables:', 'seo-article-generator' ); ?></th>
				<td>
					<?php
					global $wpdb;
					$table_name = $wpdb->prefix . 'sag_generated_articles';
					$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) === $table_name;
					?>
					<?php if ( $table_exists ) : ?>
						<span class="sag-badge sag-badge-green">✓ Installate</span>
					<?php else : ?>
						<span class="sag-badge sag-badge-red">✗ Non trovate</span>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Cron Jobs:', 'seo-article-generator' ); ?></th>
				<td>
					<?php
					$scheduled = wp_next_scheduled( 'sag_publish_scheduled_articles' );
					?>
					<?php if ( $scheduled ) : ?>
						<span class="sag-badge sag-badge-green">✓ Attivo</span>
						<span class="description">
							(<?php echo esc_html( sprintf( __( 'Prossima esecuzione: %s', 'seo-article-generator' ), date_i18n( 'd/m/Y H:i', $scheduled ) ) ); ?>)
						</span>
					<?php else : ?>
						<span class="sag-badge sag-badge-orange">⚠ Non programmato</span>
					<?php endif; ?>
				</td>
			</tr>
		</table>
	</div>

	<!-- Links -->
	<div class="sag-form-section">
		<h2><?php esc_html_e( 'Risorse', 'seo-article-generator' ); ?></h2>

		<p>
			<a href="https://openrouter.ai/docs" target="_blank" class="button button-secondary">
				<?php esc_html_e( 'Documentazione OpenRouter', 'seo-article-generator' ); ?>
			</a>
			<a href="https://openrouter.ai/models" target="_blank" class="button button-secondary">
				<?php esc_html_e( 'Lista Modelli Disponibili', 'seo-article-generator' ); ?>
			</a>
		</p>
	</div>
</div>
