<x-layouts.storefront title="Tüm Ürünler — Admin Paneli">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Platform Ürünleri</h1>
                <p class="text-sm text-slate-600">Tüm satıcılara ait ürünleri görüntüleyip yayına alabilir veya pasife çekebilirsiniz.</p>
            </div>
            <form method="GET" action="{{ route('admin.products.index') }}" class="flex items-center gap-2">
                <input type="search" name="q" value="{{ $search }}" placeholder="Ürün ara..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 cursor-pointer">Ara</button>
            </form>
        </div>

        <x-admin.nav />

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
        @endif

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5">Ürün</th>
                        <th class="px-4 py-3.5">Satıcı / Kategori</th>
                        <th class="px-4 py-3.5">Toplam Stok</th>
                        <th class="px-4 py-3.5">Durum</th>
                        <th class="px-4 py-3.5 text-right">İşlem</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($products as $product)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('products.show', $product->slug) }}" class="font-bold text-slate-900 hover:text-indigo-700">{{ $product->name }}</a>
                                <p class="text-xs text-slate-500">{{ $product->brand?->name ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <p class="font-semibold text-slate-800">{{ $product->seller?->store_name }}</p>
                                <p class="text-slate-500">{{ $product->category?->name }} (%{{ number_format((float) ($product->category?->commission_rate ?? 10), 1) }})</p>
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-slate-800">{{ $product->totalStock() }} adet</td>
                            <td class="px-4 py-3.5">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $product->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                    {{ $product->status === 'active' ? 'Aktif' : 'Pasif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <form method="POST" action="{{ route('admin.products.toggle-status', $product) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                        {{ $product->status === 'active' ? 'Pasife Al' : 'Aktif Et' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>{{ $products->links() }}</div>
    </section>
</x-layouts.storefront>
