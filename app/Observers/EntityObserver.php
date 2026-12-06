<?php

namespace App\Observers;

use App\Models\Entity;
use Database\Seeders\ChartOfAccountSeeder;
use Database\Seeders\FundSeeder;

class EntityObserver
{
    /**
     * Handle the Entity "created" event by provisioning default COA and ISAK 335 funds.
     */
    public function created(Entity $entity): void
    {
        ChartOfAccountSeeder::seedForEntity($entity);
        FundSeeder::seedForEntity($entity);
    }
}
