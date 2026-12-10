<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories', [
            'categories' => Category::withCount('products')->orderBy('name')->get(),
            'icons' => config('toolcycle.category_icon_choices'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60', 'unique:categories,name'],
            'icon' => ['nullable', 'string', Rule::in(array_keys(config('toolcycle.category_icon_choices')))],
        ]);

        Category::create([
            'name' => Str::title(trim($data['name'])),
            'slug' => Str::slug($data['name']),
            'icon' => $data['icon'] ?? 'tools',
        ]);

        return back()->with('success', 'Category created.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60', Rule::unique('categories', 'name')->ignore($category->id)],
            'icon' => ['nullable', 'string', Rule::in(array_keys(config('toolcycle.category_icon_choices')))],
        ]);

        $category->update([
            'name' => Str::title(trim($data['name'])),
            'slug' => Str::slug($data['name']),
            'icon' => $data['icon'] ?? $category->icon,
        ]);

        return back()->with('success', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'Cannot delete a category that still has products. Move or delete its products first.');
        }

        $category->delete();

        return back()->with('success', 'Category deleted.');
    }
}
