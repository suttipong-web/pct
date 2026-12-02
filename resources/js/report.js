const status = document.getElementById('live-status');
let updating = false;

async function refreshReport() {
    if (document.hidden || updating) return;
    updating = true;
    try {
        const response = await fetch(window.location.href, { cache: 'no-store', headers: { Accept: 'text/html' } });
        if (!response.ok) throw new Error(`Report refresh failed: HTTP ${response.status}`);
        const fresh = new DOMParser().parseFromString(await response.text(), 'text/html');
        const ids = ['report-date', 'report-summary', 'report-patient-rows', 'report-table-footer', 'report-detail-heading',
            'report-detail-stats', 'report-chart', 'report-daily', 'report-events'];
        const updates = ids.flatMap((id) => {
            const current = document.getElementById(id);
            if (!current) return [];
            const next = fresh.getElementById(id);
            if (!next) throw new Error(`Missing report section: ${id}`);
            return [[current, next]];
        });
        if (updates.some(([current]) => current.contains(document.activeElement))) return;
        updates.forEach(([current, next]) => {
            if (current.outerHTML !== next.outerHTML) current.replaceWith(next);
        });
        status.textContent = '● รายงานอัปเดตอัตโนมัติทุก 5 วินาที';
        status.classList.remove('has-error');
    } catch (error) {
        console.error('Report refresh failed:', error);
        status.textContent = 'อัปเดตอัตโนมัติไม่สำเร็จ ระบบจะลองใหม่';
        status.classList.add('has-error');
    } finally {
        updating = false;
    }
}

if (status) {
    setInterval(refreshReport, 5000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) void refreshReport();
    });
}
