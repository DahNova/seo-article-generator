<?php
/**
 * Generate Article Page
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Controlla se configurato
$is_configured = sag_is_configured();

// Ottieni categorie e modelli
$categories = get_categories( array( 'hide_empty' => false ) );
$models = sag_get_available_models();
$default_model = sag_get_option( 'default_model', 'google/gemini-2.5-flash' );
$default_length = sag_get_option( 'default_length', 'medium' );
?>

<div class="wrap">
	<h1><?php esc_html_e( 'Genera Nuovo Articolo', 'seo-article-generator' ); ?></h1>

	<?php if ( ! $is_configured ) : ?>
		<div class="notice notice-error">
			<p>
				<strong><?php esc_html_e( 'Errore:', 'seo-article-generator' ); ?></strong>
				<?php esc_html_e( 'Devi configurare l\'API Key OpenRouter prima di generare articoli.', 'seo-article-generator' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=sag-settings' ) ); ?>">
					<?php esc_html_e( 'Vai alle Impostazioni', 'seo-article-generator' ); ?>
				</a>
			</p>
		</div>
	<?php endif; ?>

	<div class="sag-generate-page">
		<div class="sag-generate-container">
		<form id="sag-generate-form" method="post">
			<?php wp_nonce_field( 'sag_generate_article', 'sag_nonce' ); ?>

			<!-- Topic -->
			<div class="sag-form-section">
				<h2><?php esc_html_e( '1. Topic Articolo', 'seo-article-generator' ); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="sag-topic"><?php esc_html_e( 'Topic / Argomento', 'seo-article-generator' ); ?> *</label>
						</th>
						<td>
							<input type="text"
								   id="sag-topic"
								   name="topic"
								   class="large-text"
								   placeholder="<?php esc_attr_e( 'Es: Come ottimizzare WordPress per la SEO', 'seo-article-generator' ); ?>"
								   required
								   <?php disabled( ! $is_configured ); ?>>
							<p class="description">
								<?php esc_html_e( 'Il topic principale dell\'articolo. Sarà usato come keyword focus.', 'seo-article-generator' ); ?>
							</p>
						</td>
					</tr>
				</table>
			</div>

			<!-- AI Settings -->
			<div class="sag-form-section">
				<h2><?php esc_html_e( '2. Impostazioni AI', 'seo-article-generator' ); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="sag-model"><?php esc_html_e( 'Modello AI', 'seo-article-generator' ); ?></label>
						</th>
						<td>
							<select id="sag-model" name="model" class="regular-text" <?php disabled( ! $is_configured ); ?>>
								<?php foreach ( $models as $model_id => $model_info ) : ?>
									<option value="<?php echo esc_attr( $model_id ); ?>"
											<?php selected( $default_model, $model_id ); ?>>
										<?php echo esc_html( $model_info['name'] ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description" id="sag-model-description">
								<!-- Popolato via JS -->
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="sag-length"><?php esc_html_e( 'Lunghezza Articolo', 'seo-article-generator' ); ?></label>
						</th>
						<td>
							<select id="sag-length" name="length" class="regular-text" <?php disabled( ! $is_configured ); ?>>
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

			<!-- WordPress Settings -->
			<div class="sag-form-section">
				<h2><?php esc_html_e( '3. Impostazioni WordPress', 'seo-article-generator' ); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="sag-categories"><?php esc_html_e( 'Categorie', 'seo-article-generator' ); ?></label>
						</th>
						<td>
							<select id="sag-categories" name="categories[]" class="regular-text" multiple size="5" <?php disabled( ! $is_configured ); ?>>
								<?php foreach ( $categories as $category ) : ?>
									<option value="<?php echo esc_attr( $category->term_id ); ?>">
										<?php echo esc_html( $category->name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description">
								<?php esc_html_e( 'Tieni premuto Ctrl (Cmd su Mac) per selezionare più categorie', 'seo-article-generator' ); ?>
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="sag-tags"><?php esc_html_e( 'Tag', 'seo-article-generator' ); ?></label>
						</th>
						<td>
							<input type="text"
								   id="sag-tags"
								   name="tags"
								   class="large-text"
								   placeholder="<?php esc_attr_e( 'tag1, tag2, tag3', 'seo-article-generator' ); ?>"
								   <?php disabled( ! $is_configured ); ?>>
							<p class="description">
								<?php esc_html_e( 'Tag separati da virgola', 'seo-article-generator' ); ?>
							</p>
						</td>
					</tr>
				</table>
			</div>

			<!-- Publish Settings -->
			<div class="sag-form-section">
				<h2><?php esc_html_e( '4. Pubblicazione', 'seo-article-generator' ); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row">
							<label><?php esc_html_e( 'Stato Pubblicazione', 'seo-article-generator' ); ?></label>
						</th>
						<td>
							<fieldset>
								<label>
									<input type="radio" name="publish_status" value="draft" checked <?php disabled( ! $is_configured ); ?>>
									<?php esc_html_e( 'Salva come Bozza', 'seo-article-generator' ); ?>
								</label><br>

								<label>
									<input type="radio" name="publish_status" value="publish" <?php disabled( ! $is_configured ); ?>>
									<?php esc_html_e( 'Pubblica Immediatamente', 'seo-article-generator' ); ?>
								</label><br>

								<label>
									<input type="radio" name="publish_status" value="scheduled" <?php disabled( ! $is_configured ); ?>>
									<?php esc_html_e( 'Programma Pubblicazione', 'seo-article-generator' ); ?>
								</label>
								<div id="sag-schedule-container" style="display: none; margin-top: 10px; margin-left: 25px;">
									<input type="datetime-local"
										   id="sag-scheduled-date"
										   name="scheduled_date"
										   min="<?php echo esc_attr( date( 'Y-m-d\TH:i' ) ); ?>"
										   <?php disabled( ! $is_configured ); ?>>
								</div>
							</fieldset>
						</td>
					</tr>
				</table>
			</div>

			<!-- Submit -->
			<p class="submit">
				<button type="submit"
						class="button button-primary button-hero"
						id="sag-generate-btn"
						<?php disabled( ! $is_configured ); ?>>
					<span class="dashicons dashicons-update"></span>
					<?php esc_html_e( 'Genera Articolo', 'seo-article-generator' ); ?>
				</button>
				<span id="sag-loading" class="spinner" style="display: none;"></span>
			</p>
		</form>

		<!-- Progress Message -->
		<div id="sag-progress-message" class="notice notice-info" style="display: none;">
			<p>
				<span class="spinner is-active"></span>
				<strong id="sag-progress-text"><?php esc_html_e( 'Generazione in corso...', 'seo-article-generator' ); ?></strong>
			</p>
			<p class="description">
				<?php esc_html_e( 'Questo può richiedere fino a 2 minuti. Non chiudere questa pagina.', 'seo-article-generator' ); ?>
			</p>
		</div>

		<!-- Result Message -->
		<div id="sag-result-message" style="display: none;"></div>
	</div>

	<!-- Info Sidebar -->
	<div class="sag-sidebar">
		<div class="sag-sidebar-box">
			<h3><?php esc_html_e( 'Suggerimenti', 'seo-article-generator' ); ?></h3>
			<ul>
				<li><?php esc_html_e( 'Usa un topic specifico e descrittivo', 'seo-article-generator' ); ?></li>
				<li><?php esc_html_e( 'Il modello Gemini include ricerca web automatica', 'seo-article-generator' ); ?></li>
				<li><?php esc_html_e( 'Articoli più lunghi tendono ad avere SEO migliore', 'seo-article-generator' ); ?></li>
				<li><?php esc_html_e( 'Puoi sempre modificare l\'articolo prima di pubblicarlo', 'seo-article-generator' ); ?></li>
			</ul>
		</div>

		<div class="sag-sidebar-box">
			<h3><?php esc_html_e( 'Business DNA', 'seo-article-generator' ); ?></h3>
			<?php
			$dna = sag_get_business_dna();
			if ( ! empty( $dna['industry'] ) ) :
				?>
				<p>
					<strong><?php esc_html_e( 'Settore:', 'seo-article-generator' ); ?></strong>
					<?php echo esc_html( ucfirst( $dna['industry'] ) ); ?>
				</p>
				<p>
					<strong><?php esc_html_e( 'Tono:', 'seo-article-generator' ); ?></strong>
					<?php echo esc_html( ucfirst( $dna['tone'] ) ); ?>
				</p>
				<p>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=sag-business-dna' ) ); ?>">
						<?php esc_html_e( 'Modifica Business DNA', 'seo-article-generator' ); ?>
					</a>
				</p>
			<?php else : ?>
				<p><?php esc_html_e( 'Business DNA non ancora analizzato', 'seo-article-generator' ); ?></p>
			<?php endif; ?>
		</div>

		<!-- Topic Suggester Widget -->
		<?php if ( $is_configured ) : ?>
		<div class="sag-sidebar-box sag-suggestions-box">
			<h3>
				<span class="dashicons dashicons-lightbulb"></span>
				<?php esc_html_e( 'Suggerimenti AI', 'seo-article-generator' ); ?>
			</h3>
			<p class="description">
				<?php esc_html_e( 'AI suggerisce topic basati sul tuo Business DNA, articoli esistenti e trend SEO.', 'seo-article-generator' ); ?>
			</p>

			<button type="button" id="sag-suggest-topics-btn" class="button button-secondary" style="width: 100%; margin-top: 10px;">
				<span class="dashicons dashicons-update"></span>
				<?php esc_html_e( 'Genera Suggerimenti', 'seo-article-generator' ); ?>
			</button>

			<div id="sag-suggestions-loader" style="display: none; text-align: center; margin-top: 15px;">
				<span class="spinner is-active"></span>
				<p style="margin-top: 10px; font-size: 12px; color: #666;">
					<?php esc_html_e( 'Analizzando trend e gap...', 'seo-article-generator' ); ?>
				</p>
			</div>

			<div id="sag-suggestions-list" style="display: none; margin-top: 15px;">
				<!-- Popolato via JS -->
			</div>

			<div id="sag-gap-analysis" style="display: none; margin-top: 15px;">
				<h4 style="font-size: 13px; margin: 10px 0 5px;">
					<?php esc_html_e( 'Gap Content', 'seo-article-generator' ); ?>
				</h4>
				<ul id="sag-gaps-list" class="sag-gaps-list">
					<!-- Popolato via JS -->
				</ul>
			</div>
		</div>
		<?php endif; ?>
	</div>
	<!-- end sag-generate-page -->
</div>
<!-- end wrap -->

<script>
jQuery(document).ready(function($) {
	// Mostra/nascondi campo data programmata
	$('input[name="publish_status"]').on('change', function() {
		if ($(this).val() === 'scheduled') {
			$('#sag-schedule-container').show();
		} else {
			$('#sag-schedule-container').hide();
		}
	});

	// Aggiorna descrizione modello
	var modelDescriptions = <?php echo wp_json_encode( array_map( function( $m ) { return $m['description'] . ' - ' . $m['cost']; }, $models ) ); ?>;

	$('#sag-model').on('change', function() {
		var model = $(this).val();
		if (modelDescriptions[model]) {
			$('#sag-model-description').text(modelDescriptions[model]);
		}
	}).trigger('change');

	// Submit form via AJAX
	$('#sag-generate-form').on('submit', function(e) {
		e.preventDefault();

		var $form = $(this);
		var $btn = $('#sag-generate-btn');
		var $progress = $('#sag-progress-message');
		var $result = $('#sag-result-message');

		// Validate
		if (!$('#sag-topic').val()) {
			alert(sagAdmin.strings.error + ': Topic richiesto');
			return;
		}

		// Disable form
		$btn.prop('disabled', true);
		$progress.show();
		$result.hide();

		// Prepare data
		var formData = {
			action: 'sag_generate_article',
			nonce: sagAdmin.nonce,
			topic: $('#sag-topic').val(),
			model: $('#sag-model').val(),
			length: $('#sag-length').val(),
			categories: $('#sag-categories').val(),
			tags: $('#sag-tags').val(),
			publish_status: $('input[name="publish_status"]:checked').val(),
			scheduled_date: $('#sag-scheduled-date').val()
		};

		// Ajax call
		$.post(sagAdmin.ajax_url, formData, function(response) {
			$progress.hide();
			$btn.prop('disabled', false);

			if (response.success) {
				$result.html(
					'<div class="notice notice-success"><p>' +
					'<strong>Successo!</strong> Articolo generato: ' +
					'<a href="' + response.data.edit_url + '">Modifica</a> | ' +
					'<a href="' + response.data.post_url + '" target="_blank">Visualizza</a> | ' +
					'Parole: ' + response.data.word_count +
					'</p></div>'
				).show();

				// Reset form
				$form[0].reset();
				$('#sag-model').trigger('change');
			} else {
				$result.html(
					'<div class="notice notice-error"><p>' +
					'<strong>Errore:</strong> ' + response.data.message +
					'</p></div>'
				).show();
			}
		}).fail(function() {
			$progress.hide();
			$btn.prop('disabled', false);
			$result.html(
				'<div class="notice notice-error"><p>' +
				'<strong>Errore:</strong> Errore di connessione. Riprova.' +
				'</p></div>'
			).show();
		});
	});

	// Topic Suggestions
	$('#sag-suggest-topics-btn').on('click', function() {
		var $btn = $(this);
		var $loader = $('#sag-suggestions-loader');
		var $list = $('#sag-suggestions-list');

		$btn.prop('disabled', true);
		$loader.show();
		$list.hide().empty();

		$.post(sagAdmin.ajax_url, {
			action: 'sag_suggest_topics',
			nonce: sagAdmin.nonce,
			count: 10
		}, function(response) {
			$loader.hide();
			$btn.prop('disabled', false);

			if (response.success && response.data.suggestions) {
				var suggestions = response.data.suggestions;
				var html = '<div class="sag-suggestions">';

				// Market insights se presenti
				if (suggestions._market_insights) {
					html += '<div class="sag-market-insights" style="background: #f0f6fc; padding: 10px; margin-bottom: 10px; border-left: 3px solid #2271b1; font-size: 12px;">';
					html += '<strong>📊 Trend:</strong> ' + suggestions._market_insights;
					html += '</div>';
					delete suggestions._market_insights;
				}

				// Lista suggerimenti
				html += '<ul class="sag-topic-suggestions-list" style="list-style: none; padding: 0; margin: 0;">';

				$.each(suggestions, function(i, suggestion) {
					if (typeof suggestion === 'object' && suggestion.topic) {
						var scoreColor = suggestion.score >= 80 ? '#00a32a' : (suggestion.score >= 60 ? '#f0b849' : '#646970');

						html += '<li class="sag-suggestion-item" style="border: 1px solid #dcdcde; padding: 10px; margin-bottom: 8px; border-radius: 3px; cursor: pointer; transition: all 0.2s;" data-topic="' + suggestion.topic + '">';
						html += '<div style="display: flex; justify-content: space-between; align-items: start;">';
						html += '<div style="flex: 1;">';
						html += '<strong style="font-size: 13px; color: #1d2327;">' + suggestion.topic + '</strong>';
						html += '<p style="margin: 5px 0 0; font-size: 11px; color: #646970;">' + suggestion.rationale + '</p>';
						html += '<div style="margin-top: 5px;">';
						html += '<span class="sag-tag" style="font-size: 10px; padding: 2px 6px; background: #f0f0f1; border-radius: 2px; margin-right: 4px;">📈 ' + suggestion.search_volume + '</span>';
						html += '<span class="sag-tag" style="font-size: 10px; padding: 2px 6px; background: #f0f0f1; border-radius: 2px; margin-right: 4px;">⚡ ' + suggestion.difficulty + '</span>';
						if (suggestion.trend === 'growing') {
							html += '<span class="sag-tag" style="font-size: 10px; padding: 2px 6px; background: #d7f2de; color: #00a32a; border-radius: 2px;">🔥 trend</span>';
						}
						html += '</div>';
						html += '</div>';
						html += '<div style="margin-left: 10px;"><span style="font-size: 16px; font-weight: 600; color: ' + scoreColor + ';">' + suggestion.score + '</span></div>';
						html += '</div>';
						html += '</li>';
					}
				});

				html += '</ul></div>';

				$list.html(html).show();

				// Click per compilare campo topic
				$('.sag-suggestion-item').on('click', function() {
					var topic = $(this).data('topic');
					$('#sag-topic').val(topic).focus();
					$(this).css('background', '#d7f2de');
					setTimeout(function() {
						$('html, body').animate({
							scrollTop: $('#sag-topic').offset().top - 100
						}, 500);
					}, 100);
				});
			} else {
				$list.html('<p style="color: #d63638;">Errore nel caricamento dei suggerimenti.</p>').show();
			}
		}).fail(function() {
			$loader.hide();
			$btn.prop('disabled', false);
			$list.html('<p style="color: #d63638;">Errore di connessione.</p>').show();
		});
	});
});
</script>
