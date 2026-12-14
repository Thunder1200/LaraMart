<?php

use App\Enums\SubOrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Models\SellerPayout;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\SellerApplicationDecidedNotification;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('seller', 'web');
    Role::findOrCreate('customer', 'web');
});

test('admin dashboard total revenue matches database paid orders sum exactly and excludes unpaid orders', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $customer = User::factory()->create();
    $seller = Seller::factory()->create(['status' => 'approved']);
    $category = Category::factory()->create(['commission_rate' => 8.00]);
    $product = Product::factory()->create(['seller_id' => $seller->id, 'category_id' => $category->id, 'name' => 'En Çok Satan Kulaklık']);
    $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price' => 500.00]);

    $paid1 = Order::factory()->create(['user_id' => $customer->id, 'total' => 1250.50, 'payment_status' => 'paid']);
    $paid2 = Order::factory()->create(['user_id' => $customer->id, 'total' => 749.50, 'payment_status' => 'paid']);
    Order::factory()->create(['user_id' => $customer->id, 'total' => 9999.00, 'payment_status' => 'failed']);
    Order::factory()->create(['user_id' => $customer->id, 'total' => 5000.00, 'payment_status' => 'pending']);

    $sub = SubOrder::factory()->create([
        'order_id' => $paid1->id,
        'seller_id' => $seller->id,
        'status' => SubOrderStatus::Delivered,
        'subtotal' => 1000.00,
        'commission_amount' => 80.00,
    ]);
    OrderItem::factory()->create([
        'sub_order_id' => $sub->id,
        'variant_id' => $variant->id,
        'product_name' => $product->name,
        'price' => 500.00,
        'quantity' => 2,
    ]);

    $expectedPaidSum = round((float) Order::where('payment_status', 'paid')->sum('total'), 2);
    expect($expectedPaidSum)->toBe(2000.00);

    $response = $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('2.000,00 TL')
        ->assertSee('En Çok Satan Kulaklık')
        ->assertSee('Son 30 Günün Satış Grafiği');

    expect($response->viewData('stats')['total_revenue'])->toBe($expectedPaidSum);
    expect($response->viewData('salesSeries'))->toHaveCount(30);
    expect($response->viewData('topProducts')->first()['product_name'])->toBe('En Çok Satan Kulaklık');
});

test('admin can approve or reject seller applications and sends queued email notification', function () {
    Notification::fake();

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $applicant = User::factory()->create();
    $applicant->assignRole('customer');
    $seller = Seller::factory()->create([
        'user_id' => $applicant->id,
        'store_name' => 'Anadolu Teknoloji',
        'status' => 'pending',
    ]);

    // Onaylanmadan önce satıcı paneline giremez
    $this->actingAs($applicant)->get(route('seller.dashboard'))->assertForbidden();

    // Admin onaylar
    $this->actingAs($admin)
        ->patch(route('admin.sellers.decide', $seller), ['decision' => 'approved'])
        ->assertSessionHas('status');

    expect($seller->refresh()->status)->toBe('approved');
    expect($applicant->refresh()->hasRole('seller'))->toBeTrue();
    Notification::assertSentTo($applicant, SellerApplicationDecidedNotification::class);

    // Artık satıcı paneline girebilir
    $this->actingAs($applicant)->get(route('seller.dashboard'))->assertOk();
});

test('seller dashboard accurately reports gross revenue, commission deduction, net earnings and monthly payouts', function () {
    $sellerUser = User::factory()->create();
    $sellerUser->assignRole('seller');
    $seller = Seller::factory()->create(['user_id' => $sellerUser->id, 'status' => 'approved']);

    $customer = User::factory()->create();
    $paidOrder = Order::factory()->create(['user_id' => $customer->id, 'payment_status' => 'paid', 'total' => 2000.00]);
    SubOrder::factory()->create([
        'order_id' => $paidOrder->id,
        'seller_id' => $seller->id,
        'status' => SubOrderStatus::Delivered,
        'subtotal' => 2000.00,
        'commission_amount' => 300.00,
    ]);

    // İptal edilmiş alt sipariş satıcı kazancına eklenmemeli
    SubOrder::factory()->create([
        'order_id' => $paidOrder->id,
        'seller_id' => $seller->id,
        'status' => SubOrderStatus::Cancelled,
        'subtotal' => 500.00,
        'commission_amount' => 50.00,
    ]);

    SellerPayout::create([
        'seller_id' => $seller->id,
        'period' => '2026-10',
        'gross' => 1000.00,
        'commission' => 100.00,
        'net' => 900.00,
        'paid_at' => now()->subMonth(),
    ]);

    $response = $this->actingAs($sellerUser)
        ->get(route('seller.dashboard'))
        ->assertOk()
        ->assertSee('2.000,00 TL')
        ->assertSee('-300,00 TL')
        ->assertSee('1.700,00 TL')
        ->assertSee('2026-10');

    $earnings = $response->viewData('earnings');
    expect($earnings['gross_revenue'])->toBe(2000.00);
    expect($earnings['total_commission'])->toBe(300.00);
    expect($earnings['net_earnings'])->toBe(1700.00);
});

test('admin can export orders as Excel-compatible UTF-8 CSV and access all 9 admin resources', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $customer = User::factory()->create(['name' => 'Ömer Şahin']);
    $customer->assignRole('customer');

    $order = Order::factory()->create([
        'user_id' => $customer->id,
        'order_number' => 'LM-CSV-0001',
        'total' => 850.00,
        'payment_status' => 'paid',
    ]);
    SubOrder::factory()->create([
        'order_id' => $order->id,
        'subtotal' => 850.00,
        'commission_amount' => 85.00,
    ]);

    $csvResponse = $this->actingAs($admin)
        ->get(route('admin.orders.export'))
        ->assertOk();

    expect((string) $csvResponse->headers->get('content-type'))->toContain('text/csv');
    $content = $csvResponse->streamedContent();
    expect($content)->toStartWith("\xEF\xBB\xBF");
    expect($content)->toContain('LM-CSV-0001');
    expect($content)->toContain('Ömer Şahin');

    // Tüm 9 admin yönetim ekranı admin için 200, müşteri için 403 dönmeli
    $adminRoutes = [
        'admin.dashboard',
        'admin.users.index',
        'admin.sellers.index',
        'admin.categories.index',
        'admin.brands.index',
        'admin.products.index',
        'admin.orders.index',
        'admin.coupons.index',
        'admin.banners.index',
        'admin.reviews.index',
    ];

    foreach ($adminRoutes as $routeName) {
        $this->actingAs($admin)->get(route($routeName))->assertOk();
        $this->actingAs($customer)->get(route($routeName))->assertForbidden();
    }
});
