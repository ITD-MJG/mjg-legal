<?php

namespace App\Http\Controllers;

use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\Department;
use App\Models\EmailNotification;
use App\Models\NotificationRecipient;
use App\Models\SmtpSetting;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\XlsxExportService;
use App\Services\XlsxImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MedquestController extends Controller
{
    protected function ensureDatabaseReady(): void
    {
        try {
            $revMarker = storage_path('framework/medquest_rev.txt');
            $currentRev = '2026-12-15-v27-drafting-canceled-sidebar';
            if (!@file_exists($revMarker) || trim((string) @file_get_contents($revMarker)) !== $currentRev) {
                \Illuminate\Support\Facades\Artisan::call('view:clear');
                if (function_exists('opcache_invalidate')) {
                    @opcache_invalidate(app_path('helpers.php'), true);
                }
                if (function_exists('opcache_reset')) {
                    @opcache_reset();
                }
                if (\Illuminate\Support\Facades\Schema::hasTable('agreement_histories')) {
                    try {
                        DB::statement("ALTER TABLE agreement_histories MODIFY COLUMN aksi VARCHAR(50) NOT NULL DEFAULT 'CREATE'");
                    } catch (\Throwable $e) {
                    }
                }
                if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
                    try {
                        DB::statement("ALTER TABLE users MODIFY COLUMN role VARCHAR(30) NOT NULL DEFAULT 'user'");
                    } catch (\Throwable $e) {
                    }
                }
                @file_put_contents($revMarker, $currentRev);
            }

            if (!\Illuminate\Support\Facades\Schema::hasTable('users')) {
                \Illuminate\Support\Facades\Artisan::call('migrate', [
                    '--seed'  => true,
                    '--force' => true,
                ]);
            } else {
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'allowed_departments')) {
                    \Illuminate\Support\Facades\Schema::table('users', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->text('allowed_departments')->nullable();
                    });
                }
                if (\Illuminate\Support\Facades\Schema::hasTable('agreements')) {
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('agreements', 'status_proses')) {
                        \Illuminate\Support\Facades\Schema::table('agreements', function (\Illuminate\Database\Schema\Blueprint $table) {
                            $table->string('status_proses', 30)->default('PENGAJUAN')->index();
                        });
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('agreements', 'tanggal_selesai')) {
                        \Illuminate\Support\Facades\Schema::table('agreements', function (\Illuminate\Database\Schema\Blueprint $table) {
                            $table->date('tanggal_selesai')->nullable()->index();
                        });
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('agreements', 'notif_h0_sent_at')) {
                        \Illuminate\Support\Facades\Schema::table('agreements', function (\Illuminate\Database\Schema\Blueprint $table) {
                            $table->dateTime('notif_h0_sent_at')->nullable();
                        });
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('agreements', 'parent_agreement_id')) {
                        \Illuminate\Support\Facades\Schema::table('agreements', function (\Illuminate\Database\Schema\Blueprint $table) {
                            $table->unsignedBigInteger('parent_agreement_id')->nullable()->index();
                        });
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('agreements', 'company_name')) {
                        \Illuminate\Support\Facades\Schema::table('agreements', function (\Illuminate\Database\Schema\Blueprint $table) {
                            $table->string('company_name', 150)->nullable()->index();
                        });
                    }
                    $draftingCols = [
                        'form_of_agreement'        => 150,
                        'requested_date'           => 50,
                        'review_sent_1'            => 50,
                        'review_received_1'        => 50,
                        'review_sent_2'            => 50,
                        'review_received_2'        => 50,
                        'approval_print_date'      => 50,
                        'approval_signed_mjg_date' => 50,
                        'approval_sent_date'       => 50,
                        'archived_lac_date'        => 50,
                    ];
                    foreach ($draftingCols as $colName => $colLen) {
                        if (!\Illuminate\Support\Facades\Schema::hasColumn('agreements', $colName)) {
                            \Illuminate\Support\Facades\Schema::table('agreements', function (\Illuminate\Database\Schema\Blueprint $table) use ($colName, $colLen) {
                                $table->string($colName, $colLen)->nullable();
                            });
                        }
                    }
                }
                if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
                    User::where('role', 'drafting_review')->update([
                        'role'               => 'admin',
                        'departemen_default' => 'ALL',
                    ]);
                }
                if (\Illuminate\Support\Facades\Schema::hasTable('departments')) {
                    foreach ([
                        ['kode_dept' => 'MMG', 'nama_dept' => 'MMG Division', 'deskripsi' => 'Divisi MMG'],
                        ['kode_dept' => 'HC',  'nama_dept' => 'Human Capital (HC)', 'deskripsi' => 'Divisi Human Capital'],
                        ['kode_dept' => 'MOS', 'nama_dept' => 'MOS Division', 'deskripsi' => 'Divisi MOS'],
                    ] as $extraDept) {
                        Department::firstOrCreate(
                            ['kode_dept' => $extraDept['kode_dept']],
                            ['nama_dept' => $extraDept['nama_dept'], 'deskripsi' => $extraDept['deskripsi']]
                        );
                    }
                }
                if (!\Illuminate\Support\Facades\Schema::hasTable('notification_recipients')) {
                    \Illuminate\Support\Facades\Schema::create('notification_recipients', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->id();
                        $table->string('email', 150);
                        $table->string('label', 120)->nullable();
                        $table->string('department', 30)->default('ALL');
                        $table->boolean('is_active')->default(true);
                        $table->unsignedBigInteger('added_by_user_id')->nullable();
                        $table->timestamps();
                        $table->unique(['email', 'department']);
                    });
                }
            }
        } catch (\Throwable $e) {
        }
    }

    protected function logAgreementHistory(int $agreementId, int $userId, string $kodeSingkatan, string $tanggalInput, string $catatan, string $aksi): void
    {
        try {
            AgreementHistory::create([
                'agreement_id'   => $agreementId,
                'user_id'        => $userId,
                'kode_singkatan' => $kodeSingkatan,
                'tanggal_input'  => $tanggalInput,
                'catatan'        => $catatan,
                'aksi'           => $aksi,
            ]);
        } catch (\Throwable $e) {
            try {
                AgreementHistory::create([
                    'agreement_id'   => $agreementId,
                    'user_id'        => $userId,
                    'kode_singkatan' => $kodeSingkatan,
                    'tanggal_input'  => $tanggalInput,
                    'catatan'        => $catatan,
                    'aksi'           => 'EDIT',
                ]);
            } catch (\Throwable $e2) {
            }
        }
    }
    public function handleRoot(Request $request)
    {
        $this->ensureDatabaseReady();
        $page = $request->query('page', Auth::check() ? 'agreements' : 'login');

        return match ($page) {
            'login'            => $this->loginPage($request),
            'register'         => $this->registerPage($request),
            'register_pending' => $this->registerPendingPage($request),
            'logout'           => $this->logout($request),
            'agreements'       => $this->agreementsPage($request),
            'create'           => $this->createPage($request),
            'import'           => $this->importPage($request),
            'edit'             => $this->editPage($request),
            'detail'           => $this->detailPage($request),
            'export'           => $this->exportPage($request),
            'notifications'    => $this->notificationsPage($request),
            'smtp_settings'    => $this->smtpSettingsPage($request),
            'user_approvals'   => $this->userApprovalsPage($request),
            'change_password'  => $this->changePasswordPage($request),
            default            => Auth::check() ? $this->agreementsPage($request) : $this->loginPage($request),
        };
    }
    protected function applyAgreementAccessScope($query, string $alias = '')
    {
        $prefix = $alias !== '' ? $alias . '.' : '';
        $user   = current_user();

        if (is_superadmin()) {
            return $query;
        }

        $query->where(function ($q) use ($prefix) {
            $q->where($prefix . 'doc_type', '!=', 'DRAFTING_REVIEW')
              ->orWhereNull($prefix . 'doc_type');
        });

        $uId          = (int) ($user['id'] ?? 0);
        $uCode        = strtoupper(trim((string) ($user['kode_singkatan'] ?? '')));
        $allowedDepts = get_user_allowed_departments($user);

        if (in_array('ALL', $allowedDepts, true)) {
            return $query;
        }

        return $query->where(function ($q) use ($prefix, $uId, $uCode, $allowedDepts) {
            $q->where($prefix . 'created_by_user_id', $uId)
              ->orWhere($prefix . 'created_by_code', $uCode);

            if (!empty($allowedDepts)) {
                $q->orWhereIn($prefix . 'department', $allowedDepts);
            }
        });
    }
    protected function getLayoutData(Request $request, string $currPage): array
    {
        $this->ensureDatabaseReady();
        $currDept = strtoupper(trim((string) $request->query('dept', 'ALL')));
        $selectedProses = strtoupper(trim((string) $request->query('proses', 'ALL')));
        if (!in_array($selectedProses, ['ALL', 'PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'], true)) {
            $selectedProses = 'ALL';
        }
        $user = current_user();

        $alertHCount = 0;
        $totalNotifCount = 0;
        $sidebarDepts = [];
        $userDeptCounts = [];
        $userTotalDocs = 0;
        $userPengajuanDocs = 0;
        $userBerjalanDocs = 0;
        $userSelesaiDocs = 0;
        $userCanceledDocs = 0;
        $pendingApprovalsCount = 0;

        if (Auth::check() && $user) {
            $uId          = (int) $user['id'];
            $uCode        = strtoupper($user['kode_singkatan']);
            $allowedDepts = get_user_allowed_departments($user);

            $allDocsQuery = Agreement::query();
            $this->applyAgreementAccessScope($allDocsQuery);
            $cols = ['id', 'department', 'expiry_date', 'expiry_date_na'];
            if (\Illuminate\Support\Facades\Schema::hasColumn('agreements', 'status_proses')) {
                $cols[] = 'status_proses';
            }
            $allUserDocs = $allDocsQuery->get($cols);

            foreach ($allUserDocs as $doc) {
                $dCode = strtoupper((string) $doc->department);
                $userDeptCounts[$dCode] = ($userDeptCounts[$dCode] ?? 0) + 1;
                $userTotalDocs++;

                $stProses = strtoupper(trim((string) ($doc->status_proses ?? 'PENGAJUAN')));
                if ($stProses === 'BERJALAN') {
                    $userBerjalanDocs++;
                } elseif ($stProses === 'SELESAI') {
                    $userSelesaiDocs++;
                } elseif ($stProses === 'CANCELED') {
                    $userCanceledDocs++;
                } else {
                    $userPengajuanDocs++;
                }

                if (!$doc->expiry_date_na && !empty($doc->expiry_date)) {
                    $days = get_days_until_expiry($doc->expiry_date);
                    if ($days >= 0 && $days <= 90) {
                        $alertHCount++;
                    }
                }
            }

            if (is_superadmin()) {
                $totalNotifCount = EmailNotification::count();
            } else {
                $accessibleIds = $allUserDocs->pluck('id')->all();
                $totalNotifCount = EmailNotification::where(function ($q) use ($uId, $uCode, $accessibleIds) {
                    $q->where('user_id', $uId)
                      ->orWhere('recipient_code', $uCode);
                    if (!empty($accessibleIds)) {
                        $q->orWhereIn('agreement_id', $accessibleIds);
                    }
                })->count();
            }

            $allDepts = Department::orderBy('id', 'asc')->get()->map->toArray()->all();
            if (is_superadmin() || in_array('ALL', $allowedDepts, true)) {
                $sidebarDepts = $allDepts;
            } else {
                $sidebarDepts = array_values(array_filter($allDepts, function ($d) use ($allowedDepts, $userDeptCounts) {
                    $code = strtoupper((string) ($d['kode_dept'] ?? ''));
                    return in_array($code, $allowedDepts, true) || !empty($userDeptCounts[$code]);
                }));
            }

            if (is_superadmin()) {
                $pendingApprovalsCount = User::where('status', 'pending')->count();
            }
        }

        $allowedDocTypes = get_allowed_doc_types($user);
        $isDraftingReviewUser = is_drafting_review($user);
        $pendingDraftingDocNoCount = 0;
        if (Auth::check() && is_superadmin()) {
            $pendingDraftingDocNoCount = Agreement::where('doc_type', 'DRAFTING_REVIEW')
                ->where(function ($q) {
                    $q->whereNull('document_number')
                      ->orWhereRaw("TRIM(document_number) = ''");
                })->count();
        }

        return [
            'currPage'                  => $currPage,
            'currDept'                  => $currDept,
            'user'                      => $user,
            'allowedDocTypes'           => $allowedDocTypes,
            'isDraftingReviewUser'      => $isDraftingReviewUser,
            'pendingDraftingDocNoCount' => $pendingDraftingDocNoCount,
            'alertHCount'               => $alertHCount,
            'totalNotifCount'       => $totalNotifCount,
            'sidebarDepts'          => $sidebarDepts,
            'userDeptCounts'        => $userDeptCounts,
            'userTotalDocs'         => $userTotalDocs,
            'userPengajuanDocs'     => $userPengajuanDocs,
            'userBerjalanDocs'      => $userBerjalanDocs,
            'userSelesaiDocs'       => $userSelesaiDocs,
            'selectedProses'        => $selectedProses,
            'pendingApprovalsCount' => $pendingApprovalsCount,
        ];
    }

    public function loginPage(Request $request)
    {
        $this->ensureDatabaseReady();
        if (Auth::check()) {
            return redirect(base_url('?page=agreements'));
        }

        if ($request->isMethod('post')) {
            $identitas = trim((string) $request->input('identitas', ''));
            $password  = (string) $request->input('password', '');

            if ($identitas === '' || $password === '') {
                set_flash('error', 'Please enter your Email / User Code and Password.');
            } else {
                $user = User::where('email', $identitas)
                    ->orWhere('kode_singkatan', strtoupper($identitas))
                    ->first();

                if ($user && Hash::check($password, $user->password)) {
                    $status = $user->status ?? 'approved';
                    if ($status === 'pending') {
                        set_flash('error', '<div class="fw-bold mb-1"><i class="fas fa-hourglass-half me-1 text-warning"></i> Account Under Review</div>Your account with code <strong>' . e($user->kode_singkatan) . '</strong> has been registered and is <strong>currently under review by the Medquest Team</strong>.<br><span class="small opacity-85">Please wait for Superadmin approval and check back periodically.</span>');
                        return redirect(base_url('?page=login'));
                    } elseif ($status === 'rejected') {
                        set_flash('error', '<div class="fw-bold mb-1"><i class="fas fa-times-circle me-1 text-danger"></i> Account Registration Rejected</div>Registration for account code <strong>' . e($user->kode_singkatan) . '</strong> was rejected by the Superadmin. Please contact the Medquest administrator.');
                        return redirect(base_url('?page=login'));
                    }

                    Auth::login($user);
                    $request->session()->regenerate();

                    set_flash('success', 'Welcome back, <strong>' . e($user->nama_lengkap) . ' (' . e($user->kode_singkatan) . ')</strong>!');
                    $redirectDept = ($user->departemen_default && $user->departemen_default !== 'ALL')
                        ? '&dept=' . urlencode($user->departemen_default)
                        : '';
                    return redirect(base_url('?page=agreements' . $redirectDept));
                }

                set_flash('error', 'Invalid Email / User Code or Password.');
                return redirect(base_url('?page=login'));
            }
        }

        return view('pages.login', $this->getLayoutData($request, 'login'));
    }

    public function registerPage(Request $request)
    {
        if (Auth::check()) {
            return redirect(base_url(is_superadmin() ? '?page=user_approvals' : '?page=agreements'));
        }

        set_flash('error', 'Account creation is restricted to Superadmin only.');
        return redirect(base_url('?page=login'));
    }

    public function registerPendingPage(Request $request)
    {
        return view('pages.register_pending', array_merge(
            $this->getLayoutData($request, 'register_pending'),
            ['pendingInfo' => session('registered_pending')]
        ));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        set_flash('success', 'You have been signed out.');
        return redirect(base_url('?page=login'));
    }

    public function agreementsPage(Request $request)
    {
        $this->ensureDatabaseReady();
        if (!Auth::check()) {
            return redirect(base_url('?page=login'));
        }

        $user  = current_user();
        $uId   = (int) $user['id'];
        $uCode = strtoupper($user['kode_singkatan']);

        try {
            NotificationService::runAutoExpiryNotifications();
        } catch (\Throwable $e) {
        }

        if ($request->isMethod('post')) {
            $action = (string) $request->input('action', '');

            if ($action === 'add_note') {
                $agrId       = (int) $request->input('agreement_id', 0);
                $catatanBaru = trim((string) $request->input('catatan_baru', ''));
                $tglInput    = parse_date_medquest((string) $request->input('tanggal_input', '')) ?? date('Y-m-d');
                $newExpiry   = parse_date_medquest((string) $request->input('new_expiry_date', ''));

                if ($request->filled('new_expiry_date') && $newExpiry === null) {
                    set_flash('error', 'Invalid New Expiry Date format. Please use dd/mm/yyyy.');
                    return redirect(base_url('?page=agreements&dept=' . urlencode((string) $request->input('return_dept', 'ALL'))));
                }

                $agrQuery = Agreement::where('id', $agrId);
                $this->applyAgreementAccessScope($agrQuery);
                $agr = $agrQuery->first();

                if ($agr && $catatanBaru !== '') {
                    $tglFormatted = format_date_medquest($tglInput, false);
                    $stampBaru    = format_created_by_stamp($uCode, $tglInput);

                    $barisNoteBaru = $tglFormatted . " :\n" . $catatanBaru;
                    $noteLama = trim((string) $agr->note);
                    if ($noteLama === '' || strtoupper($noteLama) === 'N/A') {
                        $noteFinal = $barisNoteBaru;
                    } else {
                        $noteFinal = $noteLama . "\n" . $barisNoteBaru;
                    }

                    $logLama = trim((string) $agr->created_by_log);
                    $linesLog = array_map('trim', explode("\n", $logLama));
                    if (!in_array($stampBaru, $linesLog, true)) {
                        $logFinal = $logLama !== '' ? ($logLama . "\n" . $stampBaru) : $stampBaru;
                    } else {
                        $logFinal = $logLama;
                    }

                    $updateData = [
                        'note'           => $noteFinal,
                        'created_by_log' => $logFinal,
                    ];

                    if ($newExpiry) {
                        $updateData = array_merge($updateData, [
                            'expiry_date'       => $newExpiry,
                            'expiry_date_na'    => 0,
                            'notif_h90_sent_at' => null,
                            'notif_h60_sent_at' => null,
                            'notif_h30_sent_at' => null,
                            'notif_h14_sent_at' => null,
                            'notif_h7_sent_at'  => null,
                            'notif_h3_sent_at'  => null,
                            'notif_h1_sent_at'  => null,
                        ]);
                    }

                    $agr->update($updateData);

                    AgreementHistory::create([
                        'agreement_id'   => $agrId,
                        'user_id'        => $uId,
                        'kode_singkatan' => $uCode,
                        'tanggal_input'  => $tglInput,
                        'catatan'        => $catatanBaru,
                        'aksi'           => 'ADD_NOTE',
                    ]);

                    set_flash('success', "New note saved and stamped with <strong>{$stampBaru}</strong>.");
                }

                return redirect(base_url('?page=agreements&dept=' . urlencode((string) $request->input('return_dept', 'ALL'))));
            }

            if ($action === 'delete') {
                $agrId = (int) $request->input('agreement_id', 0);
                $delQuery = Agreement::where('id', $agrId);
                $this->applyAgreementAccessScope($delQuery);
                $delQuery->delete();

                set_flash('success', 'Document deleted successfully.');
                return redirect(base_url('?page=agreements&dept=' . urlencode((string) $request->input('return_dept', 'ALL'))));
            }

            if ($action === 'bulk_delete') {
                $rawIds = (array) $request->input('agreement_ids', []);
                $ids = array_values(array_unique(array_filter(array_map('intval', $rawIds), fn ($v) => $v > 0)));

                if (!empty($ids)) {
                    $delQuery = Agreement::whereIn('id', $ids);
                    $this->applyAgreementAccessScope($delQuery);
                    $deletedCount = $delQuery->delete();

                    if ($deletedCount > 0) {
                        set_flash('success', "Successfully deleted <strong>{$deletedCount} selected document(s)</strong>.");
                    } else {
                        set_flash('error', 'No documents could be deleted.');
                    }
                } else {
                    set_flash('error', 'Please select at least 1 document to delete.');
                }

                $retDept = urlencode((string) $request->input('return_dept', 'ALL'));
                $retType = urlencode((string) $request->input('return_doc_type', 'ALL'));
                $retStat = urlencode((string) $request->input('return_status', 'ALL'));
                $retSort = urlencode((string) $request->input('return_sort', 'default'));

                return redirect(base_url("?page=agreements&dept={$retDept}&doc_type={$retType}&status={$retStat}&sort={$retSort}"));
            }

            if ($action === 'update_process_status') {
                $agrId = (int) $request->input('agreement_id', 0);
                $newStatus = strtoupper(trim((string) $request->input('status_proses', 'PENGAJUAN')));
                $agrQuery = Agreement::where('id', $agrId);
                $this->applyAgreementAccessScope($agrQuery);
                $agr = $agrQuery->first();

                if ($agr) {
                    $allowedStatuses = strtoupper((string) $agr->doc_type) === 'DRAFTING_REVIEW'
                        ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED']
                        : ['PENGAJUAN', 'BERJALAN', 'SELESAI'];
                    if (!in_array($newStatus, $allowedStatuses, true)) {
                        $newStatus = 'PENGAJUAN';
                    }

                    $tglSelesai = parse_date_medquest((string) $request->input('tanggal_selesai', ''));
                    if ($newStatus === 'SELESAI' && empty($tglSelesai)) {
                        $tglSelesai = date('Y-m-d');
                    } elseif ($newStatus !== 'SELESAI') {
                        $tglSelesai = null;
                    }

                    $catatanStatus = trim((string) $request->input('catatan_status', ''));

                    $statusMeta = get_process_status_meta($newStatus);
                    $oldStatusMeta = get_process_status_meta($agr->status_proses ?? 'PENGAJUAN');

                    $agr->update([
                        'status_proses'   => $newStatus,
                        'tanggal_selesai' => $tglSelesai,
                    ]);

                    $logMsg = "Status changed from [{$oldStatusMeta['label']}] to [{$statusMeta['label']}].";
                    if ($newStatus === 'SELESAI' && $tglSelesai) {
                        $logMsg .= " (Completion Date: " . format_date_medquest($tglSelesai) . ")";
                    }
                    if ($catatanStatus !== '') {
                        $logMsg .= "\nNote: " . $catatanStatus;
                    }

                    $this->logAgreementHistory(
                        $agrId,
                        $uId,
                        $uCode,
                        date('Y-m-d'),
                        $logMsg,
                        'STATUS_' . $newStatus
                    );

                    set_flash('success', "Status for document #<strong>" . ($agr->no_urut_dokumen ?: $agr->id) . "</strong> updated to: <strong class='text-uppercase'>{$statusMeta['label']}</strong>.");
                }

                $retDept   = urlencode((string) $request->input('return_dept', 'ALL'));
                $retType   = urlencode((string) $request->input('return_doc_type', 'ALL'));
                $retStat   = urlencode((string) $request->input('return_status', 'ALL'));
                $retProses = urlencode((string) $request->input('return_proses', 'ALL'));
                $retSort   = urlencode((string) $request->input('return_sort', 'default'));
                $retQ      = urlencode((string) $request->input('return_q', ''));
                $retP      = urlencode((string) $request->input('return_p', '1'));

                return redirect(base_url("?page=agreements&dept={$retDept}&doc_type={$retType}&status={$retStat}&proses={$retProses}&sort={$retSort}&q={$retQ}&p={$retP}"));
            }

            if ($action === 'update_drafting_dates') {
                $agrId = (int) $request->input('agreement_id', 0);
                $agrQuery = Agreement::where('id', $agrId);
                $this->applyAgreementAccessScope($agrQuery);
                $agr = $agrQuery->first();

                if ($agr && strtoupper((string) $agr->doc_type) === 'DRAFTING_REVIEW') {
                    $extracted = $this->extractDraftingReviewPayload($request);
                    if ($extracted['invalid']) {
                        set_flash('error', 'Invalid date format in Review / Approval / Archive dates. Please use dd/mm/yyyy (one per line).');
                    } else {
                        $updateDates = $extracted['data'];
                        unset($updateDates['form_of_agreement']);
                        $agr->update($updateDates);
                        $this->logAgreementHistory(
                            $agrId,
                            $uId,
                            $uCode,
                            date('Y-m-d'),
                            'Review / Approval / Archive dates updated by ' . $uCode . '.',
                            'UPDATE_DATES'
                        );
                        set_flash('success', '<i class="fas fa-calendar-check me-1"></i> Review / Approval / Archive dates updated successfully.');
                    }
                } else {
                    set_flash('error', 'Drafting Log document not found.');
                }

                $retDept   = urlencode((string) $request->input('return_dept', 'ALL'));
                $retComp   = urlencode((string) $request->input('return_company', 'ALL'));
                $retType   = urlencode((string) $request->input('return_doc_type', 'DRAFTING_REVIEW'));
                $retStat   = urlencode((string) $request->input('return_status', 'ALL'));
                $retProses = urlencode((string) $request->input('return_proses', 'ALL'));
                $retSort   = urlencode((string) $request->input('return_sort', 'default'));
                $retQ      = urlencode((string) $request->input('return_q', ''));
                $retP      = urlencode((string) $request->input('return_p', '1'));

                return redirect(base_url("?page=agreements&dept={$retDept}&company={$retComp}&doc_type={$retType}&status={$retStat}&proses={$retProses}&sort={$retSort}&q={$retQ}&p={$retP}"));
            }

            if ($action === 'fill_document_number') {
                if (!is_superadmin()) {
                    set_flash('error', 'Access denied. Only Superadmin or Admin can fill the Document Number.');
                    return redirect(base_url('?page=agreements'));
                }

                $agrId = (int) $request->input('agreement_id', 0);
                $docNo = trim((string) $request->input('document_number', ''));
                $agr   = Agreement::find($agrId);

                if (!$agr || $docNo === '') {
                    set_flash('error', 'Please enter a valid Document Number.');
                } else {
                    $this->saveDocumentNumberFromSuperadmin($agr, $docNo, $user);
                    set_flash('success', "Document Number for #<strong>" . ($agr->no_urut_dokumen ?: $agr->id) . "</strong> saved by Bu Fajar (<strong>{$uCode}</strong>): <strong>" . e($docNo) . "</strong>. Mas Dyas can now view the updated Document Number.");
                }

                $retDept   = urlencode((string) $request->input('return_dept', 'ALL'));
                $retType   = urlencode((string) $request->input('return_doc_type', 'DRAFTING_REVIEW'));
                $retStat   = urlencode((string) $request->input('return_status', 'ALL'));
                $retProses = urlencode((string) $request->input('return_proses', 'ALL'));
                $retSort   = urlencode((string) $request->input('return_sort', 'default'));
                $retQ      = urlencode((string) $request->input('return_q', ''));
                $retP      = urlencode((string) $request->input('return_p', '1'));

                return redirect(base_url("?page=agreements&dept={$retDept}&doc_type={$retType}&status={$retStat}&proses={$retProses}&sort={$retSort}&q={$retQ}&p={$retP}"));
            }

            if ($action === 'add_department' && is_superadmin()) {
                $kodeDept = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) $request->input('kode_dept', ''))));
                $namaDept = trim((string) $request->input('nama_dept', ''));
                if ($kodeDept !== '' && $namaDept !== '') {
                    Department::firstOrCreate(
                        ['kode_dept' => $kodeDept],
                        ['nama_dept' => $namaDept]
                    );
                    set_flash('success', "Department <strong>{$kodeDept}</strong> added successfully.");
                }
                return redirect(base_url('?page=agreements&dept=' . urlencode($kodeDept ?: 'ALL')));
            }
        }

        $filtered = $this->queryFilteredAgreements($request);
        extract($filtered);
        $currentPage = max(1, (int) $request->query('p', 1));
        $perPage     = 15;

        $statTotal    = count($allMatchingAgreements);
        $statSafe     = 0;
        $statDeadline = 0;
        $statUrgent   = 0;
        $statExpired  = 0;

        foreach ($allMatchingAgreements as $row) {
            if (!empty($row['expiry_date_na']) || empty($row['expiry_date'])) {
                $statSafe++;
                continue;
            }
            $d = get_days_until_expiry($row['expiry_date']);
            if ($d < 0) {
                $statExpired++;
            } else {
                $statSafe++;
                if ($d <= 90) {
                    $statDeadline++;
                }
                if ($d <= 14) {
                    $statUrgent++;
                }
            }
        }

        $pctSafe     = $statTotal > 0 ? round(($statSafe / $statTotal) * 100) : 0;
        $pctDeadline = $statTotal > 0 ? round(($statDeadline / $statTotal) * 100) : 0;
        $pctUrgent   = $statTotal > 0 ? round(($statUrgent / $statTotal) * 100) : 0;
        $pctExpired  = $statTotal > 0 ? round(($statExpired / $statTotal) * 100) : 0;

        $totalPages  = max(1, (int) ceil($statTotal / $perPage));
        $currentPage = max(1, min($currentPage, $totalPages));
        $offset      = ($currentPage - 1) * $perPage;
        $agreements  = array_slice($allMatchingAgreements, $offset, $perPage);

        $drMeta = $this->getDraftingDocMapAndSuggestions($agreements);
        $draftingParentMap    = $drMeta['doc_map'];
        $suggestedChildDocNos = $drMeta['suggestions'];

        return view('pages.agreements', array_merge(
            $this->getLayoutData($request, 'agreements'),
            compact(
                'selectedDept',
                'selectedCompany',
                'companyOptions',
                'selectedStatus',
                'selectedDocType',
                'selectedProses',
                'pendingDocNoOnly',
                'countProsesAll',
                'countPengajuan',
                'countBerjalan',
                'countSelesai',
                'countCanceled',
                'searchQuery',
                'selectedSort',
                'currentPage',
                'perPage',
                'totalPages',
                'offset',
                'agreements',
                'draftingParentMap',
                'suggestedChildDocNos',
                'statTotal',
                'statSafe',
                'statDeadline',
                'statUrgent',
                'statExpired',
                'pctSafe',
                'pctDeadline',
                'pctUrgent',
                'pctExpired',
                'uCode'
            )
        ));
    }

    protected function getDraftingDocMapAndSuggestions(array $rows = []): array
    {
        $allDr = Agreement::where('doc_type', 'DRAFTING_REVIEW')
            ->get(['id', 'document_number', 'customer', 'product_description', 'department', 'form_of_agreement', 'parent_agreement_id'])
            ->map->toArray()
            ->all();

        $docMap = [];
        $allDocNos = [];
        foreach ($allDr as $item) {
            $docMap[(int) $item['id']] = $item;
            $dNo = trim((string) ($item['document_number'] ?? ''));
            if ($dNo !== '') {
                $allDocNos[] = $dNo;
            }
        }

        $suggestions = [];
        foreach ($rows as $row) {
            $rId = (int) ($row['id'] ?? 0);
            $pId = (int) ($row['parent_agreement_id'] ?? 0);
            if ($rId > 0 && $pId > 0 && isset($docMap[$pId])) {
                $pDocNo = trim((string) ($docMap[$pId]['document_number'] ?? ''));
                if ($pDocNo !== '') {
                    $suggestions[$rId] = suggest_next_child_doc_number($pDocNo, $allDocNos);
                }
            }
        }

        return [
            'doc_map'     => $docMap,
            'all_doc_nos' => $allDocNos,
            'suggestions' => $suggestions,
        ];
    }

    protected function getDraftingParentOptions(?int $excludeId = null): array
    {
        $query = Agreement::where('doc_type', 'DRAFTING_REVIEW')
            ->whereNotNull('document_number')
            ->whereRaw("TRIM(document_number) != ''");

        if ($excludeId !== null && $excludeId > 0) {
            $query->where('id', '!=', $excludeId);
        }

        $rows = $query->get(['id', 'document_number', 'customer', 'product_description', 'department', 'form_of_agreement'])
            ->map->toArray()
            ->all();

        usort($rows, fn ($a, $b) => compare_drafting_review_rows($a, $b, [], false));
        return $rows;
    }

    protected function resolveValidatedParentId(Request $request, ?int $selfId = null): ?int
    {
        $rawParent = (int) $request->input('parent_agreement_id', 0);
        if ($rawParent <= 0 || ($selfId !== null && $rawParent === $selfId)) {
            return null;
        }
        $exists = Agreement::where('id', $rawParent)->where('doc_type', 'DRAFTING_REVIEW')->exists();
        return $exists ? $rawParent : null;
    }

    protected function saveDocumentNumberFromSuperadmin(Agreement $agr, string $docNo, array $user): void
    {
        $uId   = (int) ($user['id'] ?? 0);
        $uCode = strtoupper((string) ($user['kode_singkatan'] ?? 'FJR'));
        $stamp = format_created_by_stamp($uCode, date('Y-m-d'));

        $logLama  = trim((string) $agr->created_by_log);
        $linesLog = array_map('trim', explode("\n", $logLama));
        $logFinal = in_array($stamp, $linesLog, true)
            ? $logLama
            : ($logLama !== '' ? ($logLama . "\n" . $stamp) : $stamp);

        $agr->update([
            'document_number' => $docNo,
            'created_by_log'  => $logFinal,
        ]);

        $this->logAgreementHistory(
            (int) $agr->id,
            $uId,
            $uCode,
            date('Y-m-d'),
            "Document Number diisi oleh Bu Fajar ({$uCode}): {$docNo}",
            'FILL_DOC_NO'
        );
    }

    protected function extractDraftingReviewPayload(Request $request): array
    {
        $dateFields = [
            'requested_date'           => 'requested_date_na',
            'review_sent_1'            => 'review_sent_1_na',
            'review_received_1'        => 'review_received_1_na',
            'review_sent_2'            => 'review_sent_2_na',
            'review_received_2'        => 'review_received_2_na',
            'approval_print_date'      => 'approval_print_date_na',
            'approval_signed_mjg_date' => 'approval_signed_mjg_date_na',
            'approval_sent_date'       => 'approval_sent_date_na',
            'archived_lac_date'        => 'archived_lac_date_na',
        ];

        $data = [
            'form_of_agreement' => trim((string) $request->input('form_of_agreement', '')) ?: null,
        ];
        $invalid = false;

        foreach ($dateFields as $field => $naField) {
            if ($request->has($naField)) {
                $data[$field] = 'N/A';
                continue;
            }
            $rawVal = trim((string) $request->input($field, ''));
            if ($rawVal === '') {
                $data[$field] = null;
                continue;
            }
            if (strtoupper($rawVal) === 'N/A') {
                $data[$field] = 'N/A';
                continue;
            }
            $lines = preg_split('/\r\n|\r|\n/', $rawVal) ?: [];
            $parsedLines = [];
            foreach ($lines as $line) {
                $t = trim($line);
                if ($t === '') {
                    continue;
                }
                if (strtoupper($t) === 'N/A') {
                    $parsedLines[] = 'N/A';
                    continue;
                }
                $parsed = parse_date_medquest($t);
                if ($parsed === null) {
                    $invalid = true;
                } else {
                    $parsedLines[] = $parsed;
                }
            }
            $data[$field] = !empty($parsedLines) ? implode("\n", $parsedLines) : null;
        }

        return [
            'data'    => $data,
            'invalid' => $invalid,
        ];
    }

    public function createPage(Request $request)
    {
        $this->ensureDatabaseReady();
        if (!Auth::check()) {
            return redirect(base_url('?page=login'));
        }

        $user = current_user();
        $allowedDocTypes = get_allowed_doc_types($user);
        $departments = Department::orderBy('id', 'asc')->get()->map->toArray()->all();

        $maxCoop = (int) (Agreement::where('doc_type', 'COOPERATION')->orWhereNull('doc_type')->max('no_urut_dokumen') ?? 730);
        $maxComp = (int) (Agreement::where('doc_type', 'COMPANY')->max('no_urut_dokumen') ?? 184);
        $maxPrin = (int) (Agreement::where('doc_type', 'PRINCIPAL')->max('no_urut_dokumen') ?? 0);
        $maxDr   = (int) (Agreement::where('doc_type', 'DRAFTING_REVIEW')->max('no_urut_dokumen') ?? 0);

        $allNextNums = [
            'COOPERATION'     => $maxCoop + 1,
            'COMPANY'         => $maxComp + 1,
            'PRINCIPAL'       => $maxPrin + 1,
            'DRAFTING_REVIEW' => $maxDr + 1,
        ];
        $nextNums = array_intersect_key($allNextNums, array_flip($allowedDocTypes));

        $defaultDocType = $allowedDocTypes[0] ?? 'COOPERATION';
        $selectedDocType = strtoupper(trim((string) ($request->query('doc_type') ?? $request->input('doc_type', $defaultDocType))));
        if (!in_array($selectedDocType, $allowedDocTypes, true)) {
            $selectedDocType = $defaultDocType;
        }

        $defaultDept = ($selectedDocType === 'COOPERATION') ? 'MHO' : 'LAC';
        $preselectedDept = strtoupper(trim((string) ($request->query('dept') ?? ($user['departemen_default'] !== 'ALL' ? $user['departemen_default'] : $defaultDept))));
        $draftingParents = in_array('DRAFTING_REVIEW', $allowedDocTypes, true)
            ? $this->getDraftingParentOptions()
            : [];

        if ($request->isMethod('post')) {
            $doc_type = strtoupper(trim((string) $request->input('doc_type', $defaultDocType)));
            if (!in_array($doc_type, $allowedDocTypes, true)) {
                set_flash('error', 'Access denied. You do not have permission to input that document type.');
                return redirect(base_url('?page=create'));
            }

            $department  = strtoupper(trim((string) $request->input('department', 'LAC')));
            $custom_dept = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) $request->input('custom_dept', ''))));
            if ($department === 'OTHER' && $custom_dept !== '' && is_superadmin()) {
                $department = $custom_dept;
                Department::firstOrCreate(
                    ['kode_dept' => $department],
                    ['nama_dept' => $department . ' Division']
                );
            }

            $no_urut_dokumen     = $request->filled('no_urut_dokumen') ? (int) $request->input('no_urut_dokumen') : ($nextNums[$doc_type] ?? 1);
            $rawDocNumber        = trim((string) $request->input('document_number', ''));
            if ($doc_type === 'DRAFTING_REVIEW') {
                $document_number = is_superadmin() ? $rawDocNumber : '';
            } else {
                $document_number = $rawDocNumber ?: 'N/A';
            }
            $document_title      = trim((string) $request->input('document_title', ''));
            $company_name        = trim((string) $request->input('company_name', ''));
            if ($company_name === 'OTHER') {
                $company_name = trim((string) $request->input('custom_company', ''));
            }
            $issued_by           = trim((string) $request->input('issued_by', ''));
            $principal_name      = trim((string) $request->input('principal_name', ''));
            $customer            = trim((string) $request->input('customer', ''));
            $product_description = trim((string) $request->input('product_description', ''));
            $serial_number       = trim((string) $request->input('serial_number', '')) ?: 'N/A';

            $draftingPayload = [
                'parent_agreement_id'      => null,
                'form_of_agreement'        => null,
                'requested_date'           => null,
                'review_sent_1'            => null,
                'review_received_1'        => null,
                'review_sent_2'            => null,
                'review_received_2'        => null,
                'approval_print_date'      => null,
                'approval_signed_mjg_date' => null,
                'approval_sent_date'       => null,
                'archived_lac_date'        => null,
            ];
            $invalidDraftingDate = false;

            if ($doc_type === 'COMPANY') {
                $customer            = $issued_by !== '' ? $issued_by : 'Original Company Document';
                $product_description = $document_title;
            } elseif ($doc_type === 'PRINCIPAL') {
                $customer            = $principal_name !== '' ? $principal_name : $issued_by;
                $product_description = $document_title;
            } elseif ($doc_type === 'DRAFTING_REVIEW') {
                $extracted = $this->extractDraftingReviewPayload($request);
                $draftingPayload = $extracted['data'];
                $draftingPayload['parent_agreement_id'] = $this->resolveValidatedParentId($request);
                $invalidDraftingDate = $extracted['invalid'];
            }

            if ($doc_type === 'DRAFTING_REVIEW') {
                $effective_date_na = 1;
                $effective_date    = null;
                $invalidEffDate    = false;
                $expiry_date_na    = 1;
                $expiry_date       = null;
                $invalidExpDate    = false;
            } else {
                $effective_date_na = $request->has('effective_date_na') ? 1 : 0;
                $effective_date    = $effective_date_na ? null : parse_date_medquest((string) $request->input('effective_date', ''));
                $invalidEffDate    = (!$effective_date_na && $request->filled('effective_date') && $effective_date === null);
                if ($effective_date === null && !$invalidEffDate) {
                    $effective_date_na = 1;
                }

                $expiry_date_na = $request->has('expiry_date_na') ? 1 : 0;
                $expiry_date    = $expiry_date_na ? null : parse_date_medquest((string) $request->input('expiry_date', ''));
                $invalidExpDate = (!$expiry_date_na && $request->filled('expiry_date') && $expiry_date === null);
                if ($expiry_date === null && !$invalidExpDate) {
                    $expiry_date_na = 1;
                }
            }

            $tanggal_input    = parse_date_medquest((string) $request->input('tanggal_input', '')) ?? date('Y-m-d');
            $raw_note         = trim((string) $request->input('note', ''));
            $prefix_date_note = $request->has('prefix_date_note');

            $errorMsg = '';
            if ($invalidEffDate || $invalidExpDate || $invalidDraftingDate) {
                $errorMsg = 'Invalid date format. Please use dd/mm/yyyy.';
            } elseif ($doc_type === 'COOPERATION') {
                if ($document_number === '' || $customer === '' || $product_description === '' || (!$expiry_date_na && !$expiry_date)) {
                    $errorMsg = 'For Log of Cooperation Agreement, please complete Document Number, Customer, Product Description, and Expiry Date.';
                }
            } elseif ($doc_type === 'COMPANY') {
                if ($document_title === '' || $issued_by === '') {
                    $errorMsg = 'For Original Company Document, please complete Document Title and Issued By.';
                }
            } elseif ($doc_type === 'PRINCIPAL') {
                if ($document_title === '' || $issued_by === '' || $principal_name === '') {
                    $errorMsg = 'For Log of Principal Document, please complete Document Title, Issued By, and Principal.';
                }
            } elseif ($doc_type === 'DRAFTING_REVIEW') {
                if ($customer === '' || $product_description === '') {
                    $errorMsg = 'For Log of Requested Drafting or Review, please complete For (Customer Name) and Product.';
                }
            }

            if ($errorMsg !== '') {
                set_flash('error', $errorMsg);
            } else {
                if ($raw_note === '' || strtoupper($raw_note) === 'N/A') {
                    $finalNote = 'N/A';
                } elseif ($prefix_date_note) {
                    $finalNote = format_date_medquest($tanggal_input, false) . " :\n" . $raw_note;
                } else {
                    $finalNote = $raw_note;
                }

                $createdByStamp = format_created_by_stamp($user['kode_singkatan'], $tanggal_input);

                $status_proses   = strtoupper(trim((string) $request->input('status_proses', 'PENGAJUAN')));
                $allowedCreateStatuses = $doc_type === 'DRAFTING_REVIEW'
                    ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED']
                    : ['PENGAJUAN', 'BERJALAN', 'SELESAI'];
                if (!in_array($status_proses, $allowedCreateStatuses, true)) {
                    $status_proses = 'PENGAJUAN';
                }
                $tanggal_selesai = ($status_proses === 'SELESAI' && $request->filled('tanggal_selesai'))
                    ? (parse_date_medquest((string) $request->input('tanggal_selesai')) ?? date('Y-m-d'))
                    : ($status_proses === 'SELESAI' ? date('Y-m-d') : null);

                $newAgr = Agreement::create(array_merge([
                    'doc_type'            => $doc_type,
                    'status_proses'       => $status_proses,
                    'tanggal_selesai'     => $tanggal_selesai,
                    'no_urut_dokumen'     => $no_urut_dokumen,
                    'department'          => $department,
                    'company_name'        => $company_name ?: null,
                    'document_title'      => $document_title ?: null,
                    'document_number'     => $document_number,
                    'issued_by'           => $issued_by ?: null,
                    'principal_name'      => $principal_name ?: null,
                    'customer'            => $customer,
                    'product_description' => $product_description,
                    'serial_number'       => $serial_number,
                    'effective_date'      => $effective_date,
                    'effective_date_na'   => $effective_date_na,
                    'expiry_date'         => $expiry_date,
                    'expiry_date_na'      => $expiry_date_na,
                    'note'                => $finalNote,
                    'created_by_user_id'  => $user['id'],
                    'created_by_code'     => $user['kode_singkatan'],
                    'created_by_log'      => $createdByStamp,
                ], $draftingPayload));

                if ($request->hasFile('file_dokumen') && $request->file('file_dokumen')->isValid()) {
                    $file = $request->file('file_dokumen');
                    $ext = strtolower($file->getClientOriginalExtension());
                    $allowedExt = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
                    if (in_array($ext, $allowedExt, true)) {
                        $uploadDir = public_path('assets/uploads');
                        if (!is_dir($uploadDir)) {
                            @mkdir($uploadDir, 0775, true);
                        }
                        $fileName = 'doc_' . $newAgr->id . '_' . time() . '.' . $ext;
                        $file->move($uploadDir, $fileName);
                        $newAgr->update(['file_attachment' => $fileName]);
                    }
                }

                $historyNote = $raw_note ?: 'N/A';
                if ($doc_type === 'DRAFTING_REVIEW' && $document_number === '') {
                    $historyNote = ($raw_note !== '' ? $raw_note . "\n" : '') . '[Submitted by ' . $user['kode_singkatan'] . ' — Menunggu pengisian Document Number oleh Bu Fajar (Superadmin)]';
                }

                AgreementHistory::create([
                    'agreement_id'   => $newAgr->id,
                    'user_id'        => $user['id'],
                    'kode_singkatan' => $user['kode_singkatan'],
                    'tanggal_input'  => $tanggal_input,
                    'catatan'        => $historyNote,
                    'aksi'           => 'CREATE',
                ]);

                $extraMsg = '';
                if (!$expiry_date_na && $expiry_date && !in_array($status_proses, ['SELESAI', 'CANCELED'], true)) {
                    $sisaDays = get_days_until_expiry($expiry_date);
                    $dueStage = NotificationService::resolveDueMilestoneCode($sisaDays);
                    if ($dueStage !== null) {
                        $disp = NotificationService::dispatchAgreementNotification($newAgr, $dueStage, false);
                        if (!empty($disp['success'])) {
                            $stageLabel = $dueStage === 'H-0' ? 'Hari H (H-0)' : $dueStage;
                            $extraMsg = ' Because the expiry date enters milestone <strong>' . e($stageLabel) . '</strong>, reminder email(s) were automatically dispatched to registered recipients.';
                        }
                    }
                }

                $meta = get_doc_type_meta($doc_type);
                if ($doc_type === 'DRAFTING_REVIEW' && $document_number === '') {
                    set_flash('success', "Document <strong>{$meta['title']}</strong> saved to department <strong>{$department}</strong> and forwarded to <strong>Bu Fajar (Superadmin)</strong> to fill the Document Number.");
                } else {
                    set_flash('success', "Document <strong>{$meta['title']}</strong> was saved to department <strong>{$department}</strong> stamped Created By: <strong>{$createdByStamp}</strong>.{$extraMsg}");
                }
                return redirect(base_url('?page=agreements&dept=' . urlencode($department) . '&doc_type=' . urlencode($doc_type)));
            }
        }

        return view('pages.create', array_merge(
            $this->getLayoutData($request, 'create'),
            compact('departments', 'nextNums', 'selectedDocType', 'preselectedDept', 'draftingParents')
        ));
    }

    public function editPage(Request $request, ?int $routeId = null)
    {
        $this->ensureDatabaseReady();
        if (!Auth::check()) {
            return redirect(base_url('?page=login'));
        }

        $user  = current_user();
        $id    = $routeId ?? (int) $request->query('id', 0);
        $uId   = (int) $user['id'];
        $uCode = strtoupper($user['kode_singkatan']);

        $agrQuery = Agreement::where('id', $id);
        $this->applyAgreementAccessScope($agrQuery);
        $agrModel = $agrQuery->first();

        if (!$agrModel) {
            set_flash('error', 'Document record not found.');
            return redirect(base_url('?page=agreements'));
        }

        $agr = $agrModel->toArray();
        $docType = strtoupper(trim((string) ($agr['doc_type'] ?? 'COOPERATION')));
        if (!can_access_doc_type($docType, $user)) {
            set_flash('error', 'Access denied. You do not have permission to edit this document type.');
            return redirect(base_url('?page=agreements'));
        }
        $typeMeta = get_doc_type_meta($docType);
        $departments = Department::orderBy('id', 'asc')->get()->map->toArray()->all();

        if ($request->isMethod('post')) {
            $department          = strtoupper(trim((string) $request->input('department', $agr['department'])));
            $no_urut_dokumen     = $request->filled('no_urut_dokumen') ? (int) $request->input('no_urut_dokumen') : $agr['no_urut_dokumen'];
            $rawDocNumber        = trim((string) $request->input('document_number', ''));
            if ($docType === 'DRAFTING_REVIEW') {
                $document_number = is_superadmin()
                    ? $rawDocNumber
                    : (string) ($agr['document_number'] ?? '');
            } else {
                $document_number = $rawDocNumber ?: 'N/A';
            }
            $document_title      = trim((string) $request->input('document_title', $agr['document_title'] ?? ''));
            $company_name        = trim((string) $request->input('company_name', $agr['company_name'] ?? ''));
            if ($company_name === 'OTHER') {
                $company_name = trim((string) $request->input('custom_company', ''));
            }
            $issued_by           = trim((string) $request->input('issued_by', $agr['issued_by'] ?? ''));
            $principal_name      = trim((string) $request->input('principal_name', $agr['principal_name'] ?? ''));
            $customer            = trim((string) $request->input('customer', $agr['customer'] ?? ''));
            $product_description = trim((string) $request->input('product_description', $agr['product_description'] ?? ''));
            $serial_number       = trim((string) $request->input('serial_number', '')) ?: 'N/A';

            $draftingPayload = [];
            if ($docType === 'COMPANY') {
                $customer            = $issued_by !== '' ? $issued_by : 'Original Company Document';
                $product_description = $document_title;
            } elseif ($docType === 'PRINCIPAL') {
                $customer            = $principal_name !== '' ? $principal_name : $issued_by;
                $product_description = $document_title;
            } elseif ($docType === 'DRAFTING_REVIEW') {
                if ($customer === '' || $product_description === '') {
                    set_flash('error', 'For Log of Requested Drafting or Review, please complete For (Customer Name) and Product.');
                    return redirect(base_url('?page=edit&id=' . $id));
                }
                $extracted = $this->extractDraftingReviewPayload($request);
                if ($extracted['invalid']) {
                    set_flash('error', 'Invalid date format in Review / Approval / Archive dates. Please use dd/mm/yyyy.');
                    return redirect(base_url('?page=edit&id=' . $id));
                }
                $draftingPayload = $extracted['data'];
                $draftingPayload['parent_agreement_id'] = $this->resolveValidatedParentId($request, $id);
            }

            if ($docType === 'DRAFTING_REVIEW') {
                $effective_date_na = 1;
                $effective_date    = null;
                $expiry_date_na    = 1;
                $expiry_date       = null;
            } else {
                $effective_date_na = $request->has('effective_date_na') ? 1 : 0;
                $effective_date    = $effective_date_na ? null : parse_date_medquest((string) $request->input('effective_date', ''));
                if (!$effective_date_na && $request->filled('effective_date') && $effective_date === null) {
                    set_flash('error', 'Invalid Effective Date format. Please use dd/mm/yyyy.');
                    return redirect(base_url('?page=edit&id=' . $id));
                }
                if ($effective_date === null) {
                    $effective_date_na = 1;
                }

                $expiry_date_na = $request->has('expiry_date_na') ? 1 : 0;
                $expiry_date    = $expiry_date_na ? null : parse_date_medquest((string) $request->input('expiry_date', ''));
                if (!$expiry_date_na && $request->filled('expiry_date') && $expiry_date === null) {
                    set_flash('error', 'Invalid Expiry Date format. Please use dd/mm/yyyy.');
                    return redirect(base_url('?page=edit&id=' . $id));
                }
                if ($expiry_date === null) {
                    $expiry_date_na = 1;
                }
            }

            $note           = trim((string) $request->input('note', '')) ?: 'N/A';
            $created_by_log = trim((string) $request->input('created_by_log', $agr['created_by_log']));

            if ($request->has('append_my_stamp')) {
                $myStamp = format_created_by_stamp($user['kode_singkatan'], date('Y-m-d'));
                $lines = array_map('trim', explode("\n", $created_by_log));
                if (!in_array($myStamp, $lines, true)) {
                    $created_by_log = trim($created_by_log . "\n" . $myStamp);
                }
            }

            $status_proses   = strtoupper(trim((string) $request->input('status_proses', $agr['status_proses'] ?? 'PENGAJUAN')));
            $allowedEditStatuses = $docType === 'DRAFTING_REVIEW'
                ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED']
                : ['PENGAJUAN', 'BERJALAN', 'SELESAI'];
            if (!in_array($status_proses, $allowedEditStatuses, true)) {
                $status_proses = 'PENGAJUAN';
            }
            $tanggal_selesai = ($status_proses === 'SELESAI' && $request->filled('tanggal_selesai'))
                ? (parse_date_medquest((string) $request->input('tanggal_selesai')) ?? ($agr['tanggal_selesai'] ?? date('Y-m-d')))
                : ($status_proses === 'SELESAI' ? ($agr['tanggal_selesai'] ?? date('Y-m-d')) : null);

            $updatePayload = array_merge([
                'status_proses'       => $status_proses,
                'tanggal_selesai'     => $tanggal_selesai,
                'no_urut_dokumen'     => $no_urut_dokumen,
                'department'          => $department,
                'company_name'        => $company_name ?: null,
                'document_title'      => $document_title ?: null,
                'document_number'     => $document_number,
                'issued_by'           => $issued_by ?: null,
                'principal_name'      => $principal_name ?: null,
                'customer'            => $customer,
                'product_description' => $product_description,
                'serial_number'       => $serial_number,
                'effective_date'      => $effective_date,
                'effective_date_na'   => $effective_date_na,
                'expiry_date'         => $expiry_date,
                'expiry_date_na'      => $expiry_date_na,
                'note'                => $note,
                'created_by_log'      => $created_by_log,
            ], $draftingPayload);

            if ($expiry_date !== $agr['expiry_date']) {
                $resetCols = [
                    'notif_h90_sent_at' => null,
                    'notif_h60_sent_at' => null,
                    'notif_h30_sent_at' => null,
                    'notif_h14_sent_at' => null,
                    'notif_h7_sent_at'  => null,
                    'notif_h3_sent_at'  => null,
                    'notif_h1_sent_at'  => null,
                ];
                if (\Illuminate\Support\Facades\Schema::hasColumn('agreements', 'notif_h0_sent_at')) {
                    $resetCols['notif_h0_sent_at'] = null;
                }
                $updatePayload = array_merge($updatePayload, $resetCols);
                EmailNotification::where('agreement_id', $id)->delete();
            }

            $agrModel->update($updatePayload);

            $oldDocNum = trim((string) ($agr['document_number'] ?? ''));
            if ($docType === 'DRAFTING_REVIEW' && is_superadmin() && trim($document_number) !== '' && $document_number !== $oldDocNum) {
                $this->logAgreementHistory(
                    $id,
                    $uId,
                    $uCode,
                    date('Y-m-d'),
                    "Document Number diisi/diperbarui oleh Bu Fajar ({$uCode}): {$document_number}",
                    'FILL_DOC_NO'
                );
            }

            $oldStatusProses = strtoupper(trim((string) ($agr['status_proses'] ?? 'PENGAJUAN')));
            if ($status_proses !== $oldStatusProses) {
                $statusMeta = get_process_status_meta($status_proses);
                $oldStatusMeta = get_process_status_meta($oldStatusProses);
                $logMsg = "Status changed from [{$oldStatusMeta['label']}] to [{$statusMeta['label']}].";
                if ($status_proses === 'SELESAI' && $tanggal_selesai) {
                    $logMsg .= " (Completion Date: " . format_date_medquest($tanggal_selesai) . ")";
                }
                $this->logAgreementHistory($id, $uId, $uCode, date('Y-m-d'), $logMsg, 'STATUS_' . $status_proses);
            }

            try {
                if (!$expiry_date_na && $expiry_date && !in_array($status_proses, ['SELESAI', 'CANCELED'], true)) {
                    $sisaDays = get_days_until_expiry($expiry_date);
                    $dueStage = NotificationService::resolveDueMilestoneCode($sisaDays);
                    if ($dueStage !== null) {
                        NotificationService::dispatchAgreementNotification($agrModel->fresh(), $dueStage, false);
                    }
                }
            } catch (\Throwable $e) {
            }

            set_flash('success', 'Document details updated successfully.');
            return redirect(base_url('?page=agreements&dept=' . urlencode($department) . '&doc_type=' . urlencode($docType)));
        }

        $isExpNa = !empty($agr['expiry_date_na']) || empty($agr['expiry_date']);
        $draftingParents = ($docType === 'DRAFTING_REVIEW') ? $this->getDraftingParentOptions($id) : [];
        $suggestedChildDocNo = null;
        if ($docType === 'DRAFTING_REVIEW' && !empty($agr['parent_agreement_id'])) {
            $drMeta = $this->getDraftingDocMapAndSuggestions([$agr]);
            $suggestedChildDocNo = $drMeta['suggestions'][$id] ?? null;
        }

        return view('pages.edit', array_merge(
            $this->getLayoutData($request, 'edit'),
            compact('id', 'agr', 'docType', 'typeMeta', 'departments', 'isExpNa', 'draftingParents', 'suggestedChildDocNo')
        ));
    }

    public function detailPage(Request $request, ?int $routeId = null)
    {
        $this->ensureDatabaseReady();
        if (!Auth::check()) {
            return redirect(base_url('?page=login'));
        }

        $user  = current_user();
        $id    = $routeId ?? (int) $request->query('id', 0);
        $uId   = (int) $user['id'];
        $uCode = strtoupper($user['kode_singkatan']);

        $agrQuery = DB::table('agreements as a')
            ->leftJoin('users as u', 'a.created_by_user_id', '=', 'u.id')
            ->select('a.*', 'u.nama_lengkap as creator_name', 'u.email as creator_email')
            ->where('a.id', $id);
        $this->applyAgreementAccessScope($agrQuery, 'a');
        $agrRow = $agrQuery->first();

        if (!$agrRow) {
            set_flash('error', 'Document record not found.');
            return redirect(base_url('?page=agreements'));
        }

        $agr = (array) $agrRow;

        if ($request->isMethod('post')) {
            $action = (string) $request->input('action', '');

            if ($action === 'upload_file') {
                if ($request->hasFile('file_dokumen') && $request->file('file_dokumen')->isValid()) {
                    $file = $request->file('file_dokumen');
                    $ext = strtolower($file->getClientOriginalExtension());
                    $allowedExt = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
                    if (in_array($ext, $allowedExt, true)) {
                        $uploadDir = public_path('assets/uploads');
                        if (!is_dir($uploadDir)) {
                            @mkdir($uploadDir, 0775, true);
                        }
                        $fileName = 'doc_' . $id . '_' . time() . '.' . $ext;
                        $file->move($uploadDir, $fileName);
                        Agreement::where('id', $id)->update(['file_attachment' => $fileName]);
                        set_flash('success', 'Document file attached successfully.');
                        return redirect(base_url('?page=detail&id=' . $id));
                    } else {
                        set_flash('error', 'File format must be PDF, JPG, PNG, Word, or Excel.');
                    }
                }
            }

            if ($action === 'update_drafting_dates') {
                $agrId = (int) $request->input('agreement_id', 0);
                $agrQuery = Agreement::where('id', $agrId);
                $this->applyAgreementAccessScope($agrQuery);
                $agr = $agrQuery->first();

                if ($agr && strtoupper((string) $agr->doc_type) === 'DRAFTING_REVIEW') {
                    $extracted = $this->extractDraftingReviewPayload($request);
                    if ($extracted['invalid']) {
                        set_flash('error', 'Invalid date format in Review / Approval / Archive dates. Please use dd/mm/yyyy (one per line).');
                    } else {
                        $updateDates = $extracted['data'];
                        unset($updateDates['form_of_agreement']);
                        $agr->update($updateDates);
                        $this->logAgreementHistory(
                            $agrId,
                            $uId,
                            $uCode,
                            date('Y-m-d'),
                            'Review / Approval / Archive dates updated by ' . $uCode . '.',
                            'UPDATE_DATES'
                        );
                        set_flash('success', '<i class="fas fa-calendar-check me-1"></i> Review / Approval / Archive dates updated successfully.');
                    }
                } else {
                    set_flash('error', 'Drafting Log document not found.');
                }

                $retDept   = urlencode((string) $request->input('return_dept', 'ALL'));
                $retComp   = urlencode((string) $request->input('return_company', 'ALL'));
                $retType   = urlencode((string) $request->input('return_doc_type', 'DRAFTING_REVIEW'));
                $retStat   = urlencode((string) $request->input('return_status', 'ALL'));
                $retProses = urlencode((string) $request->input('return_proses', 'ALL'));
                $retSort   = urlencode((string) $request->input('return_sort', 'default'));
                $retQ      = urlencode((string) $request->input('return_q', ''));
                $retP      = urlencode((string) $request->input('return_p', '1'));

                return redirect(base_url("?page=agreements&dept={$retDept}&company={$retComp}&doc_type={$retType}&status={$retStat}&proses={$retProses}&sort={$retSort}&q={$retQ}&p={$retP}"));
            }

            if ($action === 'fill_document_number') {
                if (!is_superadmin()) {
                    set_flash('error', 'Access denied. Only Superadmin or Admin can fill the Document Number.');
                    return redirect(base_url('?page=detail&id=' . $id));
                }
                $docNo = trim((string) $request->input('document_number', ''));
                $agrModel = Agreement::find($id);
                if ($agrModel && $docNo !== '') {
                    $this->saveDocumentNumberFromSuperadmin($agrModel, $docNo, $user);
                    set_flash('success', "Document Number saved by Bu Fajar (<strong>{$uCode}</strong>): <strong>" . e($docNo) . "</strong>.");
                } else {
                    set_flash('error', 'Please enter a valid Document Number.');
                }
                return redirect(base_url('?page=detail&id=' . $id));
            }

            if ($action === 'update_process_status') {
                $newStatus = strtoupper(trim((string) $request->input('status_proses', 'PENGAJUAN')));
                $agrModel = Agreement::where('id', $id)->first();
                if ($agrModel) {
                    $allowedDetailStatuses = strtoupper((string) $agrModel->doc_type) === 'DRAFTING_REVIEW'
                        ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED']
                        : ['PENGAJUAN', 'BERJALAN', 'SELESAI'];
                    if (!in_array($newStatus, $allowedDetailStatuses, true)) {
                        $newStatus = 'PENGAJUAN';
                    }

                    $tglSelesai = parse_date_medquest((string) $request->input('tanggal_selesai', ''));
                    if ($newStatus === 'SELESAI' && empty($tglSelesai)) {
                        $tglSelesai = date('Y-m-d');
                    } elseif ($newStatus !== 'SELESAI') {
                        $tglSelesai = null;
                    }

                    $catatanStatus = trim((string) $request->input('catatan_status', ''));

                    $statusMeta = get_process_status_meta($newStatus);
                    $oldStatusMeta = get_process_status_meta($agrModel->status_proses ?? 'PENGAJUAN');

                    $agrModel->update([
                        'status_proses'   => $newStatus,
                        'tanggal_selesai' => $tglSelesai,
                    ]);

                    $logMsg = "Status changed from [{$oldStatusMeta['label']}] to [{$statusMeta['label']}].";
                    if ($newStatus === 'SELESAI' && $tglSelesai) {
                        $logMsg .= " (Completion Date: " . format_date_medquest($tglSelesai) . ")";
                    }
                    if ($catatanStatus !== '') {
                        $logMsg .= "\nNote: " . $catatanStatus;
                    }

                    $this->logAgreementHistory(
                        $id,
                        $uId,
                        $uCode,
                        date('Y-m-d'),
                        $logMsg,
                        'STATUS_' . $newStatus
                    );

                    set_flash('success', "Document status updated to: <strong class='text-uppercase'>{$statusMeta['label']}</strong>.");
                }

                return redirect(base_url('?page=detail&id=' . $id));
            }
        }

        $docType      = strtoupper(trim((string) ($agr['doc_type'] ?? 'COOPERATION')));
        $typeMeta     = get_doc_type_meta($docType);
        $isExpNa      = !empty($agr['expiry_date_na']) || empty($agr['expiry_date']);
        $expInfo      = get_expiry_info($agr['expiry_date'], $isExpNa);
        $cleanLabel   = preg_replace('/\s*\(Fase\s+H-\d+\)/i', '', $expInfo['short_label']);
        $effFormatted = format_date_medquest($agr['effective_date'], $agr['effective_date_na']);
        $expFormatted = format_date_medquest($agr['expiry_date'], $isExpNa);
        $statusMeta   = get_process_status_meta($agr['status_proses'] ?? 'PENGAJUAN');

        $histories = AgreementHistory::where('agreement_id', $id)->orderBy('id', 'asc')->get()->map->toArray()->all();
        $backUrl = base_url('?page=agreements&dept=' . urlencode((string) $agr['department']) . '&doc_type=' . urlencode($docType));

        $parentAgreement = null;
        $suggestedChildDocNo = null;
        if ($docType === 'DRAFTING_REVIEW' && !empty($agr['parent_agreement_id'])) {
            $drMeta = $this->getDraftingDocMapAndSuggestions([$agr]);
            $parentAgreement = $drMeta['doc_map'][(int) $agr['parent_agreement_id']] ?? null;
            $suggestedChildDocNo = $drMeta['suggestions'][$id] ?? null;
        }

        return view('pages.detail', array_merge(
            $this->getLayoutData($request, 'detail'),
            compact('id', 'agr', 'docType', 'typeMeta', 'isExpNa', 'expInfo', 'cleanLabel', 'effFormatted', 'expFormatted', 'statusMeta', 'histories', 'backUrl', 'uCode', 'parentAgreement', 'suggestedChildDocNo')
        ));
    }

    public function notificationsPage(Request $request)
    {
        $this->ensureDatabaseReady();
        if (!Auth::check()) {
            return redirect(base_url('?page=login'));
        }

        $user  = current_user();
        $uId   = (int) $user['id'];
        $uCode = strtoupper($user['kode_singkatan']);
        $allowedDepts = get_user_allowed_departments($user);

        if ($request->isMethod('post')) {
            $action = (string) $request->input('action', '');

            if ($action === 'clear_logs') {
                if (is_superadmin()) {
                    EmailNotification::query()->delete();
                } else {
                    EmailNotification::where('user_id', $uId)
                        ->orWhere('recipient_code', $uCode)
                        ->delete();
                }
                set_flash('success', 'Email log history cleared successfully.');
                return redirect(base_url('?page=notifications'));
            }

            if ($action === 'add_recipient') {
                $recEmail = strtolower(trim((string) $request->input('email', '')));
                $recLabel = trim((string) $request->input('label', ''));
                $recDept  = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) $request->input('department', 'ALL')))) ?: 'ALL';

                if (!filter_var($recEmail, FILTER_VALIDATE_EMAIL)) {
                    set_flash('error', 'Please enter a valid email address.');
                    return redirect(base_url('?page=notifications'));
                }

                if (!is_superadmin() && !in_array('ALL', $allowedDepts, true)) {
                    if ($recDept === 'ALL' || !in_array($recDept, $allowedDepts, true)) {
                        if (!empty($allowedDepts)) {
                            $recDept = $allowedDepts[0];
                        } else {
                            set_flash('error', 'Your account does not have department scope to add alert recipients.');
                            return redirect(base_url('?page=notifications'));
                        }
                    }
                }

                NotificationRecipient::updateOrCreate(
                    ['email' => $recEmail, 'department' => $recDept],
                    [
                        'label'            => $recLabel !== '' ? $recLabel : null,
                        'is_active'        => true,
                        'added_by_user_id' => $uId,
                    ]
                );

                cache()->forget('medquest_last_auto_notify');
                $dispatched = NotificationService::runAutoExpiryNotifications(true);
                $sentForNew = count(array_filter(
                    $dispatched,
                    fn ($item) => strtolower((string) ($item['recipient'] ?? '')) === $recEmail
                ));
                $smtpStatus = NotificationService::getSmtpStatus();
                $gatewayNote = $smtpStatus['ready']
                    ? ''
                    : ' Note: System SMTP is not active yet — configure System SMTP Gateway to send emails directly.';

                set_flash(
                    'success',
                    'Notification email <strong>' . e($recEmail) . '</strong> (' . e($recDept) . ') saved! '
                    . ($sentForNew > 0 ? "<strong>{$sentForNew}</strong> due deadline reminder(s) dispatched immediately." : 'Ready to receive automated deadline reminders.')
                    . $gatewayNote
                );
                return redirect(base_url('?page=notifications'));
            }

            if ($action === 'toggle_recipient') {
                $recId = (int) $request->input('recipient_id', 0);
                $rec = NotificationRecipient::find($recId);
                $canManageRec = $rec && (
                    is_superadmin()
                    || in_array('ALL', $allowedDepts, true)
                    || in_array(strtoupper((string) $rec->department), $allowedDepts, true)
                    || (int) $rec->added_by_user_id === $uId
                    || strtolower($rec->email) === strtolower((string) $user['email'])
                );
                if ($canManageRec) {
                    $rec->update(['is_active' => !$rec->is_active]);
                    set_flash('success', 'Recipient <strong>' . e($rec->email) . '</strong> is now ' . ($rec->is_active ? 'Active' : 'Paused') . '.');
                } elseif ($rec) {
                    set_flash('error', 'You do not have permission to update this recipient.');
                } else {
                    set_flash('error', 'Recipient record not found.');
                }
                return redirect(base_url('?page=notifications'));
            }

            if ($action === 'delete_recipient') {
                $recId = (int) $request->input('recipient_id', 0);
                $rec = NotificationRecipient::find($recId);
                $canManageRec = $rec && (
                    is_superadmin()
                    || in_array('ALL', $allowedDepts, true)
                    || in_array(strtoupper((string) $rec->department), $allowedDepts, true)
                    || (int) $rec->added_by_user_id === $uId
                    || strtolower($rec->email) === strtolower((string) $user['email'])
                );
                if ($canManageRec) {
                    $em = $rec->email;
                    $rec->delete();
                    set_flash('success', 'Recipient <strong>' . e($em) . '</strong> removed.');
                } elseif ($rec) {
                    set_flash('error', 'You do not have permission to remove this recipient.');
                } else {
                    set_flash('error', 'Recipient record not found.');
                }
                return redirect(base_url('?page=notifications'));
            }

            if ($action === 'run_now' && is_superadmin()) {
                cache()->forget('medquest_last_auto_notify');
                $results = NotificationService::runAutoExpiryNotifications(true);
                $countSent = count($results);
                set_flash('success', "Deadline reminder scan completed: <strong>{$countSent}</strong> reminder email(s) dispatched.");
                return redirect(base_url('?page=notifications'));
            }
        }

        try {
            NotificationService::runAutoExpiryNotifications();
        } catch (\Throwable $e) {
        }

        $upcomingH = $this->getUpcomingDeadlineItems();

        $recipientsQuery = NotificationRecipient::query()->orderBy('department')->orderBy('email');
        if (!is_superadmin()) {
            $userEmail = strtolower((string) ($user['email'] ?? ''));
            $recipientsQuery->where(function ($q) use ($uId, $userEmail, $allowedDepts) {
                $q->where('added_by_user_id', $uId);
                if ($userEmail !== '') {
                    $q->orWhere('email', $userEmail);
                }
                if (in_array('ALL', $allowedDepts, true)) {
                    $q->orWhere('department', 'ALL');
                } elseif (!empty($allowedDepts)) {
                    $q->orWhereIn('department', $allowedDepts);
                }
            });
        }
        $recipients = $recipientsQuery->get()->map->toArray()->all();

        $allDepts = Department::orderBy('kode_dept', 'asc')->get()->map->toArray()->all();
        if (is_superadmin() || in_array('ALL', $allowedDepts, true)) {
            $recipientDepts = $allDepts;
        } else {
            $recipientDepts = array_values(array_filter(
                $allDepts,
                fn ($d) => in_array(strtoupper((string) ($d['kode_dept'] ?? '')), $allowedDepts, true)
            ));
        }

        $smtpStatus = NotificationService::getSmtpStatus();

        $emailLogsQuery = DB::table('email_notifications as e')
            ->leftJoin('agreements as a', 'e.agreement_id', '=', 'a.id')
            ->select('e.*', 'a.department', 'a.customer', 'a.document_title', 'a.document_number', 'a.expiry_date');

        if (!is_superadmin()) {
            if (!in_array('ALL', $allowedDepts, true)) {
                $emailLogsQuery->where(function ($q) use ($uId, $uCode, $allowedDepts) {
                    $q->where('e.user_id', $uId)
                      ->orWhere('e.recipient_code', $uCode);
                    if (!empty($allowedDepts)) {
                        $q->orWhereIn('a.department', $allowedDepts);
                    }
                });
            }
        }

        $emailLogs = $emailLogsQuery
            ->orderByDesc('e.id')
            ->limit(100)
            ->get()
            ->map(fn ($r) => (array) $r)
            ->all();

        return view('pages.notifications', array_merge(
            $this->getLayoutData($request, 'notifications'),
            compact('upcomingH', 'emailLogs', 'recipients', 'recipientDepts', 'smtpStatus')
        ));
    }

    public function smtpSettingsPage(Request $request)
    {
        $this->ensureDatabaseReady();
        if (!Auth::check()) {
            return redirect(base_url('?page=login'));
        }
        if (!is_superadmin()) {
            set_flash('error', 'Access denied. System SMTP configuration is restricted to Superadmin.');
            return redirect(base_url('?page=notifications'));
        }

        $smtpModel = SmtpSetting::find(1);
        if (!$smtpModel) {
            $smtpModel = SmtpSetting::create([
                'id'              => 1,
                'smtp_enabled'    => false,
                'smtp_host'       => 'smtp.gmail.com',
                'smtp_port'       => 587,
                'smtp_encryption' => 'tls',
                'smtp_username'   => '',
                'smtp_password'   => '',
                'sender_name'     => 'Medquest Agreement Alert (LAC)',
                'sender_email'    => 'noreply@medquest.co.id',
            ]);
        }

        if ($request->isMethod('post')) {
            $action = (string) $request->input('action', 'save');

            if ($action === 'save') {
                $smtpEnabled    = $request->boolean('smtp_enabled');
                $smtpHost       = trim((string) $request->input('smtp_host', 'smtp.gmail.com'));
                $smtpPort       = max(1, (int) $request->input('smtp_port', 587));
                $smtpEncryption = strtolower(trim((string) $request->input('smtp_encryption', 'tls')));
                if (!in_array($smtpEncryption, ['tls', 'ssl', ''], true)) {
                    $smtpEncryption = 'tls';
                }
                $smtpUsername = trim((string) $request->input('smtp_username', ''));
                $rawPass      = str_replace(' ', '', trim((string) $request->input('smtp_password', '')));
                $smtpPassword = $rawPass !== '' ? $rawPass : (string) $smtpModel->smtp_password;
                $senderName   = trim((string) $request->input('sender_name', 'Medquest Agreement Alert (LAC)'));
                $senderEmail  = trim((string) $request->input('sender_email', $smtpUsername ?: 'noreply@medquest.co.id'));

                $smtpModel->update([
                    'smtp_enabled'    => $smtpEnabled ? 1 : 0,
                    'smtp_host'       => $smtpHost ?: 'smtp.gmail.com',
                    'smtp_port'       => $smtpPort,
                    'smtp_encryption' => $smtpEncryption,
                    'smtp_username'   => $smtpUsername,
                    'smtp_password'   => $smtpPassword,
                    'sender_name'     => $senderName ?: 'Medquest Agreement Alert (LAC)',
                    'sender_email'    => $senderEmail ?: $smtpUsername,
                    'updated_at'      => now(),
                ]);

                set_flash('success', 'System SMTP configuration saved successfully.');
                return redirect(base_url('?page=smtp_settings'));
            }

            if ($action === 'test_email') {
                $testTo = trim((string) $request->input('test_to_email', ''));
                if (!filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
                    set_flash('error', 'Please provide a valid test recipient email address.');
                    return redirect(base_url('?page=smtp_settings'));
                }

                $channel = null;
                $err = null;
                $ok = NotificationService::sendHtmlViaConfiguredMailer(
                    $testTo,
                    '[MEDQUEST TEST] Email Gateway Verification',
                    '<p>Hello,</p><p>Your Medquest Legal Document Monitoring email gateway is active and ready to send automated H-90 to Hari H reminders.</p>',
                    $channel,
                    $err
                );

                if ($ok) {
                    set_flash('success', 'Test email successfully sent to <strong>' . e($testTo) . '</strong> via <strong>' . e($channel) . '</strong>.');
                } else {
                    set_flash('error', 'Test email failed: ' . e($err ?: 'SMTP is not enabled or credentials are invalid.'));
                }
                return redirect(base_url('?page=smtp_settings'));
            }
        }

        $smtp = $smtpModel->fresh()->toArray();
        $smtpStatus = NotificationService::getSmtpStatus();

        return view('pages.smtp_settings', array_merge(
            $this->getLayoutData($request, 'smtp_settings'),
            compact('smtp', 'smtpStatus')
        ));
    }

    public function changePasswordPage(Request $request)
    {
        $this->ensureDatabaseReady();
        if (!Auth::check()) {
            return redirect(base_url('?page=login'));
        }

        if ($request->isMethod('post')) {
            $userModel = Auth::user();
            $currentPassword = (string) $request->input('current_password', '');
            $newPassword     = (string) $request->input('new_password', '');
            $confirmPassword = (string) $request->input('confirm_password', '');

            if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
                set_flash('error', 'Please fill in Current Password, New Password, and Confirm New Password.');
            } elseif (!Hash::check($currentPassword, (string) $userModel->password)) {
                set_flash('error', 'Current password is incorrect.');
            } elseif (strlen($newPassword) < 6) {
                set_flash('error', 'New password must be at least 6 characters.');
            } elseif ($newPassword !== $confirmPassword) {
                set_flash('error', 'New password confirmation does not match.');
            } else {
                $userModel->update(['password' => Hash::make($newPassword)]);
                set_flash('success', '<i class="fas fa-key me-1"></i> Password updated successfully.');
            }
        }

        return redirect()->back()->getTargetUrl() !== url('/')
            ? redirect()->back()
            : redirect(base_url('?page=agreements'));
    }

    public function userApprovalsPage(Request $request)
    {
        $this->ensureDatabaseReady();

        if (!Auth::check()) {
            return redirect(base_url('?page=login'));
        }

        if (!is_strict_superadmin()) {
            set_flash('error', 'Access denied. Account Approvals can only be accessed by a Superadmin.');
            return redirect(base_url('?page=agreements'));
        }

        $currentUser = current_user();

        if ($request->isMethod('post')) {
            $action   = (string) $request->input('action', '');
            $targetId = (int) $request->input('user_id', 0);

            if ($action === 'create_account') {
                if (!is_strict_superadmin()) {
                    set_flash('error', 'Access denied. Only Superadmin can create new accounts.');
                    return redirect(base_url('?page=user_approvals&tab=' . urlencode((string) $request->query('tab', 'approved'))));
                }
                $nama_lengkap     = trim((string) $request->input('nama_lengkap', ''));
                $kode_singkatan   = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim((string) $request->input('kode_singkatan', ''))));
                $departemen       = strtoupper(trim((string) $request->input('departemen', 'ALL')));
                $email            = strtolower(trim((string) $request->input('email', '')));
                $password         = (string) $request->input('password', '');
                $password_confirm = (string) $request->input('password_confirm', '');
                $rawRole          = strtolower(trim((string) $request->input('role', 'admin')));
                $validRoles       = ['superadmin', 'admin'];
                $newRole          = in_array($rawRole, $validRoles, true) ? $rawRole : 'admin';
                $departemen       = $departemen !== '' ? $departemen : 'ALL';

                if ($nama_lengkap === '' || $kode_singkatan === '' || $departemen === '' || $password === '') {
                    set_flash('error', 'Full Name, Initial Code, Department, and Password are required.');
                } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    set_flash('error', 'Invalid Email Address format.');
                } elseif (strlen($kode_singkatan) < 2 || strlen($kode_singkatan) > 10) {
                    set_flash('error', 'Initial Code must be between 2 and 10 characters.');
                } elseif (strlen($password) < 6) {
                    set_flash('error', 'Password must be at least 6 characters.');
                } elseif ($password !== $password_confirm) {
                    set_flash('error', 'Password confirmation does not match.');
                } else {
                    $existing = User::where('kode_singkatan', $kode_singkatan)
                        ->when($email !== '', fn ($q) => $q->orWhere('email', $email))
                        ->first();
                    if ($existing) {
                        set_flash('error', ($email !== '' && strtolower((string) $existing->email) === $email)
                            ? 'Email address <strong>' . e($email) . '</strong> is already registered.'
                            : 'Initial code <strong>' . e($kode_singkatan) . '</strong> is already in use.');
                    } else {
                        $createdUser = User::create([
                            'nama_lengkap'       => $nama_lengkap,
                            'kode_singkatan'     => $kode_singkatan,
                            'email'              => $email !== '' ? $email : null,
                            'password'           => Hash::make($password),
                            'departemen_default' => $departemen,
                            'role'               => $newRole,
                            'status'             => 'approved',
                        ]);
                        set_flash('success', "<i class='fas fa-user-plus me-1'></i> Account <strong>" . e($createdUser->nama_lengkap) . " (" . e($createdUser->kode_singkatan) . ")</strong> created and approved.");
                        return redirect(base_url('?page=user_approvals&tab=approved'));
                    }
                }
                return redirect(base_url('?page=user_approvals&tab=' . urlencode((string) $request->query('tab', 'approved'))));
            }

            if ($targetId > 0) {
                $targetUser = User::find($targetId);
                if ($targetUser) {
                    $targetName = e($targetUser->nama_lengkap);
                    $targetCode = e($targetUser->kode_singkatan);

                    if ($action === 'approve') {
                        $targetUser->update(['status' => 'approved']);
                        try {
                            if (!empty($targetUser->email) && filter_var($targetUser->email, FILTER_VALIDATE_EMAIL)) {
                                $uDept = strtoupper(trim((string) ($targetUser->departemen_default ?: 'ALL'))) ?: 'ALL';
                                NotificationRecipient::firstOrCreate(
                                    ['email' => strtolower(trim($targetUser->email)), 'department' => $uDept],
                                    [
                                        'label'            => $targetUser->nama_lengkap . ' (' . $targetUser->kode_singkatan . ')',
                                        'is_active'        => true,
                                        'added_by_user_id' => (int) ($currentUser['id'] ?? $targetUser->id),
                                    ]
                                );
                            }
                            NotificationService::dispatchUserApprovedNotification($targetUser);
                            cache()->forget('medquest_last_auto_notify');
                            NotificationService::runAutoExpiryNotifications(true);
                        } catch (\Throwable $e) {
                        }
                        set_flash('success', "<i class='fas fa-check-circle me-1'></i> Account <strong>{$targetName} ({$targetCode})</strong> has been <strong>APPROVED</strong>! Notification email dispatched. The user can now sign in.");
                    } elseif ($action === 'reject') {
                        $targetUser->update(['status' => 'rejected']);
                        set_flash('error', "<i class='fas fa-times-circle me-1'></i> Account registration for <strong>{$targetName} ({$targetCode})</strong> has been <strong>REJECTED</strong>.");
                    } elseif ($action === 'delete') {
                        if ($targetId === (int) $currentUser['id']) {
                            set_flash('error', 'You cannot delete your own currently active account.');
                        } else {
                            $fallbackId = (int) $currentUser['id'];
                            Agreement::where('created_by_user_id', $targetId)->update(['created_by_user_id' => $fallbackId]);
                            AgreementHistory::where('user_id', $targetId)->update(['user_id' => $fallbackId]);
                            NotificationRecipient::where('added_by_user_id', $targetId)->update(['added_by_user_id' => $fallbackId]);
                            $targetUser->delete();
                            set_flash('success', "<i class='fas fa-trash-alt me-1'></i> Account <strong>{$targetName} ({$targetCode})</strong> deleted successfully.");
                        }
                    } elseif ($action === 'set_role') {
                        $rawRole = strtolower(trim((string) $request->input('new_role', 'admin')));
                        $validRoles = is_strict_superadmin()
                            ? ['superadmin', 'admin']
                            : ['admin'];
                        $newRole = in_array($rawRole, $validRoles, true) ? $rawRole : 'admin';
                        $targetUser->update(['role' => $newRole, 'departemen_default' => 'ALL']);

                        if ($newRole === 'superadmin') {
                            set_flash('success', "Account role for <strong>{$targetName} ({$targetCode})</strong> updated to <strong>SUPERADMIN</strong>. Full access including Create New Account.");
                        } else {
                            set_flash('success', "Account role for <strong>{$targetName} ({$targetCode})</strong> updated to <strong>ADMIN</strong>. Full access across all features (except Create New Account).");
                        }
                    } elseif ($action === 'update_departments') {
                        $rawDepts = (array) $request->input('departments', []);
                        $cleanDepts = array_values(array_unique(array_filter(array_map(function ($d) {
                            return strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) $d)));
                        }, $rawDepts))));

                        if (!empty($cleanDepts)) {
                            $allowedStr = implode(',', $cleanDepts);
                            $targetUser->update([
                                'allowed_departments' => $allowedStr,
                                'departemen_default'  => $cleanDepts[0],
                            ]);
                            set_flash('success', "Department access for User <strong>{$targetName} ({$targetCode})</strong> updated: <strong>" . implode(', ', $cleanDepts) . "</strong>.");
                        } else {
                            $targetUser->update(['allowed_departments' => 'NONE']);
                            set_flash('info', "All department checkboxes for <strong>{$targetName} ({$targetCode})</strong> were cleared. This user can only view documents they created themselves.");
                        }
                    }
                }
            }

            $tabParam = $request->filled('tab') ? '&tab=' . urlencode((string) $request->query('tab')) : '';
            return redirect(base_url('?page=user_approvals' . $tabParam));
        }

        $countPending  = User::where('status', 'pending')->count();
        $countApproved = User::where('status', 'approved')->count();
        $countRejected = User::where('status', 'rejected')->count();
        $countTotal    = User::count();

        $tab    = (string) $request->query('tab', $countPending > 0 ? 'pending' : 'all');
        $search = trim((string) $request->query('q', ''));

        $qUsers = User::query();
        if (in_array($tab, ['pending', 'approved', 'rejected'], true)) {
            $qUsers->where('status', $tab);
        }
        if ($search !== '') {
            $like = "%{$search}%";
            $qUsers->where(function ($q) use ($like) {
                $q->where('nama_lengkap', 'like', $like)
                  ->orWhere('kode_singkatan', 'like', $like)
                  ->orWhere('email', 'like', $like)
                  ->orWhere('departemen_default', 'like', $like);
            });
        }

        $usersList = $qUsers
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('created_at')
            ->get()
            ->map->toArray()
            ->all();

        $allDepartments = Department::orderBy('id', 'asc')->get()->map->toArray()->all();

        return view('pages.user_approvals', array_merge(
            $this->getLayoutData($request, 'user_approvals'),
            compact('countPending', 'countApproved', 'countRejected', 'countTotal', 'tab', 'search', 'usersList', 'allDepartments')
        ));
    }

    public function cronNotify()
    {
        $results = NotificationService::runAutoExpiryNotifications();

        return response()->json([
            'timestamp'  => date('Y-m-d H:i:s'),
            'sent_count' => count($results),
            'details'    => $results,
        ]);
    }

    protected function extractRowDateYmd(array $row, string $field): ?string
    {
        return match ($field) {
            'effective_date' => !empty($row['effective_date_na'])
                ? null
                : parse_date_medquest((string) ($row['effective_date'] ?? '')),
            'created_at' => ($raw = trim((string) ($row['created_at'] ?? ''))) !== ''
                ? parse_date_medquest(substr($raw, 0, 10))
                : null,
            'tanggal_selesai' => parse_date_medquest((string) ($row['tanggal_selesai'] ?? '')),
            default => !empty($row['expiry_date_na'])
                ? null
                : parse_date_medquest((string) ($row['expiry_date'] ?? '')),
        };
    }

    protected function rowMatchesDateRange(array $row, string $field, ?string $fromYmd, ?string $toYmd): bool
    {
        if ($fromYmd === null && $toYmd === null) {
            return true;
        }
        $val = $this->extractRowDateYmd($row, $field);
        if ($val === null) {
            return false;
        }
        if ($fromYmd !== null && $val < $fromYmd) {
            return false;
        }
        if ($toYmd !== null && $val > $toYmd) {
            return false;
        }
        return true;
    }

    protected function resolveExportRowState(array $row, array $expInfo): string
    {
        $rowType   = strtoupper(trim((string) ($row['doc_type'] ?? 'COOPERATION')));
        $rowProses = strtoupper(trim((string) ($row['status_proses'] ?? 'PENGAJUAN')));
        if ($rowType === 'DRAFTING_REVIEW') {
            if ($rowProses === 'CANCELED') {
                return 'canceled';
            }
            if ($rowProses === 'SELESAI') {
                return 'approved';
            }
            if (($expInfo['status'] ?? '') === 'expired') {
                return 'expired';
            }
            if (($expInfo['status'] ?? '') === 'warning') {
                return 'warning';
            }
            return 'normal';
        }
        if (($expInfo['status'] ?? '') === 'expired') {
            return 'expired';
        }
        if (($expInfo['status'] ?? '') === 'warning') {
            return 'warning';
        }
        return 'approved';
    }

    protected function sanitizeExportLabel(string $text): string
    {
        $clean = str_replace(["\xE2\x9A\xA0\xEF\xB8\x8F", "\xE2\x9A\xA0"], '', $text);
        return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
    }

    protected function queryFilteredAgreements(Request $request): array
    {
        $user            = current_user();
        $allowedDocTypes = get_allowed_doc_types($user);
        $selectedDept    = strtoupper(trim((string) $request->query('dept', 'ALL')));
        $selectedCompany = trim((string) $request->query('company', 'ALL'));
        if ($selectedCompany === '') {
            $selectedCompany = 'ALL';
        }
        $selectedStatus  = trim((string) $request->query('status', 'ALL'));
        $selectedDocType = strtoupper(trim((string) $request->query('doc_type', 'ALL')));
        if (is_drafting_review($user)) {
            $selectedDocType = 'DRAFTING_REVIEW';
        } elseif ($selectedDocType !== 'ALL' && !in_array($selectedDocType, $allowedDocTypes, true)) {
            $selectedDocType = 'ALL';
        }
        $selectedProses  = strtoupper(trim((string) $request->query('proses', 'ALL')));
        if (!in_array($selectedProses, ['ALL', 'PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'], true)) {
            $selectedProses = 'ALL';
        }
        $pendingDocNoOnly = ($request->query('pending_docno') === '1');
        $selectedDateField = strtolower(trim((string) $request->query('date_field', 'expiry_date')));
        if (!in_array($selectedDateField, ['expiry_date', 'effective_date', 'created_at', 'tanggal_selesai'], true)) {
            $selectedDateField = 'expiry_date';
        }
        $dateFromYmd = parse_date_medquest((string) $request->query('date_from', ''));
        $dateToYmd   = parse_date_medquest((string) $request->query('date_to', ''));
        if ($dateFromYmd !== null && $dateToYmd !== null && $dateFromYmd > $dateToYmd) {
            [$dateFromYmd, $dateToYmd] = [$dateToYmd, $dateFromYmd];
        }
        $dateFrom = $dateFromYmd ? format_date_input_medquest($dateFromYmd) : '';
        $dateTo   = $dateToYmd ? format_date_input_medquest($dateToYmd) : '';

        $searchQuery  = trim((string) $request->query('q', ''));
        $selectedSort = trim((string) $request->query('sort', 'default'));
        if ($selectedSort === '') {
            $selectedSort = 'default';
        }

        $query = DB::table('agreements as a')
            ->leftJoin('users as u', 'a.created_by_user_id', '=', 'u.id')
            ->select('a.*', 'u.nama_lengkap as creator_name', 'u.email as creator_email');
        $this->applyAgreementAccessScope($query, 'a');

        if ($selectedDept !== 'ALL' && $selectedDept !== '') {
            $query->where('a.department', $selectedDept);
        }

        if ($selectedCompany !== 'ALL' && $selectedCompany !== '') {
            $query->where('a.company_name', $selectedCompany);
        }

        if (in_array($selectedDocType, ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true)) {
            if ($selectedDocType === 'COOPERATION') {
                $query->where(function ($q) {
                    $q->where('a.doc_type', 'COOPERATION')
                      ->orWhereNull('a.doc_type');
                });
            } else {
                $query->where('a.doc_type', $selectedDocType);
            }
        }

        if ($pendingDocNoOnly) {
            $query->where('a.doc_type', 'DRAFTING_REVIEW')
                  ->where(function ($q) {
                      $q->whereNull('a.document_number')
                        ->orWhereRaw("TRIM(a.document_number) = ''");
                  });
        }

        if ($searchQuery !== '') {
            $like = '%' . $searchQuery . '%';
            $query->where(function ($q) use ($like) {
                $q->where('a.document_number', 'like', $like)
                  ->orWhere('a.customer', 'like', $like)
                  ->orWhere('a.product_description', 'like', $like)
                  ->orWhere('a.form_of_agreement', 'like', $like)
                  ->orWhere('a.document_title', 'like', $like)
                  ->orWhere('a.issued_by', 'like', $like)
                  ->orWhere('a.principal_name', 'like', $like)
                  ->orWhere('a.company_name', 'like', $like)
                  ->orWhere('a.serial_number', 'like', $like)
                  ->orWhere('a.created_by_log', 'like', $like)
                  ->orWhere('a.note', 'like', $like);
            });
        }

        match ($selectedSort) {
            'newest'         => $query->orderByDesc('a.id'),
            'oldest'         => $query->orderBy('a.id', 'asc'),
            'deadline_asc'   => $query->orderByRaw('CASE WHEN a.expiry_date IS NULL OR a.expiry_date_na = 1 THEN 1 ELSE 0 END ASC, a.expiry_date ASC, a.id DESC'),
            'deadline_desc'  => $query->orderByRaw('CASE WHEN a.expiry_date IS NULL OR a.expiry_date_na = 1 THEN 1 ELSE 0 END ASC, a.expiry_date DESC, a.id DESC'),
            'effective_asc'  => $query->orderByRaw('CASE WHEN a.effective_date IS NULL OR a.effective_date_na = 1 THEN 1 ELSE 0 END ASC, a.effective_date ASC, a.id DESC'),
            'effective_desc' => $query->orderByRaw('CASE WHEN a.effective_date IS NULL OR a.effective_date_na = 1 THEN 1 ELSE 0 END ASC, a.effective_date DESC, a.id DESC'),
            'completed_desc' => $query->orderByRaw('CASE WHEN a.tanggal_selesai IS NULL THEN 1 ELSE 0 END ASC, a.tanggal_selesai DESC, a.id DESC'),
            default          => $query->orderByRaw('COALESCE(a.no_urut_dokumen, a.id) ASC, a.id ASC'),
        };

        $rawRows = $query->get()->map(fn ($r) => (array) $r)->all();
        $fetchedRows = array_values(array_filter(
            $rawRows,
            fn (array $row) => $this->rowMatchesDateRange($row, $selectedDateField, $dateFromYmd, $dateToYmd)
        ));

        if ($selectedSort === 'default' && $selectedDocType === 'DRAFTING_REVIEW') {
            $drMeta = $this->getDraftingDocMapAndSuggestions();
            $docMapById = $drMeta['doc_map'];
            usort($fetchedRows, fn ($a, $b) => compare_drafting_review_rows($a, $b, $docMapById, true));
        }

        $countProsesAll = count($fetchedRows);
        $countPengajuan = 0;
        $countBerjalan  = 0;
        $countSelesai   = 0;
        $countCanceled  = 0;

        foreach ($fetchedRows as $row) {
            $stP = strtoupper(trim((string) ($row['status_proses'] ?? 'PENGAJUAN')));
            if ($stP === 'BERJALAN') {
                $countBerjalan++;
            } elseif ($stP === 'SELESAI') {
                $countSelesai++;
            } elseif ($stP === 'CANCELED') {
                $countCanceled++;
            } else {
                $countPengajuan++;
            }
        }

        $allMatchingAgreements = array_values(array_filter($fetchedRows, function (array $row) use ($selectedStatus, $selectedProses) {
            if ($selectedProses !== 'ALL') {
                $stP = strtoupper(trim((string) ($row['status_proses'] ?? 'PENGAJUAN')));
                if ($selectedProses === 'PENGAJUAN' && ($stP !== 'PENGAJUAN' && !empty($row['status_proses']))) {
                    return false;
                }
                if ($selectedProses === 'BERJALAN' && $stP !== 'BERJALAN') {
                    return false;
                }
                if ($selectedProses === 'SELESAI' && $stP !== 'SELESAI') {
                    return false;
                }
                if ($selectedProses === 'CANCELED' && $stP !== 'CANCELED') {
                    return false;
                }
            }

            if ($selectedStatus === 'ALL' || $selectedStatus === '') {
                return true;
            }
            $isNa = !empty($row['expiry_date_na']) || empty($row['expiry_date']);
            $days = $isNa ? 9999 : get_days_until_expiry($row['expiry_date']);

            return match ($selectedStatus) {
                'EXPIRED'      => !$isNa && $days < 0,
                'H90_60'       => !$isNa && $days >= 31 && $days <= 90,
                'H30_14'       => !$isNa && $days >= 8 && $days <= 30,
                'H7_3'         => !$isNa && $days >= 0 && $days <= 7,
                'DEADLINE_ALL' => !$isNa && $days >= 0 && $days <= 90,
                'ACTIVE'       => $isNa || $days > 90,
                default        => true,
            };
        }));

        $companyOptions = get_medquest_companies();
        if (\Illuminate\Support\Facades\Schema::hasColumn('agreements', 'company_name')) {
            $dbCompaniesQuery = Agreement::query()->whereNotNull('company_name')->where('company_name', '!=', '');
            $this->applyAgreementAccessScope($dbCompaniesQuery);
            $dbCompanies = $dbCompaniesQuery->distinct()->orderBy('company_name')->pluck('company_name')->all();
            foreach ($dbCompanies as $cName) {
                $cTrim = trim((string) $cName);
                if ($cTrim !== '' && !in_array($cTrim, $companyOptions, true)) {
                    $companyOptions[] = $cTrim;
                }
            }
        }

        return compact(
            'selectedDept',
            'selectedCompany',
            'companyOptions',
            'selectedStatus',
            'selectedDocType',
            'selectedProses',
            'pendingDocNoOnly',
            'selectedDateField',
            'dateFrom',
            'dateTo',
            'dateFromYmd',
            'dateToYmd',
            'searchQuery',
            'selectedSort',
            'countProsesAll',
            'countPengajuan',
            'countBerjalan',
            'countSelesai',
            'countCanceled',
            'allMatchingAgreements'
        );
    }

    protected function getUpcomingDeadlineItems(string $selectedDept = 'ALL', ?string $fromYmd = null, ?string $toYmd = null, string $selectedCompany = 'ALL'): array
    {
        $agrQuery = DB::table('agreements as a')
            ->leftJoin('users as u', 'a.created_by_user_id', '=', 'u.id')
            ->select('a.*', 'u.nama_lengkap', 'u.email as user_email');
        $this->applyAgreementAccessScope($agrQuery, 'a');
        if ($selectedDept !== 'ALL' && $selectedDept !== '') {
            $agrQuery->where('a.department', $selectedDept);
        }
        if ($selectedCompany !== 'ALL' && $selectedCompany !== '') {
            $agrQuery->where('a.company_name', $selectedCompany);
        }
        $allUserAgreements = $agrQuery->get()->map(fn ($r) => (array) $r)->all();

        $upcomingH = [];
        foreach ($allUserAgreements as $item) {
            if (!empty($item['expiry_date_na']) || empty($item['expiry_date'])) {
                continue;
            }
            if (!$this->rowMatchesDateRange($item, 'expiry_date', $fromYmd, $toYmd)) {
                continue;
            }
            $sisa = get_days_until_expiry($item['expiry_date']);
            if ($sisa >= 0 && $sisa <= 90) {
                $item['sisa_hari'] = $sisa;
                $upcomingH[] = $item;
            }
        }
        usort($upcomingH, fn ($a, $b) => $a['sisa_hari'] <=> $b['sisa_hari']);

        return $upcomingH;
    }

    protected function buildExportDataset(string $datasetMode, array $agreements, array $deadlines, array $filters): array
    {
        $selectedDept = $filters['selectedDept'] ?? 'ALL';
        $selectedCompany = $filters['selectedCompany'] ?? 'ALL';
        $selectedDocType = $filters['selectedDocType'] ?? 'ALL';
        $selectedProses = $filters['selectedProses'] ?? 'ALL';
        $selectedStatus = $filters['selectedStatus'] ?? 'ALL';
        $selectedDateField = $filters['selectedDateField'] ?? 'expiry_date';
        $dateFrom = $filters['dateFrom'] ?? '';
        $dateTo = $filters['dateTo'] ?? '';
        $dateFromYmd = $filters['dateFromYmd'] ?? null;
        $dateToYmd = $filters['dateToYmd'] ?? null;
        $searchQuery = $filters['searchQuery'] ?? '';
        $dateStamp = date('Y-m-d');

        $dateRangeText = '';
        if ($dateFromYmd !== null || $dateToYmd !== null) {
            $fieldName = match ($selectedDateField) {
                'effective_date'  => 'Effective Date',
                'created_at'      => 'Input Date',
                'tanggal_selesai' => 'Completed Date',
                default           => 'Expiry Date',
            };
            $dateRangeText = $fieldName . ': ' . ($dateFrom ?: 'Start') . ' - ' . ($dateTo ?: 'End');
        }

        $deptTagCode = preg_replace('/[^A-Z0-9_-]/', '', $selectedDept) ?: 'ALL';
        $typeTagCode = $datasetMode === 'deadlines'
            ? 'DL'
            : match ($selectedDocType) {
                'COMPANY'         => 'COMP',
                'PRINCIPAL'       => 'PRIN',
                'COOPERATION'     => 'COOP',
                'DRAFTING_REVIEW' => 'DRF',
                default           => 'ALL',
            };
        $prosesTagCode = match ($selectedProses) {
            'SELESAI'   => '-ACC',
            'CANCELED'  => '-CAN',
            'PENGAJUAN' => '-SUB',
            'BERJALAN'  => '-PRO',
            default     => '',
        };
        $formDocNo = ($datasetMode === 'agreements' && $selectedDocType === 'DRAFTING_REVIEW')
            ? 'MJG-FOR-LAC.12-001-02'
            : ('MJG-EXP-' . $typeTagCode . '-' . $deptTagCode . $prosesTagCode . '-' . date('dmy'));
        $formMeta = [
            'doc_no'         => $formDocNo,
            'effective_date' => ($datasetMode === 'agreements' && $selectedDocType === 'DRAFTING_REVIEW') ? '19 MAY 2022' : strtoupper(date('d M Y')),
            'revision_no'    => ($datasetMode === 'agreements' && $selectedDocType === 'DRAFTING_REVIEW') ? '00' : '01',
            'page_no'        => '1 of 1',
            'show_form_meta' => ($selectedCompany === 'Medquest Jaya Global'),
        ];

        if ($datasetMode === 'deadlines') {
            $columns = [
                ['label' => 'No.', 'width' => 6],
                ['label' => 'Dept', 'width' => 9],
                ['label' => 'Company', 'width' => 22],
                ['label' => 'Customer / Document Title', 'width' => 28],
                ['label' => 'Document No.', 'width' => 18],
                ['label' => 'Expiry Date', 'width' => 14],
                ['label' => 'Days Left', 'width' => 15],
                ['label' => 'Status', 'width' => 24],
                ['label' => 'Created By', 'width' => 22],
            ];
            $rows = [];
            foreach ($deadlines as $idx => $item) {
                $expInfo = get_expiry_info($item['expiry_date']);
                $rowState = $this->resolveExportRowState($item, $expInfo);
                $rowProses = strtoupper(trim((string) ($item['status_proses'] ?? 'PENGAJUAN')));
                $pMeta = get_process_status_meta($rowProses);
                $displayTitle = !empty($item['customer']) ? $item['customer'] : ($item['document_title'] ?: 'Document #' . $item['id']);
                $displaySub = !empty($item['product_description']) ? $item['product_description'] : ($item['issued_by'] ?: '-');
                $createdText = (string) ($item['created_by_log'] ?: ($item['created_by_code'] ?? '-'));

                $rows[] = [
                    'row_state' => $rowState,
                    'cells' => [
                        ['text' => (string) ($idx + 1), 'center' => true],
                        ['text' => (string) $item['department'], 'center' => true, 'bold' => true],
                        ['text' => (string) (($item['company_name'] ?? '') ?: '-')],
                        ['text' => $displayTitle . "\n" . $displaySub],
                        ['text' => (string) ($item['document_number'] ?: 'N/A')],
                        ['text' => format_date_medquest($item['expiry_date']), 'center' => true],
                        ['text' => $this->sanitizeExportLabel($expInfo['short_label']), 'center' => true],
                        ['text' => $pMeta['label'], 'center' => true],
                        ['text' => $createdText],
                    ],
                ];
            }

            $deptTag = $selectedDept !== 'ALL' ? $selectedDept : 'ALL';
            $subParts = [
                'Department: ' . ($selectedDept === 'ALL' ? 'All Departments' : $selectedDept),
                'Company: ' . ($selectedCompany === 'ALL' ? 'All Companies' : $selectedCompany),
            ];
            if ($dateRangeText !== '') {
                $subParts[] = $dateRangeText;
            }
            $subParts[] = 'Exported: ' . strtoupper(date('d M Y H:i'));
            $subParts[] = 'Total: ' . count($rows) . ' document(s)';

            return [
                'sheet_title'   => 'Deadline Monitoring',
                'title'         => 'DEADLINE MONITORING (H-90 TO H-0)',
                'subtitle'      => implode(' | ', $subParts),
                'filename'      => 'Medquest_Deadlines_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $deptTag) . '_' . $dateStamp,
                'form_meta'     => $formMeta,
                'header_groups' => [],
                'columns'       => $columns,
                'rows'          => $rows,
            ];
        }

        $headerGroups = [];
        if ($selectedDocType === 'PRINCIPAL') {
            $columns = [
                ['label' => 'No.', 'width' => 6],
                ['label' => 'Company', 'width' => 22],
                ['label' => 'Document Title', 'width' => 28],
                ['label' => 'Document No.', 'width' => 18],
                ['label' => 'Issued by', 'width' => 24],
                ['label' => 'Effective Date', 'width' => 14],
                ['label' => 'Expiry Date', 'width' => 14],
                ['label' => 'Principal', 'width' => 20],
                ['label' => 'Note', 'width' => 26],
                ['label' => 'Created By', 'width' => 20],
            ];
        } elseif ($selectedDocType === 'COOPERATION') {
            $headerGroups = [
                ['label' => 'Department / Division', 'colspan' => 1],
                ['label' => 'Company', 'colspan' => 1],
                ['label' => 'Document Number', 'colspan' => 1],
                ['label' => 'Customer', 'colspan' => 1],
                ['label' => 'Product', 'colspan' => 2],
                ['label' => 'Effective Date', 'colspan' => 1],
                ['label' => 'Expiry Date', 'colspan' => 1],
                ['label' => 'Note', 'colspan' => 1],
                ['label' => 'Created By', 'colspan' => 1],
                ['label' => 'No.', 'colspan' => 1],
            ];
            $columns = [
                ['label' => 'Department / Division', 'width' => 12],
                ['label' => 'Company', 'width' => 22],
                ['label' => 'Document Number', 'width' => 22],
                ['label' => 'Customer', 'width' => 24],
                ['label' => 'Description', 'width' => 24],
                ['label' => 'Serial Number', 'width' => 14],
                ['label' => 'Effective Date', 'width' => 14],
                ['label' => 'Expiry Date', 'width' => 14],
                ['label' => 'Note', 'width' => 26],
                ['label' => 'Created By', 'width' => 20],
                ['label' => 'No.', 'width' => 7],
            ];
        } elseif ($selectedDocType === 'COMPANY') {
            $columns = [
                ['label' => 'No.', 'width' => 6],
                ['label' => 'Company', 'width' => 22],
                ['label' => 'Document Title', 'width' => 30],
                ['label' => 'Document No.', 'width' => 20],
                ['label' => 'Issued by', 'width' => 24],
                ['label' => 'Effective Date', 'width' => 14],
                ['label' => 'Expiry Date', 'width' => 14],
                ['label' => 'Note', 'width' => 28],
                ['label' => 'Created By', 'width' => 22],
            ];
        } elseif ($selectedDocType === 'DRAFTING_REVIEW') {
            $headerGroups = [
                ['label' => 'REQUESTED', 'colspan' => 3],
                ['label' => 'COMPANY', 'colspan' => 1],
                ['label' => 'PRODUCT', 'colspan' => 1],
                ['label' => 'Form of Agreement', 'colspan' => 1],
                ['label' => 'DOCUMENT NUMBER', 'colspan' => 1],
                ['label' => 'DATE OF REVIEW PROCESS', 'colspan' => 4],
                ['label' => 'DATE OF APPROVAL PROCESS', 'colspan' => 3],
                ['label' => 'DATE ARCHIVED BY LAC', 'colspan' => 1],
            ];
            $columns = [
                ['label' => 'DATE', 'width' => 12],
                ['label' => 'BY DEPT', 'width' => 9],
                ['label' => 'FOR (CUSTOMER NAME)', 'width' => 22],
                ['label' => 'COMPANY', 'width' => 22],
                ['label' => 'PRODUCT', 'width' => 22],
                ['label' => 'Form of Agreement', 'width' => 16],
                ['label' => 'DOCUMENT NUMBER', 'width' => 22],
                ['label' => 'SENT TO APPLICANT (1)', 'width' => 13],
                ['label' => 'RECEIVING CUSTOMER REVIEW (1)', 'width' => 14],
                ['label' => 'SENT TO APPLICANT (2)', 'width' => 13],
                ['label' => 'RECEIVING CUSTOMER REVIEW (2)', 'width' => 14],
                ['label' => 'PRINT (DRAFT APPROVED)', 'width' => 13],
                ['label' => 'SIGNED BY MJG', 'width' => 12],
                ['label' => 'SENT TO APPLICANT', 'width' => 12],
                ['label' => 'DATE ARCHIVED BY LAC', 'width' => 13],
            ];
        } else {
            $columns = [
                ['label' => 'No.', 'width' => 6],
                ['label' => 'Dept', 'width' => 9],
                ['label' => 'Company', 'width' => 22],
                ['label' => 'Document Title / Customer', 'width' => 26],
                ['label' => 'Document No.', 'width' => 18],
                ['label' => 'Detail', 'width' => 24],
                ['label' => 'Effective Date', 'width' => 14],
                ['label' => 'Expiry Date', 'width' => 14],
                ['label' => 'Status', 'width' => 16],
                ['label' => 'Note', 'width' => 24],
                ['label' => 'Created By', 'width' => 19],
            ];
        }

        if ($selectedDocType === 'DRAFTING_REVIEW') {
            $drMeta = $this->getDraftingDocMapAndSuggestions();
            $docMapById = $drMeta['doc_map'];
            usort($agreements, fn ($a, $b) => compare_drafting_review_rows($a, $b, $docMapById, false));
        }

        $rows = [];
        foreach ($agreements as $idx => $row) {
            $rowType = strtoupper(trim((string) ($row['doc_type'] ?? 'COOPERATION')));
            $isExpNa = !empty($row['expiry_date_na']) || empty($row['expiry_date']);
            $expInfo = get_expiry_info($row['expiry_date'], $isExpNa);
            $effFormatted = format_date_medquest($row['effective_date'], $row['effective_date_na']);
            $expFormatted = format_date_medquest($row['expiry_date'], $isExpNa);
            $rowState = $this->resolveExportRowState($row, $expInfo);

            $rowProses = strtoupper(trim((string) ($row['status_proses'] ?? 'PENGAJUAN')));
            $pMeta = get_process_status_meta($rowProses);
            $noteText = (string) ($row['note'] ?: 'N/A');
            $createdByText = (string) ($row['created_by_log'] ?: ($row['created_by_code'] ?? '-'));
            $docOrderNo = (string) (!empty($row['no_urut_dokumen']) ? $row['no_urut_dokumen'] : ($idx + 1));

            $rowCompanyText = (string) (($row['company_name'] ?? '') ?: '-');

            if ($selectedDocType === 'PRINCIPAL') {
                $cells = [
                    ['text' => $docOrderNo, 'center' => true],
                    ['text' => $rowCompanyText],
                    ['text' => (string) ($row['document_title'] ?: $row['product_description'] ?: '-')],
                    ['text' => (string) ($row['document_number'] ?: 'N/A'), 'center' => true],
                    ['text' => (string) ($row['issued_by'] ?: $row['customer'] ?: '-')],
                    ['text' => $effFormatted, 'center' => true],
                    ['text' => $expFormatted, 'center' => true],
                    ['text' => (string) ($row['principal_name'] ?: $row['customer'] ?: '-')],
                    ['text' => $noteText],
                    ['text' => $createdByText],
                ];
            } elseif ($selectedDocType === 'COOPERATION') {
                $cells = [
                    ['text' => (string) $row['department'], 'center' => true, 'bold' => true],
                    ['text' => $rowCompanyText],
                    ['text' => (string) ($row['document_number'] ?: 'N/A'), 'center' => true],
                    ['text' => (string) ($row['customer'] ?: '-')],
                    ['text' => (string) ($row['product_description'] ?: '-')],
                    ['text' => (string) ($row['serial_number'] ?: 'N/A'), 'center' => true],
                    ['text' => $effFormatted, 'center' => true],
                    ['text' => $expFormatted, 'center' => true],
                    ['text' => $noteText],
                    ['text' => $createdByText],
                    ['text' => $docOrderNo, 'center' => true],
                ];
            } elseif ($selectedDocType === 'COMPANY') {
                $cells = [
                    ['text' => $docOrderNo, 'center' => true],
                    ['text' => $rowCompanyText],
                    ['text' => (string) ($row['document_title'] ?: $row['product_description'] ?: '-')],
                    ['text' => (string) ($row['document_number'] ?: 'N/A'), 'center' => true],
                    ['text' => (string) ($row['issued_by'] ?: $row['customer'] ?: '-')],
                    ['text' => $effFormatted, 'center' => true],
                    ['text' => $expFormatted, 'center' => true],
                    ['text' => $noteText],
                    ['text' => $createdByText],
                ];
            } elseif ($selectedDocType === 'DRAFTING_REVIEW') {
                $drDocNo = trim((string) ($row['document_number'] ?? ''));
                $cells = [
                    ['text' => format_optional_date_medquest($row['requested_date'] ?? null, ''), 'center' => true],
                    ['text' => (string) ($row['department'] ?: '-'), 'center' => true, 'bold' => true],
                    ['text' => (string) ($row['customer'] ?: '-')],
                    ['text' => $rowCompanyText],
                    ['text' => (string) ($row['product_description'] ?: '-')],
                    ['text' => (string) ($row['form_of_agreement'] ?? '')],
                    ['text' => ($drDocNo !== '' ? $drDocNo : 'Pending (Bu Fajar)'), 'center' => true],
                    ['text' => format_optional_date_medquest($row['review_sent_1'] ?? null, ''), 'center' => true],
                    ['text' => format_optional_date_medquest($row['review_received_1'] ?? null, ''), 'center' => true],
                    ['text' => format_optional_date_medquest($row['review_sent_2'] ?? null, ''), 'center' => true],
                    ['text' => format_optional_date_medquest($row['review_received_2'] ?? null, ''), 'center' => true],
                    ['text' => format_optional_date_medquest($row['approval_print_date'] ?? null, ''), 'center' => true],
                    ['text' => format_optional_date_medquest($row['approval_signed_mjg_date'] ?? null, ''), 'center' => true],
                    ['text' => format_optional_date_medquest($row['approval_sent_date'] ?? null, ''), 'center' => true],
                    ['text' => format_optional_date_medquest($row['archived_lac_date'] ?? null, ''), 'center' => true],
                ];
            } else {
                $displayTitle = in_array($rowType, ['COOPERATION', 'DRAFTING_REVIEW'], true)
                    ? ($row['customer'] ?: '-')
                    : ($row['document_title'] ?: $row['product_description'] ?: '-');
                if ($rowType === 'COMPANY') {
                    $detailCell = 'Issued By: ' . ($row['issued_by'] ?: $row['customer'] ?: '-');
                } elseif ($rowType === 'PRINCIPAL') {
                    $detailCell = 'Principal: ' . ($row['principal_name'] ?: $row['customer'] ?: '-') . "\nIssued By: " . ($row['issued_by'] ?: '-');
                } elseif ($rowType === 'DRAFTING_REVIEW') {
                    $detailCell = ($row['product_description'] ?: '-') . (!empty($row['form_of_agreement']) ? "\nForm: " . $row['form_of_agreement'] : '');
                } else {
                    $detailCell = ($row['product_description'] ?: '-') . "\nS/N: " . ($row['serial_number'] ?: 'N/A');
                }
                $statusText = $pMeta['label'];
                if ($rowProses === 'SELESAI' && !empty($row['tanggal_selesai'])) {
                    $statusText .= "\n" . format_date_medquest($row['tanggal_selesai']);
                }

                $cells = [
                    ['text' => (string) ($idx + 1), 'center' => true],
                    ['text' => (string) $row['department'], 'center' => true, 'bold' => true],
                    ['text' => $rowCompanyText],
                    ['text' => $displayTitle],
                    ['text' => (string) ($row['document_number'] ?: 'N/A'), 'center' => true],
                    ['text' => $detailCell],
                    ['text' => $effFormatted, 'center' => true],
                    ['text' => $expFormatted, 'center' => true],
                    ['text' => $statusText, 'center' => true],
                    ['text' => $noteText],
                    ['text' => $createdByText],
                ];
            }

            $rows[] = [
                'row_state' => $rowState,
                'cells'     => $cells,
            ];
        }

        $prosesTitleSuffix = match ($selectedProses) {
            'PENGAJUAN' => ' - SUBMISSION STAGE',
            'BERJALAN'  => ' - IN PROGRESS',
            'SELESAI'   => ' - COMPLETED',
            'CANCELED'  => ' - CANCELED',
            default     => '',
        };
        $activeTableTitle = match ($selectedDocType) {
            'COMPANY'         => 'ORIGINAL COMPANY DOCUMENT' . $prosesTitleSuffix,
            'PRINCIPAL'       => 'LOG OF PRINCIPAL DOCUMENT' . $prosesTitleSuffix,
            'COOPERATION'     => 'LOG OF COOPERATION AGREEMENT' . $prosesTitleSuffix,
            'DRAFTING_REVIEW' => 'LOG OF REQUESTED DRAFTING OR REVIEW AGREEMENT AND COMPANY DOCUMENTS' . $prosesTitleSuffix,
            default           => 'MEDQUEST LEGAL DOCUMENTS LIST' . $prosesTitleSuffix,
        };

        $filterParts = [
            'Dept: ' . ($selectedDept === 'ALL' ? 'All' : $selectedDept),
            'Company: ' . ($selectedCompany === 'ALL' ? 'All' : $selectedCompany),
            'Type: ' . $selectedDocType,
            'Status: ' . ($selectedProses === 'ALL' ? 'All' : $selectedProses),
            'Deadline: ' . ($selectedStatus === 'ALL' ? 'All' : $selectedStatus),
        ];
        if ($dateRangeText !== '') {
            $filterParts[] = $dateRangeText;
        }
        if ($searchQuery !== '') {
            $filterParts[] = 'Search: "' . $searchQuery . '"';
        }
        $filterParts[] = 'Exported: ' . strtoupper(date('d M Y H:i'));
        $filterParts[] = 'Total: ' . count($rows) . ' document(s)';

        $fileDept = preg_replace('/[^A-Za-z0-9_-]/', '_', $selectedDept);
        $fileType = preg_replace('/[^A-Za-z0-9_-]/', '_', $selectedDocType);

        return [
            'sheet_title'   => $selectedDocType === 'ALL' ? 'All Documents' : ucfirst(strtolower($selectedDocType)),
            'title'         => $activeTableTitle,
            'subtitle'      => implode(' | ', $filterParts),
            'filename'      => 'Medquest_Documents_' . $fileDept . '_' . $fileType . '_' . $dateStamp,
            'form_meta'     => $formMeta,
            'header_groups' => $headerGroups,
            'columns'       => $columns,
            'rows'          => $rows,
        ];
    }

    public function exportPage(Request $request)
    {
        $this->ensureDatabaseReady();
        if (!Auth::check()) {
            return redirect(base_url('?page=login'));
        }

        $datasetMode = strtolower(trim((string) $request->query('dataset', 'agreements')));
        if (!in_array($datasetMode, ['agreements', 'deadlines'], true)) {
            $datasetMode = 'agreements';
        }

        $filtered = $this->queryFilteredAgreements($request);
        $deadlines = $datasetMode === 'deadlines'
            ? $this->getUpcomingDeadlineItems($filtered['selectedDept'], $filtered['dateFromYmd'], $filtered['dateToYmd'], $filtered['selectedCompany'])
            : [];

        $dataset = $this->buildExportDataset(
            $datasetMode,
            $filtered['allMatchingAgreements'],
            $deadlines,
            $filtered
        );

        $logoPath = public_path('assets/img/logo_medquest.png');

        if (strtolower((string) $request->query('download', '')) === 'xlsx') {
            $xlsxBytes = XlsxExportService::generate(
                $dataset['sheet_title'],
                $dataset['title'],
                $dataset['subtitle'],
                $dataset['columns'],
                $dataset['rows'],
                $dataset['form_meta'] ?? [],
                $logoPath,
                $dataset['header_groups'] ?? []
            );

            return response($xlsxBytes, 200, [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $dataset['filename'] . '.xlsx"',
                'Cache-Control'       => 'no-store, no-cache, must-revalidate',
            ]);
        }

        $logoDataUri = is_file($logoPath)
            ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath))
            : '';

        return view('pages.export', array_merge(
            $this->getLayoutData($request, 'export'),
            $filtered,
            compact('datasetMode', 'dataset', 'logoDataUri')
        ));
    }

    public function importPage(Request $request)
    {
        $this->ensureDatabaseReady();
        if (!Auth::check()) {
            return redirect(base_url('?page=login'));
        }

        $user = current_user();
        if (is_drafting_review($user)) {
            set_flash('error', 'Access denied. Excel Import is not available for Drafting / Review exclusive accounts.');
            return redirect(base_url('?page=agreements'));
        }
        $uId = (int) $user['id'];
        $uCode = strtoupper((string) $user['kode_singkatan']);
        $allowedDepts = get_user_allowed_departments($user);

        if ($request->isMethod('get') && $request->filled('download_template')) {
            $tplType = strtoupper(trim((string) $request->query('download_template', 'ALL')));
            if (!in_array($tplType, ['ALL', 'COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true)) {
                $tplType = 'ALL';
            }
            $logoPath = public_path('assets/img/logo_medquest.png');
            $xlsxBytes = XlsxImportService::generateTemplateXlsx($tplType, $uCode, $logoPath);

            return response($xlsxBytes, 200, [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="Medquest_Import_Template_' . $tplType . '.xlsx"',
                'Cache-Control'       => 'no-store, no-cache, must-revalidate',
            ]);
        }

        $allDepts = Department::orderBy('id', 'asc')->get()->map->toArray()->all();
        if (is_superadmin() || in_array('ALL', $allowedDepts, true)) {
            $importDepts = $allDepts;
        } else {
            $importDepts = array_values(array_filter(
                $allDepts,
                fn ($d) => in_array(strtoupper((string) ($d['kode_dept'] ?? '')), $allowedDepts, true)
            ));
        }

        $defaultImportDept = (!empty($user['departemen_default']) && strtoupper((string) $user['departemen_default']) !== 'ALL')
            ? strtoupper((string) $user['departemen_default'])
            : (!empty($importDepts) ? strtoupper((string) $importDepts[0]['kode_dept']) : 'LAC');

        if ($request->isMethod('post')) {
            $action = (string) $request->input('action', 'preview');

            if ($action === 'clear_preview') {
                session()->forget('medquest_import_preview');
                return redirect(base_url('?page=import'));
            }

            if ($action === 'preview') {
                if (!$request->hasFile('excel_file') || !$request->file('excel_file')->isValid()) {
                    set_flash('error', 'Please select a valid Excel (.xlsx) or CSV (.csv) file to upload.');
                    return redirect(base_url('?page=import'));
                }

                $file = $request->file('excel_file');
                $docTypeMode = strtoupper(trim((string) $request->input('doc_type_mode', 'AUTO')));
                $defaultDept = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) $request->input('default_dept', $defaultImportDept)))) ?: $defaultImportDept;
                if (!is_superadmin() && !in_array('ALL', $allowedDepts, true) && !in_array($defaultDept, $allowedDepts, true)) {
                    $defaultDept = $defaultImportDept;
                }
                $statusMode = strtoupper(trim((string) $request->input('status_mode', 'AUTO')));

                $parsed = XlsxImportService::parseFile(
                    $file->getRealPath(),
                    $file->getClientOriginalName(),
                    $docTypeMode,
                    $defaultDept,
                    $statusMode,
                    $uCode
                );

                if (empty($parsed['ok'])) {
                    set_flash('error', e($parsed['error'] ?? 'Failed to read Excel file.'));
                    return redirect(base_url('?page=import'));
                }

                $existingQuery = DB::table('agreements')->select('id', 'doc_type', 'department', 'document_number', 'document_title', 'customer');
                $this->applyAgreementAccessScope($existingQuery);
                $existingRows = $existingQuery->get();

                $dupByDocNo = [];
                $dupByTitle = [];
                foreach ($existingRows as $ex) {
                    $exType = strtoupper(trim((string) ($ex->doc_type ?: 'COOPERATION')));
                    $exDept = strtoupper(trim((string) ($ex->department ?: '')));
                    $exNo = strtoupper(trim((string) ($ex->document_number ?: '')));
                    $exTitle = strtoupper(trim((string) ($ex->document_title ?: $ex->customer ?: '')));
                    if ($exNo !== '' && $exNo !== 'N/A') {
                        $dupByDocNo[$exType . '|' . $exDept . '|' . $exNo] = (int) $ex->id;
                    }
                    if ($exTitle !== '') {
                        $dupByTitle[$exType . '|' . $exDept . '|' . $exTitle] = (int) $ex->id;
                    }
                }

                $rowsWithFlags = [];
                foreach ($parsed['rows'] as $row) {
                    if (!is_superadmin() && !in_array('ALL', $allowedDepts, true) && !in_array($row['department'], $allowedDepts, true)) {
                        $row['department'] = $defaultDept;
                    }
                    $rKeyNo = $row['doc_type'] . '|' . $row['department'] . '|' . strtoupper(trim((string) $row['document_number']));
                    $rTitleKey = $row['doc_type'] . '|' . $row['department'] . '|' . strtoupper(trim((string) ($row['document_title'] ?: $row['customer'])));
                    $row['duplicate_id'] = $dupByDocNo[$rKeyNo] ?? ($dupByTitle[$rTitleKey] ?? null);
                    $rowsWithFlags[] = $row;
                }

                session()->put('medquest_import_preview', [
                    'filename' => $file->getClientOriginalName(),
                    'rows'     => $rowsWithFlags,
                    'skipped'  => $parsed['skipped'] ?? [],
                    'summary'  => $parsed['summary'] ?? [],
                    'options'  => [
                        'doc_type_mode' => $docTypeMode,
                        'default_dept'  => $defaultDept,
                        'status_mode'   => $statusMode,
                    ],
                ]);

                set_flash('success', 'Parsed <strong>' . count($rowsWithFlags) . '</strong> document(s) from Excel. Review the auto-detected deadlines &amp; statuses below, then click <strong>Confirm &amp; Import</strong>.');
                return redirect(base_url('?page=import'));
            }

            if ($action === 'confirm_import') {
                $preview = session('medquest_import_preview');
                if (empty($preview) || empty($preview['rows'])) {
                    set_flash('error', 'Import preview session expired or is empty. Please upload the Excel file again.');
                    return redirect(base_url('?page=import'));
                }

                $selectedIndices = array_map('intval', (array) $request->input('selected_rows', []));
                if (empty($selectedIndices)) {
                    set_flash('error', 'No rows selected for import. Please check at least one row.');
                    return redirect(base_url('?page=import'));
                }

                $overrideTypes = (array) $request->input('row_doc_type', []);
                $overrideDepts = (array) $request->input('row_department', []);
                $overrideCompanies = (array) $request->input('row_company', []);
                $overrideStatuses = (array) $request->input('row_status', []);
                $dupMode = strtolower(trim((string) $request->input('duplicate_mode', 'skip')));
                if (!in_array($dupMode, ['skip', 'update', 'insert'], true)) {
                    $dupMode = 'skip';
                }

                $nextOrderByType = [
                    'COOPERATION'     => (int) (Agreement::where('doc_type', 'COOPERATION')->orWhereNull('doc_type')->max('no_urut_dokumen') ?? 730),
                    'COMPANY'         => (int) (Agreement::where('doc_type', 'COMPANY')->max('no_urut_dokumen') ?? 184),
                    'PRINCIPAL'       => (int) (Agreement::where('doc_type', 'PRINCIPAL')->max('no_urut_dokumen') ?? 0),
                    'DRAFTING_REVIEW' => (int) (Agreement::where('doc_type', 'DRAFTING_REVIEW')->max('no_urut_dokumen') ?? 0),
                ];

                $importedCount = 0;
                $updatedCount = 0;
                $skippedCount = 0;
                $importFileLabel = (string) ($preview['filename'] ?? 'Excel Import');

                DB::transaction(function () use (
                    $preview,
                    $selectedIndices,
                    $overrideTypes,
                    $overrideDepts,
                    $overrideCompanies,
                    $overrideStatuses,
                    $dupMode,
                    &$nextOrderByType,
                    &$importedCount,
                    &$updatedCount,
                    &$skippedCount,
                    $uId,
                    $uCode,
                    $allowedDepts,
                    $defaultImportDept,
                    $importFileLabel
                ) {
                    foreach ($selectedIndices as $idx) {
                        if (!isset($preview['rows'][$idx])) {
                            continue;
                        }
                        $row = $preview['rows'][$idx];

                        $docType = strtoupper(trim((string) ($overrideTypes[$idx] ?? $row['doc_type'] ?? 'COOPERATION')));
                        if (!in_array($docType, ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true)) {
                            $docType = 'COOPERATION';
                        }

                        $department = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) ($overrideDepts[$idx] ?? $row['department'] ?? $defaultImportDept)))) ?: $defaultImportDept;
                        if (!is_superadmin() && !in_array('ALL', $allowedDepts, true) && !in_array($department, $allowedDepts, true)) {
                            $department = $defaultImportDept;
                        }
                        if (is_superadmin() && $department !== '' && $department !== 'ALL') {
                            Department::firstOrCreate(
                                ['kode_dept' => $department],
                                ['nama_dept' => $department . ' Division']
                            );
                        }

                        $companyName = trim((string) ($overrideCompanies[$idx] ?? $row['company_name'] ?? 'Medquest Jaya Global'));
                        if ($companyName === '') {
                            $companyName = 'Medquest Jaya Global';
                        }

                        $statusProses = strtoupper(trim((string) ($overrideStatuses[$idx] ?? $row['status_proses'] ?? 'PENGAJUAN')));
                        if (!in_array($statusProses, ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'], true)) {
                            $statusProses = 'PENGAJUAN';
                        }
                        $tanggalSelesai = ($statusProses === 'SELESAI')
                            ? ($row['tanggal_selesai'] ?: date('Y-m-d'))
                            : null;

                        $docTitle = $row['document_title'] ?? null;
                        $customer = (string) ($row['customer'] ?? '');
                        $productDesc = (string) ($row['product_description'] ?? '');
                        $issuedBy = $row['issued_by'] ?? null;
                        $principalName = $row['principal_name'] ?? null;

                        if ($docType === 'COMPANY') {
                            $docTitle = $docTitle ?: ($productDesc !== '' ? $productDesc : ($customer !== '' ? $customer : 'Original Company Document'));
                            $issuedBy = $issuedBy ?: ($customer !== '' ? $customer : 'Internal Company Record');
                            $customer = $issuedBy;
                            $productDesc = $docTitle;
                        } elseif ($docType === 'PRINCIPAL') {
                            $docTitle = $docTitle ?: ($productDesc !== '' ? $productDesc : 'Principal Document');
                            $principalName = $principalName ?: ($customer !== '' ? $customer : ($issuedBy ?: 'Principal Partner'));
                            $issuedBy = $issuedBy ?: $principalName;
                            $customer = $principalName;
                            $productDesc = $docTitle;
                        } else {
                            if ($customer === '') {
                                $customer = $docTitle ?: ($issuedBy ?: 'Customer');
                            }
                            if ($productDesc === '') {
                                $productDesc = $docTitle ?: 'Cooperation Agreement';
                            }
                        }

                        $dupModel = null;
                        if ($dupMode !== 'insert') {
                            if (!empty($row['duplicate_id'])) {
                                $dupModel = Agreement::find((int) $row['duplicate_id']);
                            }
                            if (!$dupModel && strtoupper(trim((string) $row['document_number'])) !== '' && strtoupper(trim((string) $row['document_number'])) !== 'N/A') {
                                $dupModel = Agreement::where('doc_type', $docType)
                                    ->where('department', $department)
                                    ->where('document_number', $row['document_number'])
                                    ->first();
                            }
                        }

                        if ($dupModel) {
                            if ($dupMode === 'skip') {
                                $skippedCount++;
                                continue;
                            }
                            $dupUpdate = [
                                'status_proses'                => $statusProses,
                                'tanggal_selesai'              => $tanggalSelesai,
                                'company_name'                 => $companyName,
                                'document_title'               => $docTitle,
                                'issued_by'                    => $issuedBy,
                                'principal_name'               => $principalName,
                                'customer'                     => $customer,
                                'product_description'          => $productDesc,
                                'form_of_agreement'            => $row['form_of_agreement'] ?? null,
                                'requested_date'               => $row['requested_date'] ?? null,
                                'sent_to_applicant_1'          => $row['sent_to_applicant_1'] ?? null,
                                'receiving_customer_review_1'  => $row['receiving_customer_review_1'] ?? null,
                                'sent_to_applicant_2'          => $row['sent_to_applicant_2'] ?? null,
                                'receiving_customer_review_2'  => $row['receiving_customer_review_2'] ?? null,
                                'first_draft_approved_date'    => $row['first_draft_approved_date'] ?? null,
                                'signed_by_mjg_date'           => $row['signed_by_mjg_date'] ?? null,
                                'sent_to_applicant_final_date' => $row['sent_to_applicant_final_date'] ?? null,
                                'original_document_date'       => $row['original_document_date'] ?? null,
                                'serial_number'                => $row['serial_number'] ?: 'N/A',
                                'effective_date'               => $row['effective_date'],
                                'effective_date_na'            => (int) ($row['effective_date_na'] ?? 0),
                                'expiry_date'                  => $row['expiry_date'],
                                'expiry_date_na'               => (int) ($row['expiry_date_na'] ?? 0),
                                'note'                         => $row['note'] ?: 'N/A',
                            ];
                            if ($row['expiry_date'] !== $dupModel->expiry_date) {
                                $dupUpdate['notif_h90_sent_at'] = null;
                                $dupUpdate['notif_h60_sent_at'] = null;
                                $dupUpdate['notif_h30_sent_at'] = null;
                                $dupUpdate['notif_h14_sent_at'] = null;
                                $dupUpdate['notif_h7_sent_at'] = null;
                                $dupUpdate['notif_h3_sent_at'] = null;
                                $dupUpdate['notif_h1_sent_at'] = null;
                                if (\Illuminate\Support\Facades\Schema::hasColumn('agreements', 'notif_h0_sent_at')) {
                                    $dupUpdate['notif_h0_sent_at'] = null;
                                }
                            }
                            $dupModel->update($dupUpdate);
                            $this->logAgreementHistory(
                                $dupModel->id,
                                $uId,
                                $uCode,
                                date('Y-m-d'),
                                'Updated via Excel Import (' . $importFileLabel . ')',
                                'EDIT'
                            );
                            $updatedCount++;
                            continue;
                        }

                        if (!empty($row['no_urut_dokumen'])) {
                            $seqNo = (int) $row['no_urut_dokumen'];
                            if ($seqNo > $nextOrderByType[$docType]) {
                                $nextOrderByType[$docType] = $seqNo;
                            }
                        } else {
                            $nextOrderByType[$docType]++;
                            $seqNo = $nextOrderByType[$docType];
                        }

                        $createdAgr = Agreement::create([
                            'doc_type'                     => $docType,
                            'status_proses'                => $statusProses,
                            'tanggal_selesai'              => $tanggalSelesai,
                            'no_urut_dokumen'              => $seqNo,
                            'department'                   => $department,
                            'company_name'                 => $companyName,
                            'document_title'               => $docTitle,
                            'document_number'              => ($docType === 'DRAFTING_REVIEW') ? ($row['document_number'] ?? '') : ($row['document_number'] ?: 'N/A'),
                            'issued_by'                    => $issuedBy,
                            'principal_name'               => $principalName,
                            'customer'                     => $customer,
                            'product_description'          => $productDesc,
                            'form_of_agreement'            => $row['form_of_agreement'] ?? null,
                            'requested_date'               => $row['requested_date'] ?? null,
                            'sent_to_applicant_1'          => $row['sent_to_applicant_1'] ?? null,
                            'receiving_customer_review_1'  => $row['receiving_customer_review_1'] ?? null,
                            'sent_to_applicant_2'          => $row['sent_to_applicant_2'] ?? null,
                            'receiving_customer_review_2'  => $row['receiving_customer_review_2'] ?? null,
                            'first_draft_approved_date'    => $row['first_draft_approved_date'] ?? null,
                            'signed_by_mjg_date'           => $row['signed_by_mjg_date'] ?? null,
                            'sent_to_applicant_final_date' => $row['sent_to_applicant_final_date'] ?? null,
                            'original_document_date'       => $row['original_document_date'] ?? null,
                            'serial_number'                => $row['serial_number'] ?: 'N/A',
                            'effective_date'               => $row['effective_date'],
                            'effective_date_na'            => (int) ($row['effective_date_na'] ?? 0),
                            'expiry_date'                  => $row['expiry_date'],
                            'expiry_date_na'               => (int) ($row['expiry_date_na'] ?? 0),
                            'note'                         => $row['note'] ?: 'N/A',
                            'created_by_user_id'           => $uId,
                            'created_by_code'              => $row['created_by_code'] ?: $uCode,
                            'created_by_log'               => $row['created_by_log'] ?: format_created_by_stamp($uCode, date('Y-m-d')),
                        ]);

                        $this->logAgreementHistory(
                            $createdAgr->id,
                            $uId,
                            $uCode,
                            date('Y-m-d'),
                            'Imported from Excel (' . $importFileLabel . ') | ' . ($row['status_reason'] ?? ''),
                            'CREATE'
                        );
                        $importedCount++;
                    }
                });

                session()->forget('medquest_import_preview');
                set_flash(
                    'success',
                    "Excel import completed: <strong>{$importedCount}</strong> document(s) added"
                    . ($updatedCount > 0 ? ", <strong>{$updatedCount}</strong> updated" : '')
                    . ($skippedCount > 0 ? ", <strong>{$skippedCount}</strong> duplicate(s) skipped" : '')
                    . '.'
                );
                return redirect(base_url('?page=agreements'));
            }
        }

        $preview = session('medquest_import_preview', []);

        return view('pages.import', array_merge(
            $this->getLayoutData($request, 'import'),
            compact('importDepts', 'defaultImportDept', 'preview')
        ));
    }
}
