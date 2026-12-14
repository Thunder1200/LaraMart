<x-layouts.storefront title="Banner Yönetimi — Admin Paneli">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Ana Sayfa Banner Yönetimi</h1>
            <p class="text-sm text-slate-600">Ana sayfa kampanya slider alanındaki bannerları yönetin.</p>
        </div>

        <x-admin.nav />

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('admin.banners.store') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            @csrf
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700">Banner Başlığı</label>
                <input type="text" name="title" required placeholder="Örn: Hafta Sonu Elektronik Fırsatları" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700">Bağlantı (URL)</label>
                <input type="text" name="url" value="/arama" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-indigo-700 cursor-pointer">
                + Banner Ekle
            </button>
        </form>

        <div class="space-y-3">
            @foreach ($banners as $banner)
                <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="font-bold text-slate-900">{{ $banner->title }}</p>
                        <p class="text-xs text-slate-500">Hedef: {{ $banner->url }} • Sıra: {{ $banner->sort }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $banner->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                            {{ $banner->is_active ? 'Aktif' : 'Pasif' }}
                        </span>
                        <form method="POST" action="{{ route('admin.banners.toggle', $banner) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-bold text-slate-700 cursor-pointer">
                                {{ $banner->is_active ? 'Pasif Yap' : 'Aktif Yap' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg bg-rose-50 border border-rose-200 px-3 py-1 text-xs font-bold text-rose-700 cursor-pointer">Sil</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
</x-layouts.storefront>
