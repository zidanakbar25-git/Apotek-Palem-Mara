import { initDaftarBelanjaModule } from './daftar-belanja';
import { initHargaModule } from './harga-calculator';
import { initStockOpnameModule } from './stock-opname';

const BULAN_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const SIDEBAR_STORAGE_KEY = 'apm_sidebar_collapsed';
const SESSION_TIMEOUT_SECONDS = 1800;

const EYE_OPEN_SVG = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
const EYE_OFF_SVG = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>';

const TOAST_ICONS = {
    success: '<svg class="ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>',
    warn: '<svg class="ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
    error: '<svg class="ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
};

let lastFocusedBeforeModal = null;

function showToast(message, variant = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container || !message) {
        return;
    }

    const el = document.createElement('div');
    el.className = 'toast' + (variant === 'error' ? ' toast-error' : variant === 'warn' ? ' toast-warn' : '');
    const iconSvg = TOAST_ICONS[variant] || TOAST_ICONS.success;
    const span = document.createElement('span');
    span.textContent = message;
    el.innerHTML = iconSvg;
    el.appendChild(span);
    container.appendChild(el);

    window.setTimeout(() => {
        el.style.opacity = '0';
        el.style.transition = 'opacity 0.2s ease';
        window.setTimeout(() => el.remove(), 220);
    }, 3200);
}

function openModal(id) {
    const modal = document.getElementById(id);
    if (!modal) {
        return;
    }

    lastFocusedBeforeModal = document.activeElement;
    modal.classList.add('open');

    const focusable = modal.querySelector('input:not([type="hidden"]), select, textarea, button');
    if (focusable) {
        window.setTimeout(() => focusable.focus(), 10);
    }
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.remove('open');
    }

    if (lastFocusedBeforeModal && typeof lastFocusedBeforeModal.focus === 'function') {
        lastFocusedBeforeModal.focus();
        lastFocusedBeforeModal = null;
    }
}

function printContent(html, mode = 'report') {
    const area = document.getElementById('printArea');
    if (!area) {
        return;
    }

    area.innerHTML = html;
    document.body.classList.remove('print-receipt', 'print-report');
    document.body.classList.add(mode === 'receipt' ? 'print-receipt' : 'print-report');
    window.print();
}

window.showToast = showToast;
window.openModal = openModal;
window.closeModal = closeModal;
window.printContent = printContent;

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-password-toggle');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) {
                return;
            }

            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(show));
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            btn.innerHTML = show ? EYE_OFF_SVG : EYE_OPEN_SVG;
        });
    });
}

function initSidebarAndDrawer() {
    const shell = document.getElementById('appShell');
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const collapseBtn = document.getElementById('sidebarCollapseBtn');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileCloseBtn = document.getElementById('mobileDrawerCloseBtn');

    if (!shell || !sidebar) {
        return;
    }

    const applyCollapsed = (collapsed) => {
        shell.classList.toggle('sidebar-collapsed', collapsed);
        if (collapseBtn) {
            collapseBtn.setAttribute('aria-expanded', String(!collapsed));
            collapseBtn.setAttribute(
                'aria-label',
                collapsed ? 'Bentangkan menu samping' : 'Ciutkan menu samping'
            );
        }
    };

    try {
        if (window.localStorage.getItem(SIDEBAR_STORAGE_KEY) === '1') {
            applyCollapsed(true);
        }
    } catch {
        // Ignore storage restrictions
    }

    if (collapseBtn) {
        collapseBtn.addEventListener('click', () => {
            const nextState = !shell.classList.contains('sidebar-collapsed');
            applyCollapsed(nextState);
            try {
                window.localStorage.setItem(SIDEBAR_STORAGE_KEY, nextState ? '1' : '0');
            } catch {
                // Ignore storage restrictions
            }
        });
    }

    const closeDrawer = (restoreFocus = false) => {
        sidebar.classList.remove('drawer-open');
        if (backdrop) {
            backdrop.classList.remove('open');
        }
        if (mobileMenuBtn) {
            mobileMenuBtn.setAttribute('aria-expanded', 'false');
            if (restoreFocus) {
                mobileMenuBtn.focus();
            }
        }
    };

    const openDrawer = () => {
        sidebar.classList.add('drawer-open');
        if (backdrop) {
            backdrop.classList.add('open');
        }
        if (mobileMenuBtn) {
            mobileMenuBtn.setAttribute('aria-expanded', 'true');
        }
        if (mobileCloseBtn) {
            mobileCloseBtn.focus();
        }
    };

    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', openDrawer);
    }
    if (mobileCloseBtn) {
        mobileCloseBtn.addEventListener('click', () => closeDrawer(true));
    }
    if (backdrop) {
        backdrop.addEventListener('click', () => closeDrawer(true));
    }

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        if (sidebar.classList.contains('drawer-open')) {
            closeDrawer(true);
        }

        document.querySelectorAll('.modal-backdrop.open').forEach((modal) => {
            closeModal(modal.id);
        });
    });
}

