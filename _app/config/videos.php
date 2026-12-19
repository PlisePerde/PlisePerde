<?php

declare(strict_types=1);

/*
 * The video page (spec 110): which links are read as which provider, where each player and cover come from. Nothing of a provider
 * loads with the page: the visitor's press on the cover builds the player, and the cover itself is a picture of the media library
 * (taken from the provider once, when the video is saved).
 */
return [
    /**
     * Placeholders: {id} the video id, {hash} the private-link hash (Vimeo), {url} the address, encoded.
     *
     * @var array<string, array{hosts: list<string>, id: string, embed: string, watch: string, oembed: string|null, cover_hosts: list<string>}>
     */
    'providers' => [
        'youtube' => [
            'hosts' => ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtube-nocookie.com'],
            'id' => '/^[A-Za-z0-9_-]{11}$/D',
            'embed' => 'https://www.youtube-nocookie.com/embed/{id}?autoplay=1&rel=0&playsinline=1',
            'watch' => 'https://www.youtube.com/watch?v={id}',
            'oembed' => 'https://www.youtube.com/oembed?format=json&url={url}',
            'cover_hosts' => ['i.ytimg.com'],
        ],
        'vimeo' => [
            'hosts' => ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'],
            'id' => '/^\d{5,12}$/D',
            'embed' => 'https://player.vimeo.com/video/{id}?autoplay=1&dnt=1&playsinline=1',
            'watch' => 'https://vimeo.com/{id}',
            'oembed' => 'https://vimeo.com/api/oembed.json?url={url}',
            'cover_hosts' => ['i.vimeocdn.com'],
        ],
        'dailymotion' => [
            'hosts' => ['dailymotion.com', 'www.dailymotion.com', 'dai.ly', 'geo.dailymotion.com'],
            'id' => '/^[A-Za-z0-9]{5,12}$/D',
            'embed' => 'https://www.dailymotion.com/embed/video/{id}?autoplay=1&ui-logo=0',
            'watch' => 'https://www.dailymotion.com/video/{id}',
            'oembed' => 'https://www.dailymotion.com/services/oembed?format=json&url={url}',
            'cover_hosts' => ['s1.dmcdn.net', 's2.dmcdn.net', 'static1.dmcdn.net'],
        ],
    ],

    /** The file types a direct video address may end with. */
    'direct_extensions' => ['mp4', 'webm'],

    /** The picture (YouTube) the cover is taken from, best first. */
    'youtube_cover_files' => ['maxresdefault.jpg', 'hqdefault.jpg'],

    /** Most bytes of a downloaded cover picture and the longest a provider call may take, in seconds. */
    'cover_max_bytes' => 5_242_880,
    'http_timeout' => 8,

    /** The storefront page key and the folder of the covers in the media library. */
    'cover_folder' => 'Video',
];
