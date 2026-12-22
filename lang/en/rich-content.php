<?php

return [
    'caption' => 'Caption',
    'image' => [
        'label' => 'Image with caption',
        'description' => 'The image is optimized automatically (WebP, up to 1600 px).',
        'file' => 'Image',
        'alt' => 'Alternative text',
        'alt_help' => 'Describe the image for people who cannot see it.',
        'align' => 'Position',
        'align_help' => 'On the sides, the image sits next to the following paragraph, which wraps around it. On phones it spans the full width.',
        'alignments' => [
            'wide' => 'Wide',
            'column' => 'Column',
            'left' => 'Left',
            'right' => 'Right',
        ],
    ],
    'gallery' => [
        'label' => 'Gallery',
        'description' => 'Photos, videos and before-and-afters, in display order. The site lays them out and shows photos whole, in their original format.',
        'preview' => '{0} Empty gallery|{1} Gallery: 1 item|[2,*] Gallery: :count items',
    ],
    'compare' => [
        'description' => 'Two overlaid photos with a handle to compare. The before photo sets the format.',
    ],
    'project' => [
        'label' => 'Portfolio project',
        'description' => 'Shows a project card with cover and link. If the project is unpublished, the card disappears.',
        'project' => 'Project',
    ],
    'quote' => [
        'label' => 'Pull quote',
        'description' => 'A passage in large type, for emphasis. For a subtle quote, use the quote button in the toolbar.',
        'text' => 'Quote',
        'author' => 'Author',
        'author_help' => 'Optional. E.g. "Lina Bo Bardi".',
    ],
    'embed' => [
        'label' => 'Embedded video or post',
        'description' => 'Paste a YouTube or Vimeo video link, or an Instagram post link.',
        'url' => 'Link',
        'unsupported' => 'Link not accepted. Use a YouTube or Vimeo video link, or an Instagram post link.',
        'play' => 'Play :provider content',
        'title' => 'Embedded :provider content',
    ],
];
