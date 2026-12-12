<?php

namespace App\Http\Requests;

use App\Actions\Finance\Money;
use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBudgetRequest extends FormRequest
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
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('workspace_id', $workspace->id)->where('kind', 'expense')],
            'month' => ['required', 'date_format:Y-m'],
            'limit' => ['required', 'regex:'.Money::PATTERN, 'numeric', 'min:0'],
        ];
    }
}
