<?php

namespace App\Http\Controllers\Partner;

use App\Enums\DepositStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectDepositRequest;
use App\Http\Requests\VerifyDepositRequest;
use App\Models\ActivityLog;
use App\Models\Deposit;
use App\Notifications\InAppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DepositController extends Controller
{
    /**
     * Status filters available on the partner deposit list.
     *
     * @var array<string, string>
     */
    private const FILTERS = [
        'open' => 'Perlu diproses',
        'completed' => 'Selesai',
        'rejected' => 'Ditolak / batal',
        'all' => 'Semua',
    ];

    /**
     * Show deposits addressed to the partner location.
     */
    public function index(Request $request): View
    {
        $partner = $request->user()->partner;

        if ($partner === null) {
            return view('partner.deposits.index', [
                'partner' => null,
                'deposits' => null,
                'filters' => self::FILTERS,
                'activeFilter' => 'open',
                'statusCounts' => [],
            ]);
        }

        $activeFilter = $request->string('status')->toString();

        if (! array_key_exists($activeFilter, self::FILTERS)) {
            $activeFilter = 'open';
        }

        $statusCounts = [
            'open' => $partner->deposits()->open()->count(),
            'completed' => $partner->deposits()
                ->whereIn('status', [DepositStatus::Verified, DepositStatus::Completed])
                ->count(),
            'rejected' => $partner->deposits()
                ->whereIn('status', [DepositStatus::Rejected, DepositStatus::Cancelled])
                ->count(),
            'all' => $partner->deposits()->count(),
        ];

        $query = $partner->deposits()
            ->with(['user', 'items.category'])
            ->latest();

        match ($activeFilter) {
            'open' => $query->open(),
            'completed' => $query->whereIn('status', [DepositStatus::Verified, DepositStatus::Completed]),
            'rejected' => $query->whereIn('status', [DepositStatus::Rejected, DepositStatus::Cancelled]),
            default => $query,
        };

        return view('partner.deposits.index', [
            'partner' => $partner,
            'deposits' => $query->paginate(10)->withQueryString(),
            'filters' => self::FILTERS,
            'activeFilter' => $activeFilter,
            'statusCounts' => $statusCounts,
        ]);
    }

    /**
     * Show a deposit that belongs to the partner location.
     */
    public function show(Deposit $deposit): View
    {
        Gate::authorize('view', $deposit);

        $deposit->loadMissing(['user', 'partner', 'items.category', 'credit']);

        return view('partner.deposits.show', [
            'deposit' => $deposit,
        ]);
    }

    /**
     * Accept a submitted deposit.
     */
    public function confirm(Request $request, Deposit $deposit): RedirectResponse
    {
        Gate::authorize('confirm', $deposit);

        $deposit->confirm();

        ActivityLog::record('deposit.confirmed', $deposit, [], $request->user());

        $this->notifyResident(
            $deposit,
            'Setoran dikonfirmasi',
            "Setoran #{$deposit->id} di {$deposit->partner->location_name} dikonfirmasi untuk ".$deposit->scheduled_at->translatedFormat('j M Y, H:i').'.',
            'confirmed',
        );

        return redirect()
            ->route('partner.deposits.show', $deposit)
            ->with('status', 'Setoran dikonfirmasi. Warga akan melihat jadwal yang disetujui.');
    }

    /**
     * Mark a confirmed pickup deposit as being collected.
     */
    public function startPickup(Request $request, Deposit $deposit): RedirectResponse
    {
        Gate::authorize('startPickup', $deposit);

        $deposit->startPickup();

        ActivityLog::record('deposit.pickup_started', $deposit, [], $request->user());

        $this->notifyResident(
            $deposit,
            'Sampah sedang dijemput',
            "Mitra sedang menuju lokasimu untuk setoran #{$deposit->id}.",
            'picking_up',
        );

        return redirect()
            ->route('partner.deposits.show', $deposit)
            ->with('status', 'Penjemputan ditandai sedang berlangsung.');
    }

    /**
     * Reject a deposit with a reason.
     */
    public function reject(RejectDepositRequest $request, Deposit $deposit): RedirectResponse
    {
        $deposit->reject($request->validated('rejection_reason'));

        ActivityLog::record('deposit.rejected', $deposit, [
            'reason' => $request->validated('rejection_reason'),
        ], $request->user());

        $this->notifyResident(
            $deposit,
            'Setoran ditolak',
            "Setoran #{$deposit->id} ditolak. Alasan: {$request->validated('rejection_reason')}. Catatan sampah kembali menjadi draf.",
            'rejected',
        );

        return redirect()
            ->route('partner.deposits.show', $deposit)
            ->with('status', 'Setoran ditolak. Catatan sampah dikembalikan ke draf warga.');
    }

    /**
     * Verify actual weights and credit points to the resident.
     */
    public function verify(VerifyDepositRequest $request, Deposit $deposit): RedirectResponse
    {
        $deposit->verify($request->validated('actual_weights'));

        ActivityLog::record('deposit.verified', $deposit, [
            'total_actual_weight' => $deposit->total_actual_weight,
            'total_points' => $deposit->total_points,
        ], $request->user());

        $this->notifyResident(
            $deposit,
            'Setoran diverifikasi',
            "Setoran #{$deposit->id} diverifikasi. ".number_format($deposit->total_points, 0, ',', '.').' poin sudah masuk ke saldo.',
            'verified',
        );

        return redirect()
            ->route('partner.deposits.show', $deposit)
            ->with('status', 'Setoran diverifikasi. '.number_format($deposit->total_points, 0, ',', '.').' poin otomatis ditambahkan ke saldo warga.');
    }

    /**
     * Close a verified deposit.
     */
    public function complete(Request $request, Deposit $deposit): RedirectResponse
    {
        Gate::authorize('complete', $deposit);

        $deposit->complete();

        ActivityLog::record('deposit.completed', $deposit, [], $request->user());

        $this->notifyResident(
            $deposit,
            'Setoran selesai',
            "Setoran #{$deposit->id} selesai diproses. Terima kasih sudah memilah sampahmu!",
            'completed',
        );

        return redirect()
            ->route('partner.deposits.show', $deposit)
            ->with('status', 'Setoran selesai.');
    }

    /**
     * Send an in-app status update to the resident who owns the deposit.
     */
    private function notifyResident(Deposit $deposit, string $title, string $message, string $status): void
    {
        $deposit->user->notify(new InAppNotification(
            title: $title,
            message: $message,
            url: route('deposits.show', $deposit),
            status: $status,
        ));
    }
}
