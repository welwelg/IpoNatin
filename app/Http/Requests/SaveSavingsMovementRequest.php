<?php

namespace App\Http\Requests;

use App\Actions\Finance\Money;
use App\Models\Transaction;
use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSavingsMovementRequest extends FormRequest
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
        $purchase = $this->input('kind') === 'savings_purchase';

        return [
            'kind' => ['required', Rule::in(Transaction::SAVINGS_KINDS)],
            'operation_key' => ['required', 'uuid'],
            'account_id' => [Rule::excludeIf($purchase), 'required', 'integer', Rule::exists('accounts', 'id')->where('workspace_id', $workspace->id)],
            'category_id' => [Rule::excludeIf(! $purchase), 'required', 'integer', Rule::exists('categories', 'id')->where('workspace_id', $workspace->id)->where('kind', 'expense')],
            'amount' => ['required', 'regex:'.Money::PATTERN, 'numeric', 'gt:0'],
            'effective_at' => ['required', 'date_format:Y-m-d\\TH:i', 'after_or_equal:1900-01-01', 'before:2100-01-01'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
