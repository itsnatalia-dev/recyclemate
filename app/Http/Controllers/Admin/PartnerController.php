<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePartnerRequest;
use App\Http\Requests\UpdatePartnerRequest;
use App\Models\ActivityLog;
use App\Models\Deposit;
use App\Models\Partner;
use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PartnerController extends Controller
{
    /**
     * Indonesian labels for the operating hour fields.
     *
     * @var array<string, string>
     */
    public const DAYS = [
        'monday' => 'Senin',
        'tuesday' => 'Selasa',
        'wednesday' => 'Rabu',
        'thursday' => 'Kamis',
        'friday' => 'Jumat',
        'saturday' => 'Sabtu',
        'sunday' => 'Minggu',
    ];

    /**
     * Show the partner locations managed by the platform.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Partner::class);

        $search = trim($request->string('q')->toString());
        $status = $request->string('status')->toString();

        if (! in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        $partners = Partner::query()
            ->with(['user'])
            ->withCount(['wasteCategories', 'deposits'])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('location_name', 'like', "%{$search}%")
                ->orWhere('address', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('location_name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.partners.index', [
            'partners' => $partners,
            'search' => $search,
            'status' => $status,
            'totalCount' => Partner::query()->count(),
            'activeCount' => Partner::query()->where('is_active', true)->count(),
            'depositCount' => Deposit::query()->count(),
        ]);
    }

    /**
     * Show the form for registering a partner location.
     */
    public function create(): View
    {
        Gate::authorize('create', Partner::class);

        return view('admin.partners.create', [
            'partnerUsers' => $this->availablePartnerUsers(),
            'categories' => $this->categories(),
            'days' => self::DAYS,
        ]);
    }

    /**
     * Store a new partner location.
     */
    public function store(StorePartnerRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = User::query()->findOrFail($validated['user_id']);

        /** @var Partner $partner */
        $partner = $user->partner()->create([
            'location_name' => $validated['location_name'],
            'address' => $validated['address'],
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'operating_hours' => $this->operatingHours($request),
            'is_active' => $request->boolean('is_active'),
        ]);

        $partner->wasteCategories()->sync($validated['category_ids']);

        ActivityLog::record('partner.created', $partner, [
            'location_name' => $partner->location_name,
            'user_id' => $user->id,
        ], $request->user());

        return redirect()
            ->route('admin.partners.index')
            ->with('status', "Mitra {$partner->location_name} berhasil ditambahkan.");
    }

    /**
     * Show the form for editing a partner location.
     */
    public function edit(Partner $partner): View
    {
        Gate::authorize('update', $partner);

        $partner->load(['user', 'wasteCategories']);

        return view('admin.partners.edit', [
            'partner' => $partner,
            'categories' => $this->categories(),
            'days' => self::DAYS,
        ]);
    }

    /**
     * Update a partner location.
     */
    public function update(UpdatePartnerRequest $request, Partner $partner): RedirectResponse
    {
        $validated = $request->validated();

        $partner->update([
            'location_name' => $validated['location_name'],
            'address' => $validated['address'],
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'operating_hours' => $this->operatingHours($request),
            'is_active' => $request->boolean('is_active'),
        ]);

        $partner->wasteCategories()->sync($validated['category_ids']);

        ActivityLog::record('partner.updated', $partner, [
            'location_name' => $partner->location_name,
            'is_active' => $partner->is_active,
        ], $request->user());

        return redirect()
            ->route('admin.partners.index')
            ->with('status', "Mitra {$partner->location_name} berhasil diperbarui.");
    }

    /**
     * Delete a partner location that has no deposits yet.
     */
    public function destroy(Request $request, Partner $partner): RedirectResponse
    {
        Gate::authorize('delete', $partner);

        if ($partner->deposits()->exists()) {
            return back()->with(
                'error',
                "Mitra {$partner->location_name} sudah memiliki setoran sehingga tidak bisa dihapus. Nonaktifkan saja agar tidak muncul di direktori.",
            );
        }

        $name = $partner->location_name;

        $partner->wasteCategories()->detach();
        $partner->delete();

        ActivityLog::record('partner.deleted', null, ['location_name' => $name], $request->user());

        return redirect()
            ->route('admin.partners.index')
            ->with('status', "Mitra {$name} dihapus.");
    }

    /**
     * Partner-role accounts that are not linked to a location yet.
     *
     * @return Collection<int, User>
     */
    private function availablePartnerUsers()
    {
        return User::query()
            ->where('role', UserRole::Partner)
            ->whereDoesntHave('partner')
            ->orderBy('name')
            ->get();
    }

    /**
     * Active categories shown in the accepted-category picker.
     *
     * @return Collection<int, WasteCategory>
     */
    private function categories()
    {
        return WasteCategory::query()
            ->orderBy('name')
            ->get();
    }

    /**
     * Read the operating hours from the request, dropping empty days.
     *
     * @return array<string, string>|null
     */
    private function operatingHours(Request $request): ?array
    {
        $input = (array) $request->input('operating_hours', []);
        $hours = [];

        foreach (array_keys(self::DAYS) as $day) {
            $value = trim((string) ($input[$day] ?? ''));

            if ($value !== '') {
                $hours[$day] = $value;
            }
        }

        return $hours === [] ? null : $hours;
    }
}
