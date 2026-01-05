document.addEventListener('DOMContentLoaded', () => {
    if (!window.AtmosphereData) return;
    const data = window.AtmosphereData;

    const mapEl = document.getElementById('map');
    if (mapEl) {
        const map = L.map('map').setView([data.lat, data.lon], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        L.marker([data.lat, data.lon]).addTo(map)
         .bindPopup('Vous êtes ici').openPopup();

        if (data.poi && data.poi.length === 2) {
            L.marker([data.poi[1], data.poi[0]], {
                icon: L.divIcon({
                    className: 'custom-poi-marker', 
                    html: '🚆', 
                    iconSize: [30, 30], 
                    iconAnchor: [15, 15]
                })
            }).addTo(map).bindPopup('<b>Gare de Nancy</b>');
        }

        document.querySelectorAll('#incidents li').forEach(li => {
            const lat = li.dataset.lat;
            const lon = li.dataset.lon;
            if (lat && lon) {
                L.marker([lat, lon]).addTo(map)
                 .bindPopup(`<b>${li.dataset.type}</b><br>${li.dataset.desc}`);
            }
        });
    }

    const chartEl = document.getElementById('covidChart');
    if (chartEl) {
        new Chart(chartEl.getContext('2d'), {
            type: 'line',
            data: {
                datasets: [
                    {
                        label: 'Incidence',
                        data: data.covid.map(d => ({ x: d.date, y: d.incid })),
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.05)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 3,
                        pointRadius: 0,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Hospitalisations',
                        data: data.covid.map(d => ({ x: d.date, y: d.hosp })),
                        borderColor: '#ef4444',
                        borderDash: [5, 5],
                        fill: false,
                        tension: 0.4,
                        borderWidth: 2,
                        pointRadius: 0,
                        yAxisID: 'y1'
                    },
                    {
                        label: 'Réanimations',
                        data: data.covid.map(d => ({ x: d.date, y: d.rea })),
                        borderColor: '#7c3aed',
                        fill: false,
                        tension: 0.4,
                        borderWidth: 2,
                        pointRadius: 0,
                        yAxisID: 'y1'
                    },
                    {
                        label: 'Eaux usées (Maxéville)',
                        data: data.sumeau.map(d => ({ x: d.date, y: d.val })),
                        borderColor: '#0d9488',
                        fill: false,
                        tension: 0.4,
                        borderWidth: 2,
                        pointRadius: 4,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { 
                    legend: { display: false },
                    tooltip: { 
                        backgroundColor: 'rgba(0,0,0,0.8)', 
                        padding: 12, 
                        bodySpacing: 6 
                    }
                },
                scales: { 
                    y: { 
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: { 
                            display: true, 
                            text: 'Incidence (p. 100k)', 
                            font: { size: 10 } 
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: { 
                            display: true, 
                            text: 'Effectifs / Concentration', 
                            font: { size: 10 } 
                        },
                        grid: { drawOnChartArea: false }
                    },
                    x: { 
                        type: 'time', 
                        time: { unit: 'day' }, 
                        grid: { display: false }, 
                        ticks: { 
                            maxRotation: 0, 
                            autoSkip: true, 
                            maxTicksLimit: 6 
                        } 
                    }
                }
            }
        });
    }
});
