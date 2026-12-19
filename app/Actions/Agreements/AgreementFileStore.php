<?php

namespace App\Actions\Agreements;

use App\Models\Agreement;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class AgreementFileStore
{
    private const ALLOWED = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];

    public function store(Agreement $agreement, UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension());

        if (! in_array($ext, self::ALLOWED, true)) {
            throw ValidationException::withMessages([
                'file_dokumen' => ['File format must be PDF, JPG, PNG, Word, or Excel.'],
            ]);
        }

        $uploadDir = public_path('assets/uploads');
        if (! is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        $fileName = 'doc_'.$agreement->id.'_'.time().'.'.$ext;
        $file->move($uploadDir, $fileName);
        $agreement->update(['file_attachment' => $fileName]);

        return $fileName;
    }
}
