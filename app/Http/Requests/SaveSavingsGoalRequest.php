<?php

namespace App\Http\Requests;

use App\Actions\Finance\Money;
use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;

class SaveSavingsGoalRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'target' => ['required', 'regex:'.Money::PATTERN, 'numeric', 'gt:0'],
        ];
    }
}
