<?php
/**
 * Advanced Analytics Page
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$db               = new SAG_Database();
$gsc              = new SAG_GSC_Integration();
$keyword_research = new SAG_Keyword_Research();

$stats     = $db->get_stats();
$gsc_stats = $gsc->get_stats();
$kw_stats  = $keyword_research->get_stats();

// Ottieni dati per grafici
$chart_data_30_days = $gsc->get_performance_chart_data( 30 );

// Ottieni articoli per ROI analysis
$recent_articles = $db->get_all( array( 'limit' => 100 ) );

// Calcola metriche per modello
global $wpdb;
$table_name = $wpdb->prefix . 'sag_generated_articles';
$model_stats = $wpdb->get_results(
	"SELECT
		model,
		COUNT(*) as total_articles,
		AVG(word_count) as avg_words,
		AVG(api_cost) as avg_cost,
		AVG(seo_score) as avg_seo_score
	FROM {$table_name}
	GROUP BY model
	ORDER BY total_articles DESC"
);

// Trend generazione articoli (ultimi 30 giorni)
$article_trend = $wpdb->get_results(
	"SELECT
		DATE(generated_date) as date,
		COUNT(*) as count,
		SUM(word_count) as total_words,
		SUM(api_cost) as total_cost
	FROM {$table_name}
	WHERE generated_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
	GROUP BY DATE(generated_date)
	ORDER BY date ASC"
);

// Prepara dati per Chart.js
$article_trend_labels = array();
$article_trend_counts = array();
$article_trend_costs  = array();

foreach ( $article_trend as $day ) {
	$article_trend_labels[] = date( 'j M', strtotime( $day->date ) );
	$article_trend_counts[] = (int) $day->count;
	$article_trend_costs[]  = (float) $day->total_cost;
}

// ROI Calculation
$total_traffic_estimate = $gsc_stats['total_clicks'];
$avg_value_per_visit    = 0.50; // Valore stimato per visita (personalizzabile)
$total_value            = $total_traffic_estimate * $avg_value_per_visit;
$total_cost             = $stats['total_cost'];
$roi                    = $total_cost > 0 ? ( ( $total_value - $total_cost ) / $total_cost ) * 100 : 0;
?>

<div class="wrap sag-analytics">
	<h1>Analytics Avanzate</h1>

	<!-- Data Source Info -->
	<?php if ( isset( $gsc_stats['source'] ) ) : ?>
		<div style="background: <?php echo 'rankmath' === $gsc_stats['source'] ? '#d4edda' : '#e7f3ff'; ?>; border-left: 4px solid <?php echo 'rankmath' === $gsc_stats['source'] ? '#28a745' : '#2271b1'; ?>; padding: 12px 15px; margin-bottom: 20px; border-radius: 3px;">
			<strong><?php esc_html_e( 'Fonte Dati GSC:', 'seo-article-generator' ); ?></strong>
			<?php if ( 'rankmath' === $gsc_stats['source'] ) : ?>
				✅ <strong>RankMath PRO</strong> - <?php esc_html_e( 'Dati aggiornati automaticamente da RankMath', 'seo-article-generator' ); ?>
			<?php else : ?>
				📊 <?php esc_html_e( 'Database Locale', 'seo-article-generator' ); ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<!-- Overview Stats -->
	<div class="sag-stats-grid sag-stats-grid-4">
		<div class="sag-stat-card">
			<div class="sag-stat-value"><?php echo number_format( $stats['total'] ); ?></div>
			<div class="sag-stat-label">Articoli Generati</div>
		</div>
		<div class="sag-stat-card">
			<div class="sag-stat-value"><?php echo number_format( $stats['total_words'] ); ?></div>
			<div class="sag-stat-label">Totale Parole</div>
		</div>
		<div class="sag-stat-card">
			<div class="sag-stat-value">€<?php echo number_format( $stats['total_cost'], 2 ); ?></div>
			<div class="sag-stat-label">Costo API Totale</div>
		</div>
		<div class="sag-stat-card">
			<div class="sag-stat-value"><?php echo number_format( $gsc_stats['total_clicks'] ); ?></div>
			<div class="sag-stat-label">Click GSC</div>
		</div>
	</div>

	<!-- ROI Calculator -->
	<div class="sag-card">
		<h2>ROI Calculator</h2>
		<div class="sag-roi-grid">
			<div class="sag-roi-metric">
				<label>Traffico Totale (Click)</label>
				<div class="sag-roi-value"><?php echo number_format( $total_traffic_estimate ); ?></div>
			</div>
			<div class="sag-roi-metric">
				<label>Valore per Visita</label>
				<div class="sag-roi-value">€<?php echo number_format( $avg_value_per_visit, 2 ); ?></div>
			</div>
			<div class="sag-roi-metric">
				<label>Valore Totale Stimato</label>
				<div class="sag-roi-value">€<?php echo number_format( $total_value, 2 ); ?></div>
			</div>
			<div class="sag-roi-metric">
				<label>Costo Totale</label>
				<div class="sag-roi-value">€<?php echo number_format( $total_cost, 2 ); ?></div>
			</div>
			<div class="sag-roi-metric sag-roi-total">
				<label>ROI</label>
				<div class="sag-roi-value <?php echo $roi > 0 ? 'positive' : 'negative'; ?>">
					<?php echo number_format( $roi, 1 ); ?>%
				</div>
			</div>
		</div>
		<p class="description">
			Il ROI è calcolato basandosi sul traffico GSC e un valore stimato per visita.
			Modifica il valore per visita nelle impostazioni per calcoli personalizzati.
		</p>
	</div>

	<!-- Charts Section -->
	<div class="sag-charts-grid">
		<!-- Trend Generazione Articoli -->
		<div class="sag-card sag-chart-card">
			<h2>Trend Generazione Articoli (30 giorni)</h2>
			<div class="sag-chart-wrapper">
				<canvas id="articleTrendChart"></canvas>
			</div>
		</div>

		<!-- Performance GSC -->
		<?php if ( $gsc->is_connected() ) : ?>
		<div class="sag-card sag-chart-card">
			<h2>Performance GSC (30 giorni)</h2>
			<div class="sag-chart-wrapper">
				<canvas id="gscPerformanceChart"></canvas>
			</div>
		</div>
		<?php endif; ?>
	</div>

	<!-- Model Performance Comparison -->
	<div class="sag-card">
		<h2>Confronto Performance per Modello AI</h2>

		<?php if ( empty( $model_stats ) ) : ?>
			<p><em>Nessun dato disponibile.</em></p>
		<?php else : ?>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th>Modello</th>
						<th>Articoli</th>
						<th>Parole Medie</th>
						<th>Costo Medio</th>
						<th>SEO Score Medio</th>
						<th>Efficienza (Parole/€)</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $model_stats as $model ) : ?>
						<?php
						$efficiency = $model->avg_cost > 0 ? $model->avg_words / $model->avg_cost : 0;
						?>
						<tr>
							<td><strong><?php echo esc_html( $model->model ); ?></strong></td>
							<td><?php echo number_format( $model->total_articles ); ?></td>
							<td><?php echo number_format( $model->avg_words ); ?></td>
							<td>€<?php echo number_format( $model->avg_cost, 4 ); ?></td>
							<td>
								<?php if ( $model->avg_seo_score ) : ?>
									<span class="sag-seo-score sag-seo-score-<?php echo $model->avg_seo_score >= 70 ? 'good' : ( $model->avg_seo_score >= 50 ? 'medium' : 'low' ); ?>">
										<?php echo number_format( $model->avg_seo_score ); ?>/100
									</span>
								<?php else : ?>
									N/A
								<?php endif; ?>
							</td>
							<td><?php echo number_format( $efficiency ); ?> parole/€</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>

	<!-- GSC Opportunities -->
	<?php if ( $gsc->is_connected() ) : ?>
		<?php $gsc_opportunities = $gsc->get_optimization_opportunities( 10 ); ?>

		<div class="sag-card">
			<h2>Opportunità di Ottimizzazione GSC</h2>
			<p>Query con alte impressioni ma basso CTR o posizione bassa</p>

			<?php if ( empty( $gsc_opportunities ) ) : ?>
				<p><em>Nessuna opportunità trovata. Importa dati da GSC.</em></p>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th>Query</th>
							<th>Impressioni</th>
							<th>Click</th>
							<th>CTR</th>
							<th>Posizione</th>
							<th>Azioni</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $gsc_opportunities as $opp ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $opp->query ); ?></strong></td>
								<td><?php echo number_format( $opp->impressions ); ?></td>
								<td><?php echo number_format( $opp->clicks ); ?></td>
								<td><?php echo number_format( $opp->ctr * 100, 2 ); ?>%</td>
								<td><?php echo number_format( $opp->position, 1 ); ?></td>
								<td>
									<?php if ( ! $opp->post_id ) : ?>
										<a href="<?php echo admin_url( 'admin.php?page=seo-article-generator-generate&keyword=' . urlencode( $opp->query ) ); ?>"
											class="button button-small button-primary">
											Crea Articolo
										</a>
									<?php else : ?>
										<a href="<?php echo get_edit_post_link( $opp->post_id ); ?>"
											class="button button-small">
											Ottimizza Post
										</a>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<!-- Top Performing Articles -->
	<div class="sag-card">
		<h2>Top 10 Articoli per SEO Score</h2>

		<?php
		$top_articles = $db->get_all( array(
			'limit'   => 10,
			'orderby' => 'seo_score',
			'order'   => 'DESC',
		) );
		?>

		<?php if ( empty( $top_articles ) ) : ?>
			<p><em>Nessun articolo con SEO score.</em></p>
		<?php else : ?>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th>Titolo</th>
						<th>Topic</th>
						<th>Parole</th>
						<th>SEO Score</th>
						<th>Modello</th>
						<th>Data</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $top_articles as $article ) : ?>
						<?php if ( ! $article->seo_score ) continue; ?>
						<?php $post = get_post( $article->post_id ); ?>
						<tr>
							<td>
								<?php if ( $post ) : ?>
									<a href="<?php echo get_edit_post_link( $article->post_id ); ?>" target="_blank">
										<?php echo esc_html( $post->post_title ); ?>
									</a>
								<?php else : ?>
									Post #<?php echo $article->post_id; ?>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $article->topic ); ?></td>
							<td><?php echo number_format( $article->word_count ); ?></td>
							<td>
								<span class="sag-seo-score sag-seo-score-<?php echo $article->seo_score >= 70 ? 'good' : ( $article->seo_score >= 50 ? 'medium' : 'low' ); ?>">
									<?php echo $article->seo_score; ?>/100
								</span>
							</td>
							<td><?php echo esc_html( $article->model ); ?></td>
							<td><?php echo date_i18n( 'j M Y', strtotime( $article->generated_date ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
</div>

<script>
// Passa dati PHP a JavaScript
const articleTrendData = {
	labels: <?php echo wp_json_encode( $article_trend_labels ); ?>,
	counts: <?php echo wp_json_encode( $article_trend_counts ); ?>,
	costs: <?php echo wp_json_encode( $article_trend_costs ); ?>
};

<?php if ( $gsc->is_connected() ) : ?>
const gscData = {
	labels: <?php echo wp_json_encode( $chart_data_30_days['labels'] ); ?>,
	impressions: <?php echo wp_json_encode( $chart_data_30_days['impressions'] ); ?>,
	clicks: <?php echo wp_json_encode( $chart_data_30_days['clicks'] ); ?>,
	ctr: <?php echo wp_json_encode( $chart_data_30_days['ctr'] ); ?>,
	position: <?php echo wp_json_encode( $chart_data_30_days['position'] ); ?>
};
<?php endif; ?>
</script>

<style>
.sag-analytics .sag-stats-grid {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
	gap: 20px;
	margin: 20px 0;
}

.sag-analytics .sag-stats-grid-4 {
	grid-template-columns: repeat(4, 1fr);
}

.sag-analytics .sag-stat-card {
	background: white;
	padding: 20px;
	border-left: 4px solid #2271b1;
	box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.sag-analytics .sag-stat-value {
	font-size: 32px;
	font-weight: bold;
	color: #2271b1;
	margin-bottom: 5px;
}

.sag-analytics .sag-stat-label {
	font-size: 14px;
	color: #666;
	text-transform: uppercase;
	letter-spacing: 0.5px;
}

.sag-analytics .sag-card {
	background: white;
	padding: 20px;
	margin: 20px 0;
	box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.sag-analytics .sag-card h2 {
	margin-top: 0;
	border-bottom: 2px solid #f0f0f0;
	padding-bottom: 10px;
}

.sag-analytics .sag-chart-card {
	/* Rimuovere min-height per evitare espansione infinita */
}

