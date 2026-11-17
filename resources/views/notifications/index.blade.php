<x-app-layout>
    <x-slot name="title">Notifikasi</x-slot>

    <x-ui.page-header
        title="Notifikasi"
        description="Pembaruan setoran dan penukaran reward muncul di sini."
    >
        @if ($unreadCount > 0)
            <x-slot name="actions">
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Tandai semua dibaca</button>
                </form>
            </x-slot>
        @endif
    </x-ui.page-header>

    <x-ui.card :padding="false">
        @if ($notifications->isEmpty())
            <div class="p-5">
                <x-ui.empty-state
                    title="Belum ada notifikasi"
                    description="Kamu akan menerima pemberitahuan saat setoran diproses mitra atau penukaran reward diperbarui."
                />
            </div>
        @else
            <ul class="divide-y divide-ink-200">
                @foreach ($notifications as $notification)
                    @php
                        $isUnread = $notification->read_at === null;
                    @endphp

                    <li>
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            <button
                                type="submit"
                                class="flex w-full items-start gap-3 px-5 py-4 text-left transition hover:bg-ink-50/70 {{ $isUnread ? 'bg-brand-50/40' : '' }}"
                            >
                                <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $isUnread ? 'bg-brand-100 text-brand-700' : 'bg-ink-100 text-ink-500' }}">
                                    <x-ui.icon name="bell" class="h-5 w-5" />
                                </span>

                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold {{ $isUnread ? 'text-ink-900' : 'text-ink-700' }}">
                                            {{ $notification->data['title'] ?? 'Notifikasi' }}
                                        </span>
                                        @if ($isUnread)
                                            <span class="h-2 w-2 rounded-full bg-brand-500" aria-label="Belum dibaca"></span>
                                        @endif
                                    </span>
                                    <span class="mt-0.5 block text-sm text-ink-500">
                                        {{ $notification->data['message'] ?? '' }}
                                    </span>
                                    <span class="mt-1 block text-xs text-ink-400">
                                        {{ $notification->created_at?->translatedFormat('j M Y, H:i') }}
                                        @if ($isUnread)
                                            · Belum dibaca
                                        @endif
                                    </span>
                                </span>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>

            @if ($notifications->hasPages())
                <div class="border-t border-ink-200 px-5 py-4">
                    {{ $notifications->links() }}
                </div>
            @endif
        @endif
    </x-ui.card>
</x-app-layout>