function initModals() {
    document.querySelectorAll('[data-open-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            openModal(trigger.getAttribute('data-open-modal'));
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            closeModal(trigger.getAttribute('data-close-modal'));
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
        backdrop.addEventListener('click', (event) => {
            if (event.target === backdrop) {
                closeModal(backdrop.id);
            }
        });
    });
}

function initClockAndSessionTimer() {
    const clockEl = document.getElementById('topbarClock');
    const shiftEl = document.getElementById('sidebarShiftInfo');
    const sessionEl = document.getElementById('sessionTimerBadge');
    const logoutForm = document.getElementById('logoutForm');

    if (!clockEl && !shiftEl && !sessionEl) {
        return;
    }

    let idleSeconds = Number(sessionEl?.dataset.timeout || SESSION_TIMEOUT_SECONDS);
    let loggedOut = false;

    const resetIdle = () => {
        idleSeconds = Number(sessionEl?.dataset.timeout || SESSION_TIMEOUT_SECONDS);
    };

    ['click', 'keydown', 'mousemove', 'touchstart'].forEach((ev) => {
        document.addEventListener(ev, resetIdle, { passive: true });
    });

    const updateClock = () => {
        const now = new Date();
        const dateStr = `${now.getDate()} ${BULAN_ID[now.getMonth()]} ${now.getFullYear()}`;
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        const shift = now.getHours() < 15 ? 'Pagi' : 'Malam';

        if (clockEl) {
            clockEl.textContent = `${dateStr} • ${hh}:${mm} WIB (Shift ${shift})`;
        }
        if (shiftEl) {
            shiftEl.textContent = `Shift ${shift}`;
        }
    };

    updateClock();

    window.setInterval(() => {
        updateClock();

        if (!sessionEl || loggedOut) {
            return;
        }

        idleSeconds = Math.max(0, idleSeconds - 1);
        const mins = String(Math.floor(idleSeconds / 60)).padStart(2, '0');
        const secs = String(idleSeconds % 60).padStart(2, '0');
        sessionEl.textContent = `Sesi ${mins}:${secs}`;

        if (idleSeconds <= 0 && logoutForm) {
            loggedOut = true;
            showToast('Sesi berakhir otomatis karena tidak aktif selama 30 menit.', 'warn');
            window.setTimeout(() => logoutForm.submit(), 400);
        }
    }, 1000);
}

function initFlashToasts() {
    const container = document.getElementById('toastContainer');
    if (!container) {
        return;
    }

    ['success', 'warn', 'error'].forEach((variant) => {
        const msg = container.getAttribute(`data-flash-${variant}`);
        if (msg) {
            showToast(msg, variant);
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initPasswordToggles();
    initSidebarAndDrawer();
    initModals();
    initClockAndSessionTimer();
    initFlashToasts();
    initHargaModule();
    initStockOpnameModule();
    initDaftarBelanjaModule();
});
