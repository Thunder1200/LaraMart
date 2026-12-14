<?php

namespace App\Actions\Sellers;

use App\Models\Seller;
use App\Notifications\SellerApplicationDecidedNotification;
use App\Support\CatalogCache;
use DomainException;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class DecideSellerApplicationAction
{
    public function execute(Seller $seller, string $decision): Seller
    {
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new DomainException('Geçersiz satıcı kararı.');
        }

        $updated = DB::transaction(function () use ($seller, $decision): Seller {
            $seller->loadMissing('user');
            $seller->update(['status' => $decision]);

            $user = $seller->user;
            if ($user !== null) {
                Role::findOrCreate('seller', 'web');
                if ($decision === 'approved') {
                    $user->assignRole('seller');
                } else {
                    $user->removeRole('seller');
                }
            }

            return $seller->refresh();
        });

        CatalogCache::flush();

        if ($updated->user !== null) {
            $updated->user->notify(new SellerApplicationDecidedNotification($updated));
        }

        return $updated;
    }
}
