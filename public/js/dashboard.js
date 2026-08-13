
(function () {
    'use strict';

    var BASE      = document.documentElement.dataset.base || '';
    var tbody     = document.getElementById('leads-tbody');
    var pagDiv    = document.getElementById('leads-pagination');
    var countEl   = document.getElementById('lead-count');
    var toast     = document.getElementById('toast');
    var toastTimer = null;
    var curPage   = 1;

    // ── Toast ────────────────────────────────────────────────────
    function showToast(msg, type) {
        toast.textContent = (type === 'error' ? '✕ ' : '✓ ') + msg;
        toast.className = 'show toast--' + (type || 'success');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toast.className = ''; }, 3000);
    }

    // ── Escape HTML ──────────────────────────────────────────────
    function esc(v) {
        return String(v || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    // ── Status options from PHP ──────────────────────────────────
    var statusOptions = Array.from(
        document.querySelectorAll('#filter-status option')
    ).filter(function (o) { return o.value; }).map(function (o) { return o.value; });

    // ── Build one <tr> from lead JSON ────────────────────────────
    function buildRow(lead) {
        var date = (lead.created_at || '').split(' ')[0];
        var opts = statusOptions.map(function (s) {
            return '<option value="' + esc(s) + '"' + (s === lead.status ? ' selected' : '') + '>' + esc(s) + '</option>';
        }).join('');

        return '<tr>' +
            '<td><b>' + esc(lead.name) + '</b></td>' +
            '<td><a href="mailto:' + esc(lead.email) + '" style="color:var(--color-primary-light)">' + esc(lead.email) + '</a></td>' +
            '<td class="text-muted">' + esc(lead.phone) + '</td>' +
            '<td>' + esc(lead.source) + '</td>' +
            '<td class="status-cell" data-id="' + lead.id + '">' + esc(lead.status) + '</td>' +
            '<td class="text-muted text-sm">' + esc(date) + '</td>' +
            '<td><select class="status-select" data-lead-id="' + lead.id + '" data-current="' + esc(lead.status) + '" aria-label="Change status">' + opts + '</select></td>' +
            '</tr>';
    }

    // ── Render pagination ────────────────────────────────────────
    function renderPagination(p) {
        if (p.last_page <= 1) { pagDiv.innerHTML = ''; return; }

        var html = '';
        if (p.current_page > 1)
            html += '<a href="#" class="btn btn--ghost btn--sm" data-p="' + (p.current_page - 1) + '">← Prev</a> ';
        for (var i = 1; i <= p.last_page; i++)
            html += '<a href="#" class="btn btn--sm ' + (i === p.current_page ? 'btn--primary' : 'btn--ghost') + '" data-p="' + i + '">' + i + '</a> ';
        if (p.current_page < p.last_page)
            html += '<a href="#" class="btn btn--ghost btn--sm" data-p="' + (p.current_page + 1) + '">Next →</a>';

        pagDiv.innerHTML = html;

        pagDiv.querySelectorAll('[data-p]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                curPage = parseInt(a.dataset.p, 10);
                fetchLeads();
            });
        });
    }

    // ── Fetch leads from api/leads.php ───────────────────────────
    function fetchLeads() {
        var status = document.getElementById('filter-status').value;
        var source = document.getElementById('filter-source').value;
        var search = document.getElementById('filter-search').value.trim();

        var params = new URLSearchParams();
        params.set('page', curPage);
        if (status) params.set('status', status);
        if (source) params.set('source', source);
        if (search) params.set('search', search);

        fetch(BASE + '/leads?' + params.toString(), {
            headers: { 'Accept': 'application/json' }
        })
        .then(function (r) { return r.json(); })
        .then(function (json) {
            if (!json.success) { showToast(json.message || 'Error loading leads.', 'error'); return; }

            var leads = json.data || [];

            // Update count
            if (countEl) countEl.textContent = '(' + json.pagination.total + ')';

            // Render rows (JS loop using buildRow)
            if (leads.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--color-text-muted)">No leads found. Try adjusting your filters.</td></tr>';
            } else {
                tbody.innerHTML = leads.map(buildRow).join('');
                bindStatusSelects();
            }

            // Render pagination
            renderPagination(json.pagination);
        })
        .catch(function () { showToast('Network error. Please try again.', 'error'); });
    }

    // ── Filter buttons ───────────────────────────────────────────
    document.getElementById('filter-btn').addEventListener('click', function () {
        curPage = 1;
        fetchLeads();
    });



    // ── Status PATCH ─────────────────────────────────────────────
    function bindStatusSelects() {
        tbody.querySelectorAll('.status-select').forEach(function (sel) {
            sel.addEventListener('change', function () {
                var id  = parseInt(sel.dataset.leadId, 10);
                var cur = sel.dataset.current;
                var nw  = sel.value;
                if (nw === cur) return;

                sel.disabled = true;
                var body = new URLSearchParams();
                body.append('_method', 'PATCH');
                body.append('status', nw);

                fetch(BASE + '/leads/' + id, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                })
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    if (json.success) {
                        sel.dataset.current = nw;
                        var cell = tbody.querySelector('.status-cell[data-id="' + id + '"]');
                        if (cell) cell.textContent = nw;
                        showToast('Status updated to "' + nw + '"', 'success');
                    } else {
                        sel.value = cur;
                        showToast(json.message || 'Failed.', 'error');
                    }
                })
                .catch(function () { sel.value = cur; })
                .finally(function () { sel.disabled = false; });
            });
        });
    }

    // ── Load report via GET /leads/report ────────────────────────
    function loadReport() {
        var srcDiv = document.getElementById('report-by-source');

        fetch(BASE + '/leads/report', { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (json) {
            var sources = json.by_source || [];
            if (!sources.length) {
                srcDiv.innerHTML = '<p class="text-muted text-sm">No data for the last 30 days.</p>';
                return;
            }
            var html = '<table style="width:100%;border-collapse:collapse"><thead><tr>' +
                '<th style="text-align:left;padding:.4rem .6rem;color:var(--color-text-muted);font-size:.8rem">Source</th>' +
                '<th style="text-align:right;padding:.4rem .6rem;color:var(--color-text-muted);font-size:.8rem">Leads</th>' +
                '</tr></thead><tbody>';
            sources.forEach(function (row) {
                html += '<tr>' +
                    '<td style="padding:.4rem .6rem;color:var(--color-text);text-transform:capitalize">' + esc(row.source) + '</td>' +
                    '<td style="padding:.4rem .6rem;text-align:right;font-weight:600;color:var(--color-primary-light)">' + row.count + '</td>' +
                    '</tr>';
            });
            srcDiv.innerHTML = html + '</tbody></table>';
        })
        .catch(function () {
            srcDiv.innerHTML = '<p class="text-muted text-sm">Failed to load report.</p>';
        });
    }

    // Page load: fetch leads (so pagination renders correctly)
    fetchLeads();

    // Load report on page load
    loadReport();

})();
