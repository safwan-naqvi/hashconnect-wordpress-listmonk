/**
 * WP Listmonk Bridge - Chart.js Configuration
 */

(function ($) {
    'use strict';

    $(document).ready(function () {
        // Initialize charts when data is available
        if (typeof wplmChartData !== 'undefined') {
            initCharts(wplmChartData);
        }
    });

    function initCharts(data) {
        // Doughnut Chart for Open Rates
        if ($('#wplm-open-rate-chart').length) {
            var openCtx = document.getElementById('wplm-open-rate-chart').getContext('2d');
            new Chart(openCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Opened', 'Unopened'],
                    datasets: [{
                        data: [data.openRate, 100 - data.openRate],
                        backgroundColor: ['#135e96', '#e2e3e5'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        title: {
                            display: true,
                            text: 'Open Rate'
                        }
                    }
                }
            });
        }

        // Line Chart for Campaign Performance
        if ($('#wplm-performance-chart').length && data.campaigns) {
            var perfCtx = document.getElementById('wplm-performance-chart').getContext('2d');
            new Chart(perfCtx, {
                type: 'line',
                data: {
                    labels: data.campaigns.map(c => c.name),
                    datasets: [
                        {
                            label: 'Opens',
                            data: data.campaigns.map(c => c.views),
                            borderColor: '#135e96',
                            backgroundColor: 'rgba(19, 94, 150, 0.1)',
                            tension: 0.3
                        },
                        {
                            label: 'Clicks',
                            data: data.campaigns.map(c => c.clicks),
                            borderColor: '#28a745',
                            backgroundColor: 'rgba(40, 167, 69, 0.1)',
                            tension: 0.3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'top'
                        },
                        title: {
                            display: true,
                            text: 'Campaign Performance'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }

        // Bar Chart for Subscriber Growth
        if ($('#wplm-growth-chart').length && data.growth) {
            var growthCtx = document.getElementById('wplm-growth-chart').getContext('2d');
            new Chart(growthCtx, {
                type: 'bar',
                data: {
                    labels: data.growth.map(g => g.month),
                    datasets: [{
                        label: 'New Subscribers',
                        data: data.growth.map(g => g.count),
                        backgroundColor: '#135e96'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: false
                        },
                        title: {
                            display: true,
                            text: 'Subscriber Growth'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
    }

})(jQuery);
