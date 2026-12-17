<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\AdminActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Global product categories, shared by all merchants. */
class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount(['products' => fn ($q) => $q->withoutTrashed()])
            ->orderBy('category_name')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request, AdminActivityLogger $log): RedirectResponse
    {
        $data = $request->validate([
            'category_name' => ['required', 'string', 'max:100', 'unique:categories,category_name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category = Category::create($data);
        $log->log($request->user(), 'category.created', "Created category #{$category->id} {$category->category_name}");

        return back()->with('status', "Category “{$category->category_name}” added.");
    }

    public function update(Request $request, Category $category, AdminActivityLogger $log): RedirectResponse
    {
        $data = $request->validate([
            'category_name' => ['required', 'string', 'max:100', Rule::unique('categories', 'category_name')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category->update($data);
        $log->log($request->user(), 'category.updated', "Updated category #{$category->id} {$category->category_name}");

        return back()->with('status', "Category “{$category->category_name}” updated.");
    }

    /** Products in a deleted category keep existing with no category (FK ON DELETE SET NULL). */
    public function destroy(Request $request, Category $category, AdminActivityLogger $log): RedirectResponse
    {
        $name = $category->category_name;
        $category->delete();
        $log->log($request->user(), 'category.deleted', "Deleted category {$name}");

        return back()->with('status', "Category “{$name}” deleted. Its products are now uncategorised.");
    }
}
