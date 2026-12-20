<?php

return [
    'model' => 'registro de auditoria',
    'plural' => 'auditoria',
    'created_at' => 'Data',
    'causer' => 'Autor',
    'no_causer' => 'Sistema / visitante',
    'event' => 'Evento',
    'subject' => 'Alvo',
    'ip' => 'IP',
    'attempted_email' => 'Email informado',
    'old' => 'Antes',
    'attributes' => 'Depois',
    'log_name' => 'Tipo',
    'logs' => [
        'auth' => 'Acesso',
        'default' => 'Edições',
    ],
    'events' => [
        'created' => 'Criado',
        'updated' => 'Alterado',
        'deleted' => 'Excluído',
        'login' => 'Login',
        'logout' => 'Logout',
        'login_failed' => 'Login com falha',
        'tags_updated' => 'Tags alteradas',
        'draft_saved' => 'Rascunho salvo',
        'published' => 'Publicado',
        'draft_discarded' => 'Rascunho descartado',
    ],
];
