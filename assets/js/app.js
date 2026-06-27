/* ============================================================
   EduManage Pro — Global JavaScript
   ============================================================ */

// ─── API Helper ──────────────────────────────────────────────
const API = {
    headers() {
        return {
            'Content-Type': 'application/json',
            'X-CSRF-Token': CSRF_TOKEN,
        };
    },

    async get(endpoint, params = {}) {
        const url = new URL(APP_URL + endpoint, window.location.origin);
        Object.entries(params).forEach(([k, v]) => url.searchParams.set(k, v));
        const res = await fetch(url, { headers: this.headers() });
        return res.json();
    },

    async post(endpoint, data = {}) {
        const res = await fetch(APP_URL + endpoint, {
            method: 'POST',
            headers: this.headers(),
            body: JSON.stringify(data),
        });
        return res.json();
    },

    async put(endpoint, data = {}) {
        const res = await fetch(APP_URL + endpoint, {
            method: 'PUT',
            headers: this.headers(),
            body: JSON.stringify(data),
        });
        return res.json();
    },

    async delete(endpoint) {
        const res = await fetch(APP_URL + endpoint, {
            method: 'DELETE',
            headers: this.headers(),
        });
        return res.json();
    },
};

// ─── Toast Notifications ──────────────────────────────────────
const Toast = {
    icons: {
        success: 'fa-check-circle',
        error:   'fa-times-circle',
        warning: 'fa-exclamation-triangle',
        info:    'fa-info-circle',
    },

    show(message, type = 'info', duration = 4000) {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <i class="fas ${this.icons[type] || this.icons.info}"></i>
            <span>${message}</span>
        `;
        container.appendChild(toast);

        setTimeout(() => {
            toast.classList.add('exit');
            setTimeout(() => toast.remove(), 350);
        }, duration);
    },

    success(msg, dur) { this.show(msg, 'success', dur); },
    error(msg, dur)   { this.show(msg, 'error',   dur); },
    warning(msg, dur) { this.show(msg, 'warning', dur); },
    info(msg, dur)    { this.show(msg, 'info',    dur); },
};

// ─── Confirm Dialog ───────────────────────────────────────────
const Confirm = {
    _resolve: null,

    show(message, title = 'Confirm Action') {
        return new Promise(resolve => {
            this._resolve = resolve;
            document.getElementById('confirmTitle').textContent   = title;
            document.getElementById('confirmMessage').textContent = message;
            document.getElementById('confirmModal').classList.remove('hidden');
            document.getElementById('modalBackdrop').classList.remove('hidden');
            document.getElementById('modalBackdrop').classList.add('show');
        });
    },

    close(result) {
        document.getElementById('confirmModal').classList.add('hidden');
        document.getElementById('modalBackdrop').classList.remove('show');
        setTimeout(() => document.getElementById('modalBackdrop').classList.add('hidden'), 300);
        if (this._resolve) { this._resolve(result); this._resolve = null; }
    },
};

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('confirmOk')?.addEventListener('click',    () => Confirm.close(true));
    document.getElementById('confirmCancel')?.addEventListener('click', () => Confirm.close(false));
    document.getElementById('modalBackdrop')?.addEventListener('click', () => Confirm.close(false));
});

// ─── Sidebar Toggle ───────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    if (!sidebar || !toggleBtn) return;

    const isMobile = () => window.innerWidth <= 768;

    toggleBtn.addEventListener('click', () => {
        if (isMobile()) {
            sidebar.classList.toggle('open');
        } else {
            sidebar.classList.toggle('collapsed');
            const mainWrapper = document.querySelector('.main-wrapper');
            if (mainWrapper) {
                mainWrapper.style.marginLeft = sidebar.classList.contains('collapsed')
                    ? 'var(--sidebar-collapsed-width)'
                    : 'var(--sidebar-width)';
            }
            localStorage.setItem('sidebar_collapsed', sidebar.classList.contains('collapsed'));
        }
    });

    // Restore collapse state
    if (!isMobile() && localStorage.getItem('sidebar_collapsed') === 'true') {
        sidebar.classList.add('collapsed');
        const mainWrapper = document.querySelector('.main-wrapper');
        if (mainWrapper) mainWrapper.style.marginLeft = 'var(--sidebar-collapsed-width)';
    }

    // Close sidebar on outside click (mobile)
    document.addEventListener('click', e => {
        if (isMobile() && sidebar.classList.contains('open')
            && !sidebar.contains(e.target) && e.target !== toggleBtn) {
            sidebar.classList.remove('open');
        }
    });
});

// ─── Data Table Client-Side ───────────────────────────────────
class DataTable {
    constructor(tableId, options = {}) {
        this.table   = document.getElementById(tableId);
        this.options = { sortable: true, searchable: true, ...options };
        this.rows    = [];
        this.sortCol = -1;
        this.sortDir = 'asc';
        if (this.table) this.init();
    }

    init() {
        this.rows = Array.from(this.table.querySelectorAll('tbody tr'));

        if (this.options.sortable) {
            this.table.querySelectorAll('thead th[data-sort]').forEach((th, i) => {
                th.style.cursor = 'pointer';
                th.addEventListener('click', () => this.sortBy(th, i));
            });
        }
    }

    sortBy(th, colIdx) {
        const ths = this.table.querySelectorAll('thead th');
        ths.forEach(h => h.classList.remove('sort-asc', 'sort-desc'));

        if (this.sortCol === colIdx) {
            this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            this.sortCol = colIdx;
            this.sortDir = 'asc';
        }
        th.classList.add(`sort-${this.sortDir}`);

        const tbody = this.table.querySelector('tbody');
        this.rows.sort((a, b) => {
            const aVal = a.cells[colIdx]?.textContent.trim() || '';
            const bVal = b.cells[colIdx]?.textContent.trim() || '';
            const n = parseFloat(aVal) - parseFloat(bVal);
            const cmp = isNaN(n) ? aVal.localeCompare(bVal) : n;
            return this.sortDir === 'asc' ? cmp : -cmp;
        });
        tbody.append(...this.rows);
    }

    filter(query) {
        const q = query.toLowerCase();
        let visible = 0;
        this.rows.forEach(row => {
            const match = row.textContent.toLowerCase().includes(q);
            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });

        // Show/hide empty state
        const empty = this.table.parentElement.querySelector('.empty-search');
        if (empty) empty.style.display = visible === 0 ? '' : 'none';
        return visible;
    }
}

// ─── Search binding helper ────────────────────────────────────
function bindTableSearch(inputId, tableId) {
    const input = document.getElementById(inputId);
    const dt    = new DataTable(tableId);
    input?.addEventListener('input', e => dt.filter(e.target.value));
    return dt;
}

// ─── Modal helpers ────────────────────────────────────────────
function openModal(modalId) {
    const modal    = document.getElementById(modalId);
    const backdrop = document.getElementById('modalBackdrop');
    if (!modal || !backdrop) return;
    backdrop.classList.remove('hidden');
    requestAnimationFrame(() => backdrop.classList.add('show'));
    modal.classList.remove('hidden');
    modal.querySelector('[autofocus]')?.focus();
}

function closeModal(modalId) {
    const modal    = document.getElementById(modalId);
    const backdrop = document.getElementById('modalBackdrop');
    if (!modal) return;
    modal.classList.add('hidden');
    if (backdrop) {
        backdrop.classList.remove('show');
        setTimeout(() => backdrop.classList.add('hidden'), 300);
    }
}

// ─── Progress bar animation ────────────────────────────────────
function animateProgressBars() {
    document.querySelectorAll('.progress-fill[data-value]').forEach(el => {
        const val = parseFloat(el.dataset.value) || 0;
        requestAnimationFrame(() => { el.style.width = Math.min(100, val) + '%'; });
    });
}

// ─── GPA Ring ─────────────────────────────────────────────────
function renderGpaRing(containerId, gpa, maxGpa = 4.0) {
    const container = document.getElementById(containerId);
    if (!container) return;
    const r   = 44;
    const circ = 2 * Math.PI * r;
    const pct  = Math.min(1, gpa / maxGpa);
    const offset = circ * (1 - pct);
    const color = gpa >= 3.5 ? '#06b6d4' : gpa >= 2.5 ? '#7c3aed' : gpa >= 1.5 ? '#f59e0b' : '#ef4444';
    container.innerHTML = `
        <div class="gpa-ring-container">
            <div class="gpa-ring">
                <svg width="100" height="100" viewBox="0 0 100 100">
                    <defs>
                        <linearGradient id="gpaGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#7c3aed"/>
                            <stop offset="100%" stop-color="#06b6d4"/>
                        </linearGradient>
                    </defs>
                    <circle class="track" cx="50" cy="50" r="${r}" stroke-dasharray="${circ}" stroke-dashoffset="0"/>
                    <circle class="fill" cx="50" cy="50" r="${r}" stroke-dasharray="${circ}" stroke-dashoffset="${circ}" style="stroke:${color}"/>
                </svg>
                <div class="gpa-value" style="color:${color}">${gpa.toFixed(2)}</div>
            </div>
            <div class="gpa-label">GPA / ${maxGpa.toFixed(1)}</div>
        </div>
    `;
    // Animate
    setTimeout(() => {
        const fillEl = container.querySelector('.fill');
        if (fillEl) fillEl.style.strokeDashoffset = offset;
    }, 100);
}

// ─── Format helpers ───────────────────────────────────────────
function formatDate(dateStr) {
    if (!dateStr) return '—';
    return new Intl.DateTimeFormat('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(dateStr));
}

function gradeColor(letter) {
    const map = { 'A+':'#06b6d4','A':'#06b6d4','A-':'#10b981','B+':'#7c3aed','B':'#9d5cf5','B-':'#a78bfa','C+':'#f59e0b','C':'#f97316','D':'#f87171','F':'#ef4444' };
    return map[letter] || '#94a3b8';
}

// ─── Number counter animation ─────────────────────────────────
function animateCounter(el, target, duration = 1200) {
    const start = performance.now();
    const from  = parseFloat(el.textContent) || 0;
    const isFloat = String(target).includes('.');
    const step = ts => {
        const progress = Math.min((ts - start) / duration, 1);
        const ease = 1 - Math.pow(1 - progress, 3);
        const current = from + (target - from) * ease;
        el.textContent = isFloat ? current.toFixed(2) : Math.round(current);
        if (progress < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
}

// ─── Auto-animate counters on page ────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-counter]').forEach(el => {
        const target = parseFloat(el.dataset.counter);
        if (!isNaN(target)) animateCounter(el, target);
    });
    animateProgressBars();
});

// ─── Load student count in nav ────────────────────────────────
document.addEventListener('DOMContentLoaded', async () => {
    const badge = document.getElementById('nav-student-count');
    if (!badge) return;
    try {
        const data = await API.get('/api/students.php', { count: 1 });
        if (data.count !== undefined) badge.textContent = data.count;
    } catch { badge.remove(); }
});

// ─── Global search ────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    const search = document.getElementById('globalSearch');
    if (!search) return;
    let timeout;
    search.addEventListener('input', e => {
        clearTimeout(timeout);
        timeout = setTimeout(() => {
            const q = e.target.value.trim();
            if (q.length >= 2) {
                window.location.href = `${APP_URL}/pages/students/index.php?search=${encodeURIComponent(q)}`;
            }
        }, 500);
    });
});
