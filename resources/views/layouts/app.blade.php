<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Medquest - Internal Legal Document Monitoring</title>
    <link rel="icon" href="<?= base_url('assets/img/logo_medquest.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/style.css') ?>?v=mq_square_v23_drafting_rich" rel="stylesheet">
    <script>
    (function() {
        try {
            const savedTheme = localStorage.getItem('mq_theme') === 'dark' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        } catch (e) {
            document.documentElement.setAttribute('data-theme', 'light');
        }
    })();
    </script>
</head>
<body>

<?php if (is_logged_in()):
    $isDeptOpen = ($currPage === 'agreements' && $currDept !== 'ALL');
?>
<div class="app-layout">
    <div class="sidebar-backdrop no-print" id="sidebarBackdrop"></div>
    <aside class="app-sidebar no-print">
        <button type="button" class="sidebar-close-mobile" id="sidebarCloseBtn" aria-label="Close Menu">
            <i class="fas fa-times"></i>
        </button>
        <a href="<?= base_url('?page=agreements') ?>" class="sidebar-brand justify-content-center">
            <img src="<?= base_url('assets/img/logo_medquest.png') ?>" alt="Medquest Logo" class="sidebar-logo-centered">
        </a>

        <div class="sidebar-menu">
            <div class="sidebar-section-title">INTERNAL MENU</div>

            <a href="<?= base_url('?page=agreements') ?>"
               class="sidebar-link d-flex justify-content-between align-items-center <?= ($currPage === 'agreements' && $currDept === 'ALL') ? 'active' : '' ?>">
                <div class="d-flex align-items-center gap-2">
                    <span class="s-icon"><i class="fas fa-th-large"></i></span>
                    <span>Dashboard</span>
                </div>
                <?php if (is_superadmin() && !empty($pendingDraftingDocNoCount) && $pendingDraftingDocNoCount > 0): ?>
                    <span class="badge rounded-0 bg-warning text-dark fw-bold" style="font-size:0.64rem;" title="Drafting/Review menunggu Document Number"><?= $pendingDraftingDocNoCount ?></span>
                <?php endif; ?>
            </a>

            <div class="sidebar-section-title mt-3">ACTIONS &amp; NOTIFICATIONS</div>

            <a href="<?= base_url('?page=create' . ($currDept !== 'ALL' ? '&dept=' . urlencode($currDept) : '')) ?>"
               class="sidebar-link <?= $currPage === 'create' ? 'active' : '' ?>">
                <span class="s-icon"><i class="fas fa-plus"></i></span>
                <span>Add Document</span>
            </a>

            <?php if (empty($isDraftingReviewUser)): ?>
            <a href="<?= base_url('?page=import' . ($currDept !== 'ALL' ? '&dept=' . urlencode($currDept) : '')) ?>"
               class="sidebar-link <?= $currPage === 'import' ? 'active' : '' ?>">
                <span class="s-icon"><i class="fas fa-file-import"></i></span>
                <span>Import Excel</span>
            </a>
            <?php endif; ?>

            <a href="<?= base_url('?page=export' . ($currDept !== 'ALL' ? '&dept=' . urlencode($currDept) : '') . (($selectedDocType ?? 'ALL') !== 'ALL' ? '&doc_type=' . urlencode($selectedDocType) : '') . (($selectedProses ?? 'ALL') !== 'ALL' ? '&proses=' . urlencode($selectedProses) : '')) ?>"
               class="sidebar-link <?= $currPage === 'export' ? 'active' : '' ?>">
                <span class="s-icon"><i class="fas fa-file-export"></i></span>
                <span>Export Documents</span>
            </a>

            <a href="<?= base_url('?page=notifications') ?>"
               class="sidebar-link d-flex justify-content-between align-items-center <?= $currPage === 'notifications' ? 'active' : '' ?>">
                <div class="d-flex align-items-center gap-2">
                    <span class="s-icon"><i class="fas fa-bell"></i></span>
                    <span>Deadlines</span>
                </div>
                <?php if ($alertHCount > 0): ?>
                    <span class="badge rounded-0 bg-danger" style="font-size:0.66rem;"><?= $alertHCount ?></span>
                <?php endif; ?>
            </a>

            <?php if (is_strict_superadmin()): ?>
            <a href="<?= base_url('?page=user_approvals') ?>"
               class="sidebar-link d-flex justify-content-between align-items-center <?= $currPage === 'user_approvals' ? 'active' : '' ?>">
                <div class="d-flex align-items-center gap-2">
                    <span class="s-icon"><i class="fas fa-user-shield"></i></span>
                    <span>Account Approvals</span>
                </div>
                <?php if (!empty($pendingApprovalsCount) && $pendingApprovalsCount > 0): ?>
                    <span class="badge rounded-0 bg-warning text-dark fw-bold" style="font-size:0.66rem;"><?= $pendingApprovalsCount ?></span>
                <?php endif; ?>
            </a>
            <?php endif; ?>
        </div>

        <div class="sidebar-footer">
            <div class="sidebar-user-card mb-1">
                <div class="sidebar-avatar"><?= htmlspecialchars($user['kode_singkatan']) ?></div>
                <div class="overflow-hidden flex-grow-1">
                    <div class="fw-bold text-white text-truncate" style="font-size:0.76rem;"><?= htmlspecialchars($user['nama_lengkap']) ?></div>
                    <div class="text-white-50 text-truncate" style="font-size:0.68rem;">Code: <?= htmlspecialchars($user['kode_singkatan']) ?></div>
                </div>
                <span class="badge bg-white bg-opacity-10 text-white-50" style="font-size:0.66rem;" title="Your Total Documents"><?= $userTotalDocs ?></span>
            </div>
            <button type="button"
                    class="sidebar-link text-white-50 py-1 px-2 mb-1 w-100 border-0 bg-transparent text-start"
                    data-bs-toggle="modal"
                    data-bs-target="#modalChangePassword">
                <span class="s-icon" style="width:22px;height:22px;"><i class="fas fa-key"></i></span>
                <span style="font-size:0.74rem;">Change My Password</span>
            </button>
            <a href="<?= base_url('?page=logout') ?>" class="sidebar-link text-white-50 py-1 px-2 mb-0"
               onclick="return confirm('Sign out of account <?= htmlspecialchars($user['kode_singkatan']) ?>?')">
                <span class="s-icon" style="width:22px;height:22px;"><i class="fas fa-sign-out-alt"></i></span>
                <span style="font-size:0.74rem;">Log Out</span>
            </a>
        </div>
    </aside>

    <div class="app-main">
        <header id="main-header" class="app-topbar no-print">
            <div class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 440px;">
                <button type="button" id="sidebarToggleBtn" class="sidebar-toggle-btn" title="Toggle Sidebar" aria-label="Toggle Sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <form method="GET" action="<?= base_url() ?>" class="topbar-search">
                    <input type="hidden" name="page" value="agreements">
                    <input type="hidden" name="dept" value="<?= htmlspecialchars($currDept) ?>">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" name="q" placeholder="Search Documents" value="<?= htmlspecialchars(request('q', '')) ?>">
                </form>
            </div>

            <div class="topbar-actions">
                <div class="dropdown mq-topbar-theme">
                    <button class="btn btn-sm btn-light border fw-semibold text-dark dropdown-toggle d-inline-flex align-items-center gap-2 px-3" id="btnThemeToggle" style="font-size:0.76rem;border-radius: 0;" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-sun text-warning" id="iconThemeActive" style="font-size:0.74rem;"></i>
                        <span>Theme: <strong id="labelThemeActive">Light</strong></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="min-width:165px;border-radius: 0;">
                        <li>
                            <button type="button" class="dropdown-item small d-flex align-items-center justify-content-between py-1" id="themeOptLight" onclick="setMedquestTheme('light')">
                                <span><i class="fas fa-sun text-warning me-2"></i>Light</span>
                                <i class="fas fa-check text-primary" id="themeCheckLight"></i>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item small d-flex align-items-center justify-content-between py-1" id="themeOptDark" onclick="setMedquestTheme('dark')">
                                <span><i class="fas fa-moon text-info me-2"></i>Dark</span>
                                <i class="fas fa-check text-primary d-none" id="themeCheckDark"></i>
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="d-flex align-items-center gap-2 border-start ps-3 mq-topbar-user">
                    <div class="sidebar-avatar" style="width:28px;height:28px;font-size:0.7rem;background:#2b579a;">
                        <?= htmlspecialchars($user['kode_singkatan']) ?>
                    </div>
                    <div class="d-none d-md-block" style="line-height:1.15;">
                        <div class="fw-bold text-dark" style="font-size:0.76rem;"><?= htmlspecialchars($user['nama_lengkap']) ?></div>
                        <div class="text-muted" style="font-size:0.66rem;"><?= !empty($user['email']) ? htmlspecialchars($user['email']) : strtoupper((string) ($user['role'] ?? 'ADMIN')) ?></div>
                    </div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:0.68rem;">
                        <?= htmlspecialchars($user['kode_singkatan']) ?>
                    </span>
                </div>

                <?php if (is_strict_superadmin()): ?>
                <a href="<?= base_url('?page=user_approvals') ?>" class="topbar-icon-btn position-relative" title="User Account Approvals (Superadmin)">
                    <i class="fas fa-user-shield"></i>
                    <?php if (!empty($pendingApprovalsCount) && $pendingApprovalsCount > 0): ?>
                        <span class="dot-badge" style="background:#f59e0b !important;"></span>
                    <?php endif; ?>
                </a>
                <?php endif; ?>

                <a href="<?= base_url('?page=notifications') ?>" class="topbar-icon-btn" title="Deadline Email Notifications">
                    <i class="far fa-bell"></i>
                    <?php if ($alertHCount > 0): ?>
                        <span class="dot-badge"></span>
                    <?php endif; ?>
                </a>
            </div>
        </header>

        <main class="app-content">
            <div id="autoEmailToastContainer" class="no-print" style="position:fixed;bottom:20px;right:20px;z-index:9999;max-width:420px;pointer-events:none;"></div>

            <?php
            $flash = get_flash();
            if ($flash):
                $alertType = $flash['type'] === 'error' ? 'danger' : ($flash['type'] ?: 'info');
            ?>
                <div class="alert alert-<?= htmlspecialchars($alertType) ?> alert-dismissible fade show shadow-sm border-0 mb-3 py-2 small no-print" role="alert">
                    <i class="fas <?= $alertType === 'success' ? 'fa-check-circle' : ($alertType === 'danger' ? 'fa-exclamation-triangle' : 'fa-info-circle') ?> me-2"></i>
                    <?= $flash['message'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="padding:0.65rem;"></button>
                </div>
            <?php endif; ?>

            @yield('content')
        </main>

        <footer class="mq-footer no-print">
            <div class="mq-footer-main">
                <div class="mq-fluid-bar mq-footer-grid">
                    <div class="mq-footer-col mq-footer-about">
                        <div class="mq-footer-logo-box">
                            <img src="<?= base_url('assets/img/logo_medquest.png') ?>" alt="PT Medquest Jaya Global">
                        </div>
                        <p class="mq-footer-desc">
                            PT. Medquest Jaya Global since its establishment in 2004 concentrating in distributing medical device and pharmaceutical, by promoting innovation and latest technology. We currently distribute more than 30 leading brands in the world, which includes the equipment in the field of blood bank, diagnostics, research and industry.
                        </p>
                        <ul class="mq-footer-contacts">
                            <li><i class="fas fa-phone-volume"></i> <span>+62-21 39842961</span></li>
                            <li><i class="fas fa-envelope"></i> <a href="mailto:info@medquest.co.id">info@medquest.co.id</a></li>
                            <li><i class="fas fa-map-marker-alt"></i> <span>Menara Salemba 6th Fl Zone 1, Jl. Salemba Raya No. 5 - 5A, Jakarta Pusat 10440</span></li>
                        </ul>
                        <div class="mq-iso-badges">
                            <span class="mq-iso-pill"><i class="fas fa-certificate"></i> ISO 9001:2015 SGS Certified</span>
                            <span class="mq-iso-pill"><i class="fas fa-shield-alt"></i> ISO 37001:2016 Anti-Bribery</span>
                        </div>
                    </div>

                    <div class="mq-footer-col mq-footer-links">
                        <h4 class="mq-footer-title">Explore</h4>
                        <ul>
                            <li><a href="<?= base_url('?page=agreements') ?>">Agreement Dashboard</a></li>
                            <li><a href="<?= base_url('?page=create') ?>">Add New Agreement</a></li>
                            <li><a href="<?= base_url('?page=notifications') ?>">Deadline Monitoring</a></li>
                            <li><a href="<?= base_url('?page=smtp_settings') ?>">Email SMTP Settings</a></li>
                            <li><a href="https://medquest.co.id/" target="_blank" rel="noopener">Official Website (medquest.co.id)</a></li>
                            <li><a href="https://medquest.co.id/products/" target="_blank" rel="noopener">Products &amp; Calibration</a></li>
                            <li><a href="https://medquest.co.id/whistle-blowing-system/" target="_blank" rel="noopener">Whistle Blowing System (WBS)</a></li>
                        </ul>
                    </div>

                    <div class="mq-footer-col mq-footer-hotline">
                        <h4 class="mq-footer-title">Customer &amp; Internal Support</h4>
                        <div class="mq-hotline-card">
                            <div class="mq-hotline-icon"><i class="fas fa-headset"></i></div>
                            <div>
                                <div class="mq-hotline-label">Hotline Service 24 Hours</div>
                                <div class="mq-hotline-number">+62-21-29260000</div>
                            </div>
                        </div>
                        <div class="mq-footer-socials">
                            <a href="https://www.instagram.com/medquest_id/" target="_blank" rel="noopener" title="Instagram"><i class="fab fa-instagram"></i></a>
                            <a href="https://www.facebook.com/MedquestID" target="_blank" rel="noopener" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                            <a href="https://twitter.com/medquest_id" target="_blank" rel="noopener" title="X / Twitter"><i class="fab fa-twitter"></i></a>
                            <a href="https://medquest.co.id/contact-us/" target="_blank" rel="noopener" title="Contact Us"><i class="fas fa-external-link-alt"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mq-footer-bottom">
                <div class="mq-fluid-bar">
                    &copy; <?= date('Y') ?> <strong>PT Medquest Jaya Global</strong> &middot; Document System Monitoring (MJG-FOR-LAC.12-001-03). All Rights Reserved.
                </div>
            </div>
        </footer>
    </div>
</div>
<?php else: ?>
    <?php
    $flash = get_flash();
    if ($flash):
        $alertType = $flash['type'] === 'error' ? 'danger' : ($flash['type'] ?: 'info');
    ?>
        <div class="container pt-3" style="position:fixed;top:16px;left:0;right:0;z-index:9999;max-width:520px;">
            <div class="alert alert-<?= htmlspecialchars($alertType) ?> alert-dismissible fade show shadow border-0 py-2 small" role="alert">
                <?= $flash['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" style="padding:0.65rem;"></button>
            </div>
        </div>
    <?php endif; ?>

    @yield('content')

    <footer class="mq-auth-footer no-print">
        &copy; <?= date('Y') ?> <strong>PT Medquest Jaya Global</strong> &middot; Menara Salemba 6th Fl Zone 1, Jakarta Pusat &middot; Document System Monitoring
    </footer>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php if (is_logged_in()): ?>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
function mqTodayDMY() {
    const now = new Date();
    return String(now.getDate()).padStart(2, '0') + '/' + String(now.getMonth() + 1).padStart(2, '0') + '/' + now.getFullYear();
}

function mqBindAutoSlashDate(el) {
    if (!el || el.dataset.mqDateBound === '1') return;
    el.dataset.mqDateBound = '1';
    el.addEventListener('input', function(e) {
        if (e.inputType && e.inputType.startsWith('delete')) return;
        if (el.selectionStart !== el.value.length) return;
        const digits = el.value.replace(/\D/g, '').slice(0, 8);
        if (!digits) return;
        let formatted = digits;
        if (digits.length > 4) {
            formatted = digits.slice(0, 2) + '/' + digits.slice(2, 4) + '/' + digits.slice(4);
        } else if (digits.length > 2) {
            formatted = digits.slice(0, 2) + '/' + digits.slice(2);
        }
        if (el.value !== formatted && (/^\d+$/.test(el.value) || el.value.length <= formatted.length)) {
            el.value = formatted;
        }
    });
}

function mqInitDatePickers() {
    document.querySelectorAll('.mq-date-input').forEach(function(el) {
        mqBindAutoSlashDate(el);
        if (typeof window.flatpickr === 'function' && !el._flatpickr) {
            window.flatpickr(el, {
                dateFormat: 'd/m/Y',
                allowInput: true,
                disableMobile: true
            });
        }
    });
}

document.addEventListener('DOMContentLoaded', mqInitDatePickers);
</script>
<script>
(function() {
    const layoutEl = document.querySelector('.app-layout');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const backdrop = document.getElementById('sidebarBackdrop');
    const closeBtn = document.getElementById('sidebarCloseBtn');
    if (!layoutEl || !toggleBtn) return;

    const mobileQuery = window.matchMedia('(max-width: 991.98px)');
    const isMobile = () => mobileQuery.matches;

    if (localStorage.getItem('mq_sidebar_collapsed') === '1') {
        layoutEl.classList.add('sidebar-collapsed');
    }

    function closeMobileSidebar() {
        layoutEl.classList.remove('sidebar-mobile-open');
        document.body.classList.remove('mq-no-scroll');
    }

    toggleBtn.addEventListener('click', function() {
        if (isMobile()) {
            const willOpen = !layoutEl.classList.contains('sidebar-mobile-open');
            layoutEl.classList.toggle('sidebar-mobile-open', willOpen);
            document.body.classList.toggle('mq-no-scroll', willOpen);
            return;
        }
        layoutEl.classList.toggle('sidebar-collapsed');
        const isCollapsed = layoutEl.classList.contains('sidebar-collapsed');
        localStorage.setItem('mq_sidebar_collapsed', isCollapsed ? '1' : '0');
    });

    if (backdrop) backdrop.addEventListener('click', closeMobileSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeMobileSidebar);

    document.querySelectorAll('.app-sidebar a').forEach(function(link) {
        link.addEventListener('click', function() {
            if (isMobile() && link.getAttribute('data-bs-toggle') !== 'collapse') {
                closeMobileSidebar();
            }
        });
    });

    mobileQuery.addEventListener('change', function(e) {
        if (!e.matches) closeMobileSidebar();
    });
})();

function checkAndSendAutoExpiryEmails() {
    fetch('<?= base_url('cron_notify.php') ?>', { cache: 'no-store' })
        .then(res => res.json())
        .then(data => {
            if (data && data.sent_count > 0 && Array.isArray(data.details)) {
                const container = document.getElementById('autoEmailToastContainer');
                if (!container) return;
                data.details.forEach(item => {
                    const toastEl = document.createElement('div');
                    toastEl.className = 'alert alert-success shadow-lg border-success mb-2 p-3';
                    toastEl.style.pointerEvents = 'auto';
                    toastEl.innerHTML = `
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-bold"><i class="fas fa-paper-plane me-1"></i> Automated ${item.tipe} Email Sent!</div>
                                <div class="small mt-1">Notification for document <strong>${item.customer || ''}</strong> was sent automatically to <strong>${item.recipient} (${item.kode})</strong>.</div>
                            </div>
                            <button type="button" class="btn-close ms-2" onclick="this.parentElement.parentElement.remove()"></button>
                        </div>
                    `;
                    container.appendChild(toastEl);
                });
            }
        })
        .catch(() => {});
}

setTimeout(checkAndSendAutoExpiryEmails, 2000);
setInterval(checkAndSendAutoExpiryEmails, 20000);

function syncMedquestThemeUI(theme) {
    const isDark = (theme === 'dark');
    const iconEl = document.getElementById('iconThemeActive');
    const labelEl = document.getElementById('labelThemeActive');
    const checkLight = document.getElementById('themeCheckLight');
    const checkDark = document.getElementById('themeCheckDark');
    if (iconEl) {
        iconEl.className = isDark ? 'fas fa-moon text-info' : 'fas fa-sun text-warning';
    }
    if (labelEl) {
        labelEl.textContent = isDark ? 'Dark' : 'Light';
    }
    if (checkLight) {
        checkLight.classList.toggle('d-none', isDark);
    }
    if (checkDark) {
        checkDark.classList.toggle('d-none', !isDark);
    }
}

function setMedquestTheme(theme) {
    const normalized = (theme === 'dark') ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', normalized);
    try {
        localStorage.setItem('mq_theme', normalized);
    } catch (e) {}
    syncMedquestThemeUI(normalized);
}

document.addEventListener('DOMContentLoaded', function() {
    syncMedquestThemeUI(document.documentElement.getAttribute('data-theme') || 'light');
});
</script>

<div class="modal fade" id="modalChangePassword" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-0">
            <div class="modal-header mq-modal-header py-2 px-3">
                <h6 class="modal-title fw-bold mb-0"><i class="fas fa-key me-1"></i> Change My Password (<?= htmlspecialchars($user['kode_singkatan']) ?>)</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= base_url('?page=change_password') ?>">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Current Password <span class="text-danger">*</span></label>
                        <input type="password" name="current_password" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">New Password <span class="text-danger">*</span></label>
                        <input type="password" name="new_password" class="form-control form-control-sm" minlength="6" required>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small fw-semibold mb-1">Confirm New Password <span class="text-danger">*</span></label>
                        <input type="password" name="confirm_password" class="form-control form-control-sm" minlength="6" required>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold px-3">
                        <i class="fas fa-save me-1"></i> Save New Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
</body>
</html>
