@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="cp-header-row mb-3">
        <div class="d-flex align-items-center gap-2">
            <a href="<?= base_url('?page=agreements') ?>" class="btn btn-sm btn-light border fw-semibold px-3 py-1">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
            <h1 class="cp-page-title ms-1">Account Approvals</h1>
            <?php if ($countPending > 0): ?>
                <span class="badge bg-warning text-dark rounded-0 px-2 py-1 ms-1" style="font-size:0.72rem;"><?= $countPending ?> Pending</span>
            <?php endif; ?>
        </div>
        <?php if (is_strict_superadmin()): ?>
        <div>
            <button type="button" class="btn btn-sm btn-primary fw-bold px-3 py-1" data-bs-toggle="modal" data-bs-target="#modalCreateAccount">
                <i class="fas fa-user-plus me-1"></i> Create New Account
            </button>
        </div>
        <?php endif; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <a href="<?= base_url('?page=user_approvals&tab=pending') ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-0 p-3 transition-hover <?= $tab === 'pending' ? 'ring-primary border-warning' : '' ?>" style="background: #fffdf5; border-left: 4px solid #f59e0b !important;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">PENDING APPROVAL</div>
                            <div class="fs-3 fw-bold text-dark mt-1"><?= $countPending ?></div>
                            <div class="text-warning small fw-semibold mt-1">
                                <i class="fas fa-hourglass-half me-1"></i> Action Needed
                            </div>
                        </div>
                        <div class="rounded-0 d-flex align-items-center justify-content-center" style="width:50px;height:50px;background:#fef3c7;color:#d97706;font-size:22px;">
                            <i class="fas fa-user-clock"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-xl-3">
            <a href="<?= base_url('?page=user_approvals&tab=approved') ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-0 p-3 transition-hover <?= $tab === 'approved' ? 'ring-primary border-success' : '' ?>" style="background: #f6fdf9; border-left: 4px solid #10b981 !important;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">APPROVED</div>
                            <div class="fs-3 fw-bold text-dark mt-1"><?= $countApproved ?></div>
                            <div class="text-success small fw-semibold mt-1">
                                <i class="fas fa-check-circle me-1"></i> Active &amp; Ready
                            </div>
                        </div>
                        <div class="rounded-0 d-flex align-items-center justify-content-center" style="width:50px;height:50px;background:#d1fae5;color:#059669;font-size:22px;">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-xl-3">
            <a href="<?= base_url('?page=user_approvals&tab=rejected') ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-0 p-3 transition-hover <?= $tab === 'rejected' ? 'ring-primary border-danger' : '' ?>" style="background: #fff8f8; border-left: 4px solid #ef4444 !important;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">REJECTED</div>
                            <div class="fs-3 fw-bold text-dark mt-1"><?= $countRejected ?></div>
                            <div class="text-danger small fw-semibold mt-1">
                                <i class="fas fa-ban me-1"></i> Access Blocked
                            </div>
                        </div>
                        <div class="rounded-0 d-flex align-items-center justify-content-center" style="width:50px;height:50px;background:#fee2e2;color:#dc2626;font-size:22px;">
                            <i class="fas fa-user-times"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-xl-3">
            <a href="<?= base_url('?page=user_approvals&tab=all') ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm rounded-0 p-3 transition-hover <?= $tab === 'all' ? 'ring-primary border-primary' : '' ?>" style="background: #f8fafc; border-left: 4px solid #2b579a !important;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">TOTAL USERS</div>
                            <div class="fs-3 fw-bold text-dark mt-1"><?= $countTotal ?></div>
                            <div class="text-primary small fw-semibold mt-1">
                                <i class="fas fa-users me-1"></i> User Directory
                            </div>
                        </div>
                        <div class="rounded-0 d-flex align-items-center justify-content-center" style="width:50px;height:50px;background:#eff6ff;color:#2b579a;font-size:22px;">
                            <i class="fas fa-users-cog"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-0 mb-4">
        <div class="card-header bg-white border-bottom p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <ul class="nav nav-pills gap-1">
                <li class="nav-item">
                    <a class="nav-link fw-semibold px-3 py-2 <?= $tab === 'pending' ? 'active' : '' ?>" href="<?= base_url('?page=user_approvals&tab=pending' . ($search ? '&q=' . urlencode($search) : '')) ?>">
                        <i class="fas fa-hourglass-half me-1"></i> Pending Review
                        <?php if ($countPending > 0): ?>
                            <span class="badge rounded-0 bg-warning text-dark ms-1"><?= $countPending ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold px-3 py-2 <?= $tab === 'approved' ? 'active' : '' ?>" href="<?= base_url('?page=user_approvals&tab=approved' . ($search ? '&q=' . urlencode($search) : '')) ?>">
                        <i class="fas fa-check-circle me-1"></i> Approved
                        <span class="badge rounded-0 bg-light text-dark ms-1"><?= $countApproved ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold px-3 py-2 <?= $tab === 'rejected' ? 'active' : '' ?>" href="<?= base_url('?page=user_approvals&tab=rejected' . ($search ? '&q=' . urlencode($search) : '')) ?>">
                        <i class="fas fa-times-circle me-1"></i> Rejected
                        <span class="badge rounded-0 bg-light text-dark ms-1"><?= $countRejected ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold px-3 py-2 <?= $tab === 'all' ? 'active' : '' ?>" href="<?= base_url('?page=user_approvals&tab=all' . ($search ? '&q=' . urlencode($search) : '')) ?>">
                        <i class="fas fa-list me-1"></i> All Users
                        <span class="badge rounded-0 bg-light text-dark ms-1"><?= $countTotal ?></span>
                    </a>
                </li>
            </ul>

            <form method="GET" action="<?= base_url() ?>" class="d-flex align-items-center gap-2">
                <input type="hidden" name="page" value="user_approvals">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                <div class="input-group input-group-sm" style="min-width:240px;">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="q" class="form-control border-start-0" placeholder="Search name, code, email..." value="<?= htmlspecialchars($search) ?>">
                    <?php if ($search !== ''): ?>
                        <a href="<?= base_url('?page=user_approvals&tab=' . urlencode($tab)) ?>" class="btn btn-outline-secondary" title="Reset Search">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">Search</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small text-uppercase">
                    <tr>
                        <th class="ps-3" style="width:45px;">No</th>
                        <th>User &amp; Full Name</th>
                        <th>Code</th>
                        <th>Role (Edit)</th>
                        <th style="min-width:290px;">Department Access (Check for User)</th>
                        <th>Personal Email</th>
                        <th>Registered At</th>
                        <th>Status</th>
                        <th class="text-end pe-3" style="min-width:190px;">Superadmin Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($usersList)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <div class="py-4">
                                    <div class="rounded-0 bg-light d-inline-flex align-items-center justify-content-center mb-3" style="width:64px;height:64px;font-size:28px;">
                                        <i class="fas <?= $tab === 'pending' ? 'fa-check-double text-success' : 'fa-inbox text-secondary' ?>"></i>
                                    </div>
                                    <h6 class="fw-bold text-dark">
                                        <?= $tab === 'pending' ? 'No Accounts Pending Review' : 'No User Data Found' ?>
                                    </h6>
                                    <p class="small text-muted mb-0">
                                        <?= $tab === 'pending' ? 'All new account registrations have been reviewed and processed by the Superadmin.' : 'Please try a different search keyword or select another filter tab.' ?>
                                    </p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($usersList as $idx => $u):
                            $uStatus          = $u['status'] ?? 'approved';
                            $uRole            = strtolower($u['role'] ?? 'user');
                            $isAdminRole      = in_array($uRole, ['superadmin', 'admin'], true);
                            $isDraftRevRole   = ($uRole === 'drafting_review');
                            $isSelf           = ((int)$u['id'] === (int)$user['id']);
                            $userAllowedDepts = get_user_allowed_departments($u);
                            $hasAllDepts      = in_array('ALL', $userAllowedDepts, true);
                        ?>
                            <tr class="<?= $uStatus === 'pending' ? 'table-warning' : '' ?>" style="<?= $uStatus === 'pending' ? 'background-color: #fffdf5;' : '' ?>">
                                <td class="ps-3 fw-bold text-muted small"><?= $idx + 1 ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="sidebar-avatar rounded-0 text-white fw-bold d-flex align-items-center justify-content-center"
                                             style="width:36px;height:36px;font-size:0.8rem;background: <?= $isAdminRole ? '#2b579a' : '#64748b' ?>;">
                                            <?= htmlspecialchars($u['kode_singkatan']) ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($u['nama_lengkap']) ?></div>
                                            <?php if ($isSelf): ?>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:0.68rem;">Your Current Account</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-dark px-2 py-1 font-monospace fs-6">
                                        <?= htmlspecialchars($u['kode_singkatan']) ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="<?= base_url('?page=user_approvals&tab=' . urlencode($tab)) ?>" class="d-inline-block">
                                        @csrf
                                        <input type="hidden" name="action" value="set_role">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <select name="new_role"
                                                class="form-select form-select-sm fw-bold rounded-0 <?= $isAdminRole ? 'border-primary text-primary bg-primary-subtle' : 'border-secondary text-dark bg-light' ?>"
                                                style="min-width:165px;font-size:0.74rem;cursor:pointer;"
                                                onchange="this.form.submit()"
                                                <?= $isSelf ? 'title="Your own account role"' : 'title="Switch User Role"' ?>>
                                            <option value="admin" <?= in_array($uRole, ['admin', 'user', 'drafting_review'], true) ? 'selected' : '' ?>>ADMIN</option>
                                            <?php if ($uRole === 'superadmin' || is_strict_superadmin()): ?>
                                                <option value="superadmin" <?= $uRole === 'superadmin' ? 'selected' : '' ?>>SUPERADMIN</option>
                                            <?php endif; ?>
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <?php if ($isAdminRole): ?>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1" style="font-size:0.74rem;">
                                            <i class="fas fa-unlock-alt me-1"></i> All Departments (Full Admin Access)
                                        </span>
                                    <?php elseif ($isDraftRevRole): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1" style="font-size:0.74rem;">
                                            <i class="fas fa-file-signature me-1"></i> Exclusive: Drafting / Review Log (All Depts)
                                        </span>
                                    <?php else: ?>
                                        <form method="POST" action="<?= base_url('?page=user_approvals&tab=' . urlencode($tab)) ?>" class="m-0">
                                            @csrf
                                            <input type="hidden" name="action" value="update_departments">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <div class="d-flex flex-wrap gap-1 align-items-center">
                                                <?php foreach (($allDepartments ?? []) as $deptItem):
                                                    $dCode = strtoupper(trim((string)($deptItem['kode_dept'] ?? '')));
                                                    if ($dCode === '') continue;
                                                    $isChecked = $hasAllDepts || in_array($dCode, $userAllowedDepts, true);
                                                    $chkId = 'dept_chk_' . (int)$u['id'] . '_' . $dCode;
                                                ?>
                                                    <label for="<?= $chkId ?>"
                                                           class="d-inline-flex align-items-center gap-1 px-2 py-1 border small fw-bold user-select-none"
                                                           style="cursor:pointer;font-size:0.72rem;background:<?= $isChecked ? '#eff6ff' : '#f8fafc' ?>;color:<?= $isChecked ? '#1e40af' : '#64748b' ?>;border-color:<?= $isChecked ? '#93c5fd' : '#e2e8f0' ?> !important;"
                                                           title="<?= htmlspecialchars($deptItem['nama_dept'] ?? $dCode) ?>">
                                                        <input type="checkbox"
                                                               id="<?= $chkId ?>"
                                                               name="departments[]"
                                                               value="<?= htmlspecialchars($dCode) ?>"
                                                               class="form-check-input m-0"
                                                               style="width:13px;height:13px;cursor:pointer;"
                                                               onchange="this.form.submit()"
                                                               <?= $isChecked ? 'checked' : '' ?>>
                                                        <span><?= htmlspecialchars($dCode) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="small text-dark">
                                        <i class="fas fa-envelope text-muted me-1"></i><?= !empty($u['email']) ? htmlspecialchars($u['email']) : '<span class="text-muted fst-italic">-</span>' ?>
                                    </div>
                                </td>
                                <td class="small text-muted">
                                    <i class="far fa-calendar-alt me-1"></i><?= !empty($u['created_at']) ? strtoupper(date('d M Y H:i', strtotime($u['created_at']))) : '-' ?>
                                </td>
                                <td>
                                    <?php if ($uStatus === 'pending'): ?>
                                        <span class="badge bg-warning text-dark px-2 py-1 d-inline-flex align-items-center gap-1 shadow-sm">
                                            <i class="fas fa-hourglass-half"></i> Pending Approval
                                        </span>
                                    <?php elseif ($uStatus === 'approved'): ?>
                                        <span class="badge bg-success px-2 py-1 d-inline-flex align-items-center gap-1">
                                            <i class="fas fa-check-circle"></i> Approved
                                        </span>
                                    <?php elseif ($uStatus === 'rejected'): ?>
                                        <span class="badge bg-danger px-2 py-1 d-inline-flex align-items-center gap-1">
                                            <i class="fas fa-times-circle"></i> Rejected
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <?php if ($uStatus === 'pending'): ?>
                                            <form method="POST" action="<?= base_url('?page=user_approvals&tab=' . urlencode($tab)) ?>" class="d-inline" onsubmit="return confirm('Approve account <?= htmlspecialchars($u['nama_lengkap']) ?> (<?= htmlspecialchars($u['kode_singkatan']) ?>)? The user will be able to sign in immediately.');">
                                                @csrf
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn btn-success btn-sm fw-bold px-2 py-1 shadow-sm">
                                                    <i class="fas fa-check me-1"></i> Approve
                                                </button>
                                            </form>

                                            <form method="POST" action="<?= base_url('?page=user_approvals&tab=' . urlencode($tab)) ?>" class="d-inline" onsubmit="return confirm('Reject registration for <?= htmlspecialchars($u['nama_lengkap']) ?> (<?= htmlspecialchars($u['kode_singkatan']) ?>)?');">
                                                @csrf
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm fw-bold px-2 py-1 shadow-sm">
                                                    <i class="fas fa-times me-1"></i> Reject
                                                </button>
                                            </form>
                                        <?php elseif ($uStatus === 'approved'): ?>
                                            <form method="POST" action="<?= base_url('?page=user_approvals&tab=' . urlencode($tab)) ?>" class="d-inline" onsubmit="return confirm('Deactivate / reject account <?= htmlspecialchars($u['nama_lengkap']) ?>? The user will no longer be able to sign in.');">
                                                @csrf
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm px-2 py-1" title="Reject / Deactivate">
                                                    <i class="fas fa-ban me-1"></i> Deactivate
                                                </button>
                                            </form>
                                        <?php elseif ($uStatus === 'rejected'): ?>
                                            <form method="POST" action="<?= base_url('?page=user_approvals&tab=' . urlencode($tab)) ?>" class="d-inline" onsubmit="return confirm('Re-approve account <?= htmlspecialchars($u['nama_lengkap']) ?>?');">
                                                @csrf
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn btn-outline-success btn-sm fw-semibold px-2 py-1">
                                                    <i class="fas fa-redo me-1"></i> Re-Approve
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (!$isSelf): ?>
                                            <form method="POST" action="<?= base_url('?page=user_approvals&tab=' . urlencode($tab)) ?>" class="d-inline" onsubmit="return confirm('Are you sure you want to permanently delete user <?= htmlspecialchars($u['nama_lengkap']) ?> (<?= htmlspecialchars($u['kode_singkatan']) ?>)? This action cannot be undone.');">
                                                @csrf
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn btn-light btn-sm text-danger border px-2 py-1" title="Delete Permanently">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if (is_strict_superadmin()): ?>
<div class="modal fade" id="modalCreateAccount" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-0">
            <div class="modal-header mq-modal-header py-2 px-3">
                <h6 class="modal-title fw-bold mb-0"><i class="fas fa-user-plus me-1"></i> Create New Account (Superadmin)</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= base_url('?page=user_approvals&tab=' . urlencode($tab)) ?>">
                @csrf
                <input type="hidden" name="action" value="create_account">
                <div class="modal-body p-3">
                    <div class="row g-2">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold mb-1">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="nama_lengkap" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Initial Code <span class="text-danger">*</span></label>
                            <input type="text" name="kode_singkatan" class="form-control form-control-sm text-uppercase" minlength="2" maxlength="10" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Email Address (Optional)</label>
                            <input type="email" name="email" class="form-control form-control-sm" placeholder="Optional">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Department <span class="text-danger">*</span></label>
                            <select name="departemen" class="form-select form-select-sm" required>
                                <option value="ALL">ALL</option>
                                <?php foreach (($departments ?? $sidebarDepts ?? []) as $d): ?>
                                    <option value="<?= htmlspecialchars($d['kode_dept']) ?>"><?= htmlspecialchars($d['kode_dept']) ?> &mdash; <?= htmlspecialchars($d['nama_dept']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Role <span class="text-danger">*</span></label>
                            <select name="role" class="form-select form-select-sm" required>
                                <option value="admin">Admin (Full Access, No Create Account)</option>
                                <?php if (is_strict_superadmin()): ?>
                                    <option value="superadmin">Superadmin (Full Access + Create Account)</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control form-control-sm" minlength="6" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirm" class="form-control form-control-sm" minlength="6" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold px-3">
                        <i class="fas fa-check me-1"></i> Create &amp; Approve Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
@endsection
