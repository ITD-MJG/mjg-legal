<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\SmtpSetting;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['kode_dept' => 'MHO', 'nama_dept' => 'Medical Healthcare & Oncology (MHO)', 'deskripsi' => 'Divisi MHO'],
            ['kode_dept' => 'MBB', 'nama_dept' => 'Medical Blood Bank (MBB)', 'deskripsi' => 'Divisi MBB - Palang Merah & UDD'],
            ['kode_dept' => 'MPC', 'nama_dept' => 'Medical Primary Care / Corporate (MPC)', 'deskripsi' => 'Divisi MPC'],
            ['kode_dept' => 'RA', 'nama_dept' => 'Regulatory Affairs (RA)', 'deskripsi' => 'Divisi Regulatory Affairs'],
            ['kode_dept' => 'GA', 'nama_dept' => 'General Affairs (GA)', 'deskripsi' => 'Divisi General Affairs & Operasional'],
            ['kode_dept' => 'LAC', 'nama_dept' => 'Legal & Agreement Compliance (LAC)', 'deskripsi' => 'Divisi Legal & Compliance'],
            ['kode_dept' => 'ITD', 'nama_dept' => 'Information Technology Department (ITD)', 'deskripsi' => 'Divisi IT & Systems'],
            ['kode_dept' => 'MMG', 'nama_dept' => 'MMG Division', 'deskripsi' => 'Divisi MMG'],
            ['kode_dept' => 'HC', 'nama_dept' => 'Human Capital (HC)', 'deskripsi' => 'Divisi Human Capital'],
            ['kode_dept' => 'MOS', 'nama_dept' => 'MOS Division', 'deskripsi' => 'Divisi MOS'],
        ];

        foreach ($departments as $dept) {
            Department::updateOrCreate(
                ['kode_dept' => $dept['kode_dept']],
                ['nama_dept' => $dept['nama_dept'], 'deskripsi' => $dept['deskripsi']]
            );
        }

        SmtpSetting::updateOrCreate(
            ['id' => 1],
            [
                'smtp_enabled' => 0,
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 587,
                'smtp_encryption' => 'tls',
                'smtp_username' => '',
                'smtp_password' => '',
                'sender_name' => 'Medquest Agreement Alert (LAC)',
                'sender_email' => 'noreply@medquest.co.id',
            ]
        );

        $this->call(RolesAndPermissionsSeeder::class);
    }
}
