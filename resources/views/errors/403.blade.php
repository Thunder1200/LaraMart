<x-layouts.storefront title="Yetkisiz Erişim (E403) — LaraMart">
    <section class="max-w-2xl mx-auto px-4 py-16">
        <div class="rounded-2xl border border-rose-200 bg-white p-8 shadow-sm space-y-5">
            <span class="inline-block rounded-full bg-rose-100 px-3 py-1 text-xs font-extrabold text-rose-700">Hata Kodu: E403</span>
            <h1 class="text-2xl font-extrabold text-slate-900">Bu sayfayı görüntüleme yetkiniz bulunmuyor.</h1>
            <div class="space-y-2 text-sm text-slate-600">
                <p><strong class="text-slate-800">Ne oldu?</strong> Erişmeye çalıştığınız sayfa yalnızca yetkili hesaplara (örneğin Yönetici veya ilgili Satıcı) açıktır.</p>
                <p><strong class="text-slate-800">Neden oldu?</strong> Giriş yaptığınız hesabın rolü veya mağaza sahipliği bu işlem için yetkili değil.</p>
                <p><strong class="text-slate-800">Şimdi ne yapmalısınız?</strong> Ana sayfaya dönebilir veya ilgili rol hesabıyla tekrar giriş yapabilirsiniz.</p>
            </div>
            <div class="flex flex-wrap gap-3 pt-2">
                <a href="{{ route('home') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 transition">Ana Sayfaya Dön</a>
                <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">Farklı Hesapla Giriş Yap</a>
            </div>
        </div>
    </section>
</x-layouts.storefront>
