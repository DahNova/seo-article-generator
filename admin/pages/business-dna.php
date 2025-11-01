<?php
/**
 * Business DNA Page
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Salva DNA se form inviato
if ( isset( $_POST['sag_save_dna'] ) && check_admin_referer( 'sag_save_business_dna', 'sag_dna_nonce' ) ) {
	$dna = array(
		'industry'        => sanitize_text_field( $_POST['industry'] ),
		'tone'            => sanitize_text_field( $_POST['tone'] ),
		'target_audience' => sanitize_textarea_field( $_POST['target_audience'] ),
		'main_topics'     => array_map( 'sanitize_text_field', explode( ',', $_POST['main_topics'] ) ),
		'keywords'        => array_map( 'sanitize_text_field', explode( ',', $_POST['keywords'] ) ),
		'writing_style'   => sanitize_textarea_field( $_POST['writing_style'] ),
		'language'        => get_locale(),
		'analyzed_posts'  => (int) $_POST['analyzed_posts'],
		'last_analysis'   => current_time( 'mysql' ),
	);

	sag_update_business_dna( $dna );

	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Business DNA salvato con successo!', 'seo-article-generator' ) . '</p></div>';
}

// Ottieni DNA corrente
$dna = sag_get_business_dna();
?>

<div class="wrap sag-business-dna-page">
	<h1><?php esc_html_e( 'Business DNA', 'seo-article-generator' ); ?></h1>

	<p class="description">
		<?php esc_html_e( 'Il Business DNA è il profilo del tuo sito che l\'AI userà per generare articoli in linea con il tuo brand e stile.', 'seo-article-generator' ); ?>
	</p>

	<!-- Actions -->
	<div class="sag-dna-actions">
		<button type="button" id="sag-reanalyze-btn" class="button button-secondary">
			<span class="dashicons dashicons-update"></span>
			<?php esc_html_e( 'Ri-analizza Automaticamente', 'seo-article-generator' ); ?>
		</button>
		<span id="sag-reanalyze-spinner" class="spinner" style="display: none;"></span>
	</div>

	<!-- Status Card -->
	<?php if ( ! empty( $dna['last_analysis'] ) ) : ?>
		<div class="sag-info-card">
			<h3><?php esc_html_e( 'Status Analisi', 'seo-article-generator' ); ?></h3>
			<p>
				<strong><?php esc_html_e( 'Ultima analisi:', 'seo-article-generator' ); ?></strong>
				<?php echo esc_html( mysql2date( 'd/m/Y H:i', $dna['last_analysis'] ) ); ?>
			</p>
			<p>
				<strong><?php esc_html_e( 'Articoli analizzati:', 'seo-article-generator' ); ?></strong>
				<?php echo esc_html( $dna['analyzed_posts'] ); ?>
			</p>
		</div>
	<?php endif; ?>

	<!-- DNA Form -->
	<form method="post" action="">
		<?php wp_nonce_field( 'sag_save_business_dna', 'sag_dna_nonce' ); ?>

		<div class="sag-form-section">
			<h2><?php esc_html_e( 'Profilo Business', 'seo-article-generator' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="industry"><?php esc_html_e( 'Settore / Industria', 'seo-article-generator' ); ?></label>
					</th>
					<td>
						<select id="industry" name="industry" class="regular-text">
							<option value="generale" <?php selected( $dna['industry'], 'generale' ); ?>>
								<?php esc_html_e( 'Generale', 'seo-article-generator' ); ?>
							</option>
							<option value="tecnologia" <?php selected( $dna['industry'], 'tecnologia' ); ?>>
								<?php esc_html_e( 'Tecnologia', 'seo-article-generator' ); ?>
							</option>
							<option value="marketing" <?php selected( $dna['industry'], 'marketing' ); ?>>
								<?php esc_html_e( 'Marketing', 'seo-article-generator' ); ?>
							</option>
							<option value="finanza" <?php selected( $dna['industry'], 'finanza' ); ?>>
								<?php esc_html_e( 'Finanza', 'seo-article-generator' ); ?>
							</option>
							<option value="salute" <?php selected( $dna['industry'], 'salute' ); ?>>
								<?php esc_html_e( 'Salute', 'seo-article-generator' ); ?>
							</option>
							<option value="educazione" <?php selected( $dna['industry'], 'educazione' ); ?>>
								<?php esc_html_e( 'Educazione', 'seo-article-generator' ); ?>
							</option>
							<option value="lifestyle" <?php selected( $dna['industry'], 'lifestyle' ); ?>>
								<?php esc_html_e( 'Lifestyle', 'seo-article-generator' ); ?>
							</option>
							<option value="e-commerce" <?php selected( $dna['industry'], 'e-commerce' ); ?>>
								<?php esc_html_e( 'E-commerce', 'seo-article-generator' ); ?>
							</option>
						</select>
						<p class="description">
							<?php esc_html_e( 'Il settore principale del tuo sito/business', 'seo-article-generator' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="tone"><?php esc_html_e( 'Tono di Scrittura', 'seo-article-generator' ); ?></label>
					</th>
					<td>
						<select id="tone" name="tone" class="regular-text">
							<option value="professionale" <?php selected( $dna['tone'], 'professionale' ); ?>>
								<?php esc_html_e( 'Professionale', 'seo-article-generator' ); ?>
							</option>
							<option value="informale" <?php selected( $dna['tone'], 'informale' ); ?>>
								<?php esc_html_e( 'Informale', 'seo-article-generator' ); ?>
							</option>
							<option value="tecnico" <?php selected( $dna['tone'], 'tecnico' ); ?>>
								<?php esc_html_e( 'Tecnico', 'seo-article-generator' ); ?>
							</option>
							<option value="amichevole" <?php selected( $dna['tone'], 'amichevole' ); ?>>
								<?php esc_html_e( 'Amichevole', 'seo-article-generator' ); ?>
							</option>
							<option value="autoritario" <?php selected( $dna['tone'], 'autoritario' ); ?>>
								<?php esc_html_e( 'Autoritario / Esperto', 'seo-article-generator' ); ?>
							</option>
						</select>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="target_audience"><?php esc_html_e( 'Target Audience', 'seo-article-generator' ); ?></label>
					</th>
					<td>
						<textarea id="target_audience"
								  name="target_audience"
								  rows="3"
								  class="large-text"
								  placeholder="<?php esc_attr_e( 'Es: professionisti IT, sviluppatori web, marketer digitali', 'seo-article-generator' ); ?>"><?php echo esc_textarea( $dna['target_audience'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Chi sono i tuoi lettori ideali?', 'seo-article-generator' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="writing_style"><?php esc_html_e( 'Stile di Scrittura', 'seo-article-generator' ); ?></label>
					</th>
					<td>
						<textarea id="writing_style"
								  name="writing_style"
								  rows="3"
								  class="large-text"
								  placeholder="<?php esc_attr_e( 'Es: articoli approfonditi e dettagliati, guide pratiche, tutorial step-by-step', 'seo-article-generator' ); ?>"><?php echo esc_textarea( $dna['writing_style'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Descrivi lo stile e il formato dei tuoi articoli', 'seo-article-generator' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>

		<div class="sag-form-section">
			<h2><?php esc_html_e( 'Topic e Keywords', 'seo-article-generator' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="main_topics"><?php esc_html_e( 'Topic Principali', 'seo-article-generator' ); ?></label>
					</th>
					<td>
						<textarea id="main_topics"
								  name="main_topics"
								  rows="3"
								  class="large-text"
								  placeholder="<?php esc_attr_e( 'WordPress, SEO, Web Development, Marketing, Performance', 'seo-article-generator' ); ?>"><?php echo esc_textarea( is_array( $dna['main_topics'] ) ? implode( ', ', $dna['main_topics'] ) : $dna['main_topics'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Topic separati da virgola', 'seo-article-generator' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="keywords"><?php esc_html_e( 'Keywords Ricorrenti', 'seo-article-generator' ); ?></label>
					</th>
					<td>
						<textarea id="keywords"
								  name="keywords"
								  rows="4"
								  class="large-text"
								  placeholder="<?php esc_attr_e( 'plugin, tema, ottimizzazione, tutorial, guida', 'seo-article-generator' ); ?>"><?php echo esc_textarea( is_array( $dna['keywords'] ) ? implode( ', ', $dna['keywords'] ) : $dna['keywords'] ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Keywords che appaiono frequentemente nei tuoi articoli (separate da virgola)', 'seo-article-generator' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>

		<input type="hidden" name="analyzed_posts" value="<?php echo esc_attr( $dna['analyzed_posts'] ); ?>">

		<p class="submit">
			<input type="submit"
				   name="sag_save_dna"
				   class="button button-primary"
				   value="<?php esc_attr_e( 'Salva Business DNA', 'seo-article-generator' ); ?>">
		</p>
	</form>

	<!-- Preview DNA -->
	<div class="sag-form-section">
		<h2><?php esc_html_e( 'Anteprima Prompt System', 'seo-article-generator' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Questo è il prompt che verrà usato dall\'AI per generare articoli basati sul tuo Business DNA:', 'seo-article-generator' ); ?>
		</p>
		<div class="sag-code-block">
			<pre><?php
			$business_dna = new SAG_Business_DNA();
			echo esc_html( $business_dna->generate_system_prompt( $dna ) );
			?></pre>
		</div>
	</div>
</div>

<script>
jQuery(document).ready(function($) {
	$('#sag-reanalyze-btn').on('click', function() {
		if (!confirm('<?php echo esc_js( __( 'Vuoi ri-analizzare il Business DNA? Questo sovrascriverà alcune impostazioni attuali.', 'seo-article-generator' ) ); ?>')) {
			return;
		}

		var $btn = $(this);
		var $spinner = $('#sag-reanalyze-spinner');

		$btn.prop('disabled', true);
		$spinner.show();

		$.post(sagAdmin.ajax_url, {
			action: 'sag_reanalyze_dna',
			nonce: sagAdmin.nonce
		}, function(response) {
			$spinner.hide();
			$btn.prop('disabled', false);

			if (response.success) {
				alert(response.data.message);
				location.reload();
			} else {
				alert('Errore: ' + response.data.message);
			}
		}).fail(function() {
			$spinner.hide();
			$btn.prop('disabled', false);
			alert('Errore di connessione');
		});
	});
});
</script>
