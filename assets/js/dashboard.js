'use strict';

(() => {
    const root = document.querySelector('[data-dashboard-endpoint]');
    if (!root || typeof Chart === 'undefined') return;

    const endpoint = root.dataset.dashboardEndpoint;
    const moneda = root.dataset.moneda || 'S/';
    const charts = {};

    const css = (name, fallback) => getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;
    const palette = () => [
        css('--ui-primary', '#0d6efd'), '#20c997', '#ffc107', '#dc3545', '#6f42c1', '#0dcaf0', '#fd7e14', '#198754'
    ];

    const money = value => `${moneda} ${Number(value || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
    const number = value => Number(value || 0).toLocaleString('es-PE');

    function updateKpis(data) {
        const map = {
            postulantes: number(data.postulantes),
            hoy: number(data.hoy),
            admitidos: number(data.admitidos),
            evaluados: number(data.evaluados),
            recaudado_hoy: money(data.recaudado_hoy),
            recaudado_mes: money(data.recaudado_mes)
        };
        Object.entries(map).forEach(([key, value]) => {
            const element = document.querySelector(`[data-kpi="${key}"]`);
            if (element) element.textContent = value;
        });
    }

    function renderChart(id, type, labels, values, label, options = {}) {
        const canvas = document.getElementById(id);
        if (!canvas) return;
        if (charts[id]) charts[id].destroy();
        const colors = palette();
        charts[id] = new Chart(canvas, {
            type,
            data: {
                labels,
                datasets: [{
                    label,
                    data: values,
                    backgroundColor: type === 'line' ? 'rgba(13,110,253,.14)' : colors,
                    borderColor: type === 'line' ? colors[0] : colors,
                    borderWidth: type === 'line' ? 3 : 1,
                    tension: .35,
                    fill: type === 'line'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: type !== 'bar' && type !== 'line', position: 'bottom' } },
                scales: (type === 'bar' || type === 'line') ? {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { grid: { display: false } }
                } : undefined,
                ...options
            }
        });
    }

    function fillCareerTable(rows) {
        const body = document.querySelector('[data-career-table]');
        if (!body) return;
        if (!rows.length) {
            body.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">No hay carreras activas.</td></tr>';
            return;
        }
        body.innerHTML = rows.map(row => {
            const vacantes = Number(row.vacantes || 0);
            const postulantes = Number(row.postulantes || 0);
            const admitidos = Number(row.admitidos || 0);
            const ocupacion = vacantes > 0 ? Math.min(100, Math.round((admitidos / vacantes) * 100)) : 0;
            return `<tr>
                <td><strong>${escapeHtml(row.codigo)}</strong><small class="d-block text-muted">${escapeHtml(row.nombre)}</small></td>
                <td class="text-center">${number(postulantes)}</td>
                <td class="text-center">${number(admitidos)}</td>
                <td class="text-center">${number(vacantes)}</td>
                <td><div class="progress dashboard-progress" role="progressbar" aria-valuenow="${ocupacion}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:${ocupacion}%">${ocupacion}%</div></div></td>
            </tr>`;
        }).join('');
    }

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = String(value ?? '');
        return div.innerHTML;
    }

    async function load() {
        const refreshButton = document.querySelector('[data-dashboard-refresh]');
        refreshButton?.setAttribute('disabled', 'disabled');
        try {
            const response = await fetch(endpoint, {headers: {'X-Requested-With': 'XMLHttpRequest'}, cache: 'no-store'});
            const payload = await response.json();
            if (!response.ok || !payload.ok) throw new Error(payload.mensaje || 'Error de carga');

            updateKpis(payload.resumen);
            fillCareerTable(payload.carreras || []);

            renderChart('chartCarreras', 'bar', (payload.carreras || []).map(x => x.codigo), (payload.carreras || []).map(x => Number(x.postulantes)), 'Postulantes');
            renderChart('chartResultados', 'doughnut', (payload.resultados || []).map(x => x.estado), (payload.resultados || []).map(x => Number(x.total)), 'Postulantes');
            renderChart('chartGenero', 'pie', (payload.generos || []).map(x => x.sexo === 'M' ? 'Masculino' : 'Femenino'), (payload.generos || []).map(x => Number(x.total)), 'Postulantes');
            renderChart('chartRecaudacion', 'line', (payload.pagos_mes || []).map(x => x.periodo), (payload.pagos_mes || []).map(x => Number(x.total)), 'Recaudación');

            const updated = document.querySelector('[data-dashboard-updated]');
            if (updated) updated.textContent = `Actualizado: ${payload.actualizado}`;
        } catch (error) {
            console.error(error);
            const updated = document.querySelector('[data-dashboard-updated]');
            if (updated) updated.textContent = 'No se pudo actualizar el dashboard.';
        } finally {
            refreshButton?.removeAttribute('disabled');
        }
    }

    document.querySelector('[data-dashboard-refresh]')?.addEventListener('click', load);
    load();
    window.setInterval(load, 60000);
})();
