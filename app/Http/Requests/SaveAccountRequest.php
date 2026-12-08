<?php

namespace App\Http\Requests;

use App\Actions\Finance\Money;
use App\Models\Account;
use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('workspace') instanceof Workspace
            && ($this->user()?->can('view', $this->route('workspace')) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'provider' => ['required', Rule::in(Account::PROVIDERS)],
            'nickname' => ['required', 'string', 'max:100'],
            'opening_balance' => ['required', 'regex:'.Money::PATTERN],
        ];
    }
}
