<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Actions;

use App\Filament\Schemas\RichTextField;
use App\Models\Post;
use App\Models\User;
use App\Services\Content\AuthorProfiles;
use App\Services\Content\RichText;
use App\Services\Localization\Locales;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Short biographies of the blog authors, one text per language, shown on the author page (ICR-17). It asks for the blog's
 * update permission on the server too.
 */
final class AuthorProfileAction
{
    public static function make(): Action
    {
        return Action::make('authorProfiles')->label(__('content_schedule.author_profiles'))->icon(Heroicon::OutlinedUserCircle)->color('gray')
            ->visible(static fn (): bool => self::allowed())
            ->schema(static fn (): array => [
                Select::make('author_id')->label(__('content_schedule.author'))->required()->live()->searchable()
                    ->options(static fn (): array => app(AuthorProfiles::class)->candidates())
                    ->afterStateUpdated(static function (mixed $state, Set $set): void {
                        $bios = is_numeric($state) ? app(AuthorProfiles::class)->all((int) $state) : [];

                        foreach (app(Locales::class)->codes() as $code) {
                            $set('bio.'.$code, RichText::forEditor($bios[$code] ?? null));
                        }
                    }),
                ...array_map(static fn (string $code, string $name): RichEditor => RichTextField::make('bio.'.$code)->label(__('content_schedule.author_bio').' ('.$name.')')->maxLength(config()->integer('content.author_bio_max_length')), array_keys(app(Locales::class)->names()), app(Locales::class)->names()),
            ])
            ->action(static function (array $data): void {
                abort_unless(self::allowed(), 403);
                $actor = Auth::user();
                $id = (int) $data['author_id'];
                abort_unless($actor instanceof User && array_key_exists($id, app(AuthorProfiles::class)->candidates()), 403);

                app(AuthorProfiles::class)->save(User::query()->findOrFail($id), (array) ($data['bio'] ?? []), $actor);
                Notification::make()->success()->title(__('content_schedule.author_saved'))->send();
            });
    }

    private static function allowed(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('create', Post::class);
    }
}
