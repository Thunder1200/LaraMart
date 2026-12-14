<x-layouts.storefront title="Admin Paneli & Raporlar — LaraMart">
    @php
        $maxDailyRevenue = max(1.0, (float) collect($salesSeries)->max('revenue'));
        $last30Total = round((float) collect($salesSeries)->sum('revenue'), 2);
    @endphp

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="inline-block rounded-full bg-indigo-100 px-3 py-1 text-xs font-bold text-indigo-800">Yönetici Paneli</span>
                <h1 class="mt-2 text-2xl font-extrabold text-slate-900">LaraMart Admin Dashboard &amp; Raporlar</h1>
                <p class="text-sm text-slate-600">Platform cirosu, komisyonlar, satıcı onayları, en çok satan ürünler ve son 30 gün satış analitiği.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.orders.export') }}" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-700 transition">
                    Siparişleri Excel/CSV İndir ↓
                </a>
                <a href="{{ route('admin.sellers.index', ['durum' => 'pending']) }}" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2.5 text-xs font-bold text-amber-800 hover:bg-amber-100 transition">
                    Satıcı Başvuruları ({{ $stats['pending_sellers_count'] }})
                </a>
            </div>
        </div>

        <x-admin.nav />

        {{-- Ana Finansal ve Operasyonel KPI Kartları --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="rounded-2xl border border-indigo-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Toplam Ödenmiş Ciro</p>
                <p class="mt-2 text-2xl font-extrabold text-indigo-700" data-test="admin-total-revenue">
                    {{ number_format($stats['total_revenue'], 2, ',', '.') }} TL
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    Bugün: <strong>{{ number_format($stats['today_revenue'], 2, ',', '.') }} TL</strong>
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Platform Komisyonu</p>
                <p class="mt-2 text-2xl font-extrabold text-emerald-700">
                    {{ number_format($stats['total_commission'], 2, ',', '.') }} TL
                </p>
                <p class="mt-1 text-xs text-slate-500">Ödenmiş aktif alt siparişlerden</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Sipariş Sayısı</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $stats['orders_count'] }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    Ödenmiş: <strong>{{ $stats['paid_orders_count'] }}</strong> • Bugün: <strong>{{ $stats['today_orders_count'] }}</strong>
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Kullanıcı &amp; Yeni Üye</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $stats['users_count'] }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    Bugün katılan: <strong class="text-emerald-700">+{{ $stats['new_users_today'] }}</strong> • Satıcı: <strong>{{ $stats['sellers_count'] }}</strong>
                </p>
            </div>
        </div>

        {{-- Son 30 Günün Satış Grafiği --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Son 30 Günün Satış Grafiği</h2>
                    <p class="text-xs text-slate-500">Günlük ödenmiş sipariş cirosu (TL)</p>
                </div>
                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700">
                    30 Gün Toplam: {{ number_format($last30Total, 2, ',', '.') }} TL
                </span>
            </div>

            <div class="overflow-x-auto pt-2">
                <div class="min-w-[680px] h-56 flex items-end gap-1.5 border-b border-slate-200 pb-2 px-1">
                    @foreach ($salesSeries as $point)
                        @php
                            $heightPct = $point['revenue'] > 0
                                ? max(6, (int) round(($point['revenue'] / $maxDailyRevenue) * 100))
                                : 2;
                        @endphp
                        <div class="flex-1 flex flex-col items-center justify-end h-full group relative">
                            <div class="hidden group-hover:block absolute -top-10 z-10 whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1 text-[10px] font-bold text-white shadow">
                                {{ $point['label'] }}: {{ number_format($point['revenue'], 2, ',', '.') }} TL ({{ $point['orders_count'] }} sipariş)
                            </div>
                            <div
                                style="height: {{ $heightPct }}%;"
                                class="w-full rounded-t-md transition-all {{ $point['revenue'] > 0 ? 'bg-indigo-600 group-hover:bg-indigo-500' : 'bg-slate-200' }}"
                                title="{{ $point['label'] }} — {{ number_format($point['revenue'], 2, ',', '.') }} TL"
                            ></div>
                        </div>
                    @endforeach
                </div>
                <div class="min-w-[680px] flex justify-between pt-2 text-[10px] font-semibold text-slate-400">
                    <span>{{ $salesSeries[0]['label'] ?? '' }}</span>
                    <span>{{ $salesSeries[9]['label'] ?? '' }}</span>
                    <span>{{ $salesSeries[19]['label'] ?? '' }}</span>
                    <span>{{ $salesSeries[29]['label'] ?? '' }} (Bugün)</span>
                </div>
            </div>
        </div>

        {{-- En Çok Satan 10 Ürün + Hızlı Katalog Özeti --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-200 bg-slate-50 px-5 py-3.5 flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-slate-900">En Çok Satan 10 Ürün</h2>
                    <span class="text-xs text-slate-500">Ödenmiş siparişlere göre</span>
                </div>

                @if ($topProducts->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">#</th>
                                    <th class="px-4 py-3">Ürün</th>
                                    <th class="px-4 py-3">Satıcı</th>
                                    <th class="px-4 py-3 text-right">Satış Adedi</th>
                                    <th class="px-4 py-3 text-right">Ciro</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($topProducts as $idx => $item)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-3 font-bold text-slate-500">{{ $idx + 1 }}</td>
                                        <td class="px-4 py-3 font-semibold text-slate-900">
                                            @if ($item['slug'])
                                                <a href="{{ route('products.show', $item['slug']) }}" class="hover:text-indigo-700 hover:underline">
                                                    {{ $item['product_name'] }}
                                                </a>
                                            @else
                                                {{ $item['product_name'] }}
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-600">{{ $item['seller_name'] }}</td>
                                        <td class="px-4 py-3 text-right font-bold text-indigo-700">{{ $item['total_quantity'] }}</td>
                                        <td class="px-4 py-3 text-right font-extrabold text-slate-900">
                                            {{ number_format($item['total_revenue'], 2, ',', '.') }} TL
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="p-6 text-sm text-slate-500">Henüz ödenmiş sipariş verisi bulunmuyor.</p>
                @endif
            </div>

            <aside class="lg:col-span-4 space-y-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-3 text-sm">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Platform Özeti</h2>
                    <dl class="space-y-2.5">
                        <div class="flex justify-between">
                            <dt class="text-slate-600">Aktif Kategoriler</dt>
                            <dd class="font-bold text-slate-900">{{ $stats['categories_count'] }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-600">Toplam Ürün</dt>
                            <dd class="font-bold text-slate-900">{{ $stats['products_count'] }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-600">Bekleyen Satıcı Başvurusu</dt>
                            <dd class="font-bold text-amber-700">{{ $stats['pending_sellers_count'] }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-600">Onay Bekleyen Yorum</dt>
                            <dd class="font-bold text-amber-700">{{ $stats['pending_reviews_count'] }}</dd>
                        </div>
                    </dl>
                </div>
            </aside>
        </div>
    </section>
</x-layouts.storefront>
