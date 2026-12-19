<?php

namespace Database\Seeders;

use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $demoUsers = [
            'FJR' => ['nama_lengkap' => 'Fajar', 'role' => 'admin'],
            'DIAZ' => ['nama_lengkap' => 'Diaz', 'role' => 'admin'],
            'LINTG' => ['nama_lengkap' => 'Lintang', 'role' => 'admin'],
            'ITD' => ['nama_lengkap' => 'ITD Superadmin', 'role' => 'superadmin'],
        ];
        $users = [];
        foreach ($demoUsers as $code => $data) {
            $user = User::updateOrCreate(
                ['kode_singkatan' => $code],
                [
                    'nama_lengkap' => $data['nama_lengkap'],
                    'email' => null,
                    'password' => Hash::make('medquest123'),
                    'departemen_default' => 'ALL',
                    'role' => $data['role'],
                    'status' => 'approved',
                ]
            );
            $user->syncRoles([$data['role']]);
            $users[$code] = $user;
        }

        if (Agreement::count() === 0) {
            $fjr = $users['FJR'];
            $samples = [
                [
                    'doc_type' => 'COOPERATION', 'no_urut_dokumen' => 731, 'department' => 'MBB',
                    'document_number' => "041/SP-KSO/UDDP-PMI/X/2021\n012/MJG-PKS/MBB/X/2021",
                    'customer' => 'UDD PMI Kota Surabaya',
                    'product_description' => 'Kerjasama Operasional Alat NAT & Chemiluminescence Screening Darah',
                    'serial_number' => 'SN-MBB-99201', 'effective_date' => '2021-10-21', 'effective_date_na' => false,
                    'expiry_date' => date('Y-m-d', strtotime('+14 days')), 'expiry_date_na' => false,
                    'note' => "21 OCT 2026 :\nProses review addendum perpanjangan kontrak tahunan oleh tim LAC & MBB.",
                    'created_by_log' => 'FJR, 21 OCT 2026',
                ],
                [
                    'doc_type' => 'COOPERATION', 'no_urut_dokumen' => 732, 'department' => 'MHO',
                    'document_number' => '088/PKS/RSUP-SARDJITO/XI/2023',
                    'customer' => 'RSUP Dr. Sardjito Yogyakarta',
                    'product_description' => 'Perjanjian Kerjasama Penyediaan Reagen Onkologi & Diagnostik Molekuler',
                    'serial_number' => 'N/A', 'effective_date' => '2023-11-01', 'effective_date_na' => false,
                    'expiry_date' => date('Y-m-d', strtotime('+60 days')), 'expiry_date_na' => false,
                    'note' => "01 NOV 2026 :\nDokumen kontrak asli tersimpan di lemari arsip LAC Rak B-02.",
                    'created_by_log' => 'FJR, 01 NOV 2026',
                ],
                [
                    'doc_type' => 'COMPANY', 'no_urut_dokumen' => 101, 'department' => 'LAC',
                    'document_title' => 'Izin Distribusi Alat Kesehatan (IDAK) PT Medquest Jaya Global',
                    'document_number' => 'FK.01.01/VI/1290-e/2024',
                    'issued_by' => 'Kementerian Kesehatan Republik Indonesia',
                    'customer' => 'Kementerian Kesehatan Republik Indonesia',
                    'product_description' => 'Izin Distribusi Alat Kesehatan (IDAK) PT Medquest Jaya Global',
                    'serial_number' => 'N/A', 'effective_date' => '2024-01-15', 'effective_date_na' => false,
                    'expiry_date' => '2029-01-15', 'expiry_date_na' => false,
                    'note' => "15 JAN 2024 :\nSertifikat IDAK berlaku 5 tahun.",
                    'created_by_log' => 'FJR, 15 JAN 2024',
                ],
                [
                    'doc_type' => 'PRINCIPAL', 'no_urut_dokumen' => 205, 'department' => 'RA',
                    'document_title' => 'Letter of Authorization (LoA) Exclusive Distributor Indonesia',
                    'document_number' => 'LOA-GRIFOLS-ID-2025-09',
                    'principal_name' => 'Grifols Diagnostic Solutions Inc.',
                    'customer' => 'Grifols Diagnostic Solutions Inc.',
                    'product_description' => 'Letter of Authorization (LoA) Exclusive Distributor Indonesia',
                    'serial_number' => 'N/A', 'effective_date' => '2025-01-01', 'effective_date_na' => false,
                    'expiry_date' => date('Y-m-d', strtotime('+30 days')), 'expiry_date_na' => false,
                    'note' => "10 JAN 2025 :\nLoA sudah dilegalisasi KBRI dan diunggah ke sistem e-Watch Kemenkes.",
                    'created_by_log' => 'FJR, 10 JAN 2025',
                ],
            ];

            foreach ($samples as $item) {
                $agr = Agreement::create(array_merge($item, [
                    'created_by_user_id' => $fjr->id,
                    'created_by_code' => 'FJR',
                ]));
                AgreementHistory::create([
                    'agreement_id' => $agr->id,
                    'user_id' => $fjr->id,
                    'kode_singkatan' => 'FJR',
                    'tanggal_input' => date('Y-m-d'),
                    'catatan' => $item['note'],
                    'aksi' => 'CREATE',
                ]);
            }
        }
    }
}
