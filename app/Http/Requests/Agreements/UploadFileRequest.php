<?php

namespace App\Http\Requests\Agreements;

use App\Models\Agreement;
use App\Models\User;
use App\Policies\AgreementPolicy;
use Closure;
use App\Support\Toast;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;

class UploadFileRequest extends FormRequest
{
    private const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];

    public function authorize(): bool
    {
        $agreement = $this->route('agreement');

        return $this->user() instanceof User
            && $agreement instanceof Agreement
            && app(AgreementPolicy::class)->update($this->user(), $agreement);
    }

    public function rules(): array
    {
        return [
            'file_dokumen' => [
                'nullable',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        $fail('Format berkas harus PDF, JPG, PNG, Word, atau Excel.');

                        return;
                    }

                    $ext = strtolower($value->getClientOriginalExtension());
                    if (! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                        $fail('Format berkas harus PDF, JPG, PNG, Word, atau Excel.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [];
    }

    protected function failedValidation(Validator $validator): void
    {
        Toast::error($validator->errors()->first());

        throw new HttpResponseException(redirect()->back());
    }
}
