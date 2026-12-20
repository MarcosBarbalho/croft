{{-- Capa do projeto em WebP, ou o bloco neutro enquanto o projeto não tem capa. --}}
@props(['project', 'sizes' => '100vw', 'eager' => false])

@if ($cover = $project->coverImage())
    <x-section-image {{ $attributes }} :image="$cover" :sizes="$sizes" :eager="$eager" />
@else
    <span {{ $attributes->class('media-placeholder') }} aria-hidden="true"></span>
@endif
