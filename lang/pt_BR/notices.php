<?php

return [
    'channels' => [
        'email' => 'Email',
        'telegram' => 'Telegram',
    ],
    'statuses' => [
        'pending' => 'Pendente',
        'sent' => 'Enviado',
        'failed' => 'Falhou',
    ],
    'message' => [
        'title' => 'Novo pedido: :type',
        'name' => 'Nome: :name',
        'city' => 'Cidade: :city',
        'open' => 'Abrir no painel',
        'reply' => 'Responder este email escreve direto para quem enviou o pedido.',
    ],
    'errors' => [
        'invalid_token' => 'O token do bot não é válido. Copie de novo no BotFather.',
        'chat_not_found' => 'Conversa não encontrada. Confira o chat ID e envie uma mensagem ao bot antes de testar.',
        'bot_blocked' => 'O bot não pode escrever nessa conversa. Desbloqueie o bot ou adicione-o ao grupo.',
        'not_configured' => 'O canal foi desligado ou está incompleto.',
        'unavailable' => 'O serviço não respondeu. Vamos tentar de novo.',
    ],
];
