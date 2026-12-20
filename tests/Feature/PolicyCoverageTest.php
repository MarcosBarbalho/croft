<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;

it('has a policy for every model', function (): void {
    $models = collect(File::allFiles(app_path('Models')))
        ->map(fn (SplFileInfo $file): string => 'App\\Models\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname()))
        ->filter(fn (string $class): bool => is_subclass_of($class, Model::class));

    expect($models)->not->toBeEmpty();

    $models->each(fn (string $model) => expect(Gate::getPolicyFor($model))->not->toBeNull("{$model} has no policy"));
});
