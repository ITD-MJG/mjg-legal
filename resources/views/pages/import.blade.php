@extends('layouts.app')

@section('content')
<div class="cp-header-row mb-3">
    <div class="d-flex align-items-center gap-2">
        <a href="<?= base_url('?page=agreements') ?>" class="btn btn-sm btn-light border fw-semibold px-3 py-1 rounded-0">
            <i class="fas fa-arrow-left me-1"></i> Back
        </a>
        <h1 class="cp-page-title ms-1 mb-0">Import Documents from Excel</h1>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="dropdown">
            <button type="button" class="btn btn-sm btn-outline-success fw-semibold px-3 py-1 rounded-0 dropdown-toggle" data-bs-toggle="dropdown">
                <i class="fas fa-file-excel me-1"></i> Download Excel Template (.xlsx)
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border rounded-0 p-1" style="min-width:250px;">
                <li>
                    <a class="dropdown-item small py-2 fw-semibold" href="<?= base_url('?page=import&download_template=ALL') ?>">
                        <i class="fas fa-layer-group text-primary me-2"></i>All Types Template (Recommended)
                    </a>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <a class="dropdown-item small py-1" href="<?= base_url('?page=import&download_template=COOPERATION') ?>">
                        <i class="fas fa-handshake text-primary me-2"></i>Cooperation Agreement Format
                    </a>
                </li>
                <li>
                    <a class="dropdown-item small py-1" href="<?= base_url('?page=import&download_template=COMPANY') ?>">
                        <i class="fas fa-building text-success me-2"></i>Original Company Doc Format
                    </a>
                </li>
                <li>
                    <a class="dropdown-item small py-1" href="<?= base_url('?page=import&download_template=PRINCIPAL') ?>">
                        <i class="fas fa-certificate text-purple me-2" style="color:#6b21a8;"></i>Principal Document Format
                    </a>
                </li>
                <li>
                    <a class="dropdown-item small py-1" href="<?= base_url('?page=import&download_template=DRAFTING_REVIEW') ?>">
                        <i class="fas fa-file-signature text-warning me-2"></i>Drafting / Review Log Format
                    </a>
                </li>
            </ul>
        </div>
    </div>
</div>

