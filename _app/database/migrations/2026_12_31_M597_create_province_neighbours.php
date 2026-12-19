<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Which provinces share a land border (spec 111, ADR-0855): the "Yakın İller" list of a province page is read from it. A pair is stored
 * once, the smaller id first, so the two provinces can never disagree about being neighbours. The pairs come from
 * `database/seeders/data/tr_province_neighbours.json`; a fresh install, which has no provinces yet, gets them from GeographySeeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('province_neighbours', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('province_id');
            $table->unsignedBigInteger('neighbour_province_id');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['province_id', 'neighbour_province_id'], 'uq_province_neighbours_pair');
            $table->index('neighbour_province_id', 'ix_province_neighbours_neighbour');
            $table->foreign('province_id', 'fk_province_neighbours_province')->references('id')->on('provinces')->restrictOnDelete();
            $table->foreign('neighbour_province_id', 'fk_province_neighbours_neighbour')->references('id')->on('provinces')->restrictOnDelete();
        }, [
            'ck_province_neighbours_order' => 'province_id < neighbour_province_id',
        ]);

        $ids = DB::table('provinces')->where('country_code', 'TR')->pluck('id', 'official_code');
        /** @var array{pairs: list<array{0: string, 1: string}>} $data */
        $data = json_decode((string) file_get_contents(database_path('seeders/data/tr_province_neighbours.json')), true, 512, JSON_THROW_ON_ERROR);
        $now = now();
        $rows = [];

        foreach ($data['pairs'] as [$first, $second]) {
            if ($ids->has($first) && $ids->has($second)) {
                $pair = [(int) $ids[$first], (int) $ids[$second]];
                $rows[] = ['province_id' => min($pair), 'neighbour_province_id' => max($pair), 'created_at' => $now, 'updated_at' => $now];
            }
        }

        if ($rows !== []) {
            DB::table('province_neighbours')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('province_neighbours');
    }
};
