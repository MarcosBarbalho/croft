<?php

return [
    'model' => 'audit entry',
    'plural' => 'audit log',
    'created_at' => 'Date',
    'causer' => 'Author',
    'no_causer' => 'System / visitor',
    'event' => 'Event',
    'subject' => 'Subject',
    'ip' => 'IP',
    'attempted_email' => 'Attempted email',
    'old' => 'Before',
    'attributes' => 'After',
    'log_name' => 'Type',
    'logs' => [
        'auth' => 'Access',
        'default' => 'Edits',
    ],
    'events' => [
        'created' => 'Created',
        'updated' => 'Updated',
        'deleted' => 'Deleted',
        'login' => 'Login',
        'logout' => 'Logout',
        'login_failed' => 'Failed login',
        'tags_updated' => 'Tags updated',
        'draft_saved' => 'Draft saved',
        'published' => 'Published',
        'draft_discarded' => 'Draft discarded',
    ],
];
