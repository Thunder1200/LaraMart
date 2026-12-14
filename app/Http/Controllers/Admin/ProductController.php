<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Products\ToggleProductStatusAction;
use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('durum', '');

        $query = Product::query()
            ->with(['seller', 'category', 'brand', 'variants'])
            ->latest('id');

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        if (in_array($status, ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }

        return view('admin.products.index', [
            'products' => $query->paginate(20)->withQueryString(),
            'search' => $search,
            'statusFilter' => $status,
        ]);
    }

    public function toggleStatus(Product $product, ToggleProductStatusAction $action): RedirectResponse
    {
        $updated = $action->execute($product);

        return back()->with(
            'status',
            $updated->status === 'active'
                ? "\"{$updated->name}\" yayına alındı."
                : "\"{$updated->name}\" pasif duruma alındı."
        );
    }
}
