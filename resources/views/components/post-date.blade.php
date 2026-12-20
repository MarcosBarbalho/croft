@props(['post'])

@if ($post->published_at)
    <time {{ $attributes }} datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->isoFormat('LL') }}</time>
@endif
