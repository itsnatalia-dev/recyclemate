<?php

namespace App\Http\Controllers;

use App\Enums\DepositStatus;
use App\Enums\WasteItemStatus;
use App\Http\Requests\StoreDepositRequest;
use App\Models\ActivityLog;
use App\Models\Deposit;
use App\Models\DepositItem;
use App\Models\Partner;
use App\Models\WasteItem;
use App\Notifications\InAppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DepositController extends Controller
{
    /**
     * Show the resident's deposit history.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $deposits = $user->deposits()
            ->with(['partner', 'items.category'])
            ->latest()
            ->paginate(10);

        $finishedDeposits = $user->deposits()
            ->whereIn('status', [DepositStatus::Verified, DepositStatus::Completed]);

        return view('deposits.index', [
            'deposits' => $deposits,
            'openCount' => $user->deposits()->open()->count(),
            'completedWeight' => (clone $finishedDeposits)->sum('total_actual_weight'),
            'earnedPoints' => (clone $finishedDeposits)->sum('total_points'),
            'draftCount' => $user->wasteItems()->draft()->count(),
        ]);
    }

    /**
     * Show the deposit submission form.
     */
    public function create(Request $request): View
    {
        $draftItems = $request->user()->wasteItems()
            ->draft()
            ->with('category')
            ->orderBy('waste_category_id')
            ->orderBy('created_at')
            ->get();

        $categoryIds = $draftItems->pluck('waste_category_id')->unique();

        $partners = Partner::query()
            ->active()
            ->with('wasteCategories')
            ->orderBy('location_name')
            ->get()
            ->filter(fn (Partner $partner): bool => $categoryIds->isEmpty()
                || $partner->wasteCategories->pluck('id')->intersect($categoryIds)->isNotEmpty())
            ->values();

        return view('deposits.create', [
            'draftItems' => $draftItems,
            'partners' => $partners,
            'defaultScheduledAt' => now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i'),
        ]);
    }

    /**
     * Store a new deposit built from the resident's draft waste items.
     */
    public function store(StoreDepositRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $deposit = DB::transaction(function () use ($validated, $user): Deposit {
            $items = $user->wasteItems()
                ->whereKey($validated['item_ids'])
                ->draft()
                ->with('category')
                ->lockForUpdate()
                ->get();

            if ($items->count() !== count($validated['item_ids'])) {
                throw ValidationException::withMessages([
                    'item_ids' => 'Sebagian catatan sampah sudah berubah. Muat ulang halaman lalu pilih kembali.',
                ]);
            }

            $partner = Partner::query()->active()->findOrFail($validated['partner_id']);

            if (! $partner->acceptsAllCategories($items->pluck('waste_category_id')->unique()->all())) {
                throw ValidationException::withMessages([
                    'item_ids' => 'Mitra yang dipilih belum menerima semua kategori sampah tersebut.',
                ]);
            }

            $deposit = $user->deposits()->create([
                'partner_id' => $partner->id,
                'method' => $validated['method'],
                'scheduled_at' => $validated['scheduled_at'],
                'status' => DepositStatus::Submitted,
                'total_estimated_weight' => round((float) $items->sum('estimated_weight'), 2),
            ]);

            $items->groupBy('waste_category_id')->each(function (Collection $group) use ($deposit): void {
                /** @var WasteItem $first */
                $first = $group->first();

                DepositItem::create([
                    'deposit_id' => $deposit->id,
                    'waste_category_id' => $first->waste_category_id,
                    'estimated_weight' => round((float) $group->sum('estimated_weight'), 2),
                    'points_per_kg' => $first->category->points_per_kg,
                ]);
            });

            $user->wasteItems()
                ->whereKey($items->modelKeys())
                ->update([
                    'deposit_id' => $deposit->id,
                    'status' => WasteItemStatus::Submitted->value,
                ]);

            ActivityLog::record('deposit.created', $deposit, [
                'partner_id' => $partner->id,
                'method' => $validated['method'],
                'waste_item_count' => $items->count(),
            ], $user);

            $partner->user?->notify(new InAppNotification(
                title: 'Setoran baru',
                message: "{$user->name} mengajukan setoran #{$deposit->id} untuk ".$deposit->scheduled_at->translatedFormat('j M Y, H:i').'.',
                url: route('partner.deposits.show', $deposit),
                status: 'submitted',
            ));

            return $deposit;
        });

        return redirect()
            ->route('deposits.show', $deposit)
            ->with('status', 'Setoran berhasil diajukan. Tunggu konfirmasi dari mitra.');
    }

    /**
     * Show a single deposit.
     */
    public function show(Deposit $deposit): View
    {
        Gate::authorize('view', $deposit);

        $deposit->loadMissing(['partner', 'items.category']);

        return view('deposits.show', [
            'deposit' => $deposit,
        ]);
    }

    /**
     * Cancel an open deposit and return its items to the drafts.
     */
    public function cancel(Request $request, Deposit $deposit): RedirectResponse
    {
        Gate::authorize('cancel', $deposit);

        $previousStatus = $deposit->status;

        $deposit->cancelByUser();

        ActivityLog::record('deposit.cancelled', $deposit, [
            'previous_status' => $previousStatus->value,
        ], $request->user());

        $deposit->partner->user?->notify(new InAppNotification(
            title: 'Setoran dibatalkan',
            message: "Setoran #{$deposit->id} dibatalkan oleh warga. Catatan sampah dikembalikan ke draf.",
            url: route('partner.deposits.show', $deposit),
            status: 'cancelled',
        ));

        return redirect()
            ->route('deposits.show', $deposit)
            ->with('status', 'Setoran dibatalkan. Catatan sampah dikembalikan ke draf.');
    }
}
