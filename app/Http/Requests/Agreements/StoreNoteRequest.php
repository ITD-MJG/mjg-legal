<?php

namespace App\Http\Requests\Agreements;

use App\Models\Agreement;
use App\Models\User;
use App\Policies\AgreementPolicy;
use Illuminate\Foundation\Http\FormRequest;

class StoreNoteRequest extends FormRequest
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
            'catatan_baru' => ['nullable', 'string'],
            'tanggal_input' => ['nullable', 'string'],
            'new_expiry_date' => ['nullable', 'string'],
        ];
    }
}
