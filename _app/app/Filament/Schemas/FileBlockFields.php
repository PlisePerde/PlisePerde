<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Services\Content\FileBlocks;
use App\Services\Content\LinkTarget;
use App\Settings\SecuritySettings;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

/**
 * The fields of the block types of FileBlocks, edited in boxes of the content editor.
 */
final class FileBlockFields
{
    /**
     * @return list<Component>
     */
    public static function videoFields(): array
    {
        return [
            TextInput::make('title')->label(__('content_block_fields.title'))->maxLength(255),
            FileUpload::make('file')->label(__('content_block_fields.video_file'))->helperText(__('content_block_fields.video_file_hint'))
                ->disk('public')->directory(FileBlocks::FOLDER)->visibility('public')->acceptedFileTypes(['video/mp4', 'video/webm'])
                ->maxSize(config()->integer('uploads.content_video_max_kilobytes')),
            TextInput::make('url')->label(__('content_block_fields.video_url'))->helperText(__('content_block_fields.video_url_hint'))->url()->maxLength(LinkTarget::MAX_LENGTH)->requiredWithout('file'),
            Textarea::make('description')->label(__('content_block_fields.description'))->rows(2)->maxLength(1000),
        ];
    }

    /**
     * @return list<Component>
     */
    public static function downloadFields(): array
    {
        return [
            TextInput::make('title')->label(__('content_block_fields.title'))->required()->maxLength(255),
            FileUpload::make('file')->label(__('content_block_fields.download_file'))->required()
                ->disk('public')->directory(FileBlocks::FOLDER)->visibility('public')->acceptedFileTypes(['application/pdf'])
                ->maxSize(app(SecuritySettings::class)->uploadFieldLimitKilobytes()),
            Textarea::make('description')->label(__('content_block_fields.description'))->rows(2)->maxLength(1000),
        ];
    }
}
