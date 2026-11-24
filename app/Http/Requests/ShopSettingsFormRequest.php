<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

abstract class ShopSettingsFormRequest extends FormRequest
{
    protected function failedValidation(Validator $validator)
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }

        $response = redirect($this->getRedirectUrl())
            ->withErrors($validator, $this->errorBag)
            ->withInput([$this->errorBag => $this->only(array_keys($this->rules()))]);

        throw new ValidationException($validator, $response, $this->errorBag);
    }
}
