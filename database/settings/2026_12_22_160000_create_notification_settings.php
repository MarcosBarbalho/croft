<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('notifications.emails', []);
        $this->migrator->add('notifications.telegram_enabled', false);
        $this->migrator->addEncrypted('notifications.telegram_token', null);
        $this->migrator->add('notifications.telegram_chat_id', null);
    }

    public function down(): void
    {
        $this->migrator->delete('notifications.emails');
        $this->migrator->delete('notifications.telegram_enabled');
        $this->migrator->delete('notifications.telegram_token');
        $this->migrator->delete('notifications.telegram_chat_id');
    }
};
