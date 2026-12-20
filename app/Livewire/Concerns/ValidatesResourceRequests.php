<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

trait ValidatesResourceRequests
{
    /**
     * Run an existing FormRequest's normalization, authorization and rules
     * against an array payload from a Livewire component.
     */
    protected function validateResourceRequest(string $requestClass, array $input, User $user): array
    {
        $normalized = $requestClass::normalize($input);

        /** @var FormRequest $request */
        $request = $requestClass::create('/', 'POST', $normalized);
        $request->setContainer(app());
        $request->setUserResolver(static fn () => $user);

        if (! $request->authorize()) {
            throw new AuthorizationException;
        }

        $validator = Validator::make($normalized, $request->rules(), $request->messages());

        if (method_exists($request, 'withValidator')) {
            $request->withValidator($validator);
        }

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }
}
