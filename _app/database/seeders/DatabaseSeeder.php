<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Model events stay on: public identifiers are filled by them (DBC-19).
     */
    public function run(): void
    {
        $this->call(ReferenceDataSeeder::class);

        // Sample data is never seeded in production or staging (TDA-02, SED-02); there `db:seed` stops after the reference data instead of failing half-way.
        // The release leaves the Demo folder out (HYG-09), so a server outside production without it keeps the reference data only.
        if (class_exists(Demo\CatalogDemoSeeder::class) && ! app()->environment(config()->array('ops.demo_guarded_environments'))) {
            $this->call(Demo\CatalogDemoSeeder::class);
            $this->call(Demo\VatDemoSeeder::class);
            $this->call(Demo\DemoUserSeeder::class);
            $this->call(Demo\AdminScreensDemoSeeder::class);
        }
    }
}
