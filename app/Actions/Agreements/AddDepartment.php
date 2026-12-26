<?php

namespace App\Actions\Agreements;

use App\Models\Department;
use Illuminate\Validation\ValidationException;

class AddDepartment
{
    public function execute(string $kode, string $nama): Department
    {
        $kode = strtoupper((string) preg_replace('/[^A-Za-z0-9_-]/', '', trim($kode)));
        $nama = trim($nama);

        if ($kode === '' || $nama === '') {
            throw ValidationException::withMessages([
                'kode_dept' => ['Masukkan kode dan nama departemen yang valid.'],
            ]);
        }

        return Department::firstOrCreate(
            ['kode_dept' => $kode],
            ['nama_dept' => $nama]
        );
    }
}
