<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRewardRequest;
use App\Http\Requests\UpdateRewardRequest;
use App\Models\ActivityLog;
use App\Models\Reward;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RewardController extends Controller
{
    /**
     * Show the reward catalog.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Reward::class);

        $search = trim($request->string('q')->toString());
        $status = $request->string('status')->toString();

        if (! in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        $rewards = Reward::query()
            ->withCount('redemptions')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('points_cost')
            ->paginate(12)
            ->withQueryString();

        return view('admin.rewards.index', [
            'rewards' => $rewards,
            'search' => $search,
            'status' => $status,
            'totalCount' => Reward::query()->count(),
            'activeCount' => Reward::query()->where('is_active', true)->count(),
            'totalStock' => (int) Reward::query()->sum('stock'),
        ]);
    }

    /**
     * Show the form for creating a reward.
     */
    public function create(): View
    {
        Gate::authorize('create', Reward::class);

        return view('admin.rewards.create');
    }

    /**
     * Store a new reward.
     */
    public function store(StoreRewardRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $reward = Reward::create([
            ...$validated,
            'points_cost' => (int) $validated['points_cost'],
            'stock' => (int) $validated['stock'],
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::record('reward.created', $reward, [
            'name' => $reward->name,
            'points_cost' => $reward->points_cost,
        ], $request->user());

        return redirect()
            ->route('admin.rewards.index')
            ->with('status', "Reward {$reward->name} berhasil ditambahkan.");
    }

    /**
     * Show the form for editing a reward.
     */
    public function edit(Reward $reward): View
    {
        Gate::authorize('update', $reward);

        $reward->loadCount('redemptions');

        return view('admin.rewards.edit', [
            'reward' => $reward,
        ]);
    }

    /**
     * Update an existing reward.
     */
    public function update(UpdateRewardRequest $request, Reward $reward): RedirectResponse
    {
        $validated = $request->validated();

        $reward->update([
            ...$validated,
            'points_cost' => (int) $validated['points_cost'],
            'stock' => (int) $validated['stock'],
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::record('reward.updated', $reward, [
            'name' => $reward->name,
            'points_cost' => $reward->points_cost,
            'stock' => $reward->stock,
            'is_active' => $reward->is_active,
        ], $request->user());

        return redirect()
            ->route('admin.rewards.index')
            ->with('status', "Reward {$reward->name} berhasil diperbarui.");
    }

    /**
     * Delete a reward that has never been redeemed.
     */
    public function destroy(Request $request, Reward $reward): RedirectResponse
    {
        Gate::authorize('delete', $reward);

        if ($reward->redemptions()->exists()) {
            return back()->with(
                'error',
                "Reward {$reward->name} sudah pernah ditukar sehingga tidak bisa dihapus. Nonaktifkan saja agar tidak tampil di katalog.",
            );
        }

        $name = $reward->name;

        $reward->delete();

        ActivityLog::record('reward.deleted', null, ['name' => $name], $request->user());

        return redirect()
            ->route('admin.rewards.index')
            ->with('status', "Reward {$name} dihapus.");
    }
}
