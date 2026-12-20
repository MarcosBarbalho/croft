@props(['tags'])

@if ($tags->isNotEmpty())
    <ul class="tag-list" aria-label="{{ __('posts.tags') }}">
        @foreach ($tags as $tag)
            <li><a class="tag-list__item" href="{{ route('posts.tag', $tag->slug) }}">{{ $tag->name }}</a></li>
        @endforeach
    </ul>
@endif
