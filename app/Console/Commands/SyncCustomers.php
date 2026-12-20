<?php

namespace App\Console\Commands;

use App\Services\Customers;
use Illuminate\Console\Command;

/** Recounts the customers table from all Etsy and site orders (also runs nightly). */
class SyncCustomers extends Command
{
    protected $signature = 'customers:sync';

    protected $description = 'Link every order to its buyer and recount buyer totals';

    public function handle(Customers $customers): int
    {
        $result = $customers->rebuild();
        $this->info("Customers: {$result['customers']}, with orders: {$result['with_orders']}.");

        return self::SUCCESS;
    }
}
