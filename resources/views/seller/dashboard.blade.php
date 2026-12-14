<x-layouts.storefront title="Satıcı Paneli & Kazanç Raporu — LaraMart">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">Onaylı Satıcı</span>
                <h1 class="mt-2 text-2xl font-extrabold text-slate-900">{{ $seller->store_name }} — Satıcı Paneli</h1>
                <p class="text-sm text-slate-600">Vergi No: {{ $seller->tax_number }} • IBAN: <span class="font-mono">{{ $seller->iban }}</span></p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('stores.show', $seller->slug) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                    Mağazamı Gör
                </a>
                <a href="{{ route('seller.orders.index') }}" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-700 transition">
                    Siparişler &amp; Kargo →
                </a>
                <a href="{{ route('seller.returns.index') }}" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2.5 text-xs font-bold text-amber-800 hover:bg-amber-100 transition">
                    İade Talepleri ({{ $pendingReturnsCount ?? 0 }})
                </a>
                <a href="{{ route('seller.products.index') }}" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-indigo-700 transition">
                    Ürünlerimi Yönet →
                </a>
            </div>
        </div>

        {{-- Finansal Özet Kartları (Ciro, Komisyon Kesintisi, Net Kazanç) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="rounded-2xl border border-indigo-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Toplam Brüt Ciro</p>
                <p class="mt-2 text-2xl font-extrabold text-indigo-700" data-test="seller-gross-revenue">
                    {{ number_format((float) $earnings['gross_revenue'], 2, ',', '.') }} TL
                </p>
                <p class="mt-1 text-xs text-slate-500">{{ $earnings['paid_sub_orders_count'] }} ödenmiş alt sipariş</p>
            </div>

            <div class="rounded-2xl border border-amber-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Komisyon Kesintisi</p>
                <p class="mt-2 text-2xl font-extrabold text-amber-700" data-test="seller-commission">
                    -{{ number_format((float) $earnings['total_commission'], 2, ',', '.') }} TL
                </p>
                <p class="mt-1 text-xs text-slate-500">Kategori / mağaza oranına göre</p>
            </div>

            <div class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Net Kazanç</p>
                <p class="mt-2 text-2xl font-extrabold text-emerald-700" data-test="seller-net-earnings">
                    {{ number_format((float) $earnings['net_earnings'], 2, ',', '.') }} TL
                </p>
                <p class="mt-1 text-xs text-slate-500">Brüt Ciro − Komisyon</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Operasyon Özeti</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $seller->products_count }} Ürün</p>
                <p class="mt-1 text-xs text-slate-500">
                    Bekleyen Sipariş: <strong>{{ $pendingOrdersCount ?? 0 }}</strong> • İade: <strong>{{ $pendingReturnsCount ?? 0 }}</strong>
                </p>
            </div>
        </div>

        {{-- Aylık Hakediş Listesi --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-200 bg-slate-50 px-5 py-3.5 flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-slate-900">Aylık Hakediş Listesi</h2>
                <span class="text-xs text-slate-500">Dönem bazlı brüt, komisyon ve net kazanç dağılımı</span>
            </div>

            @if ($earnings['monthly_payouts']->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Dönem</th>
                                <th class="px-5 py-3 text-right">Brüt Satış</th>
                                <th class="px-5 py-3 text-right">Komisyon</th>
                                <th class="px-5 py-3 text-right">Net Hakediş</th>
                                <th class="px-5 py-3">Ödeme Durumu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($earnings['monthly_payouts'] as $row)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3.5 font-mono font-bold text-slate-900">{{ $row['period'] }}</td>
                                    <td class="px-5 py-3.5 text-right font-semibold text-slate-800">{{ number_format((float) $row['gross'], 2, ',', '.') }} TL</td>
                                    <td class="px-5 py-3.5 text-right font-semibold text-amber-700">-{{ number_format((float) $row['commission'], 2, ',', '.') }} TL</td>
                                    <td class="px-5 py-3.5 text-right font-extrabold text-emerald-700">{{ number_format((float) $row['net'], 2, ',', '.') }} TL</td>
                                    <td class="px-5 py-3.5">
                                        @if ($row['is_paid'])
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                                Ödendi ({{ $row['paid_at'] }})
                                            </span>
                                        @else
                                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                                                Dönem Açık / Beklemede
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="p-6 text-sm text-slate-500">Henüz aylık hakediş döneminiz oluşmadı.</p>
            @endif
        </div>
    </section>
</x-layouts.storefront>
