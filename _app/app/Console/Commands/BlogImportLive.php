<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\User;
use App\Services\Content\Import\LivePostImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Copies the blog posts of a live site (all languages, search tags, FAQ and cover file) into this site's blog.
 */
#[Signature('blog:import-live {base : Address of the live site, e.g. the site root with its scheme} {--dry-run : Only list what would be imported}')]
#[Description('Import the live site blog posts with their translations and cover images')]
final class BlogImportLive extends Command
{
    public function handle(LivePostImporter $importer): int
    {
        $base = rtrim((string) $this->argument('base'), '/');
        $posts = $importer->discover($base);
        $actor = User::query()->orderBy('id')->firstOrFail();
        $this->components->info(count($posts).' posts found on '.$base.'.');

        foreach ($posts as $addresses) {
            $label = $addresses['tr'] ?? reset($addresses);

            if ($this->option('dry-run') === true) {
                $this->line($label.' ('.implode(',', array_keys($addresses)).')');

                continue;
            }

            try {
                $this->line(($importer->import($addresses, $base, $actor) instanceof Post ? 'imported ' : 'skipped ').$label);
            } catch (Throwable $exception) {
                $this->components->error($label.': '.$exception->getMessage());

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
