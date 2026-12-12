<?php

namespace App\Http\Requests;

use App\Actions\Finance\Money;
use App\Models\Transaction;
use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveTransactionRequest extends FormRequest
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
        $isTransfer = $this->input('kind') === 'transfer';

        return [
            'kind' => ['required', Rule::in(Transaction::ORDINARY_KINDS)],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('workspace_id', $workspaceId)],
            'destination_account_id' => [Rule::excludeIf(! $isTransfer), 'required', 'integer', 'different:account_id', Rule::exists('accounts', 'id')->where('workspace_id', $workspaceId)],
            'category_id' => [Rule::excludeIf($isTransfer), 'required', 'integer', Rule::exists('categories', 'id')->where('workspace_id', $workspaceId)->where('kind', $this->input('kind'))],
            'amount' => ['required', 'regex:'.Money::PATTERN, 'numeric', 'gt:0'],
            'fee' => [Rule::excludeIf(! $isTransfer), 'nullable', 'regex:'.Money::PATTERN, 'numeric', 'min:0'],
            'fee_category_id' => [Rule::excludeIf(! $isTransfer || ! is_numeric($this->input('fee')) || (float) $this->input('fee') <= 0), 'required', 'integer', Rule::exists('categories', 'id')->where('workspace_id', $workspaceId)->where('kind', 'expense')],
            'occurred_on' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
