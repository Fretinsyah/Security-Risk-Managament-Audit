// ============================================
// SRM AUDIT PLATFORM — MAIN JS
// ============================================

// Auto-dismiss alerts after 4 seconds
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        document.querySelectorAll('.alert.alert-success').forEach(function(el) {
            let bsAlert = bootstrap.Alert.getOrCreateInstance(el);
            bsAlert.close();
        });
    }, 4000);

    // Highlight active sidebar link
    const current = window.location.pathname;
    document.querySelectorAll('.sidebar-link').forEach(link => {
        if (link.getAttribute('href') && current.includes(link.getAttribute('href').split('/').slice(-2,-1)[0])) {
            link.classList.add('active');
        }
    });

    // Confirm delete
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });
});

// Risk Matrix color logic
function getRiskColor(score) {
    if (score <= 2) return '#198754';
    if (score <= 4) return '#ffc107';
    if (score <= 6) return '#fd7e14';
    return '#dc3545';
}

// Draw risk matrix heatmap
function drawRiskMatrix(canvasId) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    // Simple colored table approach via canvas
    const c = ctx.getContext('2d');
    const matrix = [
        [1, 2, 3],
        [2, 4, 6],
        [3, 6, 9]
    ];
    const labels = ['Low', 'Medium', 'High'];
    const w = ctx.width / 3;
    const h = ctx.height / 3;
    matrix.forEach((row, i) => {
        row.forEach((val, j) => {
            c.fillStyle = getRiskColor(val);
            c.fillRect(j * w, i * h, w, h);
            c.fillStyle = '#fff';
            c.font = 'bold 14px sans-serif';
            c.textAlign = 'center';
            c.textBaseline = 'middle';
            c.fillText(val, j * w + w/2, i * h + h/2);
        });
    });
}
