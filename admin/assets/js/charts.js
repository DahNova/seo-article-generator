/**
 * Chart.js Implementation for Analytics Dashboard
 *
 * @package SEO_Article_Generator
 */

(function($) {
	'use strict';

	/**
	 * Inizializza grafici quando il documento è pronto
	 */
	$(document).ready(function() {
		// Verifica se Chart.js è caricato
		if (typeof Chart === 'undefined') {
			console.error('Chart.js non è caricato');
			return;
		}

		// Inizializza grafici
		initArticleTrendChart();
		initGSCPerformanceChart();
	});

	/**
	 * Grafico trend generazione articoli
	 */
	function initArticleTrendChart() {
		const canvas = document.getElementById('articleTrendChart');
		if (!canvas || typeof articleTrendData === 'undefined') {
			return;
		}

		const ctx = canvas.getContext('2d');

		new Chart(ctx, {
			type: 'line',
			data: {
				labels: articleTrendData.labels,
				datasets: [
					{
						label: 'Articoli Generati',
						data: articleTrendData.counts,
						borderColor: '#2271b1',
						backgroundColor: 'rgba(34, 113, 177, 0.1)',
						borderWidth: 2,
						tension: 0.4,
						fill: true,
						yAxisID: 'y'
					},
					{
						label: 'Costo API (€)',
						data: articleTrendData.costs,
						borderColor: '#e74c3c',
						backgroundColor: 'rgba(231, 76, 60, 0.1)',
						borderWidth: 2,
						tension: 0.4,
						fill: true,
						yAxisID: 'y1'
					}
				]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				interaction: {
					mode: 'index',
					intersect: false
				},
				plugins: {
					legend: {
						display: true,
						position: 'top'
					},
					tooltip: {
						backgroundColor: 'rgba(0, 0, 0, 0.8)',
						padding: 12,
						titleFont: {
							size: 14
						},
						bodyFont: {
							size: 13
						},
						callbacks: {
							label: function(context) {
								let label = context.dataset.label || '';
								if (label) {
									label += ': ';
								}
								if (context.datasetIndex === 1) {
									label += '€' + context.parsed.y.toFixed(2);
								} else {
									label += context.parsed.y;
								}
								return label;
							}
						}
					}
				},
				scales: {
					y: {
						type: 'linear',
						display: true,
						position: 'left',
						title: {
							display: true,
							text: 'Numero Articoli'
						},
						beginAtZero: true,
						ticks: {
							stepSize: 1
						}
					},
					y1: {
						type: 'linear',
						display: true,
						position: 'right',
						title: {
							display: true,
							text: 'Costo (€)'
						},
						beginAtZero: true,
						grid: {
							drawOnChartArea: false
						},
						ticks: {
							callback: function(value) {
								return '€' + value.toFixed(2);
							}
						}
					},
					x: {
						grid: {
							display: false
						}
					}
				}
			}
		});
	}

	/**
	 * Grafico performance Google Search Console
	 */
	function initGSCPerformanceChart() {
		const canvas = document.getElementById('gscPerformanceChart');
		if (!canvas || typeof gscData === 'undefined') {
			return;
		}

		const ctx = canvas.getContext('2d');

		new Chart(ctx, {
			type: 'bar',
			data: {
				labels: gscData.labels,
				datasets: [
					{
						label: 'Impressioni',
						data: gscData.impressions,
						backgroundColor: 'rgba(52, 152, 219, 0.6)',
						borderColor: '#3498db',
						borderWidth: 1,
						yAxisID: 'y'
					},
					{
						label: 'Click',
						data: gscData.clicks,
						backgroundColor: 'rgba(46, 204, 113, 0.6)',
						borderColor: '#2ecc71',
						borderWidth: 1,
						yAxisID: 'y'
					},
					{
						label: 'CTR (%)',
						data: gscData.ctr,
						type: 'line',
						borderColor: '#f39c12',
						backgroundColor: 'rgba(243, 156, 18, 0.1)',
						borderWidth: 2,
						tension: 0.4,
						fill: true,
						yAxisID: 'y1'
					}
				]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				interaction: {
					mode: 'index',
					intersect: false
				},
				plugins: {
					legend: {
						display: true,
						position: 'top'
					},
					tooltip: {
						backgroundColor: 'rgba(0, 0, 0, 0.8)',
						padding: 12,
						titleFont: {
							size: 14
						},
						bodyFont: {
							size: 13
						},
						callbacks: {
							label: function(context) {
								let label = context.dataset.label || '';
								if (label) {
									label += ': ';
								}
								if (context.datasetIndex === 2) {
									label += context.parsed.y.toFixed(2) + '%';
								} else {
									label += context.parsed.y.toLocaleString();
								}
								return label;
							}
						}
					}
				},
				scales: {
					y: {
						type: 'linear',
						display: true,
						position: 'left',
						title: {
							display: true,
							text: 'Impressioni / Click'
						},
						beginAtZero: true
					},
					y1: {
						type: 'linear',
						display: true,
						position: 'right',
						title: {
							display: true,
							text: 'CTR (%)'
						},
						beginAtZero: true,
						grid: {
							drawOnChartArea: false
						},
						ticks: {
							callback: function(value) {
								return value.toFixed(1) + '%';
							}
						}
					},
					x: {
						grid: {
							display: false
						}
					}
				}
			}
		});
	}

})(jQuery);
