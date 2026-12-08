<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A published or retired legal text never changes its words (DBS-03-0245, YSL-10). LegalVersionService already refuses the edit; these
 * triggers refuse it at the database too, so a stray query or a future code path cannot rewrite what a customer accepted. Only
 * `body` and `content_hash` are guarded: the status moves on (published to retired) as before.
 */
return new class extends Migration
{
    private const string TRIGGER = 'legal_document_versions_body_guard';

    private const string MESSAGE = 'A published legal text cannot change its body.';

    public function up(): void
    {
        $this->dropTrigger();

        match (DB::getDriverName()) {
            'sqlite' => DB::unprepared(
                'CREATE TRIGGER '.self::TRIGGER.' BEFORE UPDATE OF body, content_hash ON legal_document_versions '
                ."WHEN OLD.status IN ('published', 'retired') AND (NEW.body <> OLD.body OR NEW.content_hash <> OLD.content_hash) "
                .'BEGIN SELECT RAISE(ABORT, \''.self::MESSAGE.'\'); END'
            ),
            'mysql', 'mariadb' => DB::unprepared(
                'CREATE TRIGGER '.self::TRIGGER.' BEFORE UPDATE ON legal_document_versions FOR EACH ROW '
                ."BEGIN IF OLD.status IN ('published', 'retired') AND (NEW.body <> OLD.body OR NEW.content_hash <> OLD.content_hash) THEN "
                ."SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '".self::MESSAGE."'; END IF; END"
            ),
            default => null,
        };
    }

    public function down(): void
    {
        $this->dropTrigger();
    }

    private function dropTrigger(): void
    {
        if (in_array(DB::getDriverName(), ['sqlite', 'mysql', 'mariadb'], true)) {
            DB::unprepared('DROP TRIGGER IF EXISTS '.self::TRIGGER);
        }
    }
};
