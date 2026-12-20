<?php

return [
    'navigation_group' => 'Pages',
    'preview_banner' => 'Draft preview: the live site has not changed yet.',
    'latest' => 'Latest',
    'carousel' => [
        'label' => 'Highlights',
        'slide' => 'Photo :current of :total',
        'go_to' => 'Go to photo :number',
        'previous' => 'Previous photo',
        'next' => 'Next photo',
        'pause' => 'Pause',
        'play' => 'Play',
    ],
    'section_unavailable' => 'The page linked to this section is turned off (Site → Layout), so it does not show on the site.',

    'names' => [
        'home' => 'Home',
    ],

    'status' => [
        'unpublished_changes' => 'There are saved changes that have not been published yet.',
        'published_at' => 'Published on :date. Saving keeps a draft; the site only changes when you publish.',
        'defaults' => 'Still showing the default content. Saving keeps a draft; the site only changes when you publish.',
    ],

    'actions' => [
        'save' => 'Save draft',
        'preview' => 'Preview',
        'preview_help' => 'Shows the last saved draft.',
        'publish' => 'Publish',
        'publish_confirm' => 'Saves the draft and puts it live. Continue?',
        'discard' => 'Discard draft',
        'discard_confirm' => 'Unpublished changes will be lost and the form goes back to the live content.',
    ],

    'notifications' => [
        'saved' => 'Draft saved.',
        'published' => 'Page published.',
        'discarded' => 'Draft discarded.',
    ],

    'sections' => [
        'home' => [
            'hero' => 'Top carousel',
            'architect' => 'Architect',
            'projects_cta' => 'Call to action before projects',
            'projects' => 'Projects',
            'about_cta' => 'Call to action before About',
            'about' => 'About the studio',
            'blog_cta' => 'Call to action before the blog',
            'blog' => 'Blog',
        ],
    ],

    'fields' => [
        'visible' => 'Show this section on the site',
        'eyebrow' => 'Small text above the title',
        'title' => 'Title',
        'text' => 'Text',
        'intro' => 'Introduction',
        'link_label' => 'Link text',
        'quote' => 'Quote',
        'show_social_links' => 'Show social links',
        'show_social_links_help' => 'The links set in Site → Contact.',
        'photo' => 'Photo',
        'background_image' => 'Background photo',
        'image_help' => 'Recommended size: :size. JPG, PNG or WebP up to 12 MB; the site generates optimized versions.',
        'alt' => 'Photo description',
        'alt_help' => 'For screen readers and search engines.',
        'focus' => 'Area that must not be cropped',
        'focus_help' => 'On screens with another shape the photo is cropped; this area always stays visible.',
        'slides' => 'Photos',
        'slides_help' => 'Up to :max photos. Drag to reorder.',
        'add_slide' => 'Add photo',
        'slide_from_project' => 'Optional. Empty uses the chosen project details.',
        'slide_link_label' => 'Project button text',
        'scroll_label' => 'Scroll hint text',
        'architect_help' => 'Name, registration and photo live in Site → Architect.',
        'project_link' => 'Link to project',
        'project_link_help' => 'Optional. Published projects only.',
    ],

    'focal_points' => [
        'center' => 'Center',
        'top' => 'Top',
        'bottom' => 'Bottom',
        'left' => 'Left',
        'right' => 'Right',
        'top-left' => 'Top left',
        'top-right' => 'Top right',
        'bottom-left' => 'Bottom left',
        'bottom-right' => 'Bottom right',
    ],

    'defaults' => [
        'home' => [
            'hero' => [
                'link_label' => 'See project',
                'scroll_label' => 'Scroll to explore',
            ],
            'architect' => [
                'eyebrow' => 'Lead architect',
                'quote' => 'Every project starts by listening to the people who will live in the space.',
            ],
            'projects_cta' => [
                'eyebrow' => 'New project',
                'title' => 'Have a plot, a renovation or an idea?',
                'text' => 'Tell us what you have in mind.',
            ],
            'projects' => [
                'eyebrow' => 'Portfolio',
                'title' => 'Recent projects',
                'intro' => 'Homes, commercial spaces and interiors, from the first sketch to the finished build.',
                'link_label' => 'See all projects',
            ],
            'about_cta' => [
                'eyebrow' => 'Interiors',
                'title' => 'Want to transform a room in your home?',
            ],
            'about' => [
                'eyebrow' => 'The studio',
                'title' => 'Spaces designed to last and to be lived in.',
                'text' => 'A small studio with attention to every detail.',
                'link_label' => 'Meet the studio',
            ],
            'blog_cta' => [
                'eyebrow' => 'Talk',
                'title' => 'Any questions?',
                'text' => 'Write to us.',
            ],
            'blog' => [
                'eyebrow' => 'Blog',
                'title' => 'Ideas and behind the scenes',
                'link_label' => 'See all posts',
            ],
        ],
    ],
];