.sag-analytics .sag-chart-wrapper {
	position: relative;
	height: 350px;
	width: 100%;
}

.sag-analytics .sag-charts-grid {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
	gap: 20px;
}

.sag-analytics .sag-roi-grid {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
	gap: 20px;
	margin: 20px 0;
}

.sag-analytics .sag-roi-metric {
	text-align: center;
	padding: 15px;
	background: #f7f7f7;
	border-radius: 5px;
}

.sag-analytics .sag-roi-metric.sag-roi-total {
	background: #2271b1;
	color: white;
	grid-column: span 1;
}

.sag-analytics .sag-roi-metric label {
	display: block;
	font-size: 12px;
	text-transform: uppercase;
	margin-bottom: 10px;
	font-weight: 600;
}

.sag-analytics .sag-roi-value {
	font-size: 24px;
	font-weight: bold;
}

.sag-analytics .sag-roi-value.positive {
	color: #2ecc71;
}

.sag-analytics .sag-roi-value.negative {
	color: #e74c3c;
}

.sag-analytics .sag-seo-score {
	display: inline-block;
	padding: 3px 8px;
	border-radius: 3px;
	font-weight: bold;
	font-size: 12px;
}

.sag-analytics .sag-seo-score-good {
	background: #d4edda;
	color: #155724;
}

.sag-analytics .sag-seo-score-medium {
	background: #fff3cd;
	color: #856404;
}

.sag-analytics .sag-seo-score-low {
	background: #f8d7da;
	color: #721c24;
}

.sag-analytics table th {
	font-weight: 600;
}

.sag-analytics table td {
	vertical-align: middle;
}
</style>
