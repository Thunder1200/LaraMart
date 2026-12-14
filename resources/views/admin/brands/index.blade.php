<x-layouts.storefront title="Markalar — Admin Paneli">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Marka Yönetimi</h1>
            <p class="text-sm text-slate-600">Platformdaki markaları ekleyin veya düzenleyin.</p>
        </div>

        <x-admin.nav />

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">{{ session('error') }}</div>
        @endif

        <form method="POST" action="{{ route('admin.brands.store') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm flex flex-wrap items-end gap-3">
            @csrf
            <div class="flex-1 min-w-[200px]">
                <label for="brand-name" class="block text-xs font-bold text-slate-700">Yeni Marka Adı</label>
                <input id="brand-name" type="text" name="name" required placeholder="Örn: AuraTech" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-indigo-700 transition cursor-pointer">
                + Marka Ekle
            </button>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($brands as $brand)
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm flex items-center justify-between gap-3">
                    <div>
                        <p class="font-bold text-slate-900">{{ $brand->name }}</p>
                        <p class="text-xs text-slate-500">/{{ $brand->slug }} • {{ $brand->products_count }} ürün</p>
                    </div>
                    <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Sil</button>
                    </form>
                </div>
            @endforeach
        </div>
    </section>
</x-layouts.storefront>
