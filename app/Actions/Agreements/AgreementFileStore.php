<?php

namespace App\Actions\Agreements;

use App\Models\Agreement;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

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
        $target = $uploadDir.DIRECTORY_SEPARATOR.$fileName;

        if ($file instanceof TemporaryUploadedFile) {
            $source = $file->getRealPath();
            if (! is_file($source) || ! @copy($source, $target)) {
                throw ValidationException::withMessages([
                    'file_dokumen' => ['Unable to store the uploaded document file.'],
                ]);
            }
            @unlink($source);
        } else {
            $file->move($uploadDir, $fileName);
        }

        $agreement->update(['file_attachment' => $fileName]);

        return $fileName;
    }
}
