<?php
/**
 * Dashboard Page
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Ottieni statistiche
$db = new SAG_Database();
$stats = $db->get_stats();

// Controlla se configurato
$is_configured = sag_is_configured();
?>

<div class="wrap sag-dashboard">
	<h1><?php esc_html_e( 'SEO Article Generator - Dashboard', 'seo-article-generator' ); ?></h1>

	<?php if ( ! $is_configured ) : ?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'Plugin non configurato!', 'seo-article-generator' ); ?></strong>
				<?php esc_html_e( 'Configura la tua API Key OpenRouter nella pagina', 'seo-article-generator' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=sag-settings' ) ); ?>">
					<?php esc_html_e( 'Impostazioni', 'seo-article-generator' ); ?>
				</a>
			</p>
		</div>
	<?php endif; ?>

	<!-- Quick Actions -->
	<div class="sag-quick-actions">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=sag-generate' ) ); ?>" class="button button-primary button-hero">
			<span class="dashicons dashicons-plus-alt"></span>
			<?php esc_html_e( 'Genera Nuovo Articolo', 'seo-article-generator' ); ?>
		</a>

		<a href="<?php echo esc_url( admin_url( 'admin.php?page=sag-business-dna' ) ); ?>" class="button button-secondary">
			<span class="dashicons dashicons-dna"></span>
			<?php esc_html_e( 'Gestisci Business DNA', 'seo-article-generator' ); ?>
		</a>

		<a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="button button-secondary">
			<span class="dashicons dashicons-admin-post"></span>
			<?php esc_html_e( 'Vedi Tutti gli Articoli', 'seo-article-generator' ); ?>
		</a>
	</div>

	<!-- Stats Cards -->
	<div class="sag-stats-grid">
		<div class="sag-stat-card">
			<div class="sag-stat-icon sag-stat-icon-blue">
				<span class="dashicons dashicons-edit-large"></span>
			</div>
			<div class="sag-stat-content">
				<div class="sag-stat-value"><?php echo esc_html( number_format( $stats['total'] ) ); ?></div>
				<div class="sag-stat-label"><?php esc_html_e( 'Articoli Generati', 'seo-article-generator' ); ?></div>
			</div>
		</div>

		<div class="sag-stat-card">
			<div class="sag-stat-icon sag-stat-icon-green">
				<span class="dashicons dashicons-yes-alt"></span>
			</div>
			<div class="sag-stat-content">
				<div class="sag-stat-value"><?php echo esc_html( number_format( $stats['published'] ) ); ?></div>
				<div class="sag-stat-label"><?php esc_html_e( 'Pubblicati', 'seo-article-generator' ); ?></div>
			</div>
		</div>

		<div class="sag-stat-card">
			<div class="sag-stat-icon sag-stat-icon-orange">
				<span class="dashicons dashicons-edit"></span>
			</div>
			<div class="sag-stat-content">
				<div class="sag-stat-value"><?php echo esc_html( number_format( $stats['draft'] ) ); ?></div>
				<div class="sag-stat-label"><?php esc_html_e( 'Bozze', 'seo-article-generator' ); ?></div>
			</div>
		</div>

		<div class="sag-stat-card">
			<div class="sag-stat-icon sag-stat-icon-purple">
				<span class="dashicons dashicons-clock"></span>
			</div>
			<div class="sag-stat-content">
				<div class="sag-stat-value"><?php echo esc_html( number_format( $stats['scheduled'] ) ); ?></div>
				<div class="sag-stat-label"><?php esc_html_e( 'Programmati', 'seo-article-generator' ); ?></div>
			</div>
		</div>

		<div class="sag-stat-card">
			<div class="sag-stat-icon sag-stat-icon-teal">
				<span class="dashicons dashicons-book-alt"></span>
			</div>
			<div class="sag-stat-content">
				<div class="sag-stat-value"><?php echo esc_html( sag_format_word_count( $stats['total_words'] ) ); ?></div>
				<div class="sag-stat-label"><?php esc_html_e( 'Parole Totali', 'seo-article-generator' ); ?></div>
			</div>
		</div>

		<div class="sag-stat-card">
			<div class="sag-stat-icon sag-stat-icon-gray">
				<span class="dashicons dashicons-money-alt"></span>
			</div>
			<div class="sag-stat-content">
				<div class="sag-stat-value"><?php echo esc_html( sag_format_cost( $stats['total_cost'] ) ); ?></div>
				<div class="sag-stat-label"><?php esc_html_e( 'Costo API Totale', 'seo-article-generator' ); ?></div>
			</div>
		</div>

		<?php if ( $stats['avg_seo_score'] > 0 ) : ?>
		<div class="sag-stat-card">
			<div class="sag-stat-icon sag-stat-icon-green">
				<span class="dashicons dashicons-star-filled"></span>
			</div>
			<div class="sag-stat-content">
				<div class="sag-stat-value"><?php echo esc_html( round( $stats['avg_seo_score'] ) ); ?>/100</div>
				<div class="sag-stat-label"><?php esc_html_e( 'SEO Score Medio', 'seo-article-generator' ); ?></div>
			</div>
		</div>
		<?php endif; ?>
	</div>

	<!-- Recent Articles -->
	<div class="sag-section">
		<h2><?php esc_html_e( 'Articoli Recenti', 'seo-article-generator' ); ?></h2>

		<?php if ( empty( $stats['recent_articles'] ) ) : ?>
			<div class="sag-empty-state">
				<span class="dashicons dashicons-edit-large"></span>
				<p><?php esc_html_e( 'Nessun articolo generato ancora.', 'seo-article-generator' ); ?></p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=sag-generate' ) ); ?>" class="button button-primary">
					<?php esc_html_e( 'Genera il tuo primo articolo', 'seo-article-generator' ); ?>
				</a>
			</div>
		<?php else : ?>
			<table class="wp-list-table widefat fixed striped sag-articles-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Topic', 'seo-article-generator' ); ?></th>
						<th><?php esc_html_e( 'Status', 'seo-article-generator' ); ?></th>
						<th><?php esc_html_e( 'Parole', 'seo-article-generator' ); ?></th>
						<th><?php esc_html_e( 'Modello', 'seo-article-generator' ); ?></th>
						<th><?php esc_html_e( 'Data', 'seo-article-generator' ); ?></th>
						<th><?php esc_html_e( 'SEO Score', 'seo-article-generator' ); ?></th>
						<th><?php esc_html_e( 'Azioni', 'seo-article-generator' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $stats['recent_articles'] as $article ) : ?>
						<?php
						$post = get_post( $article->post_id );
						if ( ! $post ) {
							continue;
						}
						?>
						<tr>
							<td>
								<strong><?php echo esc_html( $article->topic ); ?></strong>
							</td>
							<td>
								<?php echo sag_get_status_badge( $article->status ); ?>
							</td>
							<td>
								<?php echo esc_html( number_format( $article->word_count ) ); ?>
							</td>
							<td>
								<code><?php echo esc_html( basename( $article->model ) ); ?></code>
							</td>
							<td>
								<?php echo esc_html( mysql2date( 'd/m/Y H:i', $article->generated_date ) ); ?>
							</td>
							<td>
								<?php
								$seo_score = sag_get_rankmath_score( $article->post_id );
								echo sag_get_seo_score_badge( $seo_score );
								?>
							</td>
							<td>
								<a href="<?php echo esc_url( get_edit_post_link( $article->post_id ) ); ?>" class="button button-small">
									<?php esc_html_e( 'Modifica', 'seo-article-generator' ); ?>
								</a>
								<a href="<?php echo esc_url( get_permalink( $article->post_id ) ); ?>" class="button button-small" target="_blank">
									<?php esc_html_e( 'Vedi', 'seo-article-generator' ); ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>

	<!-- System Info -->
	<div class="sag-section sag-system-info">
		<h3><?php esc_html_e( 'Informazioni Sistema', 'seo-article-generator' ); ?></h3>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Versione Plugin:', 'seo-article-generator' ); ?></th>
				<td><code><?php echo esc_html( SAG_VERSION ); ?></code></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'API Key Configurata:', 'seo-article-generator' ); ?></th>
				<td>
					<?php if ( $is_configured ) : ?>
						<span class="sag-badge sag-badge-green"><?php esc_html_e( 'Sì', 'seo-article-generator' ); ?></span>
					<?php else : ?>
						<span class="sag-badge sag-badge-red"><?php esc_html_e( 'No', 'seo-article-generator' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'RankMath Installato:', 'seo-article-generator' ); ?></th>
				<td>
					<?php if ( sag_is_rankmath_active() ) : ?>
						<span class="sag-badge sag-badge-green"><?php esc_html_e( 'Sì', 'seo-article-generator' ); ?></span>
					<?php else : ?>
						<span class="sag-badge sag-badge-gray"><?php esc_html_e( 'No', 'seo-article-generator' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Business DNA Analizzato:', 'seo-article-generator' ); ?></th>
				<td>
					<?php
					$dna = sag_get_business_dna();
					if ( ! empty( $dna['last_analysis'] ) ) :
						?>
						<span class="sag-badge sag-badge-green"><?php esc_html_e( 'Sì', 'seo-article-generator' ); ?></span>
						<span class="description">
							(<?php echo esc_html( sprintf( __( 'Ultima analisi: %s', 'seo-article-generator' ), mysql2date( 'd/m/Y', $dna['last_analysis'] ) ) ); ?>)
						</span>
					<?php else : ?>
						<span class="sag-badge sag-badge-orange"><?php esc_html_e( 'In corso...', 'seo-article-generator' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
		</table>
	</div>
</div>
