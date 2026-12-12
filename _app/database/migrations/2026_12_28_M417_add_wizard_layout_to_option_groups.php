<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How an option group looks in the product wizard, set in the panel: the columns and picture shape of its card grid (card display mode) and whether
 * it shares the step of the group before it. Replaces `wizard.card_columns` and `wizard.shared_steps` of config/wizard.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('option_groups', function (Blueprint $table): void {
            $table->unsignedTinyInteger('card_columns')->default(3);
            $table->string('card_image_ratio', 20)->default('square');
            $table->boolean('shares_step_with_previous')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('option_groups', function (Blueprint $table): void {
            $table->dropColumn(['card_columns', 'card_image_ratio', 'shares_step_with_previous']);
        });
    }
};
