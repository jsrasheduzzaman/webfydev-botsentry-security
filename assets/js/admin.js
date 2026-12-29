/* global document, window, URLSearchParams */
(function () {
	'use strict';

	var app = document.getElementById('botsentry-app');
	if (!app) {
		return;
	}

	var state = {
		view: 'overview',
		crawlerTab: 'ai',
		loginTab: '2fa',
		trafficTab: 'rate',
		hardeningTab: 'xmlrpc',
		settingsTab: 'general',
		toast: '',
		chartMetric: 'requests',
		chartPeriod: '7'
	};
	var toastTimeout = null;

	if (['#wbss-2fa', '#wbss-custom-url', '#wbss-brute-force', '#wbss-honeypot', '#wbss-sessions'].includes(window.location.hash)) {
		state.view = 'login';
		state.loginTab = window.location.hash.slice(6);
	}

	function escapeHtml(value) {
		return String(value).replace(/[&<>"']/g, function (character) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[character];
		});
	}

	function icon(name) {
		return '<span class="dashicons ' + escapeHtml(name) + '" aria-hidden="true"></span>';
	}

	function toast(message) {
		state.toast = message;
		if (toastTimeout) {
			window.clearTimeout(toastTimeout);
			toastTimeout = null;
		}
		renderToast();
	}

	function renderToast() {
		var oldToast = app.querySelector('.botsentry-toast');
		if (oldToast) {
			oldToast.remove();
		}
		if (!state.toast) {
			return;
		}
		var element = document.createElement('div');
		element.className = 'botsentry-toast';
		element.setAttribute('role', 'status');
		element.textContent = state.toast;
		app.appendChild(element);
		if (!toastTimeout) {
			toastTimeout = window.setTimeout(function () {
				state.toast = '';
				toastTimeout = null;
				renderToast();
			}, 4000);
		}
	}

	function statusBadge(label) {
		var css = 'neutral';
		if (label === 'Allowed' || label === 'Allow' || label === 'Enabled' || label === 'Protecting') css = 'green';
		if (label === 'Blocked' || label === 'Block' || label === 'Needs attention') css = 'red';
		if (label === 'Monitored' || label === 'Monitor' || label === 'Demo' || label === 'Monitoring') css = 'amber';
		return '<span class="bs-badge bs-badge-' + css + '">' + escapeHtml(label) + '</span>';
	}

	function shell() {
		return '' +
			'<div class="bs-topbar">' +
				'<div class="bs-brand">' +
					'<span class="bs-brand-mark">' + icon('dashicons-shield-alt') + '</span>' +
					'<span><strong>BotSentry</strong><small>SECURITY</small></span>' +
					'<span class="bs-version">v' + escapeHtml(app.dataset.version) + '</span>' +
				'</div>' +
				'<div class="bs-topbar-right"><span class="bs-admin-label">Free Edition</span></div>' +
			'</div>' +
			'<div class="bs-layout">' +
				'<aside class="bs-sidebar" aria-label="BotSentry navigation">' +
					'<div class="bs-nav-group"><div class="bs-nav-label">WORKSPACE</div>' +
						navItem('overview', 'dashicons-dashboard', 'Overview') + '</div>' +
					'<div class="bs-nav-group"><div class="bs-nav-label">PROTECTION</div>' +
						navItem('crawlers', 'dashicons-search', 'Crawler Management') +
						navItem('firewall', 'dashicons-shield', 'Firewall') +
						navItem('login', 'dashicons-lock', 'Login Security') +
						navItem('traffic', 'dashicons-performance', 'Traffic Control') +
						navItem('malware', 'dashicons-shield-alt', 'Malware Scanner') +
						navItem('hardening', 'dashicons-admin-tools', 'WordPress Hardening') + '</div>' +
					'<div class="bs-nav-group"><div class="bs-nav-label">MONITORING</div>' +
						navItem('activity', 'dashicons-list-view', 'Activity') + '</div>' +
					'<div class="bs-nav-group"><div class="bs-nav-label">PREFERENCES</div>' +
						navItem('settings', 'dashicons-admin-settings', 'Settings') + '</div>' +
				'</aside>' +
				'<main class="bs-main" id="bs-main-content" tabindex="-1"></main>' +
			'</div>';
	}
	function navItem(view, dashicon, label, badge, extraClass) {
		return '<button type="button" class="bs-nav-item ' + (state.view === view ? 'is-active ' : '') + (extraClass || '') + '" data-view="' + view + '"' + (state.view === view ? ' aria-current="page"' : '') + '>' + icon(dashicon) + '<span class="bs-nav-text">' + label + '</span>' + (badge ? '<span class="bs-nav-badge">' + badge + '</span>' : '') + (state.view === view ? '<span class="bs-nav-active-dot"></span>' : '') + '</button>';
	}
	function pageHeader(eyebrow, title, description, action) {
		return '<div class="bs-page-header"><div><div class="bs-eyebrow">' + escapeHtml(eyebrow) + '</div><h1>' + escapeHtml(title) + '</h1><p>' + escapeHtml(description) + '</p></div>' + (action || '') + '</div>';
	}

	function sectionTitle(title, description, right) {
		return '<div class="bs-section-title"><div><h2>' + escapeHtml(title) + '</h2>' + (description ? '<p>' + escapeHtml(description) + '</p>' : '') + '</div>' + (right || '') + '</div>';
	}

	function metricCard(label, value, note, iconName, tone) {
		return '<div class="bs-metric-card"><div class="bs-metric-top"><span>' + escapeHtml(label) + '</span><span class="bs-metric-icon ' + (tone || '') + '">' + icon(iconName) + '</span></div><strong>' + escapeHtml(value) + '</strong><small>' + escapeHtml(note) + '</small></div>';
	}

	var bandwidthPerBlockedRequestMb = 0.35;
	var crawlerBreakdown = [
		{ label: 'AI & data crawlers', share: 67, color: '#376fe2' },
		{ label: 'Search & SEO tools', share: 17, color: '#18a58a' },
		{ label: 'Social previews', share: 10, color: '#e6a23c' },
		{ label: 'Other automated traffic', share: 6, color: '#9a83d7' }
	];
	var wbssReport;
	var wbssLoading = false;
	var wbssError = false;

	async function wbssLoadOverview() {
		if (wbssLoading) return;
		wbssError = false;
		wbssLoading = true;
		try {
			var body = new URLSearchParams({ action: 'wbss_overview', nonce: window.wbssOverview.nonce });
			var response = await window.fetch(window.ajaxurl, { method: 'POST', body: body });
			var result = await response.json();
			if (!response.ok || !result.success || !result.data.protection) throw new Error();
			wbssReport = result.data;
		} catch (error) {
			wbssError = true;
		} finally {
			wbssLoading = false;
			if (state.view === 'overview') render();
		}
	}

	function wbssLiveSeries() {
		var days = wbssReport.days.slice(-Number(state.chartPeriod));
		var requests = days.map(function (day) { return day.blocked; });
		var total = sumValues(requests);
		var sources = new Map();
		var groups = crawlerBreakdown.map(function (item, index) {
			var count = sumValues(days.map(function (day) { return day.groups[index]; }));
			return { label: index === 3 ? 'Other blocked traffic' : item.label, color: item.color, count: count, share: total ? count * 100 / total : 0 };
		});
		days.forEach(function (day) {
			day.sources.forEach(function (item) {
				var row = sources.get(item.name) || { name: item.name, note: groups[item.group].label, count: 0 };
				row.count += item.hits;
				row.share = row.count * 100 / total;
				sources.set(item.name, row);
			});
		});
		return {
			days: days.length,
			checked: sumValues(days.map(function (day) { return day.checked; })),
			monitored: sumValues(days.map(function (day) { return day.monitored; })),
			labels: days.map(function (day) { return day.label; }),
			requests: requests,
			bandwidth: requests.map(function (count) { return count * bandwidthPerBlockedRequestMb; }),
			groups: groups,
			top: Array.from(sources.values()).sort(function (a, b) { return b.count - a.count || a.name.localeCompare(b.name); }).slice(0, 5)
		};
	}

	function sumValues(values) {
		return values.reduce(function (total, value) { return total + value; }, 0);
	}

	function formatBandwidth(mb) {
		if (mb >= 1024) return (mb / 1024).toFixed(2) + ' GB';
		return mb.toFixed(1) + ' MB';
	}

	function lineChartSvg(values, labels, metric) {
		var width = 760;
		var height = 258;
		var left = 54;
		var right = 18;
		var top = 18;
		var bottom = 42;
		var chartWidth = width - left - right;
		var chartHeight = height - top - bottom;
		var maxValue = Math.max.apply(null, values);
		var step = Math.max(1, Math.ceil(maxValue / 4));
		var maxY = step * 4;
		var points = values.map(function (value, index) {
			return {
				x: left + (values.length === 1 ? chartWidth / 2 : (index / (values.length - 1)) * chartWidth),
				y: top + chartHeight - (value / maxY) * chartHeight,
				value: value,
				label: labels[index]
			};
		});
		var linePath = points.map(function (point, index) {
			return (index === 0 ? 'M ' : ' L ') + point.x.toFixed(1) + ' ' + point.y.toFixed(1);
		}).join('');
		var areaPath = linePath + ' L ' + points[points.length - 1].x.toFixed(1) + ' ' + (top + chartHeight) + ' L ' + points[0].x.toFixed(1) + ' ' + (top + chartHeight) + ' Z';
		var grid = '';
		for (var tick = 0; tick <= 4; tick++) {
			var y = top + (chartHeight / 4) * tick;
			var tickValue = maxY - step * tick;
			grid += '<line class="bs-chart-gridline" x1="' + left + '" y1="' + y.toFixed(1) + '" x2="' + (width - right) + '" y2="' + y.toFixed(1) + '"></line>';
			grid += '<text class="bs-chart-axis-label" x="' + (left - 11) + '" y="' + (y + 3).toFixed(1) + '" text-anchor="end">' + (metric === 'bandwidth' ? tickValue.toFixed(0) : tickValue) + '</text>';
		}
		var labelIndexes = [];
		var labelCount = Math.min(7, labels.length);
		for (var labelIndex = 0; labelIndex < labelCount; labelIndex++) {
			labelIndexes.push(Math.round(labelIndex * (labels.length - 1) / Math.max(1, labelCount - 1)));
		}
		var xLabels = labelIndexes.map(function (index) {
			var point = points[index];
			return '<text class="bs-chart-axis-label bs-chart-x-label" x="' + point.x.toFixed(1) + '" y="' + (height - 13) + '" text-anchor="middle">' + escapeHtml(labels[index]) + '</text>';
		}).join('');
		var dots = points.map(function (point, index) {
			return '<circle class="bs-chart-point" cx="' + point.x.toFixed(1) + '" cy="' + point.y.toFixed(1) + '" r="3.5"><title>' + escapeHtml(point.label) + ': ' + (metric === 'bandwidth' ? point.value.toFixed(1) : point.value) + (metric === 'bandwidth' ? ' MB estimated' : ' blocked requests') + '</title></circle>';
		}).join('');
		var metricLabel = metric === 'bandwidth' ? 'estimated bandwidth saved in megabytes' : 'blocked requests';
		return '<svg class="bs-line-chart" viewBox="0 0 ' + width + ' ' + height + '" role="img" aria-label="Trend chart showing ' + metricLabel + '">' +
			'<defs><linearGradient id="bs-chart-area-fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#3c73e4" stop-opacity=".20"></stop><stop offset="100%" stop-color="#3c73e4" stop-opacity=".015"></stop></linearGradient></defs>' +
			grid + '<path class="bs-chart-area" d="' + areaPath + '"></path><path class="bs-chart-line" d="' + linePath + '"></path>' + dots + xLabels + '</svg>';
	}

	function donutChartSvg(total, groups) {
		var radius = 69;
		var circumference = 2 * Math.PI * radius;
		var offset = 0;
		var segments = groups.map(function (item) {
			var length = circumference * item.share / 100;
			var visibleLength = Math.max(0, length - 3);
			var segment = '<circle cx="110" cy="110" r="' + radius + '" fill="none" stroke="' + item.color + '" stroke-width="19" stroke-linecap="butt" stroke-dasharray="' + visibleLength.toFixed(2) + ' ' + (circumference - visibleLength).toFixed(2) + '" stroke-dashoffset="' + (-offset).toFixed(2) + '"></circle>';
			offset += length;
			return segment;
		}).join('');
		return '<svg class="bs-donut-chart" viewBox="0 0 220 220" role="img" aria-label="Crawler activity breakdown for ' + total + ' blocked requests"><circle cx="110" cy="110" r="' + radius + '" fill="none" stroke="#edf1f6" stroke-width="19"></circle><g transform="rotate(-90 110 110)">' + segments + '</g><text x="110" y="103" class="bs-donut-total" text-anchor="middle">' + total.toLocaleString('en-US') + '</text><text x="110" y="124" class="bs-donut-caption" text-anchor="middle">blocked</text></svg>';
	}

	function dashboardSummary(series) {
		var totalBlocked = sumValues(series.requests);
		var totalBandwidth = sumValues(series.bandwidth);
		var peak = Math.max.apply(null, series.requests);
		var peakIndex = series.requests.indexOf(peak);
		return '<div class="bs-chart-summary">' +
			'<div><span>Period total</span><strong>' + totalBlocked.toLocaleString('en-US') + ' blocks</strong></div>' +
			'<div><span>Daily average</span><strong>' + (totalBlocked / series.days).toFixed(1) + ' blocks</strong></div>' +
			'<div><span>Bandwidth saved</span><strong>' + formatBandwidth(totalBandwidth) + '</strong></div>' +
			'<div><span>Peak activity</span><strong>' + peak + ' · ' + escapeHtml(series.labels[peakIndex]) + '</strong></div>' +
			'</div>';
	}

	function dashboardDonutPanel(totalBlocked, groups) {
		var legend = groups.map(function (item) {
			var count = item.count;
			return '<div class="bs-donut-legend-row"><span class="bs-donut-legend-dot" style="--legend-color:' + item.color + '"></span><span>' + escapeHtml(item.label) + '</span><strong>' + count.toLocaleString('en-US') + '</strong><small>' + Math.round(item.share) + '%</small></div>';
		}).join('');
		return '<section class="bs-panel bs-donut-panel"><div class="bs-section-title"><div><h2>Traffic breakdown</h2><p>Blocked traffic by category</p></div><span class="bs-mini-tag">BLOCKED</span></div><div class="bs-donut-wrap">' + donutChartSvg(totalBlocked, groups) + '</div><div class="bs-donut-legend">' + legend + '</div></section>';
	}

	function topScrapersPanel(totalBlocked, series) {
		var rows = series.top.map(function (item) {
			var count = item.count;
			return '<div class="bs-leaderboard-row"><div class="bs-leaderboard-top"><span><strong>' + escapeHtml(item.name) + '</strong><small>' + escapeHtml(item.note) + '</small></span><b>' + count + '<small> blocks</small></b></div><div class="bs-progress-track"><span style="width:' + item.share + '%"></span></div></div>';
		}).join('');
		return '<section class="bs-panel"><div class="bs-section-title"><div><h2>Top scrapers</h2><p>Most frequently blocked crawlers</p></div><span class="bs-mini-tag">TOP 5</span></div><div class="bs-leaderboard">' + (rows || '<p>No crawler blocks in this period.</p>') + '</div></section>';
	}

	function bandwidthReportPanel(series) {
		var totalBlocked = sumValues(series.requests);
		var totalBandwidth = sumValues(series.bandwidth);
		var rows = series.top.map(function (item) {
			var requests = item.count;
			var saved = requests * bandwidthPerBlockedRequestMb;
			return '<tr><td><strong>' + escapeHtml(item.name) + '</strong></td><td>' + requests.toLocaleString('en-US') + '</td><td><strong>' + formatBandwidth(saved) + '</strong></td></tr>';
		}).join('');
		return '<section class="bs-panel bs-bandwidth-report"><div class="bs-section-title"><div><h2>Bandwidth saved report</h2><p>Estimated bandwidth avoided by blocked requests</p></div><span class="bs-badge bs-badge-green">ESTIMATED</span></div>' +
			'<div class="bs-bandwidth-highlight"><div><span>Estimated total saved</span><strong>' + formatBandwidth(totalBandwidth) + '</strong><small>Last ' + series.days + ' days</small></div><div class="bs-bandwidth-mini-metric"><span>Blocked requests</span><strong>' + totalBlocked.toLocaleString('en-US') + '</strong></div><div class="bs-bandwidth-mini-metric"><span>Assumed response size</span><strong>350 KB</strong></div></div>' +
			'<div class="bs-report-table-wrap"><table class="bs-report-table"><thead><tr><th>CRAWLER</th><th>BLOCKED</th><th>EST. SAVED</th></tr></thead><tbody>' + (rows || '<tr><td colspan="3">No crawler blocks in this period.</td></tr>') + '</tbody></table></div>' +
			'<div class="bs-estimate-note">' + icon('dashicons-info-outline') + '<span>Estimate only. Totals include all blocks and rate limits. The table lists the five most blocked crawlers.</span></div>' +
			'<div class="bs-report-actions"><button type="button" class="bs-outline-button" data-wbss-export>Export bandwidth report</button><span>Daily totals for this period (CSV)</span></div></section>';
	}

	function interceptedThreatsPanel() {
		var rows = wbssReport.events.map(function (item) {
			return '<div class="bs-threat-row"><span class="bs-threat-icon">' + icon('dashicons-shield') + '</span><div class="bs-threat-main"><strong>' + escapeHtml(item.name) + '</strong><small>' + escapeHtml(item.path) + '</small></div><div class="bs-threat-meta"><span>' + escapeHtml(item.time) + '</span><small>' + escapeHtml(item.reason) + '</small></div></div>';
		}).join('');
		return '<section class="bs-panel"><div class="bs-section-title"><div><h2>Intercepted threats feed</h2><p>Latest blocks and rate limits</p></div><span class="bs-badge bs-badge-amber">' + escapeHtml(wbssReport.hours ? wbssReport.hours + 'h' : 'Until cleared') + '</span></div><div class="bs-threat-feed">' + (rows || '<p>No recent blocks recorded.</p>') + '</div><div class="bs-panel-footer-note">Latest five retained events · see Activity for details.</div></section>';
	}

	function wbssStatus(series) {
		var protection = wbssReport.protection;
		var note = series ? series.monitored.toLocaleString('en-US') + ' monitored · Daily totals retained for ' + wbssReport.days.length + ' days. Activity details: ' + (wbssReport.hours ? wbssReport.hours + 'h' : 'until cleared') + '.' : 'Logging is disabled. Enable logging in Settings → Privacy & Logs to collect statistics.';
		return '<div class="bs-protection-status"><div class="bs-status-icon">' + icon('dashicons-shield-alt') + '</div><div class="bs-status-copy"><strong>Request protection</strong><span>' + escapeHtml(note) + '</span></div><div class="bs-status-right">' + statusBadge(protection.status) + '<small>Updated ' + escapeHtml(wbssReport.updated) + '</small></div></div>';
	}

	function wbssChecklist(p) {
		return checkItem('AI Crawler Rules', p.ai + ' active policies', p.ai) +
			checkItem('Search Engine Rules', p.search + ' active policies', p.search) +
			checkItem('Firewall & Login Security', p.firewall + ' firewall rules · Login guards ' + (p.login ? 'on' : 'off'), p.firewall || p.login) +
			checkItem('Traffic Control & IPs', 'Rate limiting ' + (p.rate ? 'on' : 'off') + ' · ' + p.ips + ' IP blocks', p.rate || p.ips) +
			checkItem('Malware Scanner', p.scan ? 'Last finished ' + p.scan : 'No completed scan recorded', p.scan, 'Manual');
	}

	function wbssExport() {
		var series = wbssLiveSeries();
		var rows = ['Day,Checked,Monitored,Blocked,Estimated saved KB'];
		wbssReport.days.slice(-series.days).forEach(function (day) {
			rows.push([day.label, day.checked, day.monitored, day.blocked, day.blocked * 350].join(','));
		});
		var link = document.createElement('a');
		link.href = URL.createObjectURL(new Blob([rows.join('\r\n')], { type: 'text/csv;charset=utf-8' }));
		link.download = 'botsentry-bandwidth-' + series.days + 'd.csv';
		link.click();
		window.setTimeout(function () { URL.revokeObjectURL(link.href); }, 1000);
	}

	function overviewView() {
		var header = pageHeader('OVERVIEW', 'Your website at a glance', 'Understand crawler activity, blocked traffic and estimated bandwidth savings.', '<button type="button" class="button button-primary bs-wp-button" data-view="crawlers">' + icon('dashicons-shield') + ' Review crawler rules</button>');
		if (!wbssReport) {
			if (!wbssError && !wbssLoading) wbssLoadOverview();
			return header + '<section class="bs-panel" role="status">' + (wbssError ? 'Overview unavailable. <button type="button" class="bs-outline-button" data-view="overview">Retry</button>' : 'Loading Overview…') + '</section>';
		}
		if (!wbssReport.logging) {
			return header + wbssStatus(null) + '<section class="bs-panel"><h2>Statistics unavailable</h2>' + wbssChecklist(wbssReport.protection) + '</section>';
		}
		if (Number(state.chartPeriod) > wbssReport.days.length) state.chartPeriod = String(Math.max(1, wbssReport.days.length));
		var series = wbssLiveSeries();
		var totalBlocked = sumValues(series.requests);
		var totalBandwidth = sumValues(series.bandwidth);
		var values = state.chartMetric === 'bandwidth' ? series.bandwidth : series.requests;
		var chartTitle = state.chartMetric === 'bandwidth' ? 'Estimated bandwidth saved' : 'Blocked requests trend';
		var chartUnit = state.chartMetric === 'bandwidth' ? 'MB saved' : 'requests blocked';
		var metricButtons = '<div class="bs-chart-metric-switch" role="group" aria-label="Chart metric">' +
			'<button type="button" data-chart-metric="requests" class="' + (state.chartMetric === 'requests' ? 'is-active' : '') + '" aria-pressed="' + (state.chartMetric === 'requests' ? 'true' : 'false') + '">Blocked requests</button>' +
			'<button type="button" data-chart-metric="bandwidth" class="' + (state.chartMetric === 'bandwidth' ? 'is-active' : '') + '" aria-pressed="' + (state.chartMetric === 'bandwidth' ? 'true' : 'false') + '">Bandwidth saved</button></div>';
		var periods = ['7', '14', '30'].map(function (period) {
			var disabled = Number(period) > wbssReport.days.length ? 'disabled title="Increase aggregate retention in Privacy & Logs" ' : '';
			return '<button type="button" data-chart-period="' + period + '" ' + disabled + 'class="' + (state.chartPeriod === period ? 'is-active' : '') + '" aria-pressed="' + (state.chartPeriod === period ? 'true' : 'false') + '">' + period + ' days</button>';
		}).join('');
		return header +
			wbssStatus(series) +
			'<div class="bs-metrics-grid bs-dashboard-kpis">' +
				metricCard('Requests checked', series.checked.toLocaleString('en-US'), 'Last ' + series.days + ' days', 'dashicons-chart-area', 'blue') +
				metricCard('Requests blocked', totalBlocked.toLocaleString('en-US'), 'Includes rate limits', 'dashicons-shield', 'red') +
				metricCard('Estimated bandwidth saved', formatBandwidth(totalBandwidth), 'Estimate · selected period', 'dashicons-download', 'green') +
				metricCard('Blocked today', series.requests[series.days - 1].toLocaleString('en-US'), 'Site time', 'dashicons-calendar-alt', 'amber') +
				metricCard('Active AI policies', String(wbssReport.protection.ai), 'Enabled provider rules', 'dashicons-admin-tools', 'blue') +
				metricCard('Top scraper', series.top.length ? series.top[0].name : '—', 'Most blocked crawler', 'dashicons-visibility', 'amber') +
			'</div>' +
			'<div class="bs-dashboard-chart-layout">' +
				'<section class="bs-panel bs-trend-panel"><div class="bs-chart-panel-header"><div><div class="bs-section-title"><div><h2>' + chartTitle + '</h2><p>Daily activity · ' + state.chartPeriod + '-day view · ' + chartUnit + '</p></div><span class="bs-mini-tag">LOCAL</span></div></div><div class="bs-chart-controls">' + metricButtons + '<div class="bs-chart-period-switch" role="group" aria-label="Chart period">' + periods + '</div></div></div>' +
					'<div class="bs-chart-plot">' + lineChartSvg(values, series.labels, state.chartMetric) + '</div>' + dashboardSummary(series) +
				'</section>' + dashboardDonutPanel(totalBlocked, series.groups) +
			'</div>' +
			'<div class="bs-dashboard-lower-grid">' + bandwidthReportPanel(series) + topScrapersPanel(totalBlocked, series) + '</div>' +
			'<div class="bs-dashboard-lower-grid bs-dashboard-feed-grid">' + interceptedThreatsPanel() +
				'<section class="bs-panel"><div class="bs-section-title"><div><h2>Protection checklist</h2><p>Current module settings</p></div><span class="bs-mini-tag">FREE</span></div>' +
					wbssChecklist(wbssReport.protection) +
					'<button type="button" class="bs-outline-button bs-full-button" data-view="activity">View activity log</button>' +
				'</section>' +
			'</div>' +
			'<div class="bs-tip"><span>' + icon('dashicons-lightbulb') + '</span><div><strong>How bandwidth savings are estimated</strong><p>Each blocked or rate-limited request counts as 350 KB (0.35 MB) of estimated savings, not measured transfer. Charts include only recorded traffic.</p></div></div>';
	}

	function checkItem(title, description, stateName, badge) {
		stateName = stateName ? 'done' : 'off';
		var mark = stateName === 'done' ? 'dashicons-yes' : 'dashicons-minus';
		return '<div class="bs-check-item"><span class="bs-check-icon ' + stateName + '">' + icon(mark) + '</span><div><strong>' + escapeHtml(title) + '</strong><small>' + escapeHtml(description) + '</small></div>' + statusBadge(badge || (stateName === 'done' ? 'Enabled' : 'Off')) + '</div>';
	}

	function moduleLayout(tabs, current, dataName, ariaLabel, content) {
		var icons = {
			ai: 'superhero-alt', search: 'search', custom: 'admin-generic', robots: 'media-text',
			'2fa': 'shield-alt', 'custom-url': 'admin-links', 'brute-force': 'lock', honeypot: 'hidden', sessions: 'desktop',
			xmlrpc: 'rss', headers: 'editor-code', editor: 'edit', rate: 'performance', ips: 'networking',
			general: 'admin-settings', privacy: 'privacy', advanced: 'admin-generic', tools: 'admin-tools'
		};
		var tabMarkup = tabs.map(function (tab) {
			var active = current === tab[0];
			return '<button type="button" class="bs-settings-tab' + (active ? ' is-active' : '') + '" data-' + dataName + '="' + tab[0] + '"' + (active ? ' aria-current="page"' : '') + '>' + icon('dashicons-' + icons[tab[0]]) + '<span>' + escapeHtml(tab[1]) + '</span></button>';
		}).join('');
		return '<div class="bs-settings-layout bs-module-layout"><nav class="bs-settings-nav" aria-label="' + escapeHtml(ariaLabel) + '">' + tabMarkup + '</nav><div class="bs-settings-content">' + content + '</div></div>';
	}

	function aiCrawlerRulesLiveView() {
		// The live, server-rendered AI Crawler Rules form is printed by
		// PHP inside #wbss-ai-crawler-template on this dashboard screen
		// and cloned into this position by
		// window.wbssMountAiCrawlerRules (wbss-ai-crawler-rules.js).
		return '<div id="bs-ai-crawler-live"></div>' +
			'<div class="bs-tip bs-tip-compact"><span>' + icon('dashicons-shield-alt') + '</span><div><strong>Protect legitimate search traffic</strong><p>Core search engines stay allowed by default. Review the impact before blocking regional search, social preview or SEO crawlers.</p></div></div>';
	}

	function searchEngineRulesLiveView() {
		// The live, server-rendered Search Engine Rules form is printed by
		// PHP inside #wbss-search-engine-template on this dashboard screen
		// and cloned into this position by
		// window.wbssMountSearchEngineRules (wbss-search-engine-rules.js).
		return '<div id="bs-search-engine-live"></div>' +
			'<div class="bs-tip bs-tip-compact"><span>' + icon('dashicons-shield-alt') + '</span><div><strong>Core search engines stay protected</strong><p>Googlebot, Bingbot and Yahoo Slurp are always allowed and can never be blocked from this panel.</p></div></div>';
	}

	function crawlerManagementView() {
		var tabs = [['ai', 'AI Crawler Rules'], ['search', 'Search Engine Rules'], ['custom', 'Custom User-Agent'], ['robots', 'robots.txt']];
		var content = state.crawlerTab === 'ai' ? aiCrawlerRulesLiveView() : state.crawlerTab === 'search' ? searchEngineRulesLiveView() : state.crawlerTab === 'custom' ? customUserAgentView() : crawlerSettings();
		return pageHeader('PROTECTION', 'Crawler Management', 'Manage AI crawlers, search engines, custom User-Agent rules and robots.txt.') + moduleLayout(tabs, state.crawlerTab, 'crawler-tab', 'Crawler management sections', content);
	}

	function customUserAgentView() {
		// Live server-rendered form + preview box (#wbss-custom-user-agent-template)
		// is cloned into this position by
		// window.wbssMountCustomUserAgentRules (wbss-custom-user-agent-rules.js).
		return '<div id="bs-custom-ua-live"></div>' +
			'<div class="bs-panel bs-panel-spaced">' + sectionTitle('Rule safety checklist', 'How BotSentry validates custom entries.') +
			customSafetyItem('signature', 'Validate the signature', 'Checks length and broad generic prefixes.') +
			customSafetyItem('preview', 'Preview matching requests', 'Shows possible catalogue and enabled-rule overlaps.') +
			customSafetyItem('protected', 'Protect verified search crawlers', 'Custom rules cannot override protected core crawler safeguards.') +
			customSafetyItem('block', 'Confirm blocking actions', 'Block rules require confirmation before they are saved.') + '</div>';
	}

	function customSafetyItem(key, title, description) {
		return '<div class="bs-check-item" data-wbss-safety-check="' + escapeHtml(key) + '">' +
			'<span class="bs-check-icon demo"><span class="dashicons dashicons-minus" aria-hidden="true"></span></span>' +
			'<div><strong>' + escapeHtml(title) + '</strong><small data-wbss-safety-detail aria-live="polite">' + escapeHtml(description) + '</small></div>' +
			'<span class="bs-badge bs-badge-neutral">Waiting for input</span></div>';
	}
	function firewallView() {
		return document.getElementById('wbss-firewall-template').innerHTML;
	}

	app.addEventListener('submit', async function (event) {
		const form = event.target;
		if (!form.matches('form.wbss-firewall')) return;
		event.preventDefault();
		const button = form.querySelector('button[type="submit"]');
		if (button.disabled) return;
		if (form.elements.enabled.checked && form.querySelector('option[value="block"]:checked') && !window.confirm(form.dataset.confirm)) return;
		const status = form.querySelector('[role="status"]');
		const body = new FormData(form);
		button.disabled = true;
		status.textContent = '';
		try {
			const response = await fetch(window.ajaxurl, { method: 'POST', credentials: 'same-origin', body });
			const json = await response.json();
			if (!response.ok || !json.success) throw new Error();
			const saved = document.getElementById('wbss-firewall-template').content.querySelector('form');
			saved.elements.enabled.defaultChecked = body.has('enabled');
			saved.querySelectorAll('select').forEach(function (select) {
				Array.from(select.options).forEach(function (option) {
					option.defaultSelected = option.value === body.get(select.name);
				});
			});
			status.textContent = json.data;
		} catch (error) {
			status.textContent = form.dataset.error;
		} finally {
			button.disabled = false;
		}
	});

	function loginSecurityView() {
		var tabs = [['2fa', 'Two-Factor Authentication'], ['custom-url', 'Custom Login URL'], ['brute-force', 'Brute Force Protection'], ['honeypot', 'Login Honeypot'], ['sessions', 'Session Management']];
		var content = document.getElementById('wbss-login-' + state.loginTab).innerHTML;
		return pageHeader('PROTECTION', 'Login Security', 'Protect WordPress accounts with stronger sign-in controls and safe recovery options.') +
			moduleLayout(tabs, state.loginTab, 'login-tab', 'Login security sections', content);
	}

	function hardeningView() {
		var tabs = [['xmlrpc', 'XML-RPC & Pingbacks'], ['headers', 'Security Headers'], ['editor', 'File Editor']];
		var content = state.hardeningTab === 'xmlrpc' ? xmlrpcHardeningView() : state.hardeningTab === 'headers' ? securityHeadersView() : fileEditorView();
		return pageHeader('PROTECTION', 'WordPress Hardening', 'Review optional, reversible hardening controls for your WordPress installation.') +
			'<div class="bs-info-note bs-info-note-inset"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><span>Hardening controls are compatibility-aware, opt-in and reversible. Each control explains possible plugin, hosting and integration conflicts before you apply changes.</span></div>' +
			moduleLayout(tabs, state.hardeningTab, 'hardening-tab', 'WordPress hardening sections', content);
	}

	function xmlrpcHardeningView() {
		return '<div id="bs-hardening-xmlrpc-live"></div>';
	}

	function securityHeadersView() {
		return '<div id="bs-hardening-headers-live"></div>';
	}

	function fileEditorView() {
		return '<div id="bs-hardening-file-editor-live"></div>';
	}
	function trafficControlView() {
		var tabs = [['rate', 'Rate Limiting'], ['ips', 'IP Management']];
		var content = state.trafficTab === 'rate' ? rateLimitingView() : ipManagementView();
		return pageHeader('PROTECTION', 'Traffic Control', 'Manage request-rate protection and manual IP allow/block rules.') +
			moduleLayout(tabs, state.trafficTab, 'traffic-tab', 'Traffic control sections', content);
	}

	function rateLimitingView() {
		return '<div id="bs-rate-limit-live"></div>';
	}

	function ipManagementView() {
		return '<div id="bs-ip-management-live"></div>';
	}
	function malwareView() {
		// The live scanner fragment is rendered by PHP into
		// #wbss-malware-scanner-template and cloned into this holder
		// by window.wbssMountMalwareScanner() when this view opens.
		return '<div id="bs-malware-scanner-live"></div>';
	}

	function settingsView() {
		var tabs = [['general', 'General'], ['privacy', 'Privacy & Logs'], ['advanced', 'Advanced'], ['tools', 'Tools']];
		var content = state.settingsTab === 'general' ? generalSettings() : state.settingsTab === 'privacy' ? privacySettings() : state.settingsTab === 'advanced' ? advancedSettings() : toolsSettings();
		return pageHeader('PREFERENCES', 'Settings', 'Manage logging, privacy, compatibility checks and configuration backups.') +
			moduleLayout(tabs, state.settingsTab, 'settings-tab', 'Settings sections', content);
	}

	function generalSettings() {
		// The live, persisted General settings form is printed by PHP
		// inside #wbss-settings-general-template on this dashboard
		// screen and cloned into this exact position by
		// window.wbssMountSettings (wbss-settings.js).
		return '<div id="bs-settings-general-live"></div>';
	}

	function privacySettings() {
		// The live, persisted Privacy & Logs form is printed by PHP
		// inside #wbss-settings-privacy-template on this dashboard
		// screen and cloned into this exact position by
		// window.wbssMountSettings (wbss-settings.js).
		return '<div id="bs-settings-privacy-live"></div>';
	}

	function crawlerSettings() {
		return '<div id="bs-robots-txt-live"></div>';
	}

	function advancedSettings() {
		return '<div id="bs-settings-advanced-live"></div>';
	}

	function toolsSettings() {
		return '<div id="bs-settings-tools-live"></div>';
	}

	var wbssPanels = new Map();

	function render() {
		var previous = app.querySelector('.bs-settings-content > [id$="-live"]');
		if (previous && previous.children.length && previous.closest('[data-wbss-view="traffic"], [data-wbss-view="hardening"], [data-wbss-view="crawlers"]') && previous.id !== 'bs-robots-txt-live') {
			wbssPanels.set(previous.id, previous);
		}
		app.innerHTML = shell();
		var main = app.querySelector('#bs-main-content');
		main.dataset.wbssView = state.view;
		if (state.view === 'overview') main.innerHTML = overviewView();
		if (state.view === 'crawlers') main.innerHTML = crawlerManagementView();
		if (state.view === 'firewall') main.innerHTML = pageHeader('PROTECTION', 'Firewall', 'Monitor or block suspicious requests that reach WordPress.') + firewallView();
		if (state.view === 'login') main.innerHTML = loginSecurityView();
		if (state.view === 'traffic') main.innerHTML = trafficControlView();
		if (state.view === 'malware') main.innerHTML = pageHeader('PROTECTION', 'Malware Scanner', 'Run a manual, batched, non-destructive scan of core files and PHP files in the configured content directory.') + malwareView();
		if (state.view === 'hardening') main.innerHTML = hardeningView();
		if (state.view === 'activity') {
			main.innerHTML = '<div id="wbss-activity"></div>';
			window.wbssMountActivity();
		}
		if (state.view === 'settings') main.innerHTML = settingsView();
		var holder = main.querySelector('.bs-settings-content > [id$="-live"]');
		if (holder && wbssPanels.has(holder.id)) {
			holder.replaceWith(wbssPanels.get(holder.id));
			wbssPanels.delete(holder.id);
		}
		if (state.view === 'crawlers' && state.crawlerTab === 'ai' && window.wbssMountAiCrawlerRules) {
			window.wbssMountAiCrawlerRules();
		}
		if (state.view === 'crawlers' && state.crawlerTab === 'search' && window.wbssMountSearchEngineRules) {
			window.wbssMountSearchEngineRules();
		}
		if (state.view === 'crawlers' && state.crawlerTab === 'custom' && window.wbssMountCustomUserAgentRules) {
			window.wbssMountCustomUserAgentRules();
		}
		if (state.view === 'crawlers' && state.crawlerTab === 'robots' && window.wbssMountRobotsTxt) {
			window.wbssMountRobotsTxt();
		}
		if (state.view === 'traffic' && window.wbssMountTrafficControl) {
			window.wbssMountTrafficControl();
		}
		if (state.view === 'hardening' && window.wbssMountHardening) {
			window.wbssMountHardening();
		}
		if (state.view === 'settings' && window.wbssMountSettings) {
			window.wbssMountSettings();
		}
		if (state.view === 'malware' && window.wbssMountMalwareScanner) {
			window.wbssMountMalwareScanner();
		}
		renderToast();
	}
	app.addEventListener('click', function (event) {
		if (event.target.closest('[data-wbss-export]') && wbssReport && wbssReport.logging) {
			wbssExport();
			return;
		}
		var viewButton = event.target.closest('[data-view]');
		if (viewButton) {
			wbssReport = null;
			wbssError = false;
			state.view = viewButton.getAttribute('data-view');
			if (viewButton.getAttribute('data-crawler-tab')) state.crawlerTab = viewButton.getAttribute('data-crawler-tab');
			render();
			return;
		}
		var chartMetricButton = event.target.closest('[data-chart-metric]');
		if (chartMetricButton) {
			state.chartMetric = chartMetricButton.getAttribute('data-chart-metric');
			render();
			return;
		}
		var chartPeriodButton = event.target.closest('[data-chart-period]');
		if (chartPeriodButton) {
			state.chartPeriod = chartPeriodButton.getAttribute('data-chart-period');
			render();
			return;
		}
		var moduleTabs = [
			{ selector: '[data-crawler-tab]', attr: 'data-crawler-tab', state: 'crawlerTab' },
			{ selector: '[data-login-tab]', attr: 'data-login-tab', state: 'loginTab' },
			{ selector: '[data-traffic-tab]', attr: 'data-traffic-tab', state: 'trafficTab' },
			{ selector: '[data-settings-tab]', attr: 'data-settings-tab', state: 'settingsTab' },
			{ selector: '[data-hardening-tab]', attr: 'data-hardening-tab', state: 'hardeningTab' }
		];
		for (var moduleIndex = 0; moduleIndex < moduleTabs.length; moduleIndex++) {
			var moduleButton = event.target.closest(moduleTabs[moduleIndex].selector);
			if (moduleButton) {
				if (moduleButton.hasAttribute('aria-current')) return;
				state[moduleTabs[moduleIndex].state] = moduleButton.getAttribute(moduleTabs[moduleIndex].attr);
				render();
				var active = app.querySelector('.bs-settings-tab.is-active');
				if (active) active.focus({ preventScroll: true });
				return;
			}
		}
	});


	// Preserve tab position after live saves redirect back here:
	// Settings API (AI tab) or custom-rule admin-post flags (custom tab).
	try {
		var wbssParams = new URLSearchParams(window.location.search);
		if (wbssParams.get('wbss_ua_msg') || wbssParams.get('wbss_ua_error') || wbssParams.get('wbss_ua_edit')) {
			state.view = 'crawlers';
			state.crawlerTab = 'custom';
			toast(wbssParams.get('wbss_ua_error') ? 'Please review the highlighted rule error above.' : 'Custom User-Agent rule updated.');
		} else if (wbssParams.get('settings-updated') === 'true') {
			state.view = 'crawlers';
			state.crawlerTab = 'ai';
			toast('AI crawler rules saved.');
		}
		if (wbssParams.has('wbss_ua_msg') || wbssParams.has('wbss_ua_error') || wbssParams.has('wbss_ua_edit') || wbssParams.has('settings-updated')) {
			wbssParams.delete('wbss_ua_msg');
			wbssParams.delete('wbss_ua_error');
			wbssParams.delete('wbss_ua_edit');
			wbssParams.delete('settings-updated');
			var cleanQuery = wbssParams.toString();
			window.history.replaceState(window.history.state, '', window.location.pathname + (cleanQuery ? '?' + cleanQuery : '') + window.location.hash);
		}
	} catch (e) {
		// URL parsing is a progressive enhancement only.
	}

	render();
})();
