<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::query()->withCount('projects')->orderBy('id')->paginate(12),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category]);
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category->loadCount('projects')]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        return $this->update($request, new Category);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        try {
            $category->saveName($request->validated('name'));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Er bestaat al een categorie met deze naam.']);
        }

        return to_route('admin.categories.index')->with('status', 'Categorie opgeslagen.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $deleted = Category::query()->whereKey($category->id)->doesntHave('projects')->delete();
        if (! $deleted) {
            return to_route('admin.categories.edit', $category)
                ->withErrors(['name' => 'Kies voor de gekoppelde projecten eerst een andere categorie.']);
        }

        return to_route('admin.categories.index')->with('status', 'Categorie verwijderd.');
    }
}
