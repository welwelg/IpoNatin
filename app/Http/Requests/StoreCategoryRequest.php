<?php

namespace App\Http\Requests;

use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->where('workspace_id', $workspace->id)->where('kind', $this->input('kind'))],
            'kind' => ['required', Rule::in(['income', 'expense'])],
        ];
    }
}
