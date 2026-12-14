<x-layouts.storefront title="Sayfa Bulunamadı (E404) — LaraMart">
    <section class="max-w-2xl mx-auto px-4 py-16">
        <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm space-y-5">
            <span class="inline-block rounded-full bg-amber-100 px-3 py-1 text-xs font-extrabold text-amber-800">Hata Kodu: E404</span>
            <h1 class="text-2xl font-extrabold text-slate-900">Aradığınız sayfa veya ürün bulunamadı.</h1>
            <div class="space-y-2 text-sm text-slate-600">
                <p><strong class="text-slate-800">Ne oldu?</strong> Açmaya çalıştığınız adres sistemde mevcut değil veya ürün yayından kaldırılmış olabilir.</p>
                <p><strong class="text-slate-800">Neden oldu?</strong> Bağlantı yanlış yazılmış ya da ilgili kayıt silinmiş olabilir.</p>
                <p><strong class="text-slate-800">Şimdi ne yapmalısınız?</strong> Ana sayfaya dönüp arama kutusundan ürünü tekrar arayabilirsiniz.</p>
            </div>
            <div class="flex flex-wrap gap-3 pt-2">
                <a href="{{ route('home') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 transition">Ana Sayfaya Dön</a>
                <a href="{{ route('search') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">Tüm Ürünlere Göz At</a>
            </div>
        </div>
    </section>
</x-layouts.storefront>
