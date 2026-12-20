<?php

return [
    'model' => 'post',
    'plural' => 'posts',
    'navigation_group' => 'Blog',
    'title' => 'Title',
    'slug' => 'Address (slug)',
    'slug_help' => 'Last part of the post address. Use lowercase letters, numbers and hyphens.',
    'excerpt' => 'Excerpt',
    'excerpt_help' => 'Shown in the blog listing.',
    'content' => 'Content',
    'tags' => 'Tags',
    'status' => 'Status',
    'published_at' => 'Publication date',
    'published_at_help' => 'With a future date, the post is scheduled and appears on the site at that moment.',
    'meta_description' => 'Search engine description',
    'meta_description_help' => 'Up to 160 characters. If left blank, the excerpt is used.',
    'sections' => [
        'content' => 'Content',
        'publication' => 'Publication',
        'seo' => 'SEO',
    ],
    'preview' => 'Preview',
    'preview_banner' => 'Preview: this post may not be published.',
    'updated_at' => 'Updated at',
];
