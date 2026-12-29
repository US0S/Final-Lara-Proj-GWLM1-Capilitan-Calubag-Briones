(() => {
    const dashboard = document.querySelector("[data-dashboard-charts]");
    const dataElement = dashboard?.querySelector("[data-dashboard-chart-data]");
    const Chart = window.Chart;

    if (!(dashboard instanceof HTMLElement) || !(dataElement instanceof HTMLScriptElement)) {
        console.error("Dashboard chart data is missing from the page.");
        return;
    }

    if (typeof Chart !== "function") {
        console.error("Chart.js is not available for the dashboard.");
        return;
    }

    let chartData;
    try {
        chartData = JSON.parse(dataElement.textContent || "");
    } catch (error) {
        console.error("Dashboard chart data could not be parsed.", error);
        return;
    }

    const palette = ["#04391a", "#166534", "#4d7c0f", "#b45309", "#6b7280", "#9a7b3f"];
    const formatNumber = new Intl.NumberFormat();

    const showEmptyState = (canvas) => {
        canvas.hidden = true;
        const emptyState = canvas.parentElement?.querySelector("[data-chart-empty]");
        if (emptyState instanceof HTMLElement) {
            emptyState.hidden = false;
        }
    };

    const createChart = (name, dataset, type) => {
        const canvas = dashboard.querySelector(`[data-dashboard-chart="${name}"]`);
        if (!(canvas instanceof HTMLCanvasElement)) {
            console.error(`The ${name} dashboard chart canvas is missing.`);
            return;
        }

        const labels = Array.isArray(dataset?.labels) ? dataset.labels : [];
        const values = Array.isArray(dataset?.values) ? dataset.values.map(Number) : [];
        const total = values.reduce((sum, value) => sum + (Number.isFinite(value) ? value : 0), 0);

        if (labels.length === 0 || total === 0) {
            showEmptyState(canvas);
            return;
        }

        const isBar = type === "bar";
        new Chart(canvas, {
            type,
            data: {
                labels,
                datasets: [
                    {
                        data: values,
                        backgroundColor: isBar ? "#166534" : palette,
                        borderColor: isBar ? "#04391a" : "#ffffff",
                        borderWidth: isBar ? 1 : 2,
                        borderRadius: isBar ? 2 : 0,
                        maxBarThickness: isBar ? 54 : undefined,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: !isBar,
                        position: "bottom",
                        labels: {
                            color: "#4b5563",
                            boxWidth: 10,
                            boxHeight: 10,
                            padding: 16,
                            usePointStyle: true,
                        },
                    },
                    tooltip: {
                        callbacks: {
                            label(context) {
                                const value = Number(context.raw) || 0;
                                return `${context.label}: ${formatNumber.format(value)}`;
                            },
                        },
                    },
                },
                ...(isBar
                    ? {
                          scales: {
                              x: {
                                  grid: { display: false },
                                  ticks: { color: "#6b7280" },
                              },
                              y: {
                                  beginAtZero: true,
                                  grid: { color: "#e5e7eb" },
                                  ticks: {
                                      color: "#6b7280",
                                      precision: 0,
                                  },
                              },
                          },
                      }
                    : {}),
            },
        });
    };

    createChart("purok", chartData.residentsByPurok, "bar");
    createChart("status", chartData.statusBreakdown, "doughnut");
})();
