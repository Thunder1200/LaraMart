<x-layouts.storefront title="Kullanıcılar — Admin Paneli">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Platform Kullanıcıları</h1>
                <p class="text-sm text-slate-600">Kayıtlı admin, satıcı ve müşteri hesaplarını görüntüleyin.</p>
            </div>
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex items-center gap-2">
                <input type="search" name="q" value="{{ $search }}" placeholder="Ad veya e-posta ara..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700 cursor-pointer">Ara</button>
            </form>
        </div>

        <x-admin.nav />

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5">Kullanıcı</th>
                        <th class="px-4 py-3.5">Roller</th>
                        <th class="px-4 py-3.5">Sipariş / Yorum</th>
                        <th class="px-4 py-3.5">Kayıt Tarihi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $user)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-slate-900">{{ $user->name }}</p>
                                <p class="text-xs font-mono text-slate-500">{{ $user->email }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($user->roles as $role)
                                        <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-bold text-indigo-700">{{ $role->name }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600">
                                {{ $user->orders_count }} sipariş • {{ $user->reviews_count }} yorum
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-500">{{ $user->created_at->format('d.m.Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>{{ $users->links() }}</div>
    </section>
</x-layouts.storefront>
