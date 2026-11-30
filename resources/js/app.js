import Chart from 'chart.js/auto';
import './user-autocomplete';
import './invitation-import';
import { Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm';

// Load Livewire through Vite so both its assets and update requests respect
// the URL prefix supplied by a trusted reverse proxy.
if (window.livewireScriptConfig) {
    Livewire.start();
}

const canvas = document.getElementById('registrations-chart');
const data = document.getElementById('registrations-data');
if (canvas && data) {
    const series = JSON.parse(data.textContent);
    new Chart(canvas, {
        type: 'line',
        data: { labels: series.labels, datasets: [{ label: 'Usuarios registrados', data: series.values, borderColor: '#5d9168', backgroundColor: '#6b9e7414', fill: true, borderWidth: 2, pointRadius: 3, pointBackgroundColor: '#fff', tension: 0.3 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0, color: '#9aa59c' }, grid: { color: '#eef1ed' }, border: { display: false } }, x: { grid: { display: false }, ticks: { color: '#9aa59c' }, border: { display: false } } } },
    });
}
