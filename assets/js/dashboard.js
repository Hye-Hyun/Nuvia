(() => {
    if (typeof Chart !== 'function') {
        document.getElementById('trend-chart-error').hidden = false;
        return;
    }

    const canvas = document.getElementById('environment-chart');
    const metric = document.getElementById('trend-metric');
    const days = JSON.parse(document.getElementById('environment-data').textContent);
    const dayLength = 86_400_000;
    const formatDay = new Intl.DateTimeFormat('ko-KR', {
        month: 'numeric', day: 'numeric', timeZone: 'UTC',
    });
    const startTime = Date.parse(canvas.dataset.start + 'T00:00:00Z');
    const endTime = Date.parse(canvas.dataset.end + 'T00:00:00Z');
    const dates = [];
    for (let time = startTime; time <= endTime; time += dayLength) {
        dates.push(new Date(time).toISOString().slice(0, 10));
    }
    const readingsByDate = new Map(days.map(day => [day.measured_on, day]));
    const chartContainer = document.getElementById('trend-chart-container');
    const metricEmpty = document.getElementById('trend-metric-empty');
    chartContainer.hidden = false;

    const chart = new Chart(canvas, {
        type: 'line',
        data: {
            labels: dates.map((_, index) => formatDay.format(startTime + index * dayLength)),
            datasets: [{
                data: [],
                borderColor: '#105c59',
                backgroundColor: '#105c59',
                pointRadius: days.length === 1 ? 5 : 3,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: {
                    type: 'category',
                    offset: true,
                    ticks: { maxRotation: 0 },
                    grid: { display: false },
                },
                y: { title: { display: true }, ticks: { maxTicksLimit: 5 } },
            },
        },
    });

    function updateChart() {
        const option = metric.selectedOptions[0];
        const label = option.textContent;
        const unit = option.dataset.unit;
        const isPercentage = unit === '%';
        canvas.setAttribute('aria-label', '최근 7일의 일별 평균 ' + label);
        chart.data.datasets[0].label = label;
        const points = dates.map(date => {
            const value = readingsByDate.get(date)?.[metric.value];
            return value == null ? null : Math.round(Number(value) * 100) / 100;
        });
        chart.data.datasets[0].data = points;
        const hasPoints = points.some(value => value !== null);
        metricEmpty.hidden = hasPoints;
        chartContainer.hidden = !hasPoints;
        chart.options.scales.y.title.text = unit;
        chart.options.scales.y.min = isPercentage ? 0 : undefined;
        chart.options.scales.y.max = isPercentage ? 100 : undefined;
        chart.update();
    }

    document.getElementById('trend-metric-controls').hidden = false;
    metric.addEventListener('change', updateChart);
    updateChart();
})();
