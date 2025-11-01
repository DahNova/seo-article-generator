<?php
/**
 * Keyword Research Page
 *
 * @package SEO_Article_Generator
 */

// Previeni accesso diretto
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$keyword_research = new SAG_Keyword_Research();
$stats            = $keyword_research->get_stats();

// Gestisci azione ricerca
$search_results = array();
$search_error   = '';

if ( isset( $_POST['sag_research_keyword'] ) && check_admin_referer( 'sag_research_keyword' ) ) {
	$seed_keyword = sanitize_text_field( $_POST['seed_keyword'] );
	$count        = (int) ( $_POST['keyword_count'] ?? 20 );

	if ( ! empty( $seed_keyword ) ) {
		$search_results = $keyword_research->research_keywords( $seed_keyword, array(
			'count' => $count,
		) );

		if ( empty( $search_results ) ) {
			$search_error = 'Nessun risultato. Verifica la configurazione API.';
		}
	}
}

// Ottieni best opportunities
$opportunities = $keyword_research->get_best_opportunities( 10 );

// Ottieni keyword non usate
$unused_keywords = $keyword_research->get_unused_keywords( 50 );
?>

<div class="wrap sag-keyword-research">
	<h1>Keyword Research</h1>

	<!-- Statistiche -->
	<div class="sag-stats-grid">
		<div class="sag-stat-card">
			<div class="sag-stat-value"><?php echo number_format( $stats['total_keywords'] ); ?></div>
			<div class="sag-stat-label">Totale Keyword</div>
		</div>
		<div class="sag-stat-card">
			<div class="sag-stat-value"><?php echo number_format( $stats['unused_keywords'] ); ?></div>
			<div class="sag-stat-label">Non Utilizzate</div>
		</div>
		<div class="sag-stat-card">
			<div class="sag-stat-value"><?php echo number_format( $stats['avg_search_volume'] ); ?></div>
			<div class="sag-stat-label">Volume Medio</div>
		</div>
		<div class="sag-stat-card">
			<div class="sag-stat-value"><?php echo number_format( $stats['avg_difficulty'] ); ?>/100</div>
			<div class="sag-stat-label">Difficoltà Media</div>
		</div>
	</div>

	<!-- Form Ricerca Keyword -->
	<div class="sag-card">
		<h2>Nuova Ricerca Keyword</h2>
		<form method="post" action="">
			<?php wp_nonce_field( 'sag_research_keyword' ); ?>

			<table class="form-table">
				<tr>
					<th scope="row"><label for="seed_keyword">Keyword Principale</label></th>
					<td>
						<input type="text" id="seed_keyword" name="seed_keyword" class="regular-text" required
							placeholder="Es: migliori plugin wordpress" />
						<p class="description">Inserisci una keyword di partenza per generare variazioni e keyword correlate</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="keyword_count">Numero Keyword</label></th>
					<td>
						<input type="number" id="keyword_count" name="keyword_count" value="20" min="5" max="50" />
						<p class="description">Quante keyword generare (5-50)</p>
					</td>
				</tr>
			</table>

			<p class="submit">
				<button type="submit" name="sag_research_keyword" class="button button-primary button-large">
					Avvia Ricerca Keyword
				</button>
			</p>
		</form>

		<?php if ( ! empty( $search_error ) ) : ?>
			<div class="notice notice-error">
				<p><?php echo esc_html( $search_error ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $search_results ) ) : ?>
			<div class="sag-search-results">
				<h3>Risultati Ricerca (<?php echo count( $search_results ); ?> keyword trovate)</h3>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th>Keyword</th>
							<th>Volume</th>
							<th>Difficoltà</th>
							<th>CPC</th>
							<th>Competizione</th>
							<th>Intent</th>
							<th>Tipo</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $search_results as $kw ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $kw['keyword'] ); ?></strong></td>
								<td><?php echo number_format( $kw['search_volume'] ); ?></td>
								<td>
									<span class="sag-difficulty sag-difficulty-<?php echo $kw['difficulty'] < 30 ? 'easy' : ( $kw['difficulty'] < 70 ? 'medium' : 'hard' ); ?>">
										<?php echo $kw['difficulty']; ?>/100
									</span>
								</td>
								<td>€<?php echo number_format( $kw['cpc'], 2 ); ?></td>
								<td><?php echo number_format( $kw['competition'] * 100 ); ?>%</td>
								<td><?php echo esc_html( $kw['search_intent'] ?? 'N/A' ); ?></td>
								<td><?php echo esc_html( $kw['type'] ?? 'N/A' ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p class="description">Tutte le keyword sono state salvate automaticamente nel database.</p>
			</div>
		<?php endif; ?>
	</div>

	<!-- Best Opportunities -->
	<div class="sag-card">
		<h2>Migliori Opportunità</h2>
		<p>Keyword con alto volume di ricerca e bassa difficoltà (alto potenziale di ranking)</p>

		<?php if ( empty( $opportunities ) ) : ?>
			<p><em>Nessuna opportunità trovata. Inizia una ricerca keyword per popolare il database.</em></p>
		<?php else : ?>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th>Keyword</th>
						<th>Volume</th>
						<th>Difficoltà</th>
						<th>CPC</th>
						<th>Score</th>
						<th>Azioni</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $opportunities as $kw ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $kw->keyword ); ?></strong></td>
							<td><?php echo number_format( $kw->search_volume ); ?></td>
							<td>
								<span class="sag-difficulty sag-difficulty-easy">
									<?php echo $kw->difficulty; ?>/100
								</span>
							</td>
							<td>€<?php echo number_format( $kw->cpc, 2 ); ?></td>
							<td>
								<span class="sag-opportunity-score">
									<?php echo number_format( $kw->opportunity_score ?? 0, 1 ); ?>
								</span>
							</td>
							<td>
								<a href="<?php echo admin_url( 'admin.php?page=seo-article-generator-generate&keyword=' . urlencode( $kw->keyword ) ); ?>"
									class="button button-small">
									Genera Articolo
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>

	<!-- Keyword Database -->
	<div class="sag-card">
		<h2>Database Keyword Non Utilizzate</h2>

		<?php if ( empty( $unused_keywords ) ) : ?>
			<p><em>Nessuna keyword disponibile.</em></p>
		<?php else : ?>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th>Keyword</th>
						<th>Volume</th>
						<th>Difficoltà</th>
						<th>CPC</th>
						<th>Data Creazione</th>
						<th>Azioni</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $unused_keywords as $kw ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $kw->keyword ); ?></strong></td>
							<td><?php echo number_format( $kw->search_volume ); ?></td>
							<td>
								<span class="sag-difficulty sag-difficulty-<?php echo $kw->difficulty < 30 ? 'easy' : ( $kw->difficulty < 70 ? 'medium' : 'hard' ); ?>">
									<?php echo $kw->difficulty; ?>/100
								</span>
							</td>
							<td>€<?php echo number_format( $kw->cpc, 2 ); ?></td>
							<td><?php echo date_i18n( 'j M Y', strtotime( $kw->created_date ) ); ?></td>
							<td>
								<a href="<?php echo admin_url( 'admin.php?page=seo-article-generator-generate&keyword=' . urlencode( $kw->keyword ) ); ?>"
									class="button button-small">
									Usa per Articolo
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( count( $unused_keywords ) >= 50 ) : ?>
				<p class="description">Mostrando le prime 50 keyword. Totale non utilizzate: <?php echo number_format( $stats['unused_keywords'] ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>

<style>
.sag-keyword-research .sag-stats-grid {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
	gap: 20px;
	margin: 20px 0;
}

.sag-keyword-research .sag-stat-card {
	background: white;
	padding: 20px;
	border-left: 4px solid #2271b1;
	box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.sag-keyword-research .sag-stat-value {
	font-size: 32px;
	font-weight: bold;
	color: #2271b1;
	margin-bottom: 5px;
}

.sag-keyword-research .sag-stat-label {
	font-size: 14px;
	color: #666;
	text-transform: uppercase;
	letter-spacing: 0.5px;
}

.sag-keyword-research .sag-card {
	background: white;
	padding: 20px;
	margin: 20px 0;
	box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.sag-keyword-research .sag-card h2 {
	margin-top: 0;
	border-bottom: 2px solid #f0f0f0;
	padding-bottom: 10px;
}

.sag-keyword-research .sag-difficulty {
	display: inline-block;
	padding: 3px 8px;
	border-radius: 3px;
	font-weight: bold;
	font-size: 12px;
}

.sag-keyword-research .sag-difficulty-easy {
	background: #d4edda;
	color: #155724;
}

.sag-keyword-research .sag-difficulty-medium {
	background: #fff3cd;
	color: #856404;
}

.sag-keyword-research .sag-difficulty-hard {
	background: #f8d7da;
	color: #721c24;
}

.sag-keyword-research .sag-opportunity-score {
	display: inline-block;
	padding: 5px 10px;
	background: #2271b1;
	color: white;
	border-radius: 3px;
	font-weight: bold;
}

.sag-keyword-research .sag-search-results {
	margin-top: 20px;
	padding-top: 20px;
	border-top: 2px solid #f0f0f0;
}

.sag-keyword-research table th {
	font-weight: 600;
}

.sag-keyword-research table td {
	vertical-align: middle;
}
</style>