<div class="cp-table-card mt-0 mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center pb-2 mb-3 border-bottom gap-2">
        <div>
            <h6 class="fw-bold text-dark mb-1">
                <i class="fas fa-file-upload text-primary me-1"></i> Step 1: Upload Excel File (.xlsx / .csv)
            </h6>
            <div class="small text-muted">
                Supports files exported directly from this website (<strong>Export Excel</strong>) or filled from the templates above. Dates, document type, expiry urgency, and status (<strong>Submission / On Process / Completed</strong>) are automatically detected.
            </div>
        </div>
    </div>

    <form method="POST" action="<?= base_url('?page=import') ?>" enctype="multipart/form-data" class="row g-3 align-items-end">
        @csrf
        <input type="hidden" name="action" value="preview">

        <div class="col-lg-4 col-md-6">
            <label class="form-label fw-bold small mb-1">Excel / CSV File <span class="text-danger">*</span></label>
            <input type="file" name="excel_file" accept=".xlsx,.csv" class="form-control form-control-sm rounded-0" required>
        </div>

        <div class="col-lg-3 col-md-6">
            <label class="form-label fw-bold small mb-1">Document Type</label>
            <select name="doc_type_mode" class="form-select form-select-sm rounded-0">
                <option value="AUTO" <?= (($preview['options']['doc_type_mode'] ?? 'AUTO') === 'AUTO') ? 'selected' : '' ?>>Auto-Detect from Excel (Recommended)</option>
                <option value="COOPERATION" <?= (($preview['options']['doc_type_mode'] ?? '') === 'COOPERATION') ? 'selected' : '' ?>>Force: COOPERATION AGREEMENT</option>
                <option value="COMPANY" <?= (($preview['options']['doc_type_mode'] ?? '') === 'COMPANY') ? 'selected' : '' ?>>Force: ORIGINAL COMPANY DOC</option>
                <option value="PRINCIPAL" <?= (($preview['options']['doc_type_mode'] ?? '') === 'PRINCIPAL') ? 'selected' : '' ?>>Force: PRINCIPAL DOCUMENT</option>
                <option value="DRAFTING_REVIEW" <?= (($preview['options']['doc_type_mode'] ?? '') === 'DRAFTING_REVIEW') ? 'selected' : '' ?>>Force: DRAFTING / REVIEW LOG</option>
            </select>
        </div>

        <div class="col-lg-2 col-md-4">
            <label class="form-label fw-bold small mb-1">Default Dept (Fallback)</label>
            <select name="default_dept" class="form-select form-select-sm rounded-0">
                <?php foreach ($importDepts as $d): ?>
                    <option value="<?= htmlspecialchars(strtoupper($d['kode_dept'])) ?>" <?= (($preview['options']['default_dept'] ?? $defaultImportDept) === strtoupper($d['kode_dept'])) ? 'selected' : '' ?>>
                        <?= htmlspecialchars(strtoupper($d['kode_dept'])) ?> &mdash; <?= htmlspecialchars($d['nama_dept']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-lg-3 col-md-8">
            <label class="form-label fw-bold small mb-1">Status Detection (Submission / On Process)</label>
            <select name="status_mode" class="form-select form-select-sm rounded-0">
                <option value="AUTO" <?= (($preview['options']['status_mode'] ?? 'AUTO') === 'AUTO') ? 'selected' : '' ?>>Auto-Detect from Excel &amp; Content</option>
                <option value="PENGAJUAN" <?= (($preview['options']['status_mode'] ?? '') === 'PENGAJUAN') ? 'selected' : '' ?>>Force: Submission</option>
                <option value="BERJALAN" <?= (($preview['options']['status_mode'] ?? '') === 'BERJALAN') ? 'selected' : '' ?>>Force: On Process (In Progress)</option>
                <option value="SELESAI" <?= (($preview['options']['status_mode'] ?? '') === 'SELESAI') ? 'selected' : '' ?>>Force: Completed</option>
                <option value="CANCELED" <?= (($preview['options']['status_mode'] ?? '') === 'CANCELED') ? 'selected' : '' ?>>Force: Canceled</option>
            </select>
        </div>

        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center pt-2 border-top gap-2">
            <div class="small text-muted">
                <strong>Auto Rules:</strong> Expired (&lt;0d) = <span class="text-danger fw-bold">Soft Red</span> &bull; Near Deadline (&le;90d) = <span class="fw-bold" style="color:#b45309;">Soft Yellow</span> &bull; Active (&gt;90d / N/A) = <span class="text-dark fw-bold">Default White</span> &bull; Completed = <span class="text-success fw-bold">Soft Green</span>
            </div>
            <button type="submit" class="btn btn-sm btn-primary fw-bold px-4 py-2 rounded-0">
                <i class="fas fa-search me-1"></i> Upload &amp; Preview Data
            </button>
        </div>
    </form>
</div>

<?php if (!empty($preview['rows'])):
    $pSummary = $preview['summary'] ?? [];
    $pRows = $preview['rows'] ?? [];
    $dupCount = count(array_filter($pRows, fn ($r) => !empty($r['duplicate_id'])));
?>
<div class="cp-table-card mt-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
        <div>
            <h6 class="fw-bold text-dark mb-1">
                <i class="fas fa-table text-success me-1"></i> Step 2: Review Auto-Detected Dates, Deadlines &amp; Status Before Saving
            </h6>
            <div class="small text-muted">
                File: <strong><?= htmlspecialchars($preview['filename'] ?? 'Excel File') ?></strong> &bull;
                Found <strong><?= (int) ($pSummary['total'] ?? count($pRows)) ?></strong> document row(s)
                <?php if (!empty($preview['skipped'])): ?>
                    &bull; <span class="text-warning-emphasis fw-semibold"><?= count($preview['skipped']) ?> empty/incomplete row(s) skipped</span>
                <?php endif; ?>
                <?php if ($dupCount > 0): ?>
                    &bull; <span class="text-danger fw-semibold"><?= $dupCount ?> existing Document No. detected</span>
                <?php endif; ?>
            </div>
        </div>

        <form method="POST" action="<?= base_url('?page=import') ?>" class="m-0">
            @csrf
            <input type="hidden" name="action" value="clear_preview">
            <button type="submit" class="btn btn-sm btn-outline-secondary rounded-0">
                <i class="fas fa-times me-1"></i> Discard Preview
            </button>
        </form>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3 small">
        <span class="badge bg-light text-dark border px-2 py-1 rounded-0">Total: <?= (int) ($pSummary['total'] ?? 0) ?></span>
        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 rounded-0">Expired: <?= (int) ($pSummary['expired'] ?? 0) ?></span>
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-2 py-1 rounded-0">Near Deadline (&le;90d): <?= (int) ($pSummary['near_deadline'] ?? 0) ?></span>
        <span class="badge bg-light text-dark border px-2 py-1 rounded-0">Safe / Far (&gt;90d): <?= (int) ($pSummary['far_active'] ?? 0) ?></span>
        <span class="badge bg-light text-secondary border px-2 py-1 rounded-0">Permanent (N/A): <?= (int) ($pSummary['permanent'] ?? 0) ?></span>
        <span class="badge badge-pengajuan px-2 py-1 rounded-0">Submission: <?= (int) ($pSummary['submission'] ?? 0) ?></span>
        <span class="badge badge-berjalan px-2 py-1 rounded-0">On Process: <?= (int) ($pSummary['in_progress'] ?? 0) ?></span>
        <span class="badge badge-selesai px-2 py-1 rounded-0">Completed: <?= (int) ($pSummary['completed'] ?? 0) ?></span>
    </div>

    <form method="POST" action="<?= base_url('?page=import') ?>">
        @csrf
        <input type="hidden" name="action" value="confirm_import">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-2 bg-light border mb-3">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <label class="small fw-bold text-dark mb-0">If Document No. Already Exists:</label>
                <select name="duplicate_mode" class="form-select form-select-sm rounded-0" style="width:auto;">
                    <option value="skip" selected>Skip Existing Duplicates</option>
                    <option value="update">Update Existing Records</option>
                    <option value="insert">Import All as New Records</option>
                </select>
            </div>
            <button type="submit" class="btn btn-sm btn-success fw-bold px-4 py-2 rounded-0">
                <i class="fas fa-check-double me-1"></i> Confirm &amp; Import Selected Documents
            </button>
        </div>

        <div class="table-responsive">
            <table class="cp-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width:36px;">
                            <input type="checkbox" id="selectAllImportRows" class="form-check-input m-0" checked>
                        </th>
                        <th style="width:65px;">Row</th>
                        <th style="width:140px;">Type</th>
                        <th style="width:105px;">Dept</th>
                        <th style="width:175px;">Company</th>
                        <th>Title / Customer &amp; Detail</th>
                        <th style="width:190px;">Effective &amp; Expiry</th>
                        <th style="width:170px;">Auto Process Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pRows as $idx => $r):
                        $mainTitle = in_array($r['doc_type'], ['COOPERATION', 'DRAFTING_REVIEW'], true)
                            ? ($r['customer'] ?: '-')
                            : ($r['document_title'] ?: $r['product_description'] ?: '-');
                        $subDetail = ($r['doc_type'] === 'DRAFTING_REVIEW')
                            ? (($r['product_description'] ?: '-') . (!empty($r['form_of_agreement']) ? ' | Form: ' . $r['form_of_agreement'] : ''))
                            : (($r['doc_type'] === 'COOPERATION')
                                ? (($r['product_description'] ?: '-') . ($r['serial_number'] !== 'N/A' ? ' | S/N: ' . $r['serial_number'] : ''))
                                : (($r['doc_type'] === 'PRINCIPAL')
                                    ? ('Principal: ' . ($r['principal_name'] ?: '-') . ' | Issued By: ' . ($r['issued_by'] ?: '-'))
                                    : ('Issued By: ' . ($r['issued_by'] ?: '-'))));
                        $tierLabel = match ($r['deadline_tier'] ?? 'FAR_ACTIVE') {
                            'EXPIRED'       => 'Expired',
                            'NEAR_DEADLINE' => 'Near Deadline (<=90d)',
                            'PERMANENT'     => 'Permanent (N/A)',
                            default         => 'Far / Safe (>90d)',
                        };
                    ?>
                        <tr class="<?= htmlspecialchars($r['row_class'] ?? 'row-active') ?>">
                            <td class="text-center">
                                <input type="checkbox" name="selected_rows[]" value="<?= (int) $idx ?>" class="form-check-input import-row-cb m-0" checked>
                            </td>
                            <td class="small text-muted font-monospace">
                                #<?= (int) ($r['source_row'] ?? ($idx + 1)) ?>
                                <?php if (!empty($r['no_urut_dokumen'])): ?>
                                    <div class="fw-bold text-dark">No.<?= (int) $r['no_urut_dokumen'] ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <select name="row_doc_type[<?= (int) $idx ?>]" class="form-select form-select-sm rounded-0 fw-semibold" style="font-size:0.74rem;">
                                    <option value="COOPERATION" <?= $r['doc_type'] === 'COOPERATION' ? 'selected' : '' ?>>COOPERATION</option>
                                    <option value="COMPANY" <?= $r['doc_type'] === 'COMPANY' ? 'selected' : '' ?>>COMPANY</option>
                                    <option value="PRINCIPAL" <?= $r['doc_type'] === 'PRINCIPAL' ? 'selected' : '' ?>>PRINCIPAL</option>
                                    <option value="DRAFTING_REVIEW" <?= $r['doc_type'] === 'DRAFTING_REVIEW' ? 'selected' : '' ?>>DRAFTING LOG</option>
                                </select>
                            </td>
                            <td>
                                <select name="row_department[<?= (int) $idx ?>]" class="form-select form-select-sm rounded-0 fw-bold" style="font-size:0.74rem;">
                                    <?php
                                    $deptFound = false;
                                    foreach ($importDepts as $d):
                                        $code = strtoupper($d['kode_dept']);
                                        if ($code === strtoupper($r['department'])) {
                                            $deptFound = true;
                                        }
                                    ?>
                                        <option value="<?= htmlspecialchars($code) ?>" <?= strtoupper($r['department']) === $code ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($code) ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <?php if (!$deptFound): ?>
                                        <option value="<?= htmlspecialchars(strtoupper($r['department'])) ?>" selected>
                                            <?= htmlspecialchars(strtoupper($r['department'])) ?>
                                        </option>
                                    <?php endif; ?>
                                </select>
                            </td>
                            <td>
                                <?php
                                $rowComp = trim((string) ($r['company_name'] ?? 'Medquest Jaya Global'));
                                $compOpts = get_medquest_companies();
                                if ($rowComp !== '' && !in_array($rowComp, $compOpts, true)) {
                                    $compOpts[] = $rowComp;
                                }
                                ?>
                                <select name="row_company[<?= (int) $idx ?>]" class="form-select form-select-sm rounded-0 fw-semibold" style="font-size:0.72rem;">
                                    <?php foreach ($compOpts as $compOpt): ?>
                                        <option value="<?= htmlspecialchars($compOpt) ?>" <?= $rowComp === $compOpt ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($compOpt) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($mainTitle) ?></div>
                                <div class="text-muted small">
                                    No: <span class="font-monospace fw-semibold"><?= htmlspecialchars($r['document_number']) ?></span>
                                    &bull; <?= htmlspecialchars($subDetail) ?>
                                </div>
                                <?php if (!empty($r['note']) && $r['note'] !== 'N/A'): ?>
                                    <div class="text-secondary mt-1" style="font-size:0.72rem;"><?= htmlspecialchars($r['note']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($r['duplicate_id'])): ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning mt-1 rounded-0" style="font-size:0.68rem;">
                                        Already in DB (#<?= (int) $r['duplicate_id'] ?>)
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($r['date_warnings'])): ?>
                                    <div class="text-danger mt-1" style="font-size:0.7rem;">
                                        <?= htmlspecialchars(implode(' | ', $r['date_warnings'])) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="small">
                                    Eff: <strong><?= format_date_medquest($r['effective_date'], !empty($r['effective_date_na'])) ?></strong>
                                </div>
                                <div class="small text-danger mb-1">
                                    Exp: <strong><?= format_date_medquest($r['expiry_date'], !empty($r['expiry_date_na'])) ?></strong>
                                </div>
                                <span class="expiry-pill <?= htmlspecialchars($r['expiry_badge_class'] ?? 'badge-active') ?>" style="font-size:0.7rem;">
                                    <?= htmlspecialchars($r['expiry_short_label'] ?? 'Active') ?>
                                </span>
                                <div class="text-muted mt-1" style="font-size:0.68rem;"><?= htmlspecialchars($tierLabel) ?></div>
                            </td>
                            <td>
                                <select name="row_status[<?= (int) $idx ?>]" class="form-select form-select-sm rounded-0 fw-semibold" style="font-size:0.74rem;">
                                    <option value="PENGAJUAN" <?= $r['status_proses'] === 'PENGAJUAN' ? 'selected' : '' ?>>Submission</option>
                                    <option value="BERJALAN" <?= $r['status_proses'] === 'BERJALAN' ? 'selected' : '' ?>>In Progress (On Process)</option>
                                    <option value="SELESAI" <?= $r['status_proses'] === 'SELESAI' ? 'selected' : '' ?>>Completed</option>
                                    <option value="CANCELED" <?= $r['status_proses'] === 'CANCELED' ? 'selected' : '' ?>>Canceled</option>
                                </select>
                                <div class="text-muted mt-1" style="font-size:0.68rem;">
                                    <?= htmlspecialchars($r['status_reason'] ?? '') ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var selectAll = document.getElementById('selectAllImportRows');
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.import-row-cb').forEach(function (cb) {
                cb.checked = selectAll.checked;
            });
        });
    }
});
</script>
<?php endif; ?>
@endsection
