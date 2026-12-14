<x-layouts.storefront title="Satıcı Yönetimi & Başvuru Onayı — Admin Paneli">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Satıcı Yönetimi &amp; Başvuru Onayları</h1>
                <p class="text-sm text-slate-600">Satıcı başvurularını onaylayın/reddedin (otomatik e-posta gider), özel komisyon oranı ve aylık hakediş yönetin.</p>
            </div>
            <span class="rounded-full bg-amber-100 px-3.5 py-1.5 text-xs font-bold text-amber-800">
                Onay Bekleyen: {{ $pendingCount }}
            </span>
        </div>

        <x-admin.nav />

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-2">
            @foreach (['' => 'Tümü', 'pending' => 'Bekleyen', 'approved' => 'Onaylı', 'rejected' => 'Reddedilen'] as $key => $label)
                <a
                    href="{{ route('admin.sellers.index', $key !== '' ? ['durum' => $key] : []) }}"
                    class="rounded-full px-3.5 py-1.5 text-xs font-bold transition {{ $statusFilter === $key ? 'bg-indigo-600 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:border-indigo-300' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="space-y-4">
            @forelse ($sellers as $seller)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-extrabold text-slate-900">{{ $seller->store_name }}</h2>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $seller->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($seller->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                {{ $seller->status === 'approved' ? 'Onaylı' : ($seller->status === 'rejected' ? 'Reddedildi' : 'Beklemede') }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-600">
                            Sahibi: <strong>{{ $seller->user?->name }}</strong> ({{ $seller->user?->email }}) •
                            Vergi No: <span class="font-mono">{{ $seller->tax_number }}</span>
                        </p>
                        <p class="text-xs text-slate-500">
                            IBAN: <span class="font-mono">{{ $seller->iban }}</span> •
                            Ürün: <strong>{{ $seller->products_count }}</strong> • Alt Sipariş: <strong>{{ $seller->sub_orders_count }}</strong>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <form method="POST" action="{{ route('admin.sellers.commission', $seller) }}" class="flex items-center gap-1.5">
                            @csrf
                            @method('PATCH')
                            <label for="comm-{{ $seller->id }}" class="text-xs font-semibold text-slate-600">Özel Komisyon (%):</label>
                            <input
                                id="comm-{{ $seller->id }}"
                                type="number"
                                step="0.5"
                                min="0"
                                max="50"
                                name="commission_rate"
                                value="{{ $seller->commission_rate }}"
                                placeholder="Kategori"
                                class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-xs"
                            >
                            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                Kaydet
                            </button>
                        </form>

                        @if ($seller->status !== 'approved')
                            <form method="POST" action="{{ route('admin.sellers.decide', $seller) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="decision" value="approved">
                                <button type="submit" class="rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 transition cursor-pointer">
                                    Onayla
                                </button>
                            </form>
                        @endif

                        @if ($seller->status !== 'rejected')
                            <form method="POST" action="{{ route('admin.sellers.decide', $seller) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="decision" value="rejected">
                                <button type="submit" class="rounded-lg bg-rose-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-rose-700 transition cursor-pointer">
                                    Reddet
                                </button>
                            </form>
                        @endif

                        @if ($seller->status === 'approved')
                            <form method="POST" action="{{ route('admin.sellers.payout', $seller) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-indigo-700 transition cursor-pointer">
                                    Aylık Hakediş Öde
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-12 text-center text-sm font-semibold text-slate-600">
                    Bu filtrede satıcı kaydı bulunmuyor.
                </div>
            @endforelse
        </div>

        <div>
            {{ $sellers->links() }}
        </div>
    </section>
</x-layouts.storefront>
