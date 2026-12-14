<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $paymentStatus = (string) $request->query('odeme', '');

        $query = Order::query()
            ->with(['user', 'coupon', 'subOrders.seller'])
            ->latest('id');

        if (in_array($paymentStatus, ['paid', 'pending', 'failed'], true)) {
            $query->where('payment_status', $paymentStatus);
        }

        return view('admin.orders.index', [
            'orders' => $query->paginate(20)->withQueryString(),
            'paymentStatus' => $paymentStatus,
            'paidTotal' => round((float) Order::query()->where('payment_status', 'paid')->sum('total'), 2),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $paymentStatus = (string) $request->query('odeme', '');

        $query = Order::query()
            ->with(['user', 'subOrders.seller'])
            ->latest('id');

        if (in_array($paymentStatus, ['paid', 'pending', 'failed'], true)) {
            $query->where('payment_status', $paymentStatus);
        }

        $filename = 'laramart-siparisler-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // Excel UTF-8 BOM (Türkçe karakterlerin bozulmaması için)
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Sipariş No',
                'Tarih',
                'Müşteri Adı',
                'Müşteri E-posta',
                'Ödeme Durumu',
                'Satıcılar',
                'Alt Sipariş Sayısı',
                'Ara Toplam (TL)',
                'İndirim (TL)',
                'Kargo (TL)',
                'Genel Toplam (TL)',
                'Toplam Komisyon (TL)',
            ], ';');

            $query->chunk(200, function ($orders) use ($out): void {
                foreach ($orders as $order) {
                    $sellers = $order->subOrders
                        ->map(fn ($sub): string => $sub->seller->store_name)
                        ->filter()
                        ->unique()
                        ->implode(', ');

                    $commission = round((float) $order->subOrders->sum('commission_amount'), 2);

                    fputcsv($out, [
                        $order->order_number,
                        $order->created_at->format('d.m.Y H:i'),
                        $order->user->name,
                        $order->user->email,
                        $order->payment_status,
                        $sellers,
                        $order->subOrders->count(),
                        number_format((float) $order->subtotal, 2, ',', ''),
                        number_format((float) $order->discount, 2, ',', ''),
                        number_format((float) $order->shipping, 2, ',', ''),
                        number_format((float) $order->total, 2, ',', ''),
                        number_format($commission, 2, ',', ''),
                    ], ';');
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
