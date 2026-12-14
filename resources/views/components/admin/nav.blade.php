@php
    $items = [
        ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'match' => 'admin.dashboard'],
        ['route' => 'admin.sellers.index', 'label' => 'Satıcılar', 'match' => 'admin.sellers.*'],
        ['route' => 'admin.orders.index', 'label' => 'Siparişler & CSV', 'match' => 'admin.orders.*'],
        ['route' => 'admin.categories.index', 'label' => 'Kategoriler', 'match' => 'admin.categories.*'],
        ['route' => 'admin.brands.index', 'label' => 'Markalar', 'match' => 'admin.brands.*'],
        ['route' => 'admin.products.index', 'label' => 'Ürünler', 'match' => 'admin.products.*'],
        ['route' => 'admin.coupons.index', 'label' => 'Kuponlar', 'match' => 'admin.coupons.*'],
        ['route' => 'admin.banners.index', 'label' => 'Bannerlar', 'match' => 'admin.banners.*'],
        ['route' => 'admin.users.index', 'label' => 'Kullanıcılar', 'match' => 'admin.users.*'],
        ['route' => 'admin.reviews.index', 'label' => 'Yorumlar', 'match' => 'admin.reviews.*'],
    ];
@endphp

<nav aria-label="Admin Paneli Menüsü" class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-4">
    @foreach ($items as $item)
        @php $active = request()->routeIs($item['match']); @endphp
        <a
            href="{{ route($item['route']) }}"
            class="rounded-lg px-3.5 py-2 text-xs font-bold transition {{ $active ? 'bg-indigo-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-700 hover:border-indigo-300 hover:text-indigo-700' }}"
        >
            {{ $item['label'] }}
        </a>
    @endforeach
</nav>
