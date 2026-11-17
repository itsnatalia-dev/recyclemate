<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    /**
     * Human-readable labels for the actions written by the application.
     *
     * @var array<string, string>
     */
    public const ACTION_LABELS = [
        'waste_item.created' => 'Catatan sampah dibuat',
        'waste_item.updated' => 'Catatan sampah diperbarui',
        'waste_item.deleted' => 'Catatan sampah dihapus',
        'deposit.created' => 'Setoran diajukan',
        'deposit.confirmed' => 'Setoran dikonfirmasi',
        'deposit.pickup_started' => 'Penjemputan dimulai',
        'deposit.rejected' => 'Setoran ditolak',
        'deposit.verified' => 'Setoran diverifikasi',
        'deposit.completed' => 'Setoran selesai',
        'deposit.cancelled' => 'Setoran dibatalkan',
        'category.created' => 'Kategori dibuat',
        'category.updated' => 'Kategori diperbarui',
        'category.deleted' => 'Kategori dihapus',
        'partner.created' => 'Mitra dibuat',
        'partner.updated' => 'Mitra diperbarui',
        'partner.deleted' => 'Mitra dihapus',
        'partner.deactivated' => 'Mitra dinonaktifkan',
        'reward.created' => 'Reward dibuat',
        'reward.updated' => 'Reward diperbarui',
        'reward.deleted' => 'Reward dihapus',
        'redemption.created' => 'Penukaran reward diajukan',
        'redemption.fulfilled' => 'Penukaran reward dipenuhi',
        'redemption.cancelled' => 'Penukaran reward dibatalkan',
        'user.created' => 'Akun dibuat',
        'user.role_changed' => 'Peran akun diubah',
    ];

    /**
     * Show the audit trail with filters.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ActivityLog::class);

        $search = trim($request->string('q')->toString());
        $action = $request->string('action')->toString();
        $userId = $request->integer('user_id');
        $from = $request->date('from');
        $to = $request->date('to');

        $logs = ActivityLog::query()
            ->with('user')
            ->when($search !== '', fn ($query) => $query->where('action', 'like', "%{$search}%"))
            ->when($action !== '', fn ($query) => $query->where('action', $action))
            ->when($userId > 0, fn ($query) => $query->where('user_id', $userId))
            ->when($from !== null, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to !== null, fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.activity.index', [
            'logs' => $logs,
            'search' => $search,
            'action' => $action,
            'userId' => $userId,
            'from' => $from?->format('Y-m-d'),
            'to' => $to?->format('Y-m-d'),
            'actions' => ActivityLog::query()
                ->select('action')
                ->distinct()
                ->orderBy('action')
                ->pluck('action'),
            'labels' => self::ACTION_LABELS,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'totalCount' => ActivityLog::query()->count(),
        ]);
    }

    /**
     * Readable action label with a sensible fallback.
     */
    public static function label(string $action): string
    {
        return self::ACTION_LABELS[$action] ?? Str::headline($action);
    }
}
