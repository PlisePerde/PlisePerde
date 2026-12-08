<?php

declare(strict_types=1);

/*
| The home page slider (spec 065 D): the storefront words, the default slides and the editor fields.
*/

return [
    'label' => 'Highlights',
    'controls' => 'Slide controls',
    'default' => [
        'headline' => 'Made to Measure for Every Window',
        'intro_text' => 'Give us the width and the drop; your blind is cut and made to your size.',
    ],
    'admin' => [
        'block' => 'Slider',
        'autoplay' => 'Rotate Automatically',
        'autoplay_help' => 'Waits while a visitor points at it, touches it or pauses it. Does not rotate for visitors who ask for reduced motion.',
        'interval' => 'Time per Slide',
        'seconds' => 's',
        'slides' => 'Slides',
        'slides_help' => 'Up to :max slides. The title of the first visible slide is the page heading. In a title, {marka} is shown as your slogan, or your brand name while there is no slogan.',
        'add' => 'Add Slide',
        'enabled' => 'Show on the Site',
        'eyebrow' => 'Eyebrow',
        'title' => 'Title',
        'text' => 'Text',
        'pictures' => 'Pictures',
        'desktop_image' => 'Desktop Picture',
        'desktop_image_help' => 'Recommended ratio 3:2 (for example 1600 × 1067). Without a picture a gridded background is shown.',
        'mobile_image' => 'Mobile Picture',
        'mobile_image_help' => 'Recommended ratio 1:1 (for example 960 × 960). Left empty, the desktop picture is cropped.',
        'image_alt' => 'Picture Alt Text',
        'image_alt_help' => 'Describe the picture in one sentence in this language; screen readers read it.',
        'buttons' => ['primary' => 'First Button', 'secondary' => 'Second Button'],
        'button_label' => 'Button Text',
        'button_url' => 'Button Link',
        'untitled' => 'New Slide',
        'off_label' => ':title (off)',
        'defaults_help' => 'The slider is added to the top of the chosen language if it has none, the other default sections to the end. Nothing changes on the site until you publish.',
        'upload' => [
            'title' => 'Upload a Picture',
            'file' => 'Picture File',
            'name' => 'Picture Name',
            'name_help' => 'A name that describes the picture (for example living-room-pleated-blind). It becomes the file name. It appears on the site once the smaller copies are made.',
            'duplicate' => 'This picture was already in the library and that record was chosen: :file',
        ],
    ],
];
