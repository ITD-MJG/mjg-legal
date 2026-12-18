@extends('layouts.app')

@section('content')
<div class="mq-detail-fullpage">
    <div class="cp-header-row mb-3 no-print">
        <div class="d-flex align-items-center gap-2">
            <a href="<?= $backUrl ?>" class="btn btn-sm btn-light border fw-semibold px-3 py-1">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
            <h1 class="cp-page-title ms-1">
                <?= htmlspecialchars($typeMeta['title']) ?> (#<?= htmlspecialchars((string) ($agr['no_urut_dokumen'] ?: $agr['id'])) ?>)
            </h1>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" onclick="window.print()" class="btn btn-sm btn-light border fw-semibold px-3 py-1">
                <i class="fas fa-print me-1"></i> Print
            </button>
            <a href="<?= base_url('?page=edit&id=' . $agr['id']) ?>" class="btn btn-sm btn-primary fw-semibold px-3 py-1">
                <i class="fas fa-edit me-1"></i> Edit Data
            </a>
        </div>
    </div>

    <div class="row g-3 flex-grow-1 align-items-stretch">
        <div class="col-lg-8 d-flex flex-column">
            <div class="cp-table-card mt-0 flex-grow-1 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                    <div>
                        <span class="badge mq-dept-badge px-2 py-1 me-2">
                            DEPT: <?= htmlspecialchars($agr['department']) ?>
                        </span>
                        <span class="fw-bold text-dark"><?= htmlspecialchars($typeMeta['title']) ?></span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge" style="background:<?= $statusMeta['badge_bg'] ?>;color:<?= $statusMeta['badge_color'] ?>;border:1px solid <?= $statusMeta['badge_border'] ?>;font-size:0.75rem;">
                            <i class="<?= $statusMeta['icon_static'] ?> me-1"></i> <?= htmlspecialchars($statusMeta['label']) ?>
                        </span>
                        <?php if ($docType !== 'DRAFTING_REVIEW'): ?>
                        <span class="expiry-pill <?= $expInfo['badge_class'] ?>">
                            <?= htmlspecialchars($cleanLabel) ?>
                        </span>
                        <?php else: ?>
                        <span class="badge bg-light text-dark border" style="font-size:0.72rem;">
                            Form: <?= htmlspecialchars($typeMeta['form_no']) ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="p-2 mb-3 bg-light border d-flex flex-wrap align-items-center justify-content-between gap-2 no-print">
                    <div class="d-flex align-items-center gap-1">
                        <span class="small fw-bold text-secondary me-1">Status Options:</span>
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" onclick="openDetailChangeStatus('PENGAJUAN')" class="btn btn-sm <?= ($agr['status_proses'] ?? 'PENGAJUAN') === 'PENGAJUAN' ? 'btn-warning text-dark fw-bold active shadow-sm' : 'btn-outline-secondary bg-white' ?>" style="font-size:0.73rem;">
                                <i class="fas fa-file-signature me-1"></i> Submission
                            </button>

                            <button type="button" onclick="openDetailChangeStatus('BERJALAN')" class="btn btn-sm <?= ($agr['status_proses'] ?? '') === 'BERJALAN' ? 'btn-primary text-white fw-bold active shadow-sm' : 'btn-outline-secondary bg-white' ?>" style="font-size:0.73rem;">
                                <i class="fas fa-spinner me-1"></i> In Progress
                            </button>

                            <button type="button" class="btn btn-sm <?= ($agr['status_proses'] ?? '') === 'SELESAI' ? 'btn-success text-white fw-bold active shadow-sm' : 'btn-outline-secondary bg-white' ?>" style="font-size:0.73rem;" data-bs-toggle="modal" data-bs-target="#modalDetailSetSelesai">
                                <i class="fas fa-check-circle me-1"></i> Completed
                            </button>

                            <?php if (strtoupper((string) ($agr['doc_type'] ?? '')) === 'DRAFTING_REVIEW'): ?>
                            <button type="button" onclick="openDetailChangeStatus('CANCELED')" class="btn btn-sm <?= ($agr['status_proses'] ?? '') === 'CANCELED' ? 'btn-purple text-white fw-bold active shadow-sm' : 'btn-outline-secondary bg-white' ?>" style="font-size:0.73rem;">
                                <i class="fas fa-ban me-1"></i> Canceled
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (strtoupper(trim((string)($agr['status_proses'] ?? ''))) === 'SELESAI'): ?>
                        <div class="text-success small fw-bold">
                            <i class="fas fa-calendar-check me-1"></i> Completion Date: <?= format_date_medquest($agr['tanggal_selesai']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="mb-0">
                    <table class="table table-bordered mq-detail-table mb-0">
                        <tbody>
                            <tr class="mq-row-compact">
                                <th class="bg-light text-secondary" style="width:32%;">Document Type</th>
                                <td>
                                    <span class="badge" style="background:<?= $typeMeta['badge_bg'] ?>;color:<?= $typeMeta['badge_color'] ?>;border:1px solid <?= $typeMeta['badge_border'] ?>;">
                                        <?= htmlspecialchars($typeMeta['title']) ?>
                                    </span>
                                </td>
                            </tr>
                            <tr class="mq-row-compact">
                                <th class="bg-light text-secondary">Form Sequence No.</th>
                                <td class="fw-bold">#<?= htmlspecialchars((string) ($agr['no_urut_dokumen'] ?: $agr['id'])) ?></td>
                            </tr>
                            <tr class="mq-row-compact">
                                <th class="bg-light text-secondary">Department / Division</th>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($agr['department']) ?></td>
                            </tr>
                            <tr class="mq-row-compact">
                                <th class="bg-light text-secondary">Status</th>
                                <td>
                                    <span class="badge px-2 py-1" style="background:<?= $statusMeta['badge_bg'] ?>;color:<?= $statusMeta['badge_color'] ?>;border:1px solid <?= $statusMeta['badge_border'] ?>;font-size:0.75rem;">
                                        <i class="<?= $statusMeta['icon_static'] ?> me-1"></i><?= htmlspecialchars($statusMeta['label']) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php if (strtoupper(trim((string)($agr['status_proses'] ?? ''))) === 'SELESAI'): ?>
                            <tr class="mq-row-compact">
                                <th class="bg-light text-success fw-bold">Completion Date</th>
                                <td class="fw-bold text-success font-monospace" style="font-size:0.86rem;">
                                    <i class="fas fa-calendar-check me-1"></i><?= format_date_medquest($agr['tanggal_selesai']) ?>
                                </td>
                            </tr>
                            <?php endif; ?>

                            <tr>
                                <th class="bg-light text-secondary">Company</th>
                                <td class="fw-semibold text-dark"><?= htmlspecialchars((string) (($agr['company_name'] ?? '') ?: '-')) ?></td>
                            </tr>

                            <?php if ($docType === 'COMPANY'): ?>
                                <tr>
                                    <th class="bg-light text-secondary">Document Title</th>
                                    <td class="fw-bold text-dark"><?= htmlspecialchars($agr['document_title'] ?: $agr['product_description']) ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-secondary">Document No.</th>
                                    <td class="fw-semibold" style="white-space:pre-line;"><?= htmlspecialchars($agr['document_number'] ?: 'N/A') ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-secondary">Issued By</th>
                                    <td class="fw-semibold"><?= htmlspecialchars($agr['issued_by'] ?: $agr['customer']) ?></td>
                                </tr>
                            <?php elseif ($docType === 'PRINCIPAL'): ?>
                                <tr>
                                    <th class="bg-light text-secondary">Document Title</th>
                                    <td class="fw-bold text-dark"><?= htmlspecialchars($agr['document_title'] ?: $agr['product_description']) ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-secondary">Document No.</th>
                                    <td class="fw-semibold" style="white-space:pre-line;"><?= htmlspecialchars($agr['document_number'] ?: 'N/A') ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-secondary">Issued By</th>
                                    <td class="fw-semibold"><?= htmlspecialchars($agr['issued_by'] ?: '-') ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-secondary">Principal</th>
                                    <td class="fw-bold text-dark"><?= htmlspecialchars($agr['principal_name'] ?: $agr['customer']) ?></td>
                                </tr>
                            <?php elseif ($docType === 'DRAFTING_REVIEW'): ?>
                                <tr>
                                    <th class="bg-light text-secondary">Requested &mdash; Date</th>
                                    <td class="fw-semibold"><?= htmlspecialchars(format_optional_date_medquest($agr['requested_date'] ?? null)) ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-secondary">Requested &mdash; For (Customer Name)</th>
                                    <td class="fw-bold text-dark"><?= htmlspecialchars($agr['customer'] ?: '-') ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-secondary">Product</th>
                                    <td class="fw-semibold"><?= htmlspecialchars($agr['product_description'] ?: '-') ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-secondary">Form of Agreement</th>
                                    <td><?= htmlspecialchars($agr['form_of_agreement'] ?: '-') ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-secondary">Document Number</th>
                                    <td>
                                        <?php $drDocNoDetail = trim((string) ($agr['document_number'] ?? '')); ?>
                                        <?php if ($drDocNoDetail !== ''): ?>
                                            <div class="fw-bold text-dark" style="white-space:pre-line;"><?= htmlspecialchars($drDocNoDetail) ?></div>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                                                <i class="fas fa-hourglass-half me-1"></i> Menunggu diisi oleh Bu Fajar (Superadmin)
                                            </span>
                                        <?php endif; ?>
                                        <?php if (is_superadmin()): ?>
                                            <form method="POST" action="<?= base_url('?page=detail&id=' . $id) ?>" class="mt-2 no-print d-flex flex-wrap gap-2 align-items-center">
                                                @csrf
                                                <input type="hidden" name="action" value="fill_document_number">
                                                <input type="text" name="document_number" id="detailFillDocNoInput" class="form-control form-control-sm flex-grow-1" style="min-width:220px;" value="<?= htmlspecialchars($drDocNoDetail) ?>" placeholder="Isi Document Number oleh Bu Fajar..." required>
                                                <button type="submit" class="btn btn-sm btn-primary fw-bold text-nowrap">
                                                    <i class="fas fa-save me-1"></i> <?= $drDocNoDetail === '' ? 'Input Document Number' : 'Update No.' ?>
                                                </button>
                                                <?php if (!empty($suggestedChildDocNo)): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" onclick="document.getElementById('detailFillDocNoInput').value='<?= htmlspecialchars(addslashes($suggestedChildDocNo)) ?>'">
                                                        <i class="fas fa-magic me-1"></i> Pakai Saran: <?= htmlspecialchars($suggestedChildDocNo) ?>
                                                    </button>
                                                <?php endif; ?>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-primary">Review &mdash; Sent to Applicant (1)</th>
                                    <td><?= htmlspecialchars(format_optional_date_medquest($agr['review_sent_1'] ?? null)) ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-primary">Review &mdash; Receiving Customer Review (1)</th>
                                    <td><?= htmlspecialchars(format_optional_date_medquest($agr['review_received_1'] ?? null)) ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-primary">Review &mdash; Sent to Applicant (2)</th>
                                    <td><?= htmlspecialchars(format_optional_date_medquest($agr['review_sent_2'] ?? null)) ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-primary">Review &mdash; Receiving Customer Review (2)</th>
                                    <td><?= htmlspecialchars(format_optional_date_medquest($agr['review_received_2'] ?? null)) ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-success">Approval &mdash; Print (Draft Approved)</th>
                                    <td><?= htmlspecialchars(format_optional_date_medquest($agr['approval_print_date'] ?? null)) ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-success">Approval &mdash; Signed by MJG</th>
                                    <td><?= htmlspecialchars(format_optional_date_medquest($agr['approval_signed_mjg_date'] ?? null)) ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-success">Approval &mdash; Sent to Applicant</th>
                                    <td><?= htmlspecialchars(format_optional_date_medquest($agr['approval_sent_date'] ?? null)) ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-dark">Date Archived by LAC</th>
                                    <td class="fw-bold"><?= htmlspecialchars(format_optional_date_medquest($agr['archived_lac_date'] ?? null)) ?></td>
                                </tr>
                            <?php else: ?>
                                <tr class="mq-row-compact">
                                    <th class="bg-light text-secondary">Document Number</th>
                                    <td class="fw-semibold" style="white-space:pre-line;"><?= htmlspecialchars($agr['document_number']) ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-secondary">Customer</th>
                                    <td class="fw-bold text-dark"><?= htmlspecialchars($agr['customer']) ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-secondary">Product (Description)</th>
                                    <td><?= htmlspecialchars($agr['product_description']) ?></td>
                                </tr>
                                <tr>
                                    <th class="bg-light text-secondary">Product (Serial Number)</th>
                                    <td><?= htmlspecialchars($agr['serial_number'] ?: 'N/A') ?></td>
                                </tr>
                            <?php endif; ?>

                            <?php if ($docType !== 'DRAFTING_REVIEW'): ?>
                            <tr>
                                <th class="bg-light text-secondary">Effective Date</th>
                                <td class="fw-semibold"><?= $effFormatted ?></td>
                            </tr>
                            <tr>
                                <th class="bg-light text-danger">Expiry Date</th>
                                <td class="fw-bold <?= $isExpNa ? 'text-secondary' : 'text-danger' ?>"><?= $expFormatted ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <th class="bg-light text-secondary">Note</th>
                                <td style="white-space:pre-line;"><?= htmlspecialchars($agr['note'] ?: 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th class="bg-light text-secondary"><?= $docType === 'PRINCIPAL' ? 'Created By / Update' : 'Created By' ?></th>
                                <td class="fw-bold font-monospace" style="white-space:pre-line;"><?= htmlspecialchars($agr['created_by_log']) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4 d-flex flex-column gap-3">
            <div class="cp-table-card mt-0">
                <div class="fw-bold text-dark border-bottom pb-2 mb-3" style="font-size:0.84rem;">
                    <i class="fas fa-paperclip text-primary me-1"></i> Attached Document File
                </div>

                <?php if (!empty($agr['file_attachment'])):
                    $fileUrl = base_url('assets/uploads/' . $agr['file_attachment']);
                    $ext = strtolower(pathinfo($agr['file_attachment'], PATHINFO_EXTENSION));
                ?>
                    <div class="p-2 rounded-0 bg-light border mb-2 d-flex justify-content-between align-items-center">
                        <span class="small text-truncate me-2"><i class="far fa-file-pdf text-danger me-1"></i><?= htmlspecialchars($agr['file_attachment']) ?></span>
                        <a href="<?= $fileUrl ?>" target="_blank" class="btn btn-sm btn-primary py-0 px-2" style="font-size:0.72rem;">
                            Open File
                        </a>
                    </div>
                    <?php if (in_array($ext, ['jpg', 'jpeg', 'png'], true)): ?>
                        <img src="<?= $fileUrl ?>" alt="Attachment" class="img-fluid rounded-0 border mb-2">
                    <?php elseif ($ext === 'pdf'): ?>
                        <iframe src="<?= $fileUrl ?>" style="width:100%;height:210px;border:1px solid #e2e8f0;border-radius: 0;" class="mb-2"></iframe>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="mq-empty-upload-box mb-3">
                        <i class="fas fa-file-upload text-primary opacity-50 mb-1" style="font-size:1.35rem;"></i>
                        <div class="text-muted small">No scan/document file uploaded yet.</div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= base_url('?page=detail&id=' . $id) ?>" enctype="multipart/form-data" class="no-print">
                    @csrf
                    <input type="hidden" name="action" value="upload_file">
                    <div class="input-group input-group-sm">
                        <input type="file" name="file_dokumen" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" required>
                        <button type="submit" class="btn btn-outline-primary fw-semibold">Upload</button>
                    </div>
                    <div class="text-muted mt-1" style="font-size:0.7rem;">Supports PDF, JPG, PNG, Word, Excel</div>
                </form>
            </div>

            <div class="cp-table-card mt-0 flex-grow-1 d-flex flex-column">
                <div class="fw-bold text-dark border-bottom pb-2 mb-3" style="font-size:0.84rem;">
                    <i class="fas fa-history text-primary me-1"></i> Activity &amp; Input History (<?= htmlspecialchars($uCode) ?>)
                </div>
                <?php if (empty($histories)): ?>
                    <div class="text-muted small">No history recorded yet.</div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2 overflow-auto" style="max-height:360px;">
                        <?php foreach ($histories as $h): ?>
                            <div class="p-2 px-3 rounded-0 bg-light border" style="font-size:0.76rem;">
                                <div class="d-flex justify-content-between align-items-center fw-bold text-dark">
                                    <span><?= htmlspecialchars($h['kode_singkatan']) ?>, <?= format_date_medquest($h['tanggal_input']) ?></span>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= htmlspecialchars($h['aksi']) ?></span>
                                </div>
                                <div class="text-secondary mt-1"><?= nl2br(htmlspecialchars($h['catatan'] ?: 'N/A')) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade no-print" id="modalDetailSetSelesai" tabindex="-1" aria-labelledby="modalDetailSetSelesaiLabel" aria-hidden="true" data-bs-focus="false">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= base_url('?page=detail&id=' . $id) ?>" class="modal-content rounded-0 border-0 shadow">
            @csrf
            <input type="hidden" name="action" value="update_process_status">
            <input type="hidden" name="status_proses" value="SELESAI">

            <div class="modal-header bg-success text-white py-2 px-3">
                <h6 class="modal-title fw-bold" id="modalDetailSetSelesaiLabel">
                    <i class="fas fa-check-circle me-1"></i> Mark Document as Completed
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="alert alert-light border mb-3 p-2 small">
                    <div class="text-muted small">Document:</div>
                    <strong class="text-dark">#<?= htmlspecialchars((string) ($agr['no_urut_dokumen'] ?: $agr['id'])) ?> &mdash; <?= htmlspecialchars($agr['customer'] ?: ($agr['document_title'] ?? 'N/A')) ?></strong>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-dark">
                        <i class="fas fa-calendar-alt text-success me-1"></i> Completion Date <span class="text-danger">*</span>
                    </label>
                    <input type="text" name="tanggal_selesai" class="form-control mq-date-input" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off" pattern="(0[1-9]|[12][0-9]|3[01])/(0[1-9]|1[0-2])/[0-9]{4}" title="Use format dd/mm/yyyy" value="<?= htmlspecialchars(format_date_input_medquest($agr['tanggal_selesai'] ?? null, date('d/m/Y'))) ?>" required>
                    <div class="form-text small text-muted">Official date when this document was completed/archived.</div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold text-dark">Additional Note (Optional)</label>
                    <textarea name="catatan_status" class="form-control" rows="2" placeholder="e.g., All signatures and approvals completed"></textarea>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 bg-light">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-success fw-bold px-3">
                    <i class="fas fa-check me-1"></i> Save Completed Status
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade no-print" id="modalDetailChangeProcessStatus" tabindex="-1" aria-labelledby="modalDetailChangeProcessStatusLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= base_url('?page=detail&id=' . $id) ?>" class="modal-content rounded-0 border-0 shadow">
            @csrf
            <input type="hidden" name="action" value="update_process_status">
            <input type="hidden" name="status_proses" id="modalDetailStatusVal" value="">

            <div class="modal-header text-white py-2 px-3" id="modalDetailStatusHeader">
                <h6 class="modal-title fw-bold" id="modalDetailStatusTitle">
                    <i id="modalDetailStatusIcon" class="fas fa-play-circle me-1"></i> <span id="modalDetailStatusHeaderLabel">Change Status</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="alert alert-light border mb-3 p-2 small">
                    <div class="text-muted small">Document:</div>
                    <strong class="text-dark">#<?= htmlspecialchars((string) ($agr['no_urut_dokumen'] ?: $agr['id'])) ?> &mdash; <?= htmlspecialchars($agr['customer'] ?: ($agr['document_title'] ?? 'N/A')) ?></strong>
                </div>

                <p class="mb-3 small text-secondary">
                    Are you sure you want to change this document's status to <strong id="modalDetailTargetLabel"></strong>?
                </p>

                <div class="mb-1">
                    <label class="form-label small fw-bold text-dark">Change Note (Optional)</label>
                    <textarea name="catatan_status" class="form-control" rows="2" placeholder="e.g., Document review and processing started"></textarea>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 bg-light">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm fw-bold px-3" id="modalDetailStatusSubmitBtn">
                    <i class="fas fa-check me-1"></i> Yes, Update Status
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openDetailChangeStatus(status) {
    document.getElementById('modalDetailStatusVal').value = status;
    const headerEl = document.getElementById('modalDetailStatusHeader');
    const titleEl = document.getElementById('modalDetailStatusHeaderLabel');
    const iconEl = document.getElementById('modalDetailStatusIcon');
    const targetEl = document.getElementById('modalDetailTargetLabel');
    const submitBtn = document.getElementById('modalDetailStatusSubmitBtn');

    if (status === 'BERJALAN') {
        headerEl.className = 'modal-header bg-primary text-white py-2 px-3';
        titleEl.textContent = 'Change Status: In Progress';
        iconEl.className = 'fas fa-spinner me-1';
        targetEl.textContent = 'In Progress';
        targetEl.style.color = '#1d4ed8';
        submitBtn.className = 'btn btn-sm btn-primary fw-bold px-3';
        submitBtn.innerHTML = '<i class="fas fa-play me-1"></i> Yes, Set to In Progress';
    } else {
        headerEl.className = 'modal-header bg-warning text-dark py-2 px-3';
        titleEl.textContent = 'Change Status: Submission';
        iconEl.className = 'fas fa-file-signature me-1';
        targetEl.textContent = 'Submission';
        targetEl.style.color = '#b45309';
        submitBtn.className = 'btn btn-sm btn-warning text-dark fw-bold px-3';
        submitBtn.innerHTML = '<i class="fas fa-check me-1"></i> Yes, Set to Submission';
    }

    const modalEl = document.getElementById('modalDetailChangeProcessStatus');
    if (modalEl) {
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
    }
}
</script>
@endsection
