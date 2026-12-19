<?php

namespace App\Http\Requests\Agreements;

use App\Models\Agreement;
use App\Models\User;
use App\Policies\AgreementPolicy;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateDraftingDatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $agreement = $this->route('agreement');

        return $this->user() instanceof User
            && $agreement instanceof Agreement
            && app(AgreementPolicy::class)->manageDraftingDates($this->user(), $agreement);
    }

    public function rules(): array
    {
        $nullable = ['nullable', 'string'];

        return [
            'form_of_agreement' => ['nullable', 'string', 'max:150'],
            'requested_date' => $nullable,
            'requested_date_na' => ['nullable'],
            'review_sent_1' => $nullable,
            'review_sent_1_na' => ['nullable'],
            'review_received_1' => $nullable,
            'review_received_1_na' => ['nullable'],
            'review_sent_2' => $nullable,
            'review_sent_2_na' => ['nullable'],
            'review_received_2' => $nullable,
            'review_received_2_na' => ['nullable'],
            'approval_print_date' => $nullable,
            'approval_print_date_na' => ['nullable'],
            'approval_signed_mjg_date' => $nullable,
            'approval_signed_mjg_date_na' => ['nullable'],
            'approval_sent_date' => $nullable,
            'approval_sent_date_na' => ['nullable'],
            'archived_lac_date' => $nullable,
            'archived_lac_date_na' => ['nullable'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        session()->flash('medquest_flash', [
            'type' => 'error',
            'message' => $validator->errors()->first(),
        ]);

        throw new HttpResponseException(redirect()->back());
    }
}
