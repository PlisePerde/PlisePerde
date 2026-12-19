<?php

declare(strict_types=1);

use App\Models\Banner;
use App\Models\Category;
use App\Models\GalleryGroup;
use App\Models\MediaLibraryItem;
use App\Models\Option;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;

/*
 * Upload allow-list (security.md §6). The extension list has no setting key; MIME types are overridable by
 * security.allowed_upload_mimes. SVG is never listed: it is opened only by security.svg_upload_enabled.
 */
return [
    /** @var array<string, list<string>> extension => acceptable real MIME types */
    'extensions' => [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'pdf' => ['application/pdf'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
    ],

    /**
     * Videos the staff may put into the media library (spec 110): extension => acceptable real MIME types. Kept apart from
     * `extensions` above, which also governs what visitors may upload (a visitor never uploads a video here).
     *
     * @var array<string, list<string>>
     */
    'library_video_extensions' => [
        'mp4' => ['video/mp4'],
        'webm' => ['video/webm'],
    ],

    /** Largest library video in kilobytes (the web server's own upload limit applies as well). */
    'library_video_max_kilobytes' => 102400,

    /** The top-level library folder a video lands in when no folder is chosen. */
    'library_video_folder' => 'Video',

    /** The second of the video the cover picture is taken from (cut back to the middle of a shorter video). */
    'library_video_poster_second' => 1,

    /** Longest the ffprobe and ffmpeg calls may run, in seconds. */
    'library_video_tool_timeout' => 60,

    /** Most entries and most expanded bytes an .xlsx package may have before a public upload is refused (OfficeUploadGuard). */
    'office_max_entries' => 2000,

    'office_max_expanded_bytes' => 104_857_600,

    /** Folder on the public disk and the picture types of the brand files in the general settings (logo, mail logo, tab icon); no SVG. */
    'brand_directory' => 'branding',

    'brand_mimes' => ['image/png', 'image/jpeg', 'image/webp', 'image/x-icon', 'image/vnd.microsoft.icon'],

    /** Size limit in kilobytes the admin upload fields apply while `security.upload_max_kilobytes` is empty. */
    'default_max_kilobytes' => 10240,

    /** Most files one media-library upload may carry. */
    'media_library_max_files' => 50,

    /** Most photos a production quality check or an installation task upload may carry. */
    'work_photo_max_files' => 10,

    /**
     * The video of a product (ADR-0797): a YouTube link or a file of the shop's own. Only these hosts are read as YouTube addresses;
     * the player and the cover picture come from the two hosts below, which the storefront Content-Security-Policy lets through.
     */
    'product_video' => [
        'directory' => 'products/videos',
        'mimes' => ['video/mp4', 'video/webm'],
        'link_hosts' => ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtube-nocookie.com'],
        'embed_host' => 'www.youtube-nocookie.com',
        'cover_host' => 'i.ytimg.com',
    ],

    /** Largest video a page block may carry, in kilobytes; the web server's own upload limit applies as well. */
    'content_video_max_kilobytes' => 102400,

    /** Pictures one gallery group may carry (spec 095). */
    'gallery_group_max_files' => 60,

    /** Scene photos one option value may carry for the product gallery. */
    'option_scene_max_files' => 8,

    /** Most files one return evidence upload (damage report, bank receipt) may carry. */
    'return_evidence_max_files' => 3,

    /** Size limit in kilobytes of a price-table import file (CSV or spreadsheet). */
    'price_table_import_max_kilobytes' => 2048,

    /** Time limit of one queued spreadsheet reading (SEC-55); the row limits live with each reader. */
    'parse_timeout_seconds' => 40,

    /** How long a queued reading's outcome waits for the screen that asked for it. */
    'parse_result_ttl_minutes' => 15,

    /** Size limit of a service-request video while `returns.max_video_kilobytes` is empty (IAD-71). */
    'default_max_video_kilobytes' => 51200,

    /** Longest image edge kept after re-encoding, in pixels. */
    'image_max_edge' => 4096,

    'image_quality' => 85,

    /** Most pixels (width x height) an image may have before it is decoded; larger ones are refused (memory exhaustion). */
    'image_max_pixels' => 40_000_000,

    /** Named image conversions (width in pixels), all written as WebP (content-media.md, ICR). */
    'conversions' => [
        'thumbnail' => 160,
        'small' => 480,
        'medium' => 960,
        'large' => 1600,
    ],

    /** The media screen folder the home page slider pictures are uploaded into (spec 091); it is made on the first upload. */
    'slider_library_folder' => 'Slider',

    /** The media folder the certificate documents of option values are stored in, so their address reads /media/certificates/name.pdf. */
    'certificate_folder' => 'certificates',

    /**
     * Pictures that sit in one readable folder on disk instead of a uuid folder (content-media.md, ADR-0731, ADR-0746, ADR-0749):
     * blog covers and product galleries. The stored picture (longest side `max_edge`) is the shown one and keeps the plain file
     * name; only the smaller versions for lists add a suffix. `library_folder` is the folder of the media screen they are filed in.
     */
    'readable_folders' => [
        Category::class => ['collection' => Category::COVER_COLLECTION, 'folder' => 'categories', 'library_folder' => 'Kategoriler', 'max_edge' => 1000, 'conversions' => ['thumbnail' => 160, 'small' => 480]],
        Post::class => ['collection' => Post::COVER_COLLECTION, 'folder' => 'blog', 'library_folder' => 'Blog', 'max_edge' => 1200, 'conversions' => ['thumbnail' => 160, 'small' => 480]],
        Page::class => ['collection' => Page::COVER_COLLECTION, 'folder' => 'comparisons', 'library_folder' => 'Karşılaştırmalar', 'max_edge' => 1200, 'conversions' => ['thumbnail' => 160, 'small' => 480]],
        Product::class => ['collection' => Product::GALLERY_COLLECTION, 'folder' => 'products', 'library_folder' => 'Ürünler', 'max_edge' => 1920, 'conversions' => ['thumbnail' => 160, 'small' => 480]],
        GalleryGroup::class => ['collection' => GalleryGroup::PICTURES_COLLECTION, 'folder' => 'gallery', 'library_folder' => 'Galeri', 'max_edge' => 1600, 'conversions' => ['thumbnail' => 160, 'small' => 480]],
    ],

    /**
     * Where every other file sits, so no address names a uuid folder (ICR-37, ADR-0812): a model maps to one folder, or each of its
     * collections to its own. The versions go to `conversions/` and `responsive/` inside the folder; a name already taken there gets
     * a number. A file of an unmapped model or collection goes to `other_folder`.
     */
    'named_folders' => [
        MediaLibraryItem::class => 'library',
        Banner::class => 'banners',
        Option::class => [
            Option::SWATCH_COLLECTION => 'swatches',
            Option::MEASURE_DRAWING_COLLECTION => 'measure-drawings',
            Option::SCENE_COLLECTION => 'scenes',
        ],
    ],

    'other_folder' => 'files',
];
