<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBrandRequest;
use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(): View
    {
        $brands = Brand::query()
            ->withCount('products')
            ->orderBy('name')
            ->get();

        return view('admin.brands.index', [
            'brands' => $brands,
        ]);
    }

    public function store(StoreBrandRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $slug = filled($validated['slug'] ?? null)
            ? Str::slug((string) $validated['slug'])
            : Str::slug((string) $validated['name']);

        Brand::create([
            'name' => (string) $validated['name'],
            'slug' => $slug,
        ]);

        return back()->with('status', 'Marka başarıyla eklendi.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        if ($brand->products()->exists()) {
            return back()->with('error', 'Bu markaya bağlı ürünler bulunduğu için silinemez.');
        }

        $brand->delete();

        return back()->with('status', 'Marka silindi.');
    }
}
