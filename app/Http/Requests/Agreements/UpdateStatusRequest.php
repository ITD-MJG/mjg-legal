<?php

namespace App\Http\Requests\Agreements;

use App\Models\Agreement;
use App\Models\User;
use App\Policies\AgreementPolicy;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStatusRequest extends FormRequest
{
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
            'status_proses' => ['nullable', 'string'],
            'tanggal_selesai' => ['nullable', 'string'],
            'catatan_status' => ['nullable', 'string'],
        ];
    }
}
