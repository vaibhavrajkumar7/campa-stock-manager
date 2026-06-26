// assets/js/app.js

document.addEventListener('DOMContentLoaded', function () {

    // ── Sidebar Toggle (Mobile) ──────────────────────────────
    const sidebar  = document.getElementById('sidebar');
    const overlay  = document.createElement('div');
    overlay.className = 'sidebar-overlay';
    document.body.appendChild(overlay);

    function openSidebar()  { sidebar.classList.add('open');  overlay.classList.add('show'); }
    function closeSidebar() { sidebar.classList.remove('open'); overlay.classList.remove('show'); }

    document.getElementById('sidebarToggle')?.addEventListener('click', openSidebar);
    document.getElementById('sidebarClose')?.addEventListener('click', closeSidebar);
    overlay.addEventListener('click', closeSidebar);

    // ── Auto-dismiss Alerts ──────────────────────────────────
    document.querySelectorAll('.alert-success').forEach(el => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(el);
            bsAlert?.close();
        }, 4000);
    });

    // ── DataTables default init ──────────────────────────────
    if (typeof $ !== 'undefined' && $.fn.DataTable) {
        $('.datatable').DataTable({
            pageLength: 25,
            language: { search: '', searchPlaceholder: 'Search...' }
        });
    }

    // ── Number formatting helper ─────────────────────────────
    window.formatINR = function(n) {
        return '₹' + parseFloat(n).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    };

    // ── Confirm before dangerous form submits ───────────────
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm)) e.preventDefault();
        });
    });

    // ── Uppercase inputs ────────────────────────────────────
    document.querySelectorAll('.text-uppercase').forEach(el => {
        el.addEventListener('input', function() {
            const pos = this.selectionStart;
            this.value = this.value.toUpperCase();
            this.setSelectionRange(pos, pos);
        });
    });

    // ── Highlight active date filter ─────────────────────────
    const dateInputs = document.querySelectorAll('input[type="date"]');
    const today = new Date().toISOString().split('T')[0];
    dateInputs.forEach(inp => {
        if (inp.value === today) {
            inp.classList.add('border-primary');
        }
    });
});
