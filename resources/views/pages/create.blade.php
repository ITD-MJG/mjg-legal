@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="cp-header-row mb-3">
            <div class="d-flex align-items-center gap-2">
                <a href="<?= base_url('?page=agreements') ?>" class="btn btn-sm btn-light border fw-semibold px-3 py-1">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
                <div>
                    <h1 class="cp-page-title ms-1">Add New Document</h1>
                </div>
            </div>
            <span id="formCodeBadge" class="badge bg-light text-dark border fw-semibold px-2 py-1" style="font-size:0.74rem;">
                Form: <?= htmlspecialchars(get_doc_type_meta($selectedDocType)['form_no']) ?>
            </span>
        </div>

        <div class="cp-table-card mt-0 p-4">
            <form method="POST" action="<?= base_url('?page=create') ?>" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small text-dark mb-1">Document Type <span class="text-danger">*</span></label>
                        <?php $allowedTypes = $allowedDocTypes ?? ['COOPERATION', 'COMPANY', 'PRINCIPAL']; ?>
                        <select name="doc_type" id="inputDocType" class="form-select fw-bold text-primary" required onchange="selectDocType(this.value)">
                            <?php if (in_array('COOPERATION', $allowedTypes, true)): ?>
                                <option value="COOPERATION" <?= $selectedDocType === 'COOPERATION' ? 'selected' : '' ?>>1. COOPERATION AGREEMENT</option>
                            <?php endif; ?>
                            <?php if (in_array('COMPANY', $allowedTypes, true)): ?>
                                <option value="COMPANY" <?= $selectedDocType === 'COMPANY' ? 'selected' : '' ?>>2. ORIGINAL COMPANY DOC</option>
                            <?php endif; ?>
                            <?php if (in_array('PRINCIPAL', $allowedTypes, true)): ?>
                                <option value="PRINCIPAL" <?= $selectedDocType === 'PRINCIPAL' ? 'selected' : '' ?>>3. PRINCIPAL DOCUMENT</option>
                            <?php endif; ?>
                            <?php if (in_array('DRAFTING_REVIEW', $allowedTypes, true)): ?>
                                <option value="DRAFTING_REVIEW" <?= $selectedDocType === 'DRAFTING_REVIEW' ? 'selected' : '' ?>><?= count($allowedTypes) === 1 ? 'DRAFTING / REVIEW LOG (MJG-FOR-LAC.12-001-02)' : '4. DRAFTING / REVIEW LOG (EXCLUSIVE)' ?></option>
                            <?php endif; ?>
                        </select>
                        <?php if (!empty($isDraftingReviewUser)): ?>
                            <div class="text-warning-emphasis small mt-1 fw-semibold" style="font-size:0.71rem;">
                                <i class="fas fa-lock me-1"></i> Exclusive access: Drafting &amp; Review Log (MJG-FOR-LAC.12-001-02)
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold small text-dark mb-1" id="labelDepartmentField">Department / Division <span class="text-danger">*</span></label>
                        <select name="department" id="selectDept" class="form-select fw-semibold" required onchange="toggleCustomDept(this.value)">
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= htmlspecialchars($d['kode_dept']) ?>" <?= ($preselectedDept === strtoupper($d['kode_dept'])) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($d['kode_dept']) ?> &mdash; <?= htmlspecialchars($d['nama_dept']) ?>
                                </option>
                            <?php endforeach; ?>
                            <?php if (is_superadmin()): ?>
                                <option value="OTHER">+ Add Another Department...</option>
                            <?php endif; ?>
                        </select>
                        <?php if (is_superadmin()): ?>
                            <input type="text" name="custom_dept" id="customDeptInput" class="form-control mt-1 text-uppercase d-none" placeholder="Enter new department code (e.g. FIN)">
                        <?php endif; ?>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-dark mb-1">Seq. No. (No.)</label>
                        <input type="number" name="no_urut_dokumen" id="inputNoUrut" class="form-control fw-bold" value="<?= $nextNums[$selectedDocType] ?>">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-dark mb-1">Input Date <span class="text-danger">*</span></label>
                        <input type="text" name="tanggal_input" id="inputTglCreate" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off" pattern="(0[1-9]|[12][0-9]|3[01])/(0[1-9]|1[0-2])/[0-9]{4}" title="Use format dd/mm/yyyy" value="<?= date('d/m/Y') ?>" required>
                    </div>

                    <div class="col-md-7">
                        <label class="form-label fw-bold small text-dark mb-1">Status <span class="text-danger">*</span></label>
                        <div class="d-flex flex-wrap align-items-center gap-3 p-2 bg-light border" style="border-radius:4px;">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="radio" name="status_proses" id="statusPengajuan" value="PENGAJUAN" checked onchange="toggleTglSelesai(this.value)">
                                <label class="form-check-label small fw-semibold" for="statusPengajuan" style="color:#b45309;">
                                    <i class="fas fa-file-signature me-1"></i> Submission
                                </label>
                            </div>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="radio" name="status_proses" id="statusBerjalan" value="BERJALAN" onchange="toggleTglSelesai(this.value)">
                                <label class="form-check-label small fw-semibold text-primary" for="statusBerjalan">
                                    <i class="fas fa-spinner me-1"></i> In Progress
                                </label>
                            </div>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="radio" name="status_proses" id="statusSelesai" value="SELESAI" onchange="toggleTglSelesai(this.value)">
                                <label class="form-check-label small fw-semibold text-success" for="statusSelesai">
                                    <i class="fas fa-check-circle me-1"></i> Completed
                                </label>
                            </div>
                            <div class="form-check mb-0" id="wrapStatusCanceled" style="<?= $selectedDocType === 'DRAFTING_REVIEW' ? '' : 'display:none;' ?>">
                                <input class="form-check-input" type="radio" name="status_proses" id="statusCanceled" value="CANCELED" onchange="toggleTglSelesai(this.value)">
                                <label class="form-check-label small fw-semibold" for="statusCanceled" style="color:#6d28d9;">
                                    <i class="fas fa-ban me-1"></i> Canceled
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-5 d-none" id="colTanggalSelesai">
                        <label class="form-label fw-bold small text-success mb-1">
                            <i class="fas fa-calendar-check me-1"></i> Completion Date <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="tanggal_selesai" id="inputTglSelesai" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off" pattern="(0[1-9]|[12][0-9]|3[01])/(0[1-9]|1[0-2])/[0-9]{4}" title="Use format dd/mm/yyyy" value="<?= date('d/m/Y') ?>">
                        <div class="text-muted small" style="font-size:0.7rem;">Official date when the document process was completed</div>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label fw-bold small text-dark mb-1">Company</label>
                        <select name="company_name" id="inputCompanyName" class="form-select">
                            <option value="">-- Select Company --</option>
                            <?php foreach (get_medquest_companies() as $compOpt): ?>
                                <option value="<?= htmlspecialchars($compOpt) ?>"><?= htmlspecialchars($compOpt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-7 field-company-principal">
                        <label class="form-label fw-bold small text-dark mb-1">Document Title <span class="text-danger">*</span></label>
                        <input type="text" name="document_title" id="inputDocTitle" class="form-control"
                               placeholder="e.g., Deed of Board Appointment / Confidential Disclosure Agreement">
                    </div>

                    <div class="col-md-5 field-company-principal">
                        <label class="form-label fw-bold small text-dark mb-1">Document No.</label>
                        <input type="text" name="document_number" id="inputDocNoAlt" class="form-control"
                               placeholder="e.g., AHU-AH.01.09-0410712 / SN : Q8-v3-1208007241 / enter N/A if none">
                    </div>

                    <div class="col-md-6 field-company-principal" id="colIssuedBy">
                        <label class="form-label fw-bold small text-dark mb-1">Issued By <span class="text-danger">*</span></label>
                        <input type="text" name="issued_by" id="inputIssuedBy" class="form-control"
                               placeholder="e.g., Notary Putranto / Nanik Gunawan - Cedric DEBONTE">
                    </div>

                    <div class="col-md-6 field-principal-only">
                        <label class="form-label fw-bold small text-dark mb-1">Principal <span class="text-danger">*</span></label>
                        <input type="text" name="principal_name" id="inputPrincipal" class="form-control"
                               placeholder="e.g., Cepheid Europe S.A.S / Diagast / Tecan / Novartis V & D">
                    </div>

                    <div class="col-md-6 field-cooperation-only">
                        <label class="form-label fw-bold small text-dark mb-1">Document Number <span class="text-danger">*</span></label>
                        <input type="text" name="document_number" id="inputDocNoCoop" class="form-control"
                               placeholder="e.g., 087/KKO.PL/MBB/MJG/XII/2025">
                    </div>

                    <div class="col-md-6 field-cooperation-only">
                        <label class="form-label fw-bold small text-dark mb-1">Customer <span class="text-danger">*</span></label>
                        <input type="text" name="customer" id="inputCustomer" class="form-control"
                               placeholder="e.g., Palang Merah Indonesia Provinsi DKI Jakarta">
                    </div>

                    <div class="col-md-8 field-cooperation-only">
                        <label class="form-label fw-bold small text-dark mb-1">Product (Description) <span class="text-danger">*</span></label>
                        <input type="text" name="product_description" id="inputProductDesc" class="form-control"
                               placeholder="e.g., Fibroscan 530 Compact / Hemocue Hb 301 / NDA">
                    </div>

                    <div class="col-md-4 field-cooperation-only">
                        <label class="form-label fw-bold small text-dark mb-1">Serial Number (S/N)</label>
                        <input type="text" name="serial_number" id="inputSerialNo" class="form-control" value="N/A"
                               placeholder="Enter S/N or keep N/A">
                    </div>

                    <?php if (in_array('DRAFTING_REVIEW', $allowedTypes, true)): ?>
                    <div class="col-12 field-drafting-review-only" style="display:none;">
                        <div class="p-3 border bg-light-subtle rounded-0 mb-1" style="border-color:#fed7aa !important;background:#fffaf5;">
                            <div class="fw-bold text-dark small mb-2 text-uppercase" style="letter-spacing:0.4px;color:#c2410c !important;">
                                <i class="fas fa-file-signature me-1"></i> Requested Info &amp; Document Details
                            </div>
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label fw-bold small text-dark mb-1">Requested Date</label>
                                    <div class="input-group">
                                        <input type="text" name="requested_date" id="drRequestedDate" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off" value="<?= date('d/m/Y') ?>">
                                        <div class="input-group-text bg-light">
                                            <input class="form-check-input mt-0 me-1" type="checkbox" name="requested_date_na" id="drRequestedDateNa" onchange="toggleDrDateNa('drRequestedDate', this.checked)">
                                            <label class="small mb-0 fw-semibold user-select-none" for="drRequestedDateNa" style="cursor:pointer;">N/A</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-5">
                                    <label class="form-label fw-bold small text-dark mb-1">For (Customer Name) <span class="text-danger">*</span></label>
                                    <input type="text" name="customer" id="inputCustomerDr" class="form-control"
                                           placeholder="e.g., MMG / RSUD Tugu Koja / PT Saba Indomedika">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-bold small text-dark mb-1">Form of Agreement</label>
                                    <input type="text" name="form_of_agreement" id="inputFormAgreementDr" class="form-control" list="formAgreementSuggestions"
                                           placeholder="e.g., Perjanjian Kerjasama / Addendum / Sewa">
                                    <datalist id="formAgreementSuggestions">
                                        <option value="Perjanjian Kerjasama">
                                        <option value="Addendum">
                                        <option value="Perjanjian Sewa">
                                        <option value="MoU">
                                        <option value="NDA">
                                        <option value="N/A">
                                    </datalist>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-dark mb-1">Product <span class="text-danger">*</span></label>
                                    <input type="text" name="product_description" id="inputProductDescDr" class="form-control"
                                           placeholder="e.g., Perjanjian sewa Gudang / Nextractor NX-48S / HISCL 5000">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-dark mb-1">
                                        Document Number
                                        <?php if (!is_superadmin()): ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1" style="font-size:0.64rem;">Khusus Bu Fajar</span>
                                        <?php endif; ?>
                                    </label>
                                    <?php if (is_superadmin()): ?>
                                        <textarea name="document_number" id="inputDocNoDr" class="form-control" rows="1"
                                                  placeholder="e.g., 001.1/KKO.RN/GA/MJG/I/2022 (or leave blank if pending)"></textarea>
                                    <?php else: ?>
                                        <div class="form-control bg-light text-muted d-flex align-items-center gap-2" style="min-height:38px;">
                                            <i class="fas fa-lock text-warning"></i>
                                            <span class="small fw-semibold">Tidak dapat diisi oleh Mas Dyas &mdash; akan diisi oleh Bu Fajar (Superadmin).</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <hr class="my-3">
                            <div class="fw-bold text-dark small mb-2 text-uppercase" style="letter-spacing:0.4px;color:#1e40af !important;">
                                <i class="fas fa-tasks me-1"></i> Date of Review Process
                            </div>
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-dark mb-1">Sent to Applicant (1)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="review_sent_1" id="drReviewSent1" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off">
                                        <div class="input-group-text bg-light">
                                            <input class="form-check-input mt-0 me-1" type="checkbox" name="review_sent_1_na" id="drReviewSent1Na" onchange="toggleDrDateNa('drReviewSent1', this.checked)">
                                            <label class="small mb-0 fw-semibold" for="drReviewSent1Na">N/A</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-dark mb-1">Receiving Customer Review (1)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="review_received_1" id="drReviewRec1" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off">
                                        <div class="input-group-text bg-light">
                                            <input class="form-check-input mt-0 me-1" type="checkbox" name="review_received_1_na" id="drReviewRec1Na" onchange="toggleDrDateNa('drReviewRec1', this.checked)">
                                            <label class="small mb-0 fw-semibold" for="drReviewRec1Na">N/A</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-dark mb-1">Sent to Applicant (2)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="review_sent_2" id="drReviewSent2" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off">
                                        <div class="input-group-text bg-light">
                                            <input class="form-check-input mt-0 me-1" type="checkbox" name="review_sent_2_na" id="drReviewSent2Na" onchange="toggleDrDateNa('drReviewSent2', this.checked)">
                                            <label class="small mb-0 fw-semibold" for="drReviewSent2Na">N/A</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-dark mb-1">Receiving Customer Review (2)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="review_received_2" id="drReviewRec2" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off">
                                        <div class="input-group-text bg-light">
                                            <input class="form-check-input mt-0 me-1" type="checkbox" name="review_received_2_na" id="drReviewRec2Na" onchange="toggleDrDateNa('drReviewRec2', this.checked)">
                                            <label class="small mb-0 fw-semibold" for="drReviewRec2Na">N/A</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-3">
                            <div class="fw-bold text-dark small mb-2 text-uppercase" style="letter-spacing:0.4px;color:#15803d !important;">
                                <i class="fas fa-stamp me-1"></i> Date of Approval Process &amp; Archive
                            </div>
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-dark mb-1">Print (Draft Approved)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="approval_print_date" id="drAppPrint" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off">
                                        <div class="input-group-text bg-light">
                                            <input class="form-check-input mt-0 me-1" type="checkbox" name="approval_print_date_na" id="drAppPrintNa" onchange="toggleDrDateNa('drAppPrint', this.checked)">
                                            <label class="small mb-0 fw-semibold" for="drAppPrintNa">N/A</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-dark mb-1">Signed by MJG</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="approval_signed_mjg_date" id="drAppSigned" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off">
                                        <div class="input-group-text bg-light">
                                            <input class="form-check-input mt-0 me-1" type="checkbox" name="approval_signed_mjg_date_na" id="drAppSignedNa" onchange="toggleDrDateNa('drAppSigned', this.checked)">
                                            <label class="small mb-0 fw-semibold" for="drAppSignedNa">N/A</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-dark mb-1">Sent to Applicant</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="approval_sent_date" id="drAppSent" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off">
                                        <div class="input-group-text bg-light">
                                            <input class="form-check-input mt-0 me-1" type="checkbox" name="approval_sent_date_na" id="drAppSentNa" onchange="toggleDrDateNa('drAppSent', this.checked)">
                                            <label class="small mb-0 fw-semibold" for="drAppSentNa">N/A</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small text-dark mb-1">Date Archived by LAC</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="archived_lac_date" id="drArchivedLac" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off">
                                        <div class="input-group-text bg-light">
                                            <input class="form-check-input mt-0 me-1" type="checkbox" name="archived_lac_date_na" id="drArchivedLacNa" onchange="toggleDrDateNa('drArchivedLac', this.checked)">
                                            <label class="small mb-0 fw-semibold" for="drArchivedLacNa">N/A</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="col-md-6 field-validity-dates">
                        <label class="form-label fw-bold small text-dark mb-1">Effective Date</label>
                        <div class="input-group">
                            <input type="text" name="effective_date" id="effDateInput" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off" pattern="(0[1-9]|[12][0-9]|3[01])/(0[1-9]|1[0-2])/[0-9]{4}" title="Use format dd/mm/yyyy" value="<?= date('d/m/Y') ?>">
                            <div class="input-group-text bg-light">
                                <input class="form-check-input mt-0 me-1" type="checkbox" name="effective_date_na" id="effDateNaCheck" onchange="toggleEffNa(this.checked)">
                                <label class="small mb-0 fw-semibold user-select-none" for="effDateNaCheck" style="cursor:pointer;">N/A</label>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 field-validity-dates">
                        <label class="form-label fw-bold small text-dark mb-1">Expiry Date <span class="text-danger" id="expReqStar">*</span></label>
                        <div class="input-group">
                            <input type="text" name="expiry_date" id="expDateInput" class="form-control fw-semibold mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off" pattern="(0[1-9]|[12][0-9]|3[01])/(0[1-9]|1[0-2])/[0-9]{4}" title="Use format dd/mm/yyyy" required>
                            <div class="input-group-text bg-light">
                                <input class="form-check-input mt-0 me-1" type="checkbox" name="expiry_date_na" id="expDateNaCheck" onchange="toggleExpNa(this.checked)">
                                <label class="small mb-0 fw-semibold user-select-none" for="expDateNaCheck" style="cursor:pointer;">N/A</label>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-7">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold small text-dark mb-0">Note</label>
                            <div class="form-check form-switch small mb-0">
                                <input class="form-check-input" type="checkbox" name="prefix_date_note" id="prefixDateCheck">
                                <label class="form-check-label text-muted small" for="prefixDateCheck">Add date prefix to note</label>
                            </div>
                        </div>
                        <textarea name="note" class="form-control" rows="2" placeholder="Leave blank for N/A, or enter note (e.g., Distributed as on 02 OCT 2009)..."></textarea>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label fw-bold small text-dark mb-1">Upload Document File (Optional)</label>
                        <input type="file" name="file_dokumen" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
                        <div class="text-muted mt-1" style="font-size:0.7rem;">Supports PDF, Word, Excel, JPG, or PNG formats</div>
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= base_url('?page=agreements') ?>" class="btn btn-light border fw-semibold px-4 py-2">Cancel</a>
                    <button type="submit" class="btn btn-primary fw-bold px-5 py-2">
                        <i class="fas fa-save me-1"></i> Save Document
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const NEXT_NUMS = <?= json_encode($nextNums) ?>;
const FORM_CODES = {
    'COOPERATION':     'Form: MJG-FOR-LAC.12-001-03',
    'COMPANY':         'Form: MJG-FOR-LAC.12-001-04',
    'PRINCIPAL':       'Form: MJG-FOR-LAC.12-001-09'<?php if (in_array('DRAFTING_REVIEW', $allowedTypes, true)): ?>,
    'DRAFTING_REVIEW': 'Form: MJG-FOR-LAC.12-001-02'<?php endif; ?>

};

function onSelectDrParent(sel, forceOverwrite) {
    if (!sel) return;
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;

    const deptSel = document.getElementById('selectDept');
    const custEl  = document.getElementById('inputCustomerDr');
    const prodEl  = document.getElementById('inputProductDescDr');
    const formEl  = document.getElementById('inputFormAgreementDr');

    const pDept = opt.getAttribute('data-dept') || '';
    const pCust = opt.getAttribute('data-customer') || '';
    const pProd = opt.getAttribute('data-product') || '';
    const pForm = opt.getAttribute('data-form') || '';

    if (deptSel && pDept && (forceOverwrite || !deptSel.dataset.userChanged)) {
        deptSel.value = pDept;
    }
    if (custEl && pCust && (forceOverwrite || custEl.value.trim() === '')) {
        custEl.value = pCust;
    }
    if (prodEl && pProd && (forceOverwrite || prodEl.value.trim() === '')) {
        prodEl.value = pProd;
    }
    if (formEl && pForm && (forceOverwrite || formEl.value.trim() === '')) {
        formEl.value = pForm;
    }
}

function toggleDrDateNa(inputId, checked) {
    const inp = document.getElementById(inputId);
    if (!inp) return;
    inp.disabled = checked;
    if (checked) {
        inp.value = '';
        if (inp._flatpickr) inp._flatpickr.close();
    }
}

function setContainerInputsDisabled(selector, disabled) {
    document.querySelectorAll(selector + ' input, ' + selector + ' textarea, ' + selector + ' select').forEach(el => {
        el.disabled = disabled;
    });
}

function selectDocType(type) {
    const sel = document.getElementById('inputDocType');
    if (sel && sel.value !== type) {
        sel.value = type;
    }

    if (NEXT_NUMS[type]) {
        document.getElementById('inputNoUrut').value = NEXT_NUMS[type];
    }

    const badge = document.getElementById('formCodeBadge');
    if (badge && FORM_CODES[type]) {
        badge.textContent = FORM_CODES[type];
    }

    const isCoop = (type === 'COOPERATION');
    const isComp = (type === 'COMPANY');
    const isPrin = (type === 'PRINCIPAL');
    const isDr   = (type === 'DRAFTING_REVIEW');

    const deptLabel = document.getElementById('labelDepartmentField');
    if (deptLabel) {
        deptLabel.innerHTML = isDr
            ? 'By Dept (Department / Division) <span class="text-danger">*</span>'
            : 'Department / Division <span class="text-danger">*</span>';
    }

    document.querySelectorAll('.field-cooperation-only').forEach(el => {
        el.style.display = isCoop ? '' : 'none';
    });
    document.querySelectorAll('.field-company-principal').forEach(el => {
        el.style.display = (isComp || isPrin) ? '' : 'none';
    });
    document.querySelectorAll('.field-principal-only').forEach(el => {
        el.style.display = isPrin ? '' : 'none';
    });
    const wrapCanceled = document.getElementById('wrapStatusCanceled');
    const radioCanceled = document.getElementById('statusCanceled');
    if (wrapCanceled) {
        wrapCanceled.style.display = isDr ? '' : 'none';
        if (!isDr && radioCanceled && radioCanceled.checked) {
            const radioPengajuan = document.getElementById('statusPengajuan');
            if (radioPengajuan) {
                radioPengajuan.checked = true;
                toggleTglSelesai('PENGAJUAN');
            }
        }
    }
    document.querySelectorAll('.field-drafting-review-only').forEach(el => {
        el.style.display = isDr ? '' : 'none';
    });
    document.querySelectorAll('.field-validity-dates').forEach(el => {
        el.style.display = isDr ? 'none' : '';
    });

    setContainerInputsDisabled('.field-cooperation-only', !isCoop);
    setContainerInputsDisabled('.field-company-principal', !(isComp || isPrin));
    setContainerInputsDisabled('.field-principal-only', !isPrin);
    setContainerInputsDisabled('.field-drafting-review-only', !isDr);
    setContainerInputsDisabled('.field-validity-dates', isDr);

    const colIssuedBy = document.getElementById('colIssuedBy');
    if (colIssuedBy) {
        colIssuedBy.className = isComp ? 'col-md-12 field-company-principal' : 'col-md-6 field-company-principal';
    }

    const docNoCoop = document.getElementById('inputDocNoCoop');
    const docNoAlt  = document.getElementById('inputDocNoAlt');
    if (docNoCoop && docNoAlt) {
        docNoCoop.disabled = !isCoop;
        docNoCoop.required = isCoop;
        docNoAlt.disabled  = !(isComp || isPrin);
    }

    const custInput = document.getElementById('inputCustomer');
    const prodInput = document.getElementById('inputProductDesc');
    if (custInput) custInput.required = isCoop;
    if (prodInput) prodInput.required = isCoop;

    const custDrInput = document.getElementById('inputCustomerDr');
    const prodDrInput = document.getElementById('inputProductDescDr');
    if (custDrInput) custDrInput.required = isDr;
    if (prodDrInput) prodDrInput.required = isDr;

    const titleInput  = document.getElementById('inputDocTitle');
    const issuedInput = document.getElementById('inputIssuedBy');
    const prinInput   = document.getElementById('inputPrincipal');
    if (titleInput)  titleInput.required  = (isComp || isPrin);
    if (issuedInput) issuedInput.required = (isComp || isPrin);
    if (prinInput)   prinInput.required   = isPrin;

    if (isComp) {
        if (titleInput)  titleInput.placeholder  = 'e.g., Deed of Board Appointment / Ministry Decree';
        if (docNoAlt)    docNoAlt.placeholder    = 'e.g., 01 / AHU-AH.01.09-0410712';
        if (issuedInput) issuedInput.placeholder = 'e.g., Notary Putranto';
    } else if (isPrin) {
        if (titleInput)  titleInput.placeholder  = 'e.g., Confidential Disclosure Agreement / Certificate Of Distribution / Letter of Authorization';
        if (docNoAlt)    docNoAlt.placeholder    = 'e.g., N/A / SN : Q8-v3-1208007241 / CM 150403';
        if (issuedInput) issuedInput.placeholder = 'e.g., Nanik Gunawan - Cedric DEBONTE';
    }

    if (isDr) {
        const drNaMap = [
            ['drRequestedDate', 'drRequestedDateNa'],
            ['drReviewSent1', 'drReviewSent1Na'],
            ['drReviewRec1', 'drReviewRec1Na'],
            ['drReviewSent2', 'drReviewSent2Na'],
            ['drReviewRec2', 'drReviewRec2Na'],
            ['drAppPrint', 'drAppPrintNa'],
            ['drAppSigned', 'drAppSignedNa'],
            ['drAppSent', 'drAppSentNa'],
            ['drArchivedLac', 'drArchivedLacNa'],
        ];
        drNaMap.forEach(([inpId, chkId]) => {
            const chk = document.getElementById(chkId);
            if (chk) toggleDrDateNa(inpId, chk.checked);
        });
    } else {
        const effNaChk = document.getElementById('effDateNaCheck');
        const expNaChk = document.getElementById('expDateNaCheck');
        if (effNaChk) toggleEffNa(effNaChk.checked);
        if (expNaChk) toggleExpNa(expNaChk.checked);
    }
}

function toggleCustomDept(val) {
    const el = document.getElementById('customDeptInput');
    if (!el) return;
    if (val === 'OTHER') {
        el.classList.remove('d-none');
        el.required = true;
    } else {
        el.classList.add('d-none');
        el.required = false;
    }
}

function toggleEffNa(checked) {
    const inp = document.getElementById('effDateInput');
    inp.disabled = checked;
    if (checked) {
        inp.value = '';
        if (inp._flatpickr) inp._flatpickr.close();
    }
}

function toggleExpNa(checked) {
    const inp = document.getElementById('expDateInput');
    const star = document.getElementById('expReqStar');
    inp.disabled = checked;
    inp.required = !checked;
    if (star) star.style.display = checked ? 'none' : '';
    if (checked) {
        inp.value = '';
        if (inp._flatpickr) inp._flatpickr.close();
    }
}

function toggleTglSelesai(val) {
    const col = document.getElementById('colTanggalSelesai');
    const inp = document.getElementById('inputTglSelesai');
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

selectDocType('<?= htmlspecialchars($selectedDocType) ?>');
</script>
@endsection
