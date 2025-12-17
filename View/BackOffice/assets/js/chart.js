// View/BackOffice/assets/js/chart.js
// Chart.js Configuration for FESTIVO Forum Dashboard - Template Style

class ForumCharts {
    constructor() {
        this.colors = {
            primary: '#0d6efd',
            success: '#20c997', 
            warning: '#ffc107',
            danger: '#dc3545',
            info: '#0dcaf0',
            dark: '#2a3038',
            light: '#f8f9fa',
            secondary: '#6c757d'
        };

        this.charts = {};
        this.init();
    }

    init() {
        // Initialize all charts when DOM is loaded
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                this.initializeAllCharts();
            });
        } else {
            this.initializeAllCharts();
        }
    }

    initializeAllCharts() {
        this.initMonthlyActivityChart();
        this.initPopularPostsChart();
        this.initWeeklyActivityChart();
        this.initResponseRateChart();
        
        // Add resize listener
        window.addEventListener('resize', () => {
            this.handleResize();
        });
    }

    // Chart 1: Monthly Activity (Multiple Bar Chart)
    initMonthlyActivityChart() {
        const ctx = document.getElementById('monthlyActivityChart');
        if (!ctx) {
            console.warn('Monthly Activity Chart canvas not found');
            return;
        }

        try {
            const chartData = JSON.parse(ctx.getAttribute('data-chart') || '{}');
            
            this.charts.monthlyActivity = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: chartData.labels || ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun'],
                    datasets: [
                        {
                            label: 'Posts',
                            data: chartData.posts || [12, 19, 8, 15, 12, 10],
                            backgroundColor: this.colors.primary,
                            borderColor: this.colors.primary,
                            borderWidth: 1,
                            borderRadius: 4,
                        },
                        {
                            label: 'Commentaires',
                            data: chartData.comments || [25, 32, 18, 28, 22, 15],
                            backgroundColor: this.colors.success,
                            borderColor: this.colors.success,
                            borderWidth: 1,
                            borderRadius: 4,
                        },
                        {
                            label: 'Réponses',
                            data: chartData.replies || [15, 20, 12, 18, 16, 10],
                            backgroundColor: this.colors.warning,
                            borderColor: this.colors.warning,
                            borderWidth: 1,
                            borderRadius: 4,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                color: this.colors.light,
                                font: {
                                    size: 12,
                                    family: "'Open Sans', sans-serif"
                                },
                                padding: 10,
                                usePointStyle: true,
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(42, 48, 56, 0.95)',
                            titleColor: this.colors.light,
                            bodyColor: this.colors.light,
                            borderColor: this.colors.primary,
                            borderWidth: 1,
                            cornerRadius: 4,
                            displayColors: true,
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: this.colors.light,
                                font: {
                                    size: 11,
                                    family: "'Open Sans', sans-serif"
                                },
                                stepSize: 10
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false
                            }
                        },
                        x: {
                            ticks: {
                                color: this.colors.light,
                                font: {
                                    size: 11,
                                    family: "'Open Sans', sans-serif"
                                }
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false
                            }
                        }
                    },
                    animation: {
                        duration: 1000,
                        easing: 'easeOutQuart'
                    }
                }
            });
        } catch (error) {
            console.error('Error initializing Monthly Activity Chart:', error);
        }
    }

    // Chart 2: Popular Posts (Pie Chart)
    initPopularPostsChart() {
        const ctx = document.getElementById('popularPostsChart');
        if (!ctx) {
            console.warn('Popular Posts Chart canvas not found');
            return;
        }

        try {
            const chartData = JSON.parse(ctx.getAttribute('data-chart') || '{}');
            
            this.charts.popularPosts = new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: chartData.labels || ['Post 1', 'Post 2', 'Post 3', 'Post 4', 'Post 5'],
                    datasets: [{
                        data: chartData.data || [30, 25, 20, 15, 10],
                        backgroundColor: [
                            this.colors.primary,
                            this.colors.success,
                            this.colors.warning,
                            this.colors.info,
                            this.colors.secondary
                        ],
                        borderColor: this.colors.dark,
                        borderWidth: 2,
                        hoverOffset: 15
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                color: this.colors.light,
                                font: {
                                    size: 11,
                                    family: "'Open Sans', sans-serif"
                                },
                                padding: 15,
                                usePointStyle: true,
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(42, 48, 56, 0.95)',
                            titleColor: this.colors.light,
                            bodyColor: this.colors.light,
                            borderColor: this.colors.primary,
                            borderWidth: 1,
                            cornerRadius: 4,
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = Math.round((value / total) * 100);
                                    return `${label}: ${value} (${percentage}%)`;
                                }
                            }
                        }
                    },
                    animation: {
                        duration: 1000,
                        easing: 'easeOutQuart'
                    }
                }
            });
        } catch (error) {
            console.error('Error initializing Popular Posts Chart:', error);
        }
    }

    // Chart 3: Weekly Activity (Single Bar Chart)
    initWeeklyActivityChart() {
        const ctx = document.getElementById('weeklyActivityChart');
        if (!ctx) {
            console.warn('Weekly Activity Chart canvas not found');
            return;
        }

        try {
            const chartData = JSON.parse(ctx.getAttribute('data-chart') || '{}');
            
            this.charts.weeklyActivity = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: chartData.labels || ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
                    datasets: [{
                        label: 'Activité',
                        data: chartData.data || [15, 22, 18, 25, 30, 12, 8],
                        backgroundColor: this.colors.primary,
                        borderColor: this.colors.primary,
                        borderWidth: 1,
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(42, 48, 56, 0.95)',
                            titleColor: this.colors.light,
                            bodyColor: this.colors.light,
                            borderColor: this.colors.primary,
                            borderWidth: 1,
                            cornerRadius: 4
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: this.colors.light,
                                font: {
                                    size: 11,
                                    family: "'Open Sans', sans-serif"
                                },
                                stepSize: 5
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false
                            }
                        },
                        x: {
                            ticks: {
                                color: this.colors.light,
                                font: {
                                    size: 11,
                                    family: "'Open Sans', sans-serif"
                                }
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false
                            }
                        }
                    },
                    animation: {
                        duration: 1000,
                        easing: 'easeOutQuart'
                    }
                }
            });
        } catch (error) {
            console.error('Error initializing Weekly Activity Chart:', error);
        }
    }

    // Chart 4: Response Rate (Multiple Line Chart)
    initResponseRateChart() {
        const ctx = document.getElementById('responseRateChart');
        if (!ctx) {
            console.warn('Response Rate Chart canvas not found');
            return;
        }

        try {
            const chartData = JSON.parse(ctx.getAttribute('data-chart') || '{}');
            
            this.charts.responseRate = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartData.labels || ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun'],
                    datasets: [
                        {
                            label: 'Commentaires',
                            data: chartData.totalComments || [45, 52, 38, 67, 73, 59],
                            borderColor: this.colors.primary,
                            backgroundColor: 'transparent',
                            tension: 0.4,
                            borderWidth: 2,
                            pointBackgroundColor: this.colors.primary,
                            pointBorderColor: this.colors.light,
                            pointBorderWidth: 2,
                            pointRadius: 4,
                        },
                        {
                            label: 'Réponses',
                            data: chartData.replies || [25, 32, 20, 45, 38, 30],
                            borderColor: this.colors.success,
                            backgroundColor: 'transparent',
                            tension: 0.4,
                            borderWidth: 2,
                            pointBackgroundColor: this.colors.success,
                            pointBorderColor: this.colors.light,
                            pointBorderWidth: 2,
                            pointRadius: 4,
                        },
                        {
                            label: 'Taux (%)',
                            data: chartData.rates || [55, 62, 53, 67, 52, 51],
                            borderColor: this.colors.warning,
                            backgroundColor: 'transparent',
                            tension: 0.4,
                            borderWidth: 2,
                            borderDash: [5, 5],
                            pointBackgroundColor: this.colors.warning,
                            pointBorderColor: this.colors.light,
                            pointBorderWidth: 2,
                            pointRadius: 4,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                color: this.colors.light,
                                font: {
                                    size: 12,
                                    family: "'Open Sans', sans-serif"
                                },
                                padding: 10,
                                usePointStyle: true,
                            }
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            backgroundColor: 'rgba(42, 48, 56, 0.95)',
                            titleColor: this.colors.light,
                            bodyColor: this.colors.light,
                            borderColor: this.colors.primary,
                            borderWidth: 1,
                            cornerRadius: 4,
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label.includes('Taux')) {
                                        return `${label}: ${context.raw}%`;
                                    }
                                    return `${label}: ${context.raw}`;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: this.colors.light,
                                font: {
                                    size: 11,
                                    family: "'Open Sans', sans-serif"
                                }
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false
                            }
                        },
                        x: {
                            ticks: {
                                color: this.colors.light,
                                font: {
                                    size: 11,
                                    family: "'Open Sans', sans-serif"
                                }
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false
                            }
                        }
                    },
                    interaction: {
                        intersect: false,
                        mode: 'nearest'
                    },
                    animation: {
                        duration: 1000,
                        easing: 'easeOutQuart'
                    }
                }
            });
        } catch (error) {
            console.error('Error initializing Response Rate Chart:', error);
        }
    }

    // Handle window resize
    handleResize() {
        Object.values(this.charts).forEach(chart => {
            if (chart) {
                chart.resize();
            }
        });
    }

    // Method to update chart data dynamically
    updateChart(chartName, newData) {
        if (this.charts[chartName]) {
            this.charts[chartName].data = newData;
            this.charts[chartName].update();
        }
    }

    // Method to destroy all charts
    destroy() {
        Object.values(this.charts).forEach(chart => {
            if (chart) {
                chart.destroy();
            }
        });
        this.charts = {};
    }
}

// Initialize the charts when the script is loaded
const forumCharts = new ForumCharts();

// Make it available globally
window.forumCharts = forumCharts;