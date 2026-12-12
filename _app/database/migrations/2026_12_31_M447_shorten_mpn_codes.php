<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| The manufacturer part number loses a vowel in the series and a zero in the number: FORTE-PLS-BYZ-001 becomes FRTE-PLS-BYZ-01
| and FERME-HNC-BYZ-001 becomes FRME-HNC-BYZ-01. The colour code in the middle stays whatever the product's colour is.
*/
return new class extends Migration
{
    /** @var array<string, string> */
    private const array SERIES = ['FORTE' => 'FRTE', 'FERME' => 'FRME'];

    public function up(): void
    {
        foreach (self::SERIES as $long => $short) {
            $this->rewrite($long, $short, fn (string $number): string => str_pad((string) (int) $number, 2, '0', STR_PAD_LEFT), 3);
        }
    }

    public function down(): void
    {
        foreach (self::SERIES as $long => $short) {
            $this->rewrite($short, $long, fn (string $number): string => str_pad((string) (int) $number, 3, '0', STR_PAD_LEFT), 2);
        }
    }

    /**
     * @param  callable(string): string  $number
     */
    private function rewrite(string $from, string $to, callable $number, int $digits): void
    {
        DB::table('product_variants')->where('mpn', 'like', $from.'-%')->get(['id', 'mpn'])->each(function (object $row) use ($from, $to, $number, $digits): void {
            if (preg_match('/^'.$from.'-([A-Z]{3})-([A-Z]{3})-(\d{'.$digits.'})$/', (string) $row->mpn, $parts) !== 1) {
                return;
            }

            DB::table('product_variants')->where('id', $row->id)->update(['mpn' => $to.'-'.$parts[1].'-'.$parts[2].'-'.$number($parts[3])]);
        });
    }
};
