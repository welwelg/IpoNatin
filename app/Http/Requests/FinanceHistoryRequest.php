<?php

namespace App\Http\Requests;

use App\Models\Transaction;
use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinanceHistoryRequest extends FormRequest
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
        $workspaceId = $workspace->id;

        return [
            'kind' => ['nullable', Rule::in(Transaction::KINDS)],
            'account_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')->where('workspace_id', $workspaceId)],
            'savings_goal_id' => ['nullable', 'integer', Rule::exists('savings_goals', 'id')->where('workspace_id', $workspaceId)],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('workspace_id', $workspaceId)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), 'after_or_equal:from')],
            'month' => ['nullable', 'date_format:Y-m'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
