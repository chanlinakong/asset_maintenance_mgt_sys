<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePartCategoryRequest;
use App\Http\Requests\UpdatePartCategoryRequest;
use App\Models\PartCategory;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PartCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search', '');
        $status = $request->input('status', '');

        $categories = PartCategory::query()
            ->withCount('parts')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', function ($query) {
                $query->where('is_active', true);
            })
            ->when($status === 'inactive', function ($query) {
                $query->where('is_active', false);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view(
                'part-categories.partials.table',
                compact('categories')
            );
        }

        return view('part-categories.index', compact(
            'categories',
            'search',
            'status'
        ));
    }

    public function create(): View
    {
        return view('part-categories.create');
    }

    public function store(
        StorePartCategoryRequest $request
    ): RedirectResponse {
        PartCategory::create([
            ...$request->validated(),
            'is_active' => true,
        ]);

        return redirect()
            ->route('part-categories.index')
            ->with('success', 'Part category created successfully.');
    }

    public function edit(PartCategory $part_category): View
    {
        return view('part-categories.edit', [
            'category' => $part_category,
        ]);
    }

    public function update(
        UpdatePartCategoryRequest $request,
        PartCategory $part_category
    ): RedirectResponse {
        $part_category->update(
            $request->validated()
        );

        return redirect()
            ->route('part-categories.index')
            ->with('success', 'Part category updated successfully.');
    }

    public function toggleActive(
        PartCategory $part_category
    ): RedirectResponse {
        $part_category->update([
            'is_active' => !$part_category->is_active,
        ]);

        return back()->with(
            'success',
            $part_category->is_active
                ? 'Part category activated successfully.'
                : 'Part category deactivated successfully.'
        );
    }
}