<?php

namespace App\Livewire\Concerns;

use App\Models\Agreement;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

trait ValidatesAgreementRequests
{
    /**
     * Run an existing FormRequest's authorization, rules and custom validator
     * against an array payload while binding the optional target agreement.
     */
    protected function validateAgreementRequest(
        string $requestClass,
        array $input,
        User $user,
        ?Agreement $agreement = null,
    ): void {
        /** @var FormRequest $request */
        $request = $requestClass::create('/documents', 'POST', $input);
        $request->setContainer(app());
        $request->setUserResolver(static fn () => $user);

        if ($agreement !== null) {
            $route = new Route(['GET'], '/documents/{agreement}', []);
            $route->bind($request);
            $route->setParameter('agreement', $agreement);
            $request->setRouteResolver(static fn () => $route);
        }

        if (! $request->authorize()) {
            throw new AuthorizationException;
        }

        $validator = Validator::make($input, $request->rules(), $request->messages());

        if (method_exists($request, 'withValidator')) {
            $request->withValidator($validator);
        }

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }
}
