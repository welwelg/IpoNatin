<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;

class CategoryController extends Controller
{
    public function store(StoreCategoryRequest $request, Workspace $workspace): RedirectResponse
    {
        $workspace->categories()->create($request->safe()->only(['name', 'kind']));

        return to_route('finance.show', $workspace);
    }
}
