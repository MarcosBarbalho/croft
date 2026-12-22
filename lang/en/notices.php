<?php

return [
    'channels' => [
        'email' => 'Email',
        'telegram' => 'Telegram',
    ],
    'statuses' => [
        'pending' => 'Pending',
        'sent' => 'Sent',
        'failed' => 'Failed',
    ],
    'message' => [
        'title' => 'New request: :type',
        'name' => 'Name: :name',
        'city' => 'City: :city',
        'open' => 'Open in the panel',
        'reply' => 'Replying to this email writes directly to the person who sent the request.',
    ],
    'errors' => [
        'invalid_token' => 'The bot token is not valid. Copy it again from BotFather.',
        'chat_not_found' => 'Chat not found. Check the chat ID and send the bot a message before testing.',
        'bot_blocked' => 'The bot cannot write to this chat. Unblock it or add it to the group.',
        'not_configured' => 'The channel was turned off or is incomplete.',
        'unavailable' => 'The service did not respond. We will try again.',
    ],
];
