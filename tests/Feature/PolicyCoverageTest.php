<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;

it('has a policy for every model', function (): void {
    $models = collect(File::allFiles(app_path('Models')))
        ->map(fn (SplFileInfo $file): string => 'App\\Models\\'.$file->getBasename('.php'));

    expect($models)->not->toBeEmpty();

    $models->each(fn (string $model) => expect(Gate::getPolicyFor($model))->not->toBeNull("{$model} has no policy"));
});
