<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Support\SeedImages;
use Illuminate\Database\Seeder;

/**
 * Dados de exemplo para o ambiente de desenvolvimento: site preenchido com textos
 * reais (fictícios) e as fotos de database/seeders/images, sorteadas por tipo a cada
 * seed. Nada vai para o log de auditoria. Login: test@example.com / password.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Uma instância só: a contagem de uso das fotos vale para todos os seeders.
        app()->instance(SeedImages::class, new SeedImages);

        activity()->withoutLogs(function (): void {
            User::factory()->owner()->create([
                'name' => 'Rafael Moreira',
                'email' => 'test@example.com',
            ]);

            $this->call([
                SiteSettingsSeeder::class,
                ProjectSeeder::class,
                PostSeeder::class,
                SuggestionSeeder::class,
                PageSeeder::class,
                FormSubmissionSeeder::class,
            ]);
        });
    }
}
