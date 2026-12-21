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
		crawlerSearch: '',
		crawlerCategory: 'all',
		selected: {},
		toast: '',
		chartMetric: 'requests',
		chartPeriod: '7',
		pendingBulkAction: '',
		pendingProviderBlock: ''
	};
	var toastTimeout = null;

	var aiProviders = [
		{ id: 'openai', name: 'OpenAI', category: 'AI assistants & search', description: 'OpenAI crawler families. Training, search and user-triggered access should be treated as separate purposes.', agents: 'GPTBot · OAI-SearchBot · ChatGPT-User', action: 'Monitor', status: 'Catalogue example' },
		{ id: 'anthropic', name: 'Anthropic', category: 'AI assistants & search', description: 'Anthropic crawler families used for different product and content discovery purposes.', agents: 'ClaudeBot · Claude-SearchBot · Claude-User', action: 'Monitor', status: 'Catalogue example' },
		{ id: 'google-extended', name: 'Google-Extended', category: 'AI training controls', description: 'A distinct control token. It is not the same as Googlebot Search.', agents: 'Google-Extended', action: 'Monitor', status: 'Special policy token' },
		{ id: 'perplexity', name: 'Perplexity', category: 'AI assistants & search', description: 'Perplexity crawler family. Review the provider documentation before choosing a policy.', agents: 'PerplexityBot', action: 'Monitor', status: 'Catalogue example' },
		{ id: 'meta', name: 'Meta', category: 'AI assistants & search', description: 'Meta crawler family. Do not assume every Meta request has the same purpose.', agents: 'Meta-ExternalAgent', action: 'Monitor', status: 'Catalogue example' },
		{ id: 'apple-extended', name: 'Applebot-Extended', category: 'AI training controls', description: 'Keep Applebot-Extended distinct from standard Applebot.', agents: 'Applebot-Extended', action: 'Monitor', status: 'Special policy token' },
		{ id: 'bytedance', name: 'ByteDance', category: 'AI assistants & search', description: 'Example entry for ByteDance-associated crawler traffic.', agents: 'Bytespider', action: 'Monitor', status: 'Catalogue example' },
		{ id: 'common-crawl', name: 'Common Crawl', category: 'Data collection', description: 'A web-crawl dataset project. Review its published crawler identity and policy documentation.', agents: 'CCBot', action: 'Monitor', status: 'Catalogue example' },
		{ id: 'cohere', name: 'Cohere', category: 'AI assistants & search', description: 'Example entry for Cohere-associated crawler traffic.', agents: 'cohere-ai', action: 'Monitor', status: 'Catalogue example' },
		{ id: 'amazon', name: 'Amazon', category: 'AI assistants & search', description: 'Example entry for Amazon-associated crawler traffic.', agents: 'Amazonbot', action: 'Monitor', status: 'Catalogue example' }
	];

	var searchProviders = [
		{ id: 'googlebot', name: 'Googlebot', category: 'Core search engines', description: 'Google Search crawler. Keep verified search access safe by default.', agents: 'Googlebot', action: 'Allow', status: 'Protected core crawler', protected: true },
		{ id: 'bingbot', name: 'Bingbot', category: 'Core search engines', description: 'Microsoft Bing search crawler.', agents: 'bingbot', action: 'Allow', status: 'Protected core crawler', protected: true },
		{ id: 'yahoo-slurp', name: 'Yahoo Slurp', category: 'Core search engines', description: 'Yahoo search crawler. Keep verified core search access safe by default.', agents: 'Slurp', action: 'Allow', status: 'Protected core crawler', protected: true },
		{ id: 'baidu', name: 'Baidu', category: 'Regional search engines', description: 'Regional search crawler example.', agents: 'Baiduspider', action: 'Monitor', status: 'Catalogue example' },
		{ id: 'yandex', name: 'Yandex', category: 'Regional search engines', description: 'Regional search crawler example.', agents: 'YandexBot', action: 'Monitor', status: 'Catalogue example' },
		{ id: 'duckduckgo', name: 'DuckDuckGo', category: 'Regional and alternative search engines', description: 'Search-related crawler example; verify current provider documentation.', agents: 'DuckDuckBot', action: 'Monitor', status: 'Catalogue example' },
		{ id: 'facebook', name: 'Facebook link preview', category: 'Social preview crawlers', description: 'Fetches page metadata for link previews.', agents: 'facebookexternalhit', action: 'Allow', status: 'Catalogue example' },
		{ id: 'x-twitter', name: 'X link preview', category: 'Social preview crawlers', description: 'Fetches page metadata for social previews.', agents: 'Twitterbot', action: 'Allow', status: 'Catalogue example' },
		{ id: 'linkedin', name: 'LinkedIn preview', category: 'Social preview crawlers', description: 'Fetches page metadata for LinkedIn link previews.', agents: 'LinkedInBot', action: 'Allow', status: 'Catalogue example' },
		{ id: 'ahrefs', name: 'Ahrefs', category: 'SEO & monitoring tools', description: 'SEO audit crawler. Blocking may affect external SEO audits.', agents: 'AhrefsBot', action: 'Monitor', status: 'Catalogue example' },
		{ id: 'semrush', name: 'Semrush', category: 'SEO & monitoring tools', description: 'SEO audit crawler. Blocking may affect external SEO audits.', agents: 'SemrushBot', action: 'Monitor', status: 'Catalogue example' },
		{ id: 'uptimerobot', name: 'UptimeRobot', category: 'SEO & monitoring tools', description: 'Monitoring service example. Blocking may affect uptime checks.', agents: 'UptimeRobot', action: 'Allow', status: 'Catalogue example' }
	];

	var allCrawlerProviders = aiProviders.concat(searchProviders);
	allCrawlerProviders.forEach(function (provider) {
		provider.enabled = true;
		provider.defaultAction = provider.action;
	});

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

	function soonTag() {
		return '<span class="bs-soon-tag">(Soon)</span>';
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
					'<span class="bs-version">v1.4.0</span>' +
				'</div>' +
				'<div class="bs-topbar-right">' + (state.view === 'overview' ? '<button type="button" class="bs-demo-pill" data-wbss-preview>' + icon('dashicons-visibility') + (wbssPreview ? ' BACK TO LIVE' : ' DEMO PREVIEW') + '</button>' : '') + '<span class="bs-admin-label">Free Edition Preview</span></div>' +
			'</div>' +
			'<div class="bs-demo-warning" role="note">' + icon('dashicons-info-outline') + '<div><strong>' + (wbssPreview ? 'Demo dashboard — sample data.</strong><span>Previewing the dashboard does not change protection. Other modules still save real settings.' : 'BotSentry Security Free</strong><span>Overview shows local statistics. Saved rules apply to live requests. “Soon” marks features not yet available.') + '</span></div></div>' +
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
					'<div class="bs-sidebar-divider"></div>' +
					'<div class="bs-nav-group bs-plan-nav"><div class="bs-nav-label">PLAN & BILLING</div>' +
						navItem('upgrade', 'dashicons-star-filled', 'Upgrade to Pro', 'PRO', 'bs-nav-item-pro') + '</div>' +
					'<div class="bs-pro-card"><span class="bs-pro-icon">' + icon('dashicons-star-filled') + '</span><strong>Need more protection?</strong><p>Explore smart detection, advanced firewall, scheduled scans and safe cleanup.</p><button type="button" class="bs-link-button" data-view="upgrade">Explore Pro ' + icon('dashicons-arrow-right-alt2') + '</button></div>' +
					'<div class="bs-sidebar-footer">' + icon('dashicons-book') + '<span>Demo documentation</span></div>' +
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

	var dashboardBlockedSamples = {
		'7':  [18, 23, 20, 31, 27, 38, 27],
		'14': [12, 15, 14, 18, 17, 21, 19, 23, 20, 25, 22, 31, 27, 27],
		'30': [8, 10, 12, 9, 11, 13, 15, 14, 12, 16, 18, 17, 15, 20, 18, 22, 19, 23, 21, 24, 20, 25, 27, 23, 28, 30, 26, 32, 29, 27]
	};
	var bandwidthPerBlockedRequestMb = 0.35;
	var crawlerBreakdown = [
		{ label: 'AI & data crawlers', share: 67, color: '#376fe2' },
		{ label: 'Search & SEO tools', share: 17, color: '#18a58a' },
		{ label: 'Social previews', share: 10, color: '#e6a23c' },
		{ label: 'Other automated traffic', share: 6, color: '#9a83d7' }
	];
	var topScraperSamples = [
		{ name: 'GPTBot', share: 37, note: 'OpenAI crawler family' },
		{ name: 'ClaudeBot', share: 24, note: 'Anthropic crawler family' },
		{ name: 'PerplexityBot', share: 17, note: 'Perplexity crawler family' },
		{ name: 'Bytespider', share: 13, note: 'ByteDance crawler family' },
		{ name: 'CCBot', share: 9, note: 'Common Crawl' }
	];
	var interceptedThreatSamples = [
		{ time: '2 min ago', name: 'GPTBot', path: '/guides/wordpress-security/', reason: 'AI crawler policy', ip: '203.0.113.24' },
		{ time: '8 min ago', name: 'ClaudeBot', path: '/blog/security-basics/', reason: 'AI crawler policy', ip: '198.51.100.17' },
		{ time: '21 min ago', name: 'Bytespider', path: '/products/example/', reason: 'Known crawler signature', ip: '203.0.113.88' },
		{ time: '39 min ago', name: 'CCBot', path: '/resources/', reason: 'Crawler policy', ip: '192.0.2.42' },
		{ time: '1 hr ago', name: 'PerplexityBot', path: '/articles/research/', reason: 'AI crawler policy', ip: '198.51.100.45' }
	];

	var wbssReport;
	var wbssPreview = false;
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
			if (state.view === 'overview' && !wbssPreview) render();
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

	function getDashboardSeries() {
		if (!wbssPreview) return wbssLiveSeries();
		var days = state.chartPeriod;
		var values = dashboardBlockedSamples[days] || dashboardBlockedSamples['7'];
		var labels = values.map(function (value, index) {
			if (days === '7') return ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'][index];
			return 'Day ' + (index + 1);
		});
		var bandwidth = values.map(function (value) { return value * bandwidthPerBlockedRequestMb; });
		return { groups: crawlerBreakdown, top: topScraperSamples, labels: labels, requests: values, bandwidth: bandwidth, days: parseInt(days, 10) };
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
		return '<svg class="bs-donut-chart" viewBox="0 0 220 220" role="img" aria-label="Crawler activity breakdown for ' + total + (wbssPreview ? ' sample' : '') + ' blocked requests"><circle cx="110" cy="110" r="' + radius + '" fill="none" stroke="#edf1f6" stroke-width="19"></circle><g transform="rotate(-90 110 110)">' + segments + '</g><text x="110" y="103" class="bs-donut-total" text-anchor="middle">' + total.toLocaleString('en-US') + '</text><text x="110" y="124" class="bs-donut-caption" text-anchor="middle">blocked</text></svg>';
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
		var allocated = 0;
		var legend = groups.map(function (item, index) {
			var count = !wbssPreview ? item.count : index === groups.length - 1 ? totalBlocked - allocated : Math.round(totalBlocked * item.share / 100);
			allocated += count;
			return '<div class="bs-donut-legend-row"><span class="bs-donut-legend-dot" style="--legend-color:' + item.color + '"></span><span>' + escapeHtml(item.label) + '</span><strong>' + count.toLocaleString('en-US') + '</strong><small>' + Math.round(item.share) + '%</small></div>';
		}).join('');
		return '<section class="bs-panel bs-donut-panel"><div class="bs-section-title"><div><h2>Traffic breakdown</h2><p>' + (wbssPreview ? 'Sample blocked traffic by category' : 'Blocked traffic by category') + '</p></div><span class="bs-mini-tag">' + (wbssPreview ? 'DEMO' : 'BLOCKED') + '</span></div><div class="bs-donut-wrap">' + donutChartSvg(totalBlocked, groups) + '</div><div class="bs-donut-legend">' + legend + '</div></section>';
	}

	function topScrapersPanel(totalBlocked, series) {
		var rows = series.top.map(function (item) {
			var count = wbssPreview ? Math.round(totalBlocked * item.share / 100) : item.count;
			return '<div class="bs-leaderboard-row"><div class="bs-leaderboard-top"><span><strong>' + escapeHtml(item.name) + '</strong><small>' + escapeHtml(item.note) + '</small></span><b>' + count + '<small> blocks</small></b></div><div class="bs-progress-track"><span style="width:' + item.share + '%"></span></div></div>';
		}).join('');
		return '<section class="bs-panel"><div class="bs-section-title"><div><h2>Top scrapers</h2><p>' + (wbssPreview ? 'Most frequently blocked sample crawlers' : 'Most frequently blocked crawlers') + '</p></div><span class="bs-mini-tag">TOP 5</span></div><div class="bs-leaderboard">' + (rows || '<p>No crawler blocks in this period.</p>') + '</div></section>';
	}

	function bandwidthReportPanel(series) {
		var totalBlocked = sumValues(series.requests);
		var totalBandwidth = sumValues(series.bandwidth);
		var rows = series.top.map(function (item) {
			var requests = wbssPreview ? Math.round(totalBlocked * item.share / 100) : item.count;
			var saved = requests * bandwidthPerBlockedRequestMb;
			return '<tr><td><strong>' + escapeHtml(item.name) + '</strong></td><td>' + requests.toLocaleString('en-US') + '</td><td><strong>' + formatBandwidth(saved) + '</strong></td></tr>';
		}).join('');
		return '<section class="bs-panel bs-bandwidth-report"><div class="bs-section-title"><div><h2>Bandwidth saved report</h2><p>' + (wbssPreview ? 'Estimated bandwidth avoided by blocked sample requests' : 'Estimated bandwidth avoided by blocked requests') + '</p></div><span class="bs-badge bs-badge-green">ESTIMATED</span></div>' +
			'<div class="bs-bandwidth-highlight"><div><span>Estimated total saved</span><strong>' + formatBandwidth(totalBandwidth) + '</strong><small>Last ' + series.days + ' days' + (wbssPreview ? ' · demo data' : '') + '</small></div><div class="bs-bandwidth-mini-metric"><span>Blocked requests</span><strong>' + totalBlocked.toLocaleString('en-US') + '</strong></div><div class="bs-bandwidth-mini-metric"><span>Assumed response size</span><strong>350 KB</strong></div></div>' +
			'<div class="bs-report-table-wrap"><table class="bs-report-table"><thead><tr><th>CRAWLER</th><th>BLOCKED</th><th>EST. SAVED</th></tr></thead><tbody>' + (rows || '<tr><td colspan="3">No crawler blocks in this period.</td></tr>') + '</tbody></table></div>' +
			'<div class="bs-estimate-note">' + icon('dashicons-info-outline') + '<span>Estimate only. ' + (wbssPreview ? 'Demo uses 350 KB of assumed response data per blocked request. A live report must disclose its calculation method and must not present this estimate as measured network egress.' : 'Totals include all blocks and rate limits. The table lists the five most blocked crawlers.') + '</span></div>' +
			(wbssPreview ?
				'<div class="bs-report-actions"><button type="button" class="bs-outline-button" data-demo-action="export-bandwidth">Export bandwidth report ' + soonTag() + '</button><span>Report export will be available after analytics implementation.</span></div></section>' :
				'<div class="bs-report-actions"><button type="button" class="bs-outline-button" data-wbss-export>Export bandwidth report</button><span>Daily totals for this period (CSV)</span></div></section>');
	}

	function interceptedThreatsPanel() {
		var rows = (wbssPreview ? interceptedThreatSamples : wbssReport.events).map(function (item) {
			return '<div class="bs-threat-row"><span class="bs-threat-icon">' + icon('dashicons-shield') + '</span><div class="bs-threat-main"><strong>' + escapeHtml(item.name) + '</strong><small>' + escapeHtml(item.path) + '</small></div><div class="bs-threat-meta"><span>' + escapeHtml(item.time) + '</span><small>' + escapeHtml(item.reason) + '</small></div></div>';
		}).join('');
		return '<section class="bs-panel"><div class="bs-section-title"><div><h2>Intercepted threats feed</h2><p>' + (wbssPreview ? 'Latest sample blocked crawler activity' : 'Latest blocks and rate limits') + '</p></div><span class="bs-badge bs-badge-amber">' + (wbssPreview ? 'DEMO FEED' : wbssReport.hours + 'H') + '</span></div><div class="bs-threat-feed">' + (rows || '<p>No recent blocks recorded.</p>') + '</div><div class="bs-panel-footer-note">' + (wbssPreview ? 'Sample activity only · no live requests are being blocked.' : 'Latest five retained events · see Activity for details.') + '</div></section>';
	}

	function wbssStatus(series) {
		var protection = wbssReport.protection;
		var note = series ? series.monitored.toLocaleString('en-US') + ' monitored · Daily totals retained for ' + wbssReport.days.length + ' days. Activity details: ' + wbssReport.hours + 'h.' : 'Logging is disabled. Enable logging in Settings → Privacy & Logs to collect statistics.';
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
		if (!wbssPreview && !wbssReport) {
			if (!wbssError && !wbssLoading) wbssLoadOverview();
			return header + '<section class="bs-panel" role="status">' + (wbssError ? 'Overview unavailable. <button type="button" class="bs-outline-button" data-view="overview">Retry</button>' : 'Loading Overview…') + '</section>';
		}
		if (!wbssPreview && !wbssReport.logging) {
			return header + wbssStatus(null) + '<section class="bs-panel"><h2>Statistics unavailable</h2>' + wbssChecklist(wbssReport.protection) + '</section>' + upgradePromo();
		}
		if (!wbssPreview && Number(state.chartPeriod) > wbssReport.days.length) state.chartPeriod = '7';
		var series = getDashboardSeries();
		var totalBlocked = sumValues(series.requests);
		var totalBandwidth = sumValues(series.bandwidth);
		var values = state.chartMetric === 'bandwidth' ? series.bandwidth : series.requests;
		var chartTitle = state.chartMetric === 'bandwidth' ? 'Estimated bandwidth saved' : 'Blocked requests trend';
		var chartUnit = state.chartMetric === 'bandwidth' ? 'MB saved' : 'requests blocked';
		var metricButtons = '<div class="bs-chart-metric-switch" role="group" aria-label="Chart metric">' +
			'<button type="button" data-chart-metric="requests" class="' + (state.chartMetric === 'requests' ? 'is-active' : '') + '" aria-pressed="' + (state.chartMetric === 'requests' ? 'true' : 'false') + '">Blocked requests</button>' +
			'<button type="button" data-chart-metric="bandwidth" class="' + (state.chartMetric === 'bandwidth' ? 'is-active' : '') + '" aria-pressed="' + (state.chartMetric === 'bandwidth' ? 'true' : 'false') + '">Bandwidth saved</button></div>';
		var periods = ['7', '14', '30'].map(function (period) {
			var disabled = !wbssPreview && Number(period) > wbssReport.days.length ? 'disabled title="Increase aggregate retention in Privacy & Logs" ' : '';
			return '<button type="button" data-chart-period="' + period + '" ' + disabled + 'class="' + (state.chartPeriod === period ? 'is-active' : '') + '" aria-pressed="' + (state.chartPeriod === period ? 'true' : 'false') + '">' + period + ' days</button>';
		}).join('');
		return header +
			(wbssPreview ? '<div class="bs-protection-status"><div class="bs-status-icon">' + icon('dashicons-shield-alt') + '</div><div class="bs-status-copy"><strong>Demo analytics preview</strong><span>All charts and reports below use illustrative data. No live requests are inspected or blocked.</span></div><div class="bs-status-right">' + statusBadge('Demo') + '<small>Sample dashboard</small></div></div>' : wbssStatus(series)) +
			'<div class="bs-metrics-grid bs-dashboard-kpis">' +
				metricCard('Requests checked', wbssPreview ? '12,480' : series.checked.toLocaleString('en-US'), wbssPreview ? 'Sample · last 24 hours' : 'Last ' + series.days + ' days', 'dashicons-chart-area', 'blue') +
				metricCard('Requests blocked', totalBlocked.toLocaleString('en-US'), wbssPreview ? 'Sample · selected period' : 'Includes rate limits', 'dashicons-shield', 'red') +
				metricCard('Estimated bandwidth saved', formatBandwidth(totalBandwidth), 'Estimate · selected period', 'dashicons-download', 'green') +
				metricCard('Blocked today', wbssPreview ? '27' : series.requests[series.days - 1].toLocaleString('en-US'), wbssPreview ? 'Sample · today' : 'Site time', 'dashicons-calendar-alt', 'amber') +
				metricCard('Active AI policies', wbssPreview ? String(aiProviders.length) : wbssReport.protection.ai, wbssPreview ? 'Illustrative catalogue entries' : 'Enabled provider rules', 'dashicons-admin-tools', 'blue') +
				metricCard('Top scraper', wbssPreview ? 'GPTBot' : (series.top.length ? series.top[0].name : '—'), wbssPreview ? 'Most active sample source' : 'Most blocked crawler', 'dashicons-visibility', 'amber') +
			'</div>' +
			'<div class="bs-dashboard-chart-layout">' +
				'<section class="bs-panel bs-trend-panel"><div class="bs-chart-panel-header"><div><div class="bs-section-title"><div><h2>' + chartTitle + '</h2><p>Daily activity · ' + state.chartPeriod + '-day view · ' + chartUnit + '</p></div><span class="bs-mini-tag">' + (wbssPreview ? 'DEMO DATA' : 'LOCAL') + '</span></div></div><div class="bs-chart-controls">' + metricButtons + '<div class="bs-chart-period-switch" role="group" aria-label="Chart period">' + periods + '</div></div></div>' +
					'<div class="bs-chart-plot">' + lineChartSvg(values, series.labels, state.chartMetric) + '</div>' + dashboardSummary(series) +
				'</section>' + dashboardDonutPanel(totalBlocked, series.groups) +
			'</div>' +
			'<div class="bs-dashboard-lower-grid">' + bandwidthReportPanel(series) + topScrapersPanel(totalBlocked, series) + '</div>' +
			'<div class="bs-dashboard-lower-grid bs-dashboard-feed-grid">' + interceptedThreatsPanel() +
				'<section class="bs-panel"><div class="bs-section-title"><div><h2>Protection checklist</h2><p>' + (wbssPreview ? 'Feature availability in this demo' : 'Current module settings') + '</p></div><span class="bs-mini-tag">FREE</span></div>' +
					(wbssPreview ? checkItem('AI Crawler Rules', 'Full Free interface preview', 'done') +
					checkItem('Search Engine Rules', 'Full Free interface preview', 'done') +
					checkItem('Firewall & Login Security', 'Firewall and login controls available', 'done') +
					checkItem('Traffic Control & IPs', 'Rate-limit and IP management live', 'done') +
					checkItem('Malware Scanner', 'Manual non-destructive scan is live', 'done') : wbssChecklist(wbssReport.protection)) +
					'<button type="button" class="bs-outline-button bs-full-button" data-view="activity">View activity log</button>' +
				'</section>' +
			'</div>' +
			'<div class="bs-tip"><span>' + icon('dashicons-lightbulb') + '</span><div><strong>How bandwidth savings are estimated</strong><p>' + (wbssPreview ? 'The live report will use a disclosed, configurable estimate per blocked request. It will be labelled as estimated bandwidth avoided, not measured network transfer.' : 'Each blocked or rate-limited request counts as 350 KB (0.35 MB) of estimated savings, not measured transfer. Charts include only recorded traffic.') + '</p></div></div>' + upgradePromo();
	}

	function checkItem(title, description, stateName, badge) {
		if (!wbssPreview) stateName = stateName ? 'done' : 'off';
		var mark = stateName === 'done' ? 'dashicons-yes' : 'dashicons-minus';
		return '<div class="bs-check-item"><span class="bs-check-icon ' + stateName + '">' + icon(mark) + '</span><div><strong>' + escapeHtml(title) + '</strong><small>' + escapeHtml(description) + '</small></div>' + statusBadge(wbssPreview ? 'Demo' : badge || (stateName === 'done' ? 'Enabled' : 'Off')) + '</div>';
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
		// and cloned into this exact demo position by
		// window.wbssMountAiCrawlerRules (wbss-ai-crawler-rules.js).
		return '<div id="bs-ai-crawler-live"></div>' +
			'<div class="bs-tip bs-tip-compact"><span>' + icon('dashicons-shield-alt') + '</span><div><strong>Protect legitimate search traffic</strong><p>Core search engines stay allowed by default. Review the impact before blocking regional search, social preview or SEO crawlers.</p></div></div>';
	}

	function searchEngineRulesLiveView() {
		// The live, server-rendered Search Engine Rules form is printed by
		// PHP inside #wbss-search-engine-template on this dashboard screen
		// and cloned into this exact demo position by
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
		// is cloned into this exact demo position by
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
	function crawlerConfirmationDialog() {
		if (state.pendingProviderBlock) {
			var provider = allCrawlerProviders.find(function (item) { return item.id === state.pendingProviderBlock; });
			if (!provider) return '';
			var warning = provider.category.indexOf('search') !== -1 || provider.category.indexOf('Social') !== -1 || provider.category.indexOf('SEO') !== -1;
			return '<div class="bs-confirm-overlay" role="presentation"><section class="bs-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="bs-confirm-title"><span class="bs-confirm-icon">' + icon('dashicons-warning') + '</span><h2 id="bs-confirm-title">Block ' + escapeHtml(provider.name) + '?</h2><p>' + (warning ? 'Blocking this crawler may affect search visibility, social link previews, SEO audits or uptime monitoring. Confirm only if you understand the impact.' : 'This provider will be marked for blocking in the demo preview.') + '</p><div class="bs-confirm-actions"><button type="button" class="bs-outline-button" data-cancel-provider-block>Cancel</button><button type="button" class="bs-danger-button" data-confirm-provider-block>Confirm block</button></div></section></div>';
		}
		if (state.pendingBulkAction === 'Block') {
			return '<div class="bs-confirm-overlay" role="presentation"><section class="bs-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="bs-confirm-title"><span class="bs-confirm-icon">' + icon('dashicons-warning') + '</span><h2 id="bs-confirm-title">Block selected crawlers?</h2><p>Blocking search, social-preview or SEO crawlers can affect indexing, link previews and monitoring. Protected core search crawlers will be skipped. This is a demo action only.</p><div class="bs-confirm-actions"><button type="button" class="bs-outline-button" data-cancel-bulk>Cancel</button><button type="button" class="bs-danger-button" data-confirm-bulk>Confirm block</button></div></section></div>';
		}
		return '';
	}

	function crawlerView(type) {
		var isAI = type === 'ai';
		var providers = isAI ? aiProviders : searchProviders;
		var title = isAI ? 'AI Crawler Rules' : 'Search Engine Rules';
		var description = isAI ? 'Choose how supported AI and data-collection crawlers should interact with your content.' : 'Manage search engines, social previews, SEO audit tools and monitoring crawlers.';
		var categories = ['all'];
		providers.forEach(function (provider) { if (categories.indexOf(provider.category) === -1) categories.push(provider.category); });
		var visible = providers.filter(function (provider) {
			var matchesSearch = (provider.name + ' ' + provider.description + ' ' + provider.agents).toLowerCase().indexOf(state.crawlerSearch.toLowerCase()) !== -1;
			var matchesCategory = state.crawlerCategory === 'all' || provider.category === state.crawlerCategory;
			return matchesSearch && matchesCategory;
		});
		var selectedCount = providers.filter(function (provider) { return !!state.selected[provider.id]; }).length;
		var blockableSelectedCount = providers.filter(function (provider) { return !!state.selected[provider.id] && !provider.protected; }).length;
		var allVisibleSelected = visible.length > 0 && visible.every(function (provider) { return !!state.selected[provider.id]; });
		var rows = visible.map(function (provider) {
			var checked = state.selected[provider.id] ? ' checked' : '';
			var enabled = provider.enabled !== false ? ' checked' : '';
			var protectedCore = !!provider.protected;
			var action = provider.action || 'Monitor';
			var categoryLabel = isAI && provider.id === 'google-extended' ? 'Google' : (isAI ? provider.name : provider.category);
			var agentTokens = provider.agents.split('·').map(function (agent) {
				return '<code class="wbss-agent-token">' + escapeHtml(agent.replace(/^\s+|\s+$/g, '')) + '</code>';
			}).join('');
			var actionControl = protectedCore ? '<div class="bs-protected-policy"><span class="bs-badge bs-badge-green">Always allowed</span><small>Protected core search crawler</small></div>' :
				'<label class="bs-policy-select"><select class="bs-action-select" aria-label="Action for ' + escapeHtml(provider.name) + '" data-provider-action="' + escapeHtml(provider.id) + '"' + (provider.enabled === false ? ' disabled' : '') + '><option' + (action === 'Allow' ? ' selected' : '') + '>Allow</option><option' + (action === 'Monitor' ? ' selected' : '') + '>Monitor</option><option' + (action === 'Block' ? ' selected' : '') + '>Block</option></select></label>';
			return '<article class="bs-provider-card' + (protectedCore ? ' is-protected' : '') + '">' +
				'<div class="bs-provider-card-head">' +
					'<label class="bs-select-box" title="Select ' + escapeHtml(provider.name) + ' for a bulk action"><input type="checkbox" aria-label="Select ' + escapeHtml(provider.name) + ' for bulk action" data-select-provider="' + escapeHtml(provider.id) + '"' + checked + '><span aria-hidden="true"></span></label>' +
					'<span class="wbss-provider-category">' + escapeHtml(categoryLabel) + '</span>' +
					'<label class="bs-rule-switch"><input type="checkbox" data-provider-enabled="' + escapeHtml(provider.id) + '" aria-label="Rule status for ' + escapeHtml(provider.name) + '"' + enabled + (protectedCore ? ' disabled' : '') + '><span class="bs-rule-switch-track" aria-hidden="true"></span></label>' +
				'</div>' +
				'<div class="bs-provider-identity-name"><strong>' + escapeHtml(provider.name) + '</strong></div>' +
				'<p class="bs-provider-description">' + escapeHtml(provider.description) + '</p>' +
				'<div class="bs-provider-identifiers" role="group" aria-label="Known User-Agent identifiers">' + agentTokens + '</div>' +
				'<div class="bs-provider-card-footer">' + actionControl + '<div class="bs-provider-policy-status">' + statusBadge(protectedCore ? 'Protected' : (provider.enabled === false ? 'Paused' : action)) + '</div></div>' +
			'</article>';
		}).join('');
		var categoryOptions = categories.map(function (category) { return '<option value="' + escapeHtml(category) + '"' + (state.crawlerCategory === category ? ' selected' : '') + '>' + (category === 'all' ? 'All categories' : escapeHtml(category)) + '</option>'; }).join('');
		return '<div class="bs-panel bs-crawler-panel">' +
			'<div class="bs-crawler-intro"><div><div class="bs-inline-title"><h2>' + title + '</h2>' + soonTag() + statusBadge('Free') + '</div><p>' + description + '</p></div><div class="bs-crawler-count"><strong>' + providers.length + '</strong><span>catalogue entries</span></div></div>' +
			'<div class="bs-info-note">' + icon('dashicons-info-outline') + '<span>These are demo catalogue entries. The switch enables or pauses the rule; the action selector chooses Allow, Monitor or Block. Live crawler signatures and verification sources must be reviewed and maintained. A User-Agent string alone does not prove crawler identity.</span></div>' +
			'<div class="bs-toolbar"><label class="bs-search"><span class="screen-reader-text">Search crawler providers</span>' + icon('dashicons-search') + '<input type="search" id="bs-crawler-search" placeholder="Search providers or User-Agent…" value="' + escapeHtml(state.crawlerSearch) + '"></label><label class="bs-filter-label"><span>Category</span><select id="bs-crawler-category">' + categoryOptions + '</select></label><button type="button" class="bs-outline-button" data-demo-action="reset-crawlers">' + icon('dashicons-update') + ' Reset demo</button></div>' +
			'<div class="bs-bulkbar"><label class="bs-select-all-label"><span class="bs-select-box"><input type="checkbox" id="bs-select-all"' + (allVisibleSelected ? ' checked' : '') + '><span aria-hidden="true"></span></span><span>Select visible</span></label><div><span class="bs-selected-count" id="bs-selected-count">' + selectedCount + ' selected</span><button type="button" class="bs-small-button" data-bulk="Allow"' + (selectedCount ? '' : ' disabled') + '>Allow selected</button><button type="button" class="bs-small-button" data-bulk="Monitor"' + (selectedCount ? '' : ' disabled') + '>Monitor</button><button type="button" class="bs-small-button bs-danger-outline" data-bulk="Block"' + (blockableSelectedCount ? '' : ' disabled title="Select a configurable crawler to block"') + '>Block selected</button></div></div>' +
			'<div class="bs-crawler-grid">' + (rows || '<div class="bs-crawler-empty">' + icon('dashicons-search') + '<strong>No matching crawlers</strong><span>Try another search term or category.</span></div>') + '</div>' +
			'<div class="bs-table-foot"><span>Showing ' + visible.length + ' of ' + providers.length + ' catalogue entries</span><span>Demo changes are not saved</span></div>' +
			'</div>' +
			(isAI ? '' : '<div class="bs-panel bs-panel-spaced"><div class="bs-panel-heading"><div><h2>Trusted crawler verification ' + soonTag() + '</h2><p>Keep legitimate search traffic safe.</p></div>' + statusBadge('Important') + '</div><div class="bs-info-note bs-info-note-inset">' + icon('dashicons-shield-alt') + '<span>Core search crawlers such as Googlebot, Bingbot and Yahoo Slurp are protected in this interface. The live plugin must verify crawler identity using supported methods or maintained official IP ranges where feasible.</span></div></div>') +
			'<div class="bs-tip bs-tip-compact"><span>' + icon('dashicons-shield-alt') + '</span><div><strong>Protect legitimate search traffic</strong><p>Core search engines stay allowed by default. Review the impact before blocking regional search, social preview or SEO crawlers.</p></div></div>' + crawlerConfirmationDialog();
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
	function featureCard(title, dashicon, description, body) {
		return '<section class="bs-panel bs-feature-card"><div class="bs-feature-card-heading"><span class="bs-feature-icon">' + icon(dashicon) + '</span><div><h2>' + escapeHtml(title) + ' ' + soonTag() + '</h2><p>' + escapeHtml(description) + '</p></div></div>' + body + '</section>';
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

	function upgradePromo() {
		return '<section class="bs-upgrade-banner"><div class="bs-upgrade-banner-icon">' + icon('dashicons-star-filled') + '</div><div class="bs-upgrade-banner-copy"><span class="bs-upgrade-eyebrow">OPTIONAL PAID ADD-ON</span><strong>Need more advanced protection?</strong><p>BotSentry Pro adds smart bot scoring, advanced firewall rules, country blocking, scheduled malware scans and safe remediation. Your Free features stay included.</p></div><button type="button" class="bs-outline-button bs-upgrade-banner-button" data-view="upgrade">Explore Pro ' + icon('dashicons-arrow-right-alt2') + '</button></section>';
	}

	function upgradeView() {
		var proFeatures = [
			['dashicons-visibility', 'Smart Bot Detection', 'Behaviour signals, explainable bot scores and confidence levels.'],
			['dashicons-shield', 'Advanced Firewall Rules', 'Structured conditions, route rules, rule priorities and conflict checks.'],
			['dashicons-performance', 'Advanced Rate Limiting', 'Burst controls, route-specific limits and score-aware actions.'],
			['dashicons-admin-site-alt3', 'Advanced IP Management', 'Temporary bans, expiry controls, IP history and bulk management.'],
			['dashicons-admin-site-alt3', 'Country Blocking', 'Country allow/block rules using a maintained GeoIP source.'],
			['dashicons-search', 'Advanced Malware Scanning', 'Deeper signatures, file integrity checks and scan history.'],
			['dashicons-clock', 'Scheduled Scanning', 'Daily, weekly or monthly scans with resumable jobs.'],
			['dashicons-lock', 'Quarantine & Safe Cleanup', 'Recoverable quarantine, guided remediation and restore workflow.'],
			['dashicons-chart-area', 'Advanced Security Reports', 'Extended history, malware trends and detailed security reports.'],
			['dashicons-email-alt', 'Alerts & Webhooks', 'Configurable notifications, digests and signed webhook events.'],
			['dashicons-editor-help', 'Priority Support', 'A defined priority support channel under published support terms.'],
			['dashicons-admin-site-alt3', 'Advanced Threat Intelligence', 'IP reputation, ASN context, proxy and Tor signals, and maintained threat-feed updates.'],
			['dashicons-shield', 'Smart Browser Challenge', 'Verify suspicious visitors with supported JavaScript or CAPTCHA challenge integrations.'],
			['dashicons-search', 'Vulnerability Intelligence', 'Check WordPress core, plugins and themes against maintained vulnerability information.'],
			['dashicons-visibility', 'Live Traffic Inspector', 'Review request timelines, visitor signals, routes and matched security decisions.'],
			['dashicons-rest-api', 'Advanced REST API Protection', 'Apply endpoint-aware access policies, API rate limits and abuse monitoring.'],
			['dashicons-cart', 'WooCommerce Protection', 'Add controls for suspicious account creation, checkout abuse and product scraping.'],
			['dashicons-clipboard', 'Advanced Audit Trail', 'Track administrator actions, role changes, plugin updates and security-setting changes.'],
			['dashicons-admin-site', 'Infrastructure Monitoring', 'Monitor uptime, SSL expiry, DNS changes and domain-related security signals.'],
			['dashicons-lock', 'Emergency Security Mode', 'Apply a reviewed temporary lockdown profile and provide a clear recovery path.'],
			['dashicons-networking', 'Multi-site Security Management', 'View multiple connected WordPress sites and manage approved policy templates centrally.'],
			['dashicons-admin-plugins', 'Professional Integrations', 'Connect supported Cloudflare, Slack, Telegram, Discord, SIEM, WP-CLI and developer workflows.']
		];
		var cards = proFeatures.map(function (feature) {
			return '<article class="bs-upgrade-feature"><span class="bs-upgrade-feature-icon">' + icon(feature[0]) + '</span><div><strong>' + escapeHtml(feature[1]) + '</strong><p>' + escapeHtml(feature[2]) + '</p></div><span class="bs-pro-only-pill">PRO · SOON</span></article>';
		}).join('');
		var comparison = [
			['AI Crawler Rules', 'Full catalogue', 'Included'],
			['Search Engine Rules', 'Full catalogue', 'Included'],
			['Custom User-Agent & robots.txt', 'Included', 'Included'],
			['Basic Firewall & Brute Force', 'Included', 'Advanced controls'],
			['Login Security & 2FA', 'Included', 'Included'],
			['Rate Limiting & IP Rules', 'Basic', 'Advanced'],
			['Malware Scanner', 'Manual basic scan', 'Advanced + scheduled'],
			['Quarantine & Safe Cleanup', '—', 'Included'],
			['Security Logs', '24-hour detail', 'Extended retention'],
			['Advanced Reports & Alerts', '—', 'Included'],
			['Threat Intelligence & IP Reputation', '—', 'Advanced feeds and reputation context'],
			['Browser Challenge', '—', 'Risk-based visitor verification'],
			['Vulnerability Intelligence', '—', 'Core, plugin and theme advisories'],
			['Live Traffic Inspector', '—', 'Detailed request timeline'],
			['REST API Protection', '—', 'Endpoint-aware policies'],
			['WooCommerce Protection', '—', 'Checkout and account-abuse controls'],
			['Advanced Audit Trail', '—', 'Administrator and configuration history'],
			['Infrastructure Monitoring', '—', 'Uptime, SSL and DNS monitoring'],
			['Emergency Security Mode', '—', 'Temporary lockdown and recovery'],
			['Multi-site Management', '—', 'Centralized site overview'],
			['Professional Integrations', '—', 'Cloud, chat, SIEM and developer tools']
		];
		var rows = comparison.map(function (row) {
			return '<tr><td><strong>' + escapeHtml(row[0]) + '</strong></td><td>' + escapeHtml(row[1]) + '</td><td>' + escapeHtml(row[2]) + '</td></tr>';
		}).join('');
		return pageHeader('OPTIONAL ADD-ON', 'Upgrade to BotSentry Pro', 'Get advanced security capabilities while keeping every Free feature you already use.') +
			'<section class="bs-upgrade-hero"><div class="bs-upgrade-hero-copy"><span class="bs-upgrade-eyebrow">BOTSENTRY SECURITY PRO</span><h2>More control. Deeper visibility. Safer remediation.</h2><p>Pro is a separate add-on for BotSentry Security Free. It extends the same plugin experience; it does not replace your Free installation.</p><div class="bs-upgrade-hero-points"><span>' + icon('dashicons-yes') + ' Everything in Free included</span><span>' + icon('dashicons-yes') + ' One shared BotSentry dashboard</span><span>' + icon('dashicons-yes') + ' Free protection continues without Pro</span></div><div class="bs-upgrade-actions"><button type="button" class="button button-primary bs-wp-button" data-demo-action="purchase-pro">Purchase Pro ' + soonTag() + '</button><span>Pricing and checkout will be configured before launch.</span></div></div><div class="bs-upgrade-hero-art"><div class="bs-upgrade-shield">' + icon('dashicons-shield-alt') + '</div><span class="bs-upgrade-orbit bs-orbit-one"></span><span class="bs-upgrade-orbit bs-orbit-two"></span><span class="bs-upgrade-art-label">ADVANCED SECURITY ADD-ON</span></div></section>' +
			'<div class="bs-upgrade-section-heading"><div><span class="bs-upgrade-eyebrow">WHAT PRO ADDS</span><h2>Advanced features for growing websites</h2><p>Advanced detection, response, intelligence and management tools for growing websites. Every item remains (Soon) until its implementation and security tests are complete.</p></div></div>' +
			'<div class="bs-upgrade-grid">' + cards + '</div>' +
			'<section class="bs-panel bs-upgrade-comparison"><div class="bs-panel-heading"><div><h2>Free vs Pro</h2><p>AI Crawler Rules and Search Engine Rules remain fully available in Free.</p></div>' + statusBadge('Free + Add-on') + '</div><div class="bs-table-wrap"><table class="bs-table bs-comparison-table"><thead><tr><th>FEATURE</th><th>FREE</th><th>PRO ADD-ON</th></tr></thead><tbody>' + rows + '</tbody></table></div></section>' +
			'<div class="bs-upgrade-free-note"><span>' + icon('dashicons-shield-alt') + '</span><div><strong>Free stays useful. Pro adds more.</strong><p>You will never need a Pro license for standard AI Crawler Rules, Search Engine Rules, custom User-Agent rules, robots.txt integration, TOTP 2FA or Custom Login URL.</p></div></div>' +
			'<section class="bs-upgrade-bottom-cta"><div><strong>Ready for more advanced protection?</strong><p>Purchase and license activation will be available when the Pro add-on is released.</p></div><button type="button" class="button button-primary bs-wp-button" data-demo-action="purchase-pro">Purchase Pro ' + soonTag() + '</button></section>';
	}

	function settingsView() {
		var tabs = [['general', 'General'], ['privacy', 'Privacy & Logs'], ['advanced', 'Advanced'], ['tools', 'Tools']];
		var content = state.settingsTab === 'general' ? generalSettings() : state.settingsTab === 'privacy' ? privacySettings() : state.settingsTab === 'advanced' ? advancedSettings() : toolsSettings();
		return pageHeader('PREFERENCES', 'Settings', 'Manage logging, privacy, compatibility checks and configuration backups.') +
			moduleLayout(tabs, state.settingsTab, 'settings-tab', 'Settings sections', content);
	}

	function settingRow(title, description, control) {
		return '<div class="bs-setting-row"><div><strong>' + escapeHtml(title) + '</strong><small>' + escapeHtml(description) + '</small></div>' + control + '</div>';
	}

	function demoSwitch(name, checked) {
		return '<label class="bs-switch"><input type="checkbox" data-demo-toggle="' + escapeHtml(name) + '"' + (checked ? ' checked' : '') + '><span></span></label>';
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

	function toolItem(title, description, button, action) {
		return '<div class="bs-tool-item"><div><strong>' + escapeHtml(title) + '</strong><small>' + escapeHtml(description) + '</small></div><button type="button" class="bs-outline-button" data-demo-action="' + escapeHtml(action) + '">' + escapeHtml(button) + '</button></div>';
	}

	function applyBulkCrawlerAction(action) {
		var ids = Object.keys(state.selected).filter(function (id) { return state.selected[id]; });
		var changed = 0;
		var skipped = 0;
		allCrawlerProviders.forEach(function (provider) {
			if (ids.indexOf(provider.id) === -1) return;
			if (provider.protected && action !== 'Allow') { skipped++; return; }
			provider.action = action;
			provider.enabled = true;
			changed++;
		});
		state.selected = {};
		state.pendingBulkAction = '';
		toast('Demo only: ' + action + ' applied to ' + changed + ' provider(s).' + (skipped ? ' ' + skipped + ' protected core search crawler(s) were skipped.' : '') + ' Nothing was saved.');
		render();
	}

	var wbssPanels = new Map();

	function render() {
		var previous = app.querySelector('.bs-settings-content > [id$="-live"]');
		if (previous && previous.children.length && previous.closest('[data-wbss-view="traffic"], [data-wbss-view="hardening"], [data-wbss-view="crawlers"]') && previous.id !== 'bs-robots-txt-live') {
			wbssPanels.set(previous.id, previous);
		}
		app.innerHTML = shell();
		var main = app.querySelector('#bs-main-content');
		main.dataset.wbssView = wbssPreview ? 'preview' : state.view;
		if (state.view === 'overview') main.innerHTML = overviewView();
		if (state.view === 'crawlers') main.innerHTML = crawlerManagementView();
		if (state.view === 'firewall') main.innerHTML = pageHeader('PROTECTION', 'Firewall', 'Monitor or block suspicious requests that reach WordPress.') + firewallView();
		if (state.view === 'login') main.innerHTML = loginSecurityView();
		if (state.view === 'traffic') main.innerHTML = trafficControlView();
		if (state.view === 'malware') main.innerHTML = pageHeader('PROTECTION', 'Malware Scanner', 'Run a manual, batched, non-destructive scan of core files and wp-content PHP files.') + malwareView();
		if (state.view === 'hardening') main.innerHTML = hardeningView();
		if (state.view === 'activity') {
			main.innerHTML = '<div id="wbss-activity"></div>';
			window.wbssMountActivity();
		}
		if (state.view === 'settings') main.innerHTML = settingsView();
		if (state.view === 'upgrade') main.innerHTML = upgradeView();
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
	function demoAction(action) {
		if (action === 'reset-crawlers') {
			allCrawlerProviders.forEach(function (provider) { provider.enabled = true; provider.action = provider.defaultAction; });
			state.selected = {};
			state.crawlerSearch = '';
			state.crawlerCategory = 'all';
			toast('Demo crawler policies were reset. No live settings were changed.');
			render();
			return;
		}
		var messages = {
			'pro': 'Opening the BotSentry Pro add-on overview.',
			'purchase-pro': 'Demo only: Pro checkout and license purchase are not configured yet. The purchase button will connect to the official checkout when the add-on is released.',
			'scan': 'Demo only: no files were accessed or scanned. The real scanner will be implemented separately.',
			'export-bandwidth': 'Demo only: bandwidth values are illustrative estimates. Report export will be implemented with analytics.',
			'export-settings': 'Demo only: no settings have been stored or exported.',
			'import-settings': 'Demo only: settings import is not active yet.',
			'compat': 'Demo only: compatibility checks are not running yet.',
			'reset': 'Demo only: no settings were changed or reset.',
			'robots': 'Demo only: the live robots.txt file was not changed.',
			'proxy': 'Demo only: trusted proxy settings are not active.',
			'docs': 'Developer documentation will be added with the implementation milestones.',
			'add-ua': 'Demo only: custom User-Agent rules are not saved or enforced yet.',
			'reset-crawlers': 'Demo crawler policies were reset to their recommended sample defaults.',
			'xmlrpc-check': 'Demo only: XML-RPC settings were not changed.',
			'hardening-check': 'Demo only: no security headers or WordPress hardening settings were applied.'
		};
		toast(messages[action] || 'This control is part of the UI demo. Live functionality will be implemented in a later milestone.');
	}

	app.addEventListener('click', function (event) {
		if (event.target.closest('[data-wbss-preview]')) {
			wbssPreview = !wbssPreview;
			wbssReport = null;
			wbssError = false;
			render();
			return;
		}
		if (event.target.closest('[data-wbss-export]') && !wbssPreview && wbssReport && wbssReport.logging) {
			wbssExport();
			return;
		}
		var viewButton = event.target.closest('[data-view]');
		if (viewButton) {
			wbssPreview = false;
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
				if (moduleTabs[moduleIndex].state === 'crawlerTab') { state.crawlerSearch = ''; state.crawlerCategory = 'all'; state.selected = {}; state.pendingBulkAction = ''; state.pendingProviderBlock = ''; }
				render();
				var active = app.querySelector('.bs-settings-tab.is-active');
				if (active) active.focus({ preventScroll: true });
				return;
			}
		}
		var confirmBulkButton = event.target.closest('[data-confirm-bulk]');
		if (confirmBulkButton) {
			applyBulkCrawlerAction('Block');
			return;
		}
		var cancelBulkButton = event.target.closest('[data-cancel-bulk]');
		if (cancelBulkButton) {
			state.pendingBulkAction = '';
			render();
			return;
		}
		var confirmProviderBlock = event.target.closest('[data-confirm-provider-block]');
		if (confirmProviderBlock) {
			var pendingProvider = allCrawlerProviders.find(function (item) { return item.id === state.pendingProviderBlock; });
			if (pendingProvider && !pendingProvider.protected) pendingProvider.action = 'Block';
			state.pendingProviderBlock = '';
			toast('Demo only: the crawler policy was set to Block. Nothing was saved.');
			render();
			return;
		}
		var cancelProviderBlock = event.target.closest('[data-cancel-provider-block]');
		if (cancelProviderBlock) {
			state.pendingProviderBlock = '';
			render();
			return;
		}
		var bulkButton = event.target.closest('[data-bulk]');
		if (bulkButton) {
			var action = bulkButton.getAttribute('data-bulk');
			var ids = Object.keys(state.selected).filter(function (id) { return state.selected[id]; });
			if (!ids.length) {
				toast('Select at least one demo provider first.');
				return;
			}
			if (action === 'Block') {
				state.pendingBulkAction = 'Block';
				render();
				return;
			}
			applyBulkCrawlerAction(action);
			return;
		}
		var actionButton = event.target.closest('[data-demo-action]');
		if (actionButton) {
			demoAction(actionButton.getAttribute('data-demo-action'));
		}
	});

	app.addEventListener('change', function (event) {
		var providerEnabled = event.target.closest('[data-provider-enabled]');
		if (providerEnabled) {
			var enabledId = providerEnabled.getAttribute('data-provider-enabled');
			var enabledProvider = allCrawlerProviders.find(function (item) { return item.id === enabledId; });
			if (enabledProvider && !enabledProvider.protected) {
				enabledProvider.enabled = providerEnabled.checked;
				toast('Demo only: ' + enabledProvider.name + ' rule ' + (providerEnabled.checked ? 'enabled' : 'paused') + '. Nothing was saved.');
				render();
			}
			return;
		}
		var providerSelect = event.target.closest('[data-provider-action]');
		if (providerSelect) {
			var providerId = providerSelect.getAttribute('data-provider-action');
			var provider = allCrawlerProviders.find(function (item) { return item.id === providerId; });
			if (provider && !provider.protected && providerSelect.value === 'Block') {
				state.pendingProviderBlock = provider.id;
				render();
			} else if (provider && !provider.protected) {
				provider.action = providerSelect.value;
				var policyStatus = providerSelect.closest('.bs-provider-card').querySelector('.bs-provider-policy-status');
				if (policyStatus) policyStatus.innerHTML = statusBadge(provider.action);
				toast('Demo only: ' + provider.name + ' policy set to ' + providerSelect.value + '. Nothing was saved.');
			} else if (provider && provider.protected) {
				providerSelect.value = 'Allow';
				toast('Core search crawlers remain protected and cannot be blocked from this screen.');
			}
			return;
		}
		var selectAll = event.target.closest('#bs-select-all');
		if (selectAll) {
			var visibleProviders = (state.crawlerTab === 'ai' ? aiProviders : searchProviders).filter(function (provider) {
				var matchesSearch = (provider.name + ' ' + provider.description + ' ' + provider.agents).toLowerCase().indexOf(state.crawlerSearch.toLowerCase()) !== -1;
				var matchesCategory = state.crawlerCategory === 'all' || provider.category === state.crawlerCategory;
				return matchesSearch && matchesCategory;
			});
			visibleProviders.forEach(function (provider) { state.selected[provider.id] = selectAll.checked; });
			render();
			return;
		}
		var providerCheckbox = event.target.closest('[data-select-provider]');
		if (providerCheckbox) {
			state.selected[providerCheckbox.getAttribute('data-select-provider')] = providerCheckbox.checked;
			var count = Object.keys(state.selected).filter(function (id) { return state.selected[id]; }).length;
			var countElement = app.querySelector('#bs-selected-count');
			if (countElement) countElement.textContent = count + ' selected';
			var currentProviders = state.crawlerTab === 'ai' ? aiProviders : searchProviders;
			var blockableCount = currentProviders.filter(function (provider) { return !!state.selected[provider.id] && !provider.protected; }).length;
			var bulkButtons = app.querySelectorAll ? app.querySelectorAll('[data-bulk]') : [];
			Array.prototype.forEach.call(bulkButtons, function (button) {
				var action = button.getAttribute('data-bulk');
				button.disabled = action === 'Block' ? blockableCount === 0 : count === 0;
			});
			return;
		}
		if (event.target.id === 'bs-crawler-category') {
			state.crawlerCategory = event.target.value;
			render();
			return;
		}
	});

	app.addEventListener('input', function (event) {
		if (event.target.id === 'bs-crawler-search') {
			var cursor = event.target.selectionStart;
			state.crawlerSearch = event.target.value;
			render();
			var input = app.querySelector('#bs-crawler-search');
			if (input) {
				input.focus();
				input.setSelectionRange(cursor, cursor);
			}
		}
	});

	app.addEventListener('change', function (event) {
		if (event.target.matches('[data-demo-toggle]')) {
			var label = event.target.closest('.bs-setting-row');
			var setting = label ? label.querySelector('strong') : 'Setting';
			toast('Demo only: ' + (setting ? setting.textContent : 'Setting') + ' ' + (event.target.checked ? 'enabled' : 'disabled') + ' in this preview. Nothing was saved.');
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
