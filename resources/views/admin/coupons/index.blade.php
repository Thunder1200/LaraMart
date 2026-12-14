<x-layouts.storefront title="Kupon Yönetimi — Admin Paneli">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">İndirim Kuponları</h1>
            <p class="text-sm text-slate-600">Yüzde veya sabit tutar indirim kuponları tanımlayın.</p>
        </div>

        <x-admin.nav />

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('admin.coupons.store') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700">Kupon Kodu</label>
                <input type="text" name="code" required placeholder="YAZ20" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase font-mono">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700">Tür</label>
                <select name="type" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="percentage">Yüzde (%)</option>
                    <option value="fixed">Sabit Tutar (TL)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700">Değer</label>
                <input type="number" step="0.01" min="0.01" name="value" required placeholder="15" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700">Min. Sepet (TL)</label>
                <input type="number" step="0.01" min="0" name="min_total" value="100" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700">Başlangıç</label>
                <input type="date" name="starts_at" required value="{{ now()->format('Y-m-d') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700">Bitiş</label>
                <input type="date" name="ends_at" required value="{{ now()->addDays(30)->format('Y-m-d') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700">Kullanım Limiti</label>
                <input type="number" min="1" name="usage_limit" value="100" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-indigo-700 cursor-pointer">
                + Kupon Oluştur
            </button>
        </form>

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5">Kod</th>
                        <th class="px-4 py-3.5">İndirim</th>
                        <th class="px-4 py-3.5">Min. Sepet</th>
                        <th class="px-4 py-3.5">Kullanım</th>
                        <th class="px-4 py-3.5">Geçerlilik</th>
                        <th class="px-4 py-3.5 text-right">İşlem</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($coupons as $coupon)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3.5 font-mono font-extrabold text-indigo-700">{{ $coupon->code }}</td>
                            <td class="px-4 py-3.5 font-bold">{{ $coupon->type === 'percentage' ? '%' . (float) $coupon->value : number_format((float) $coupon->value, 2, ',', '.') . ' TL' }}</td>
                            <td class="px-4 py-3.5 text-xs">{{ number_format((float) $coupon->min_total, 2, ',', '.') }} TL</td>
                            <td class="px-4 py-3.5 text-xs">{{ $coupon->used_count }} / {{ $coupon->usage_limit ?? '∞' }}</td>
                            <td class="px-4 py-3.5 text-xs text-slate-500">{{ $coupon->starts_at?->format('d.m.Y') }} – {{ $coupon->ends_at?->format('d.m.Y') }}</td>
                            <td class="px-4 py-3.5 text-right">
                                <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Sil</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.storefront>
