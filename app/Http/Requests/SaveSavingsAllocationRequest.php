<?php

namespace App\Http\Requests;

use App\Actions\Finance\Money;
use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSavingsAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('workspace') instanceof Workspace
            && ($this->user()?->can('view', $this->route('workspace')) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $workspace = $this->route('workspace');
        abort_unless($workspace instanceof Workspace, 404);

        return [
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('workspace_id', $workspace->id)],
            'amount' => ['required', 'regex:'.Money::PATTERN, 'numeric', 'min:0'],
        ];
    }
}
