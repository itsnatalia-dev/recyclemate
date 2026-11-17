<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWasteCategoryRequest;
use App\Http\Requests\UpdateWasteCategoryRequest;
use App\Models\ActivityLog;
use App\Models\DepositItem;
use App\Models\WasteCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WasteCategoryController extends Controller
{
    /**
     * Show the waste category catalog with usage counts.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', WasteCategory::class);

        $search = trim($request->string('q')->toString());
        $status = $request->string('status')->toString();

        if (! in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        $categories = WasteCategory::query()
            ->withCount(['wasteItems', 'partners'])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.categories.index', [
            'categories' => $categories,
            'search' => $search,
            'status' => $status,
            'totalCount' => WasteCategory::query()->count(),
            'activeCount' => WasteCategory::query()->where('is_active', true)->count(),
            'inactiveCount' => WasteCategory::query()->where('is_active', false)->count(),
        ]);
    }

    /**
     * Show the form for creating a waste category.
     */
    public function create(): View
    {
        Gate::authorize('create', WasteCategory::class);

        return view('admin.categories.create');
    }

    /**
     * Store a new waste category.
     */
    public function store(StoreWasteCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $category = WasteCategory::create([
            ...$validated,
            'slug' => $this->resolveSlug($validated['name'], $validated['slug'] ?? null),
            'points_per_kg' => (int) $validated['points_per_kg'],
            'is_recyclable' => $request->boolean('is_recyclable'),
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::record('category.created', $category, [
            'name' => $category->name,
            'points_per_kg' => $category->points_per_kg,
        ], $request->user());

        return redirect()
            ->route('admin.categories.index')
            ->with('status', "Kategori {$category->name} berhasil ditambahkan.");
    }

    /**
     * Show the form for editing a waste category.
     */
    public function edit(WasteCategory $wasteCategory): View
    {
        Gate::authorize('update', $wasteCategory);

        $wasteCategory->loadCount(['wasteItems', 'partners']);

        return view('admin.categories.edit', [
            'category' => $wasteCategory,
        ]);
    }

    /**
     * Update an existing waste category.
     */
    public function update(UpdateWasteCategoryRequest $request, WasteCategory $wasteCategory): RedirectResponse
    {
        $validated = $request->validated();

        $wasteCategory->update([
            ...$validated,
            'slug' => $this->resolveSlug($validated['name'], ($validated['slug'] ?? null) ?: $wasteCategory->slug, $wasteCategory),
            'points_per_kg' => (int) $validated['points_per_kg'],
            'is_recyclable' => $request->boolean('is_recyclable'),
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::record('category.updated', $wasteCategory, [
            'name' => $wasteCategory->name,
            'points_per_kg' => $wasteCategory->points_per_kg,
            'is_active' => $wasteCategory->is_active,
        ], $request->user());

        return redirect()
            ->route('admin.categories.index')
            ->with('status', "Kategori {$wasteCategory->name} berhasil diperbarui.");
    }

    /**
     * Delete a category that is not referenced by any waste record.
     */
    public function destroy(Request $request, WasteCategory $wasteCategory): RedirectResponse
    {
        Gate::authorize('delete', $wasteCategory);

        $isUsedByItems = $wasteCategory->wasteItems()->exists();
        $isUsedByDeposits = DepositItem::query()
            ->where('waste_category_id', $wasteCategory->getKey())
            ->exists();

        if ($isUsedByItems || $isUsedByDeposits) {
            return back()->with(
                'error',
                "Kategori {$wasteCategory->name} masih dipakai catatan sampah atau setoran. Nonaktifkan saja agar tidak bisa dipilih lagi.",
            );
        }

        $name = $wasteCategory->name;

        $wasteCategory->partners()->detach();
        $wasteCategory->delete();

        ActivityLog::record('category.deleted', null, ['name' => $name], $request->user());

        return redirect()
            ->route('admin.categories.index')
            ->with('status', "Kategori {$name} dihapus.");
    }

    /**
     * Build a unique slug for the category.
     */
    private function resolveSlug(string $name, ?string $slug, ?WasteCategory $ignore = null): string
    {
        $base = Str::slug($slug !== null && trim($slug) !== '' ? $slug : $name);

        if ($base === '') {
            $base = 'kategori';
        }

        $candidate = $base;
        $suffix = 2;

        while (WasteCategory::query()
            ->where('slug', $candidate)
            ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
