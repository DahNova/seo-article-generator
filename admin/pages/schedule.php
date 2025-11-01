<?php
/**
 * Schedule Page
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_configured = sag_is_configured();
$scheduler = new SAG_Scheduler();
$stats = $scheduler->get_queue_stats();
$queue_items = $scheduler->get_queue_items( array( 'status' => 'pending', 'limit' => 20 ) );
$categories = get_categories( array( 'hide_empty' => false ) );
$models = sag_get_available_models();
?>

<div class="wrap">
	<h1><?php esc_html_e( 'Pianifica Articoli Automatici', 'seo-article-generator' ); ?></h1>

	<?php if ( ! $is_configured ) : ?>
		<div class="notice notice-error">
			<p><strong><?php esc_html_e( 'API Key non configurata!', 'seo-article-generator' ); ?></strong></p>
		</div>
	<?php endif; ?>

	<!-- Stats Cards -->
	<div class="sag-stats-grid" style="margin: 20px 0;">
		<div class="sag-stat-card">
			<div class="sag-stat-icon sag-stat-icon-orange">
				<span class="dashicons dashicons-clock"></span>
			</div>
			<div class="sag-stat-content">
				<div class="sag-stat-value"><?php echo esc_html( $stats['pending'] ); ?></div>
				<div class="sag-stat-label"><?php esc_html_e( 'In Attesa', 'seo-article-generator' ); ?></div>
			</div>
		</div>

		<div class="sag-stat-card">
			<div class="sag-stat-icon sag-stat-icon-blue">
				<span class="dashicons dashicons-update"></span>
			</div>
			<div class="sag-stat-content">
				<div class="sag-stat-value"><?php echo esc_html( $stats['processing'] ); ?></div>
				<div class="sag-stat-label"><?php esc_html_e( 'In Generazione', 'seo-article-generator' ); ?></div>
			</div>
		</div>

		<div class="sag-stat-card">
			<div class="sag-stat-icon sag-stat-icon-green">
				<span class="dashicons dashicons-yes-alt"></span>
			</div>
			<div class="sag-stat-content">
				<div class="sag-stat-value"><?php echo esc_html( $stats['completed'] ); ?></div>
				<div class="sag-stat-label"><?php esc_html_e( 'Completati', 'seo-article-generator' ); ?></div>
			</div>
		</div>

		<div class="sag-stat-card">
			<div class="sag-stat-icon sag-stat-icon-red">
				<span class="dashicons dashicons-dismiss"></span>
			</div>
			<div class="sag-stat-content">
				<div class="sag-stat-value"><?php echo esc_html( $stats['failed'] ); ?></div>
				<div class="sag-stat-label"><?php esc_html_e( 'Falliti', 'seo-article-generator' ); ?></div>
			</div>
		</div>
	</div>

	<div class="sag-schedule-page" style="display: grid; grid-template-columns: 1fr 350px; gap: 20px; margin-top: 20px;">
		<div>
			<!-- Form Pianificazione -->
			<div class="sag-form-section">
				<h2><?php esc_html_e( '🤖 Pianificazione Automatica', 'seo-article-generator' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'L\'AI selezionerà automaticamente topic trending basati sul tuo Business DNA, articoli esistenti e ricerca SERP.', 'seo-article-generator' ); ?>
				</p>

				<form id="sag-schedule-form">
					<table class="form-table">
						<tr>
							<th><?php esc_html_e( 'Numero Articoli', 'seo-article-generator' ); ?></th>
							<td>
								<input type="number" id="sag-count" name="count" value="30" min="1" max="100" class="small-text" <?php disabled( ! $is_configured ); ?>>
								<p class="description"><?php esc_html_e( 'Quanti articoli pianificare', 'seo-article-generator' ); ?></p>
							</td>
						</tr>

						<tr>
							<th><?php esc_html_e( 'Frequenza', 'seo-article-generator' ); ?></th>
							<td>
								<select id="sag-frequency" name="frequency" <?php disabled( ! $is_configured ); ?>>
									<option value="daily"><?php esc_html_e( 'Giornaliera (1 articolo/giorno)', 'seo-article-generator' ); ?></option>
									<option value="custom"><?php esc_html_e( 'Ogni 3 giorni', 'seo-article-generator' ); ?></option>
									<option value="weekly"><?php esc_html_e( 'Settimanale (1 articolo/settimana)', 'seo-article-generator' ); ?></option>
								</select>
							</td>
						</tr>

						<tr>
							<th><?php esc_html_e( 'Modello AI', 'seo-article-generator' ); ?></th>
							<td>
								<select id="sag-model" name="model" <?php disabled( ! $is_configured ); ?>>
									<?php foreach ( $models as $model_id => $model_info ) : ?>
										<option value="<?php echo esc_attr( $model_id ); ?>">
											<?php echo esc_html( $model_info['name'] ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>

						<tr>
							<th><?php esc_html_e( 'Lunghezza', 'seo-article-generator' ); ?></th>
							<td>
								<select id="sag-length" name="length" <?php disabled( ! $is_configured ); ?>>
									<option value="short"><?php esc_html_e( 'Corto', 'seo-article-generator' ); ?></option>
									<option value="medium" selected><?php esc_html_e( 'Medio', 'seo-article-generator' ); ?></option>
									<option value="long"><?php esc_html_e( 'Lungo', 'seo-article-generator' ); ?></option>
								</select>
							</td>
						</tr>

						<tr>
							<th><?php esc_html_e( 'Categorie', 'seo-article-generator' ); ?></th>
							<td>
								<select id="sag-categories" name="categories[]" multiple size="5" <?php disabled( ! $is_configured ); ?>>
									<?php foreach ( $categories as $category ) : ?>
										<option value="<?php echo esc_attr( $category->term_id ); ?>">
											<?php echo esc_html( $category->name ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
					</table>

					<p class="submit">
						<button type="submit" class="button button-primary button-hero" id="sag-schedule-btn" <?php disabled( ! $is_configured ); ?>>
							<span class="dashicons dashicons-calendar-alt"></span>
							<?php esc_html_e( 'Crea Pianificazione', 'seo-article-generator' ); ?>
						</button>
						<span id="sag-schedule-spinner" class="spinner" style="display:none;"></span>
					</p>
				</form>

				<div id="sag-schedule-result" style="display:none; margin-top:15px;"></div>
			</div>

			<!-- Queue List -->
			<div class="sag-form-section">
				<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
					<h2 style="margin: 0;"><?php esc_html_e( 'Queue Articoli', 'seo-article-generator' ); ?></h2>
					<button type="button" class="button" id="sag-refresh-trends-btn">
						<span class="dashicons dashicons-update"></span>
						<?php esc_html_e( 'Aggiorna Trend SERP', 'seo-article-generator' ); ?>
					</button>
				</div>

				<?php if ( empty( $queue_items ) ) : ?>
					<div class="sag-empty-state">
						<span class="dashicons dashicons-calendar-alt"></span>
						<p><?php esc_html_e( 'Nessun articolo in queue. Crea la tua prima pianificazione!', 'seo-article-generator' ); ?></p>
					</div>
				<?php else : ?>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Topic', 'seo-article-generator' ); ?></th>
								<th><?php esc_html_e( 'Scheduled', 'seo-article-generator' ); ?></th>
								<th><?php esc_html_e( 'Score', 'seo-article-generator' ); ?></th>
								<th><?php esc_html_e( 'Priority', 'seo-article-generator' ); ?></th>
								<th><?php esc_html_e( 'Azioni', 'seo-article-generator' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $queue_items as $item ) : ?>
								<tr data-queue-id="<?php echo esc_attr( $item->id ); ?>">
									<td><strong><?php echo esc_html( $item->topic ); ?></strong></td>
									<td><?php echo esc_html( mysql2date( 'd/m/Y H:i', $item->scheduled_date ) ); ?></td>
									<td><?php echo sag_get_seo_score_badge( $item->topic_score ); ?></td>
									<td><?php echo esc_html( $item->priority ); ?></td>
									<td>
										<button class="button button-small sag-delete-queue-btn" data-id="<?php echo esc_attr( $item->id ); ?>">
											<?php esc_html_e( 'Elimina', 'seo-article-generator' ); ?>
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>

		<!-- Sidebar Info -->
		<div>
			<div class="sag-sidebar-box">
				<h3><?php esc_html_e( 'Come Funziona', 'seo-article-generator' ); ?></h3>
				<ol style="font-size: 13px; line-height: 1.6;">
					<li><?php esc_html_e( 'Configura numero articoli e frequenza', 'seo-article-generator' ); ?></li>
					<li><?php esc_html_e( 'L\'AI analizza il tuo Business DNA', 'seo-article-generator' ); ?></li>
					<li><?php esc_html_e( 'Effettua ricerca SERP per topic trending', 'seo-article-generator' ); ?></li>
					<li><?php esc_html_e( 'Evita duplicati con articoli esistenti', 'seo-article-generator' ); ?></li>
					<li><?php esc_html_e( 'Calcola score e priorità per ogni topic', 'seo-article-generator' ); ?></li>
					<li><?php esc_html_e( 'Crea piano di pubblicazione', 'seo-article-generator' ); ?></li>
					<li><?php esc_html_e( 'Genera automaticamente ogni ora', 'seo-article-generator' ); ?></li>
					<li><?php esc_html_e( 'Refresh trend SERP ogni 12 ore', 'seo-article-generator' ); ?></li>
				</ol>
			</div>

			<div class="sag-sidebar-box">
				<h3><?php esc_html_e( 'Cron Jobs', 'seo-article-generator' ); ?></h3>
				<p style="font-size: 12px;">
					<strong><?php esc_html_e( 'Generazione Queue:', 'seo-article-generator' ); ?></strong><br>
					<?php esc_html_e( 'Ogni ora (5 articoli/batch)', 'seo-article-generator' ); ?>
				</p>
				<p style="font-size: 12px;">
					<strong><?php esc_html_e( 'Refresh Trending:', 'seo-article-generator' ); ?></strong><br>
					<?php esc_html_e( 'Ogni 12 ore', 'seo-article-generator' ); ?>
				</p>
			</div>
		</div>
	</div>
</div>

<script>
jQuery(document).ready(function($) {
	// Create schedule
	$('#sag-schedule-form').on('submit', function(e) {
		e.preventDefault();

		var $btn = $('#sag-schedule-btn');
		var $spinner = $('#sag-schedule-spinner');
		var $result = $('#sag-schedule-result');

		$btn.prop('disabled', true);
		$spinner.show();
		$result.hide();

		$.post(sagAdmin.ajax_url, {
			action: 'sag_create_schedule',
			nonce: sagAdmin.nonce,
			count: $('#sag-count').val(),
			frequency: $('#sag-frequency').val(),
			model: $('#sag-model').val(),
			length: $('#sag-length').val(),
			categories: $('#sag-categories').val()
		}, function(response) {
			$spinner.hide();
			$btn.prop('disabled', false);

			if (response.success) {
				$result.html(
					'<div class="notice notice-success"><p><strong>✓ ' + response.data.message + '</strong></p></div>'
				).show();
				setTimeout(function() {
					location.reload();
				}, 2000);
			} else {
				$result.html(
					'<div class="notice notice-error"><p><strong>Errore:</strong> ' + response.data.message + '</p></div>'
				).show();
			}
		});
	});

	// Delete queue item
	$('.sag-delete-queue-btn').on('click', function() {
		if (!confirm('Eliminare questo articolo dalla queue?')) return;

		var $btn = $(this);
		var id = $btn.data('id');
		var $row = $btn.closest('tr');

		$btn.prop('disabled', true);

		$.post(sagAdmin.ajax_url, {
			action: 'sag_delete_queue_item',
			nonce: sagAdmin.nonce,
			id: id
		}, function(response) {
			if (response.success) {
				$row.fadeOut(300, function() { $(this).remove(); });
			} else {
				alert('Errore: ' + response.data.message);
				$btn.prop('disabled', false);
			}
		});
	});

	// Refresh trends
	$('#sag-refresh-trends-btn').on('click', function() {
		var $btn = $(this);
		$btn.prop('disabled', true).find('.dashicons').addClass('spin');

		$.post(sagAdmin.ajax_url, {
			action: 'sag_refresh_queue_trends',
			nonce: sagAdmin.nonce
		}, function(response) {
			$btn.prop('disabled', false).find('.dashicons').removeClass('spin');
			if (response.success) {
				alert(response.data.message);
				location.reload();
			}
		});
	});
});
</script>

<style>
.dashicons.spin {
	animation: spin 1s linear infinite;
}
@keyframes spin {
	100% { transform: rotate(360deg); }
}
</style>
