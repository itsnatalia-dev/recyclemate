<?php

namespace App\Http\Controllers;

use App\Enums\WasteItemStatus;
use App\Http\Requests\StoreWasteItemRequest;
use App\Http\Requests\UpdateWasteItemRequest;
use App\Models\ActivityLog;
use App\Models\WasteCategory;
use App\Models\WasteItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WasteItemController extends Controller
{
    /**
     * Show the resident's recorded waste items.
     */
    public function index(Request $request): View
    {
        $items = $request->user()->wasteItems()
            ->with('category')
            ->latest()
            ->paginate(10);

        $drafts = $request->user()->wasteItems()
            ->draft()
            ->with('category')
            ->get();

        return view('waste-items.index', [
            'items' => $items,
            'draftCount' => $drafts->count(),
            'totalEstimatedWeight' => $drafts->sum(fn (WasteItem $item): float => (float) $item->estimated_weight),
            'totalEstimatedPoints' => $drafts->sum(fn (WasteItem $item): int => $item->estimatedPoints()),
        ]);
    }

    /**
     * Show the form for recording a waste item.
     */
    public function create(): View
    {
        return view('waste-items.create', [
            'categories' => $this->categories(),
        ]);
    }

    /**
     * Store a newly recorded waste item.
     */
    public function store(StoreWasteItemRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('photo');

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('waste-items', 'public');
        }

        $wasteItem = $request->user()->wasteItems()->create([
            ...$data,
            'status' => WasteItemStatus::Draft,
        ]);

        ActivityLog::record('waste_item.created', $wasteItem, [
            'waste_category_id' => $wasteItem->waste_category_id,
            'estimated_weight' => $wasteItem->estimated_weight,
        ]);

        return redirect()
            ->route('waste-items.index')
            ->with('status', 'Catatan sampah berhasil ditambahkan.');
    }

    /**
     * Show the form for editing a recorded waste item.
     */
    public function edit(WasteItem $wasteItem): View
    {
        Gate::authorize('update', $wasteItem);

        return view('waste-items.edit', [
            'wasteItem' => $wasteItem->load('category'),
            'categories' => $this->categories(),
        ]);
    }

    /**
     * Update a recorded waste item.
     */
    public function update(UpdateWasteItemRequest $request, WasteItem $wasteItem): RedirectResponse
    {
        $data = $request->safe()->except('photo');

        if ($request->hasFile('photo')) {
            if ($wasteItem->photo_path !== null) {
                Storage::disk('public')->delete($wasteItem->photo_path);
            }

            $data['photo_path'] = $request->file('photo')->store('waste-items', 'public');
        }

        $wasteItem->update($data);

        ActivityLog::record('waste_item.updated', $wasteItem);

        return redirect()
            ->route('waste-items.index')
            ->with('status', 'Catatan sampah berhasil diperbarui.');
    }

    /**
     * Delete a recorded waste item that has not been submitted yet.
     */
    public function destroy(WasteItem $wasteItem): RedirectResponse
    {
        Gate::authorize('delete', $wasteItem);

        if ($wasteItem->photo_path !== null) {
            Storage::disk('public')->delete($wasteItem->photo_path);
        }

        $wasteItem->delete();

        ActivityLog::record('waste_item.deleted', null, [
            'waste_category_id' => $wasteItem->waste_category_id,
        ]);

        return redirect()
            ->route('waste-items.index')
            ->with('status', 'Catatan sampah berhasil dihapus.');
    }

    /**
     * Categories that can be deposited for points.
     *
     * @return Collection<int, WasteCategory>
     */
    private function categories(): Collection
    {
        return WasteCategory::query()
            ->active()
            ->where('points_per_kg', '>', 0)
            ->orderBy('name')
            ->get();
    }
}
