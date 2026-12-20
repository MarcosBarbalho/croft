<?php

namespace Database\Seeders;

use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Post;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Dados de exemplo para o ambiente de desenvolvimento (sem eventos de model,
 * então nada vai para o log de auditoria).
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $tags = Tag::factory(6)->create();

        Post::factory(8)->published()->create()
            ->each(fn (Post $post) => $post->tags()->attach($tags->random(2)));
        Post::factory(2)->draft()->create();
        Post::factory()->scheduled()->create();

        Project::factory(5)->published()->create();
        Project::factory()->published()->featured()->create(['sort_order' => 0]);
        Project::factory()->create();

        $contact = Form::factory()->create();
        FormSubmission::factory(3)->for($contact)->create();
    }
}
