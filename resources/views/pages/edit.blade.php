@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="cp-header-row mb-3">
            <div class="d-flex align-items-center gap-2">
                <a href="<?= base_url('?page=agreements&dept=' . urlencode($agr['department']) . '&doc_type=' . urlencode($docType)) ?>" class="btn btn-sm btn-light border fw-semibold px-3 py-1">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
                <h1 class="cp-page-title ms-1">Edit <?= htmlspecialchars($typeMeta['title']) ?> (#<?= htmlspecialchars($agr['no_urut_dokumen'] ?: $agr['id']) ?>)</h1>
            </div>
            <a href="<?= base_url('?page=detail&id=' . $agr['id']) ?>" class="btn btn-sm btn-outline-primary fw-semibold px-3 py-1">
                <i class="fas fa-eye me-1"></i> Inspect Detail
            </a>
        </div>

        <div class="cp-table-card mt-0">
            <form method="POST" action="<?= base_url('?page=edit&id=' . $id) ?>">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Department / Division</label>
                        <select name="department" class="form-select fw-bold" required>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= htmlspecialchars($d['kode_dept']) ?>" <?= (strtoupper($agr['department']) === strtoupper($d['kode_dept'])) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($d['kode_dept']) ?> &mdash; <?= htmlspecialchars($d['nama_dept']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Form Sequence No.</label>
                        <input type="number" name="no_urut_dokumen" class="form-control" value="<?= htmlspecialchars((string) $agr['no_urut_dokumen']) ?>">
                    </div>

                    <div class="col-md-7">
                        <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                        <?php $currStatusProses = strtoupper(trim((string)($agr['status_proses'] ?? 'PENGAJUAN'))); ?>
                        <div class="d-flex flex-wrap align-items-center gap-3 p-2 bg-light border" style="border-radius:4px;">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="radio" name="status_proses" id="editStatusPengajuan" value="PENGAJUAN" <?= $currStatusProses === 'PENGAJUAN' ? 'checked' : '' ?> onchange="toggleEditTglSelesai(this.value)">
                                <label class="form-check-label small fw-semibold" for="editStatusPengajuan" style="color:#b45309;">
                                    <i class="fas fa-file-signature me-1"></i> Submission
                                </label>
                            </div>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="radio" name="status_proses" id="editStatusBerjalan" value="BERJALAN" <?= $currStatusProses === 'BERJALAN' ? 'checked' : '' ?> onchange="toggleEditTglSelesai(this.value)">
                                <label class="form-check-label small fw-semibold text-primary" for="editStatusBerjalan">
                                    <i class="fas fa-spinner me-1"></i> In Progress
                                </label>
                            </div>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="radio" name="status_proses" id="editStatusSelesai" value="SELESAI" <?= $currStatusProses === 'SELESAI' ? 'checked' : '' ?> onchange="toggleEditTglSelesai(this.value)">
                                <label class="form-check-label small fw-semibold text-success" for="editStatusSelesai">
                                    <i class="fas fa-check-circle me-1"></i> Completed
                                </label>
                            </div>
                            <?php if (strtoupper((string) ($agr['doc_type'] ?? '')) === 'DRAFTING_REVIEW'): ?>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="radio" name="status_proses" id="editStatusCanceled" value="CANCELED" <?= $currStatusProses === 'CANCELED' ? 'checked' : '' ?> onchange="toggleEditTglSelesai(this.value)">
                                <label class="form-check-label small fw-semibold" for="editStatusCanceled" style="color:#6d28d9;">
                                    <i class="fas fa-ban me-1"></i> Canceled
                                </label>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-md-5 <?= $currStatusProses === 'SELESAI' ? '' : 'd-none' ?>" id="editColTglSelesai">
                        <label class="form-label fw-semibold text-success">
                            <i class="fas fa-calendar-check me-1"></i> Completion Date <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="tanggal_selesai" id="editInputTglSelesai" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off" pattern="(0[1-9]|[12][0-9]|3[01])/(0[1-9]|1[0-2])/[0-9]{4}" title="Use format dd/mm/yyyy" value="<?= htmlspecialchars(format_date_input_medquest($agr['tanggal_selesai'] ?? null, date('d/m/Y'))) ?>">
                        <div class="text-muted small" style="font-size:0.7rem;">Official date when the document process was completed</div>
                    </div>

                    <?php
                    $currCompanyName = trim((string) ($agr['company_name'] ?? ''));
                    $editCompanyOpts = get_medquest_companies();
                    if ($currCompanyName !== '' && !in_array($currCompanyName, $editCompanyOpts, true)) {
                        $editCompanyOpts[] = $currCompanyName;
                    }
                    ?>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold">Company</label>
                        <select name="company_name" id="editInputCompanyName" class="form-select">
                            <option value="">-- Select Company --</option>
                            <?php foreach ($editCompanyOpts as $compOpt): ?>
                                <option value="<?= htmlspecialchars($compOpt) ?>" <?= $currCompanyName === $compOpt ? 'selected' : '' ?>><?= htmlspecialchars($compOpt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ($docType === 'COMPANY' || $docType === 'PRINCIPAL'): ?>
                        <div class="col-md-7">
                            <label class="form-label fw-semibold">Document Title <span class="text-danger">*</span></label>
                            <textarea name="document_title" class="form-control" rows="2" required><?= htmlspecialchars($agr['document_title'] ?: $agr['product_description']) ?></textarea>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Document No.</label>
                            <textarea name="document_number" class="form-control" rows="2"><?= htmlspecialchars($agr['document_number']) ?></textarea>
                        </div>

                        <div class="<?= $docType === 'PRINCIPAL' ? 'col-md-6' : 'col-md-12' ?>">
                            <label class="form-label fw-semibold">Issued By <span class="text-danger">*</span></label>
                            <input type="text" name="issued_by" class="form-control" value="<?= htmlspecialchars($agr['issued_by'] ?: $agr['customer']) ?>" required>
                        </div>

                        <?php if ($docType === 'PRINCIPAL'): ?>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Principal <span class="text-danger">*</span></label>
                                <input type="text" name="principal_name" class="form-control" value="<?= htmlspecialchars($agr['principal_name'] ?: $agr['customer']) ?>" required>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($docType === 'DRAFTING_REVIEW'): ?>
                        <?php
                        $drDateGroups = [
                            'review' => [
                                ['name' => 'review_sent_1',     'label' => 'Sent to Applicant (1)'],
                                ['name' => 'review_received_1', 'label' => 'Receiving Customer Review (1)'],
                                ['name' => 'review_sent_2',     'label' => 'Sent to Applicant (2)'],
                                ['name' => 'review_received_2', 'label' => 'Receiving Customer Review (2)'],
                            ],
                            'approval' => [
                                ['name' => 'approval_print_date',      'label' => 'Print (Draft Approved)'],
                                ['name' => 'approval_signed_mjg_date', 'label' => 'Signed by MJG'],
                                ['name' => 'approval_sent_date',       'label' => 'Sent to Applicant'],
                                ['name' => 'archived_lac_date',        'label' => 'Date Archived by LAC'],
                            ],
                        ];
                        $reqVal = (string) ($agr['requested_date'] ?? '');
                        $reqNa = is_optional_date_na($reqVal);
                        ?>
                        <div class="col-12">
                            <div class="p-3 border rounded-0" style="border-color:#fed7aa !important;background:#fffaf5;">
                                <div class="fw-bold small text-uppercase mb-2" style="color:#c2410c;">
                                    <i class="fas fa-file-signature me-1"></i> Requested Info &amp; Document Details (MJG-FOR-LAC.12-001-02)
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label fw-semibold small">Requested Date</label>
                                        <div class="input-group">
                                            <input type="text" name="requested_date" id="editDrReqDate" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off" value="<?= htmlspecialchars(format_optional_date_input_medquest($reqVal)) ?>" <?= $reqNa ? 'disabled' : '' ?>>
                                            <div class="input-group-text">
                                                <input class="form-check-input mt-0 me-1" type="checkbox" name="requested_date_na" id="editDrReqDateNa" <?= $reqNa ? 'checked' : '' ?> onchange="toggleEditDrNa('editDrReqDate', this.checked)">
                                                <label class="small mb-0" for="editDrReqDateNa">N/A</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label fw-semibold small">For (Customer Name) <span class="text-danger">*</span></label>
                                        <input type="text" name="customer" class="form-control" value="<?= htmlspecialchars($agr['customer'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold small">Form of Agreement</label>
                                        <input type="text" name="form_of_agreement" class="form-control" value="<?= htmlspecialchars($agr['form_of_agreement'] ?? '') ?>" placeholder="e.g., Perjanjian Kerjasama / Addendum">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">Product <span class="text-danger">*</span></label>
                                        <input type="text" name="product_description" class="form-control" value="<?= htmlspecialchars($agr['product_description'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold small">
                                            Document Number
                                            <?php if (!is_superadmin()): ?>
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1" style="font-size:0.64rem;">Khusus Bu Fajar</span>
                                            <?php endif; ?>
                                        </label>
                                        <?php $currDrDocNo = trim((string) ($agr['document_number'] ?? '')); ?>
                                        <?php if (is_superadmin()): ?>
                                            <textarea name="document_number" id="editDrDocNoInput" class="form-control <?= $currDrDocNo === '' ? 'border-warning' : '' ?>" rows="1" placeholder="Isi Document Number dari LAC / Bu Fajar..."><?= htmlspecialchars($agr['document_number'] ?? '') ?></textarea>
                                            <?php if (!empty($suggestedChildDocNo)): ?>
                                                <div class="mt-1 d-flex align-items-center gap-2">
                                                    <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:0.7rem;" onclick="document.getElementById('editDrDocNoInput').value='<?= htmlspecialchars(addslashes($suggestedChildDocNo)) ?>'">
                                                        <i class="fas fa-magic me-1"></i> Pakai Saran Lanjutan: <?= htmlspecialchars($suggestedChildDocNo) ?>
                                                    </button>
                                                </div>
                                            <?php elseif ($currDrDocNo === ''): ?>
                                                <div class="text-warning-emphasis small mt-1" style="font-size:0.71rem;"><i class="fas fa-info-circle me-1"></i> Menunggu pengisian Document Number oleh Bu Fajar.</div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="form-control bg-light d-flex align-items-center gap-2" style="min-height:38px;">
                                                <?php if ($currDrDocNo !== ''): ?>
                                                    <i class="fas fa-check-circle text-success"></i>
                                                    <span class="fw-bold text-dark"><?= htmlspecialchars($currDrDocNo) ?></span>
                                                    <span class="text-muted small ms-auto">(Diisi Bu Fajar)</span>
                                                <?php else: ?>
                                                    <i class="fas fa-lock text-warning"></i>
                                                    <span class="small fw-semibold text-muted">Menunggu diisi oleh Bu Fajar (Superadmin)</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <hr class="my-3">
                                <div class="fw-bold small text-uppercase mb-2" style="color:#1e40af;">
                                    <i class="fas fa-tasks me-1"></i> Date of Review Process
                                </div>
                                <div class="row g-3">
                                    <?php foreach ($drDateGroups['review'] as $df):
                                        $fName = $df['name'];
                                        $fVal = (string) ($agr[$fName] ?? '');
                                        $fNa = is_optional_date_na($fVal);
                                        $inpId = 'edit_dr_' . $fName;
                                        $chkId = 'edit_dr_' . $fName . '_na';
                                    ?>
                                        <div class="col-md-3">
                                            <label class="form-label fw-semibold small"><?= htmlspecialchars($df['label']) ?></label>
                                            <textarea name="<?= $fName ?>" id="<?= $inpId ?>" class="form-control form-control-sm" rows="2" placeholder="dd/mm/yyyy (1 tanggal/baris)" <?= $fNa ? 'disabled' : '' ?>><?= htmlspecialchars(format_optional_date_input_medquest($fVal)) ?></textarea>
                                            <div class="d-flex justify-content-between align-items-center mt-1">
                                                <div class="form-check mb-0">
                                                    <input class="form-check-input" type="checkbox" name="<?= $fName ?>_na" id="<?= $chkId ?>" <?= $fNa ? 'checked' : '' ?> onchange="toggleEditDrNa('<?= $inpId ?>', this.checked)">
                                                    <label class="small mb-0" for="<?= $chkId ?>">N/A</label>
                                                </div>
                                                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-1" style="font-size:0.68rem;" onclick="appendEditDrDate('<?= $inpId ?>', '<?= $chkId ?>')">+ Date</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <hr class="my-3">
                                <div class="fw-bold small text-uppercase mb-2" style="color:#15803d;">
                                    <i class="fas fa-stamp me-1"></i> Date of Approval Process &amp; Archive
                                </div>
                                <div class="row g-3">
                                    <?php foreach ($drDateGroups['approval'] as $df):
                                        $fName = $df['name'];
                                        $fVal = (string) ($agr[$fName] ?? '');
                                        $fNa = is_optional_date_na($fVal);
                                        $inpId = 'edit_dr_' . $fName;
                                        $chkId = 'edit_dr_' . $fName . '_na';
                                    ?>
                                        <div class="col-md-3">
                                            <label class="form-label fw-semibold small"><?= htmlspecialchars($df['label']) ?></label>
                                            <textarea name="<?= $fName ?>" id="<?= $inpId ?>" class="form-control form-control-sm" rows="2" placeholder="dd/mm/yyyy (1 tanggal/baris)" <?= $fNa ? 'disabled' : '' ?>><?= htmlspecialchars(format_optional_date_input_medquest($fVal)) ?></textarea>
                                            <div class="d-flex justify-content-between align-items-center mt-1">
                                                <div class="form-check mb-0">
                                                    <input class="form-check-input" type="checkbox" name="<?= $fName ?>_na" id="<?= $chkId ?>" <?= $fNa ? 'checked' : '' ?> onchange="toggleEditDrNa('<?= $inpId ?>', this.checked)">
                                                    <label class="small mb-0" for="<?= $chkId ?>">N/A</label>
                                                </div>
                                                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-1" style="font-size:0.68rem;" onclick="appendEditDrDate('<?= $inpId ?>', '<?= $chkId ?>')">+ Date</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Document Number <span class="text-danger">*</span></label>
                            <textarea name="document_number" class="form-control" rows="2" required><?= htmlspecialchars($agr['document_number']) ?></textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Customer <span class="text-danger">*</span></label>
                            <textarea name="customer" class="form-control" rows="2" required><?= htmlspecialchars($agr['customer']) ?></textarea>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Product &mdash; Description <span class="text-danger">*</span></label>
                            <input type="text" name="product_description" class="form-control" value="<?= htmlspecialchars($agr['product_description']) ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Product &mdash; Serial Number</label>
                            <input type="text" name="serial_number" class="form-control" value="<?= htmlspecialchars($agr['serial_number']) ?>">
                        </div>
                    <?php endif; ?>

                    <?php if ($docType !== 'DRAFTING_REVIEW'): ?>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Effective Date</label>
                        <div class="input-group">
                            <input type="text" name="effective_date" id="editEffDate" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off" pattern="(0[1-9]|[12][0-9]|3[01])/(0[1-9]|1[0-2])/[0-9]{4}" title="Use format dd/mm/yyyy" value="<?= htmlspecialchars(format_date_input_medquest($agr['effective_date'] ?? null)) ?>" <?= $agr['effective_date_na'] ? 'disabled' : '' ?>>
                            <div class="input-group-text">
                                <input class="form-check-input mt-0 me-1" type="checkbox" name="effective_date_na" id="editEffNa" <?= $agr['effective_date_na'] ? 'checked' : '' ?> onchange="const el=document.getElementById('editEffDate'); el.disabled=this.checked; if(this.checked && el._flatpickr) el._flatpickr.close();">
                                <label class="small mb-0" for="editEffNa">Set N/A</label>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-danger">Expiry Date</label>
                        <div class="input-group">
                            <input type="text" name="expiry_date" id="editExpDate" class="form-control border-danger mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off" pattern="(0[1-9]|[12][0-9]|3[01])/(0[1-9]|1[0-2])/[0-9]{4}" title="Use format dd/mm/yyyy" value="<?= htmlspecialchars(format_date_input_medquest($agr['expiry_date'] ?? null)) ?>" <?= $isExpNa ? 'disabled' : 'required' ?>>
                            <div class="input-group-text">
                                <input class="form-check-input mt-0 me-1" type="checkbox" name="expiry_date_na" id="editExpNa" <?= $isExpNa ? 'checked' : '' ?> onchange="const el=document.getElementById('editExpDate'); el.disabled=this.checked; el.required=!this.checked; if(this.checked && el._flatpickr) el._flatpickr.close();">
                                <label class="small mb-0" for="editExpNa">Set N/A</label>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="col-md-7">
                        <label class="form-label fw-semibold">Note (History Log)</label>
                        <textarea name="note" class="form-control" rows="4"><?= htmlspecialchars($agr['note'] ?? '') ?></textarea>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label fw-semibold">Created By Log (Initial Code &amp; Date)</label>
                        <textarea name="created_by_log" class="form-control font-monospace fw-bold" rows="4"><?= htmlspecialchars($agr['created_by_log']) ?></textarea>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="append_my_stamp" id="appendStampCheck" checked>
                            <label class="form-check-label small" for="appendStampCheck">
                                Append today's stamp: <strong><?= format_created_by_stamp($user['kode_singkatan']) ?></strong>
                            </label>
                        </div>
                    </div>
                </div>

                <hr class="my-4">
                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= base_url('?page=agreements&dept=' . urlencode($agr['department']) . '&doc_type=' . urlencode($docType)) ?>" class="btn btn-light border px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary fw-bold px-4">
                        <i class="fas fa-save me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleEditDrNa(inputId, checked) {
    const inp = document.getElementById(inputId);
    if (!inp) return;
    inp.disabled = checked;
    if (checked) {
        inp.value = '';
        if (inp._flatpickr) inp._flatpickr.close();
    }
}

function appendEditDrDate(textareaId, chkId) {
    const ta = document.getElementById(textareaId);
    const chk = document.getElementById(chkId);
    if (!ta) return;
    if (chk && chk.checked) {
        chk.checked = false;
        ta.disabled = false;
        ta.value = '';
    }
    const today = typeof mqTodayDMY === 'function' ? mqTodayDMY() : '';
    const curr = ta.value.trim();
    ta.value = curr ? (curr + '\n' + today) : today;
    ta.focus();
}

function toggleEditTglSelesai(val) {
    const col = document.getElementById('editColTglSelesai');
    const inp = document.getElementById('editInputTglSelesai');
    if (col) {
        if (val === 'SELESAI') {
            col.classList.remove('d-none');
            if (inp) inp.required = true;
        } else {
            col.classList.add('d-none');
            if (inp) inp.required = false;
        }
    }
}
</script>
@endsection
