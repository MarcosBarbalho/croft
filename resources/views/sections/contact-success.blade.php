{{-- "{nome}" no título vira o primeiro nome de quem enviou. --}}
@php
    $firstName = $name ? strtok($name, ' ') : null;
    $heading = $firstName
        ? str_replace('{nome}', $firstName, $title)
        : trim(preg_replace('/,?\s*\{nome\}/u', '', $title));
@endphp

<div class="contact-intro">
    <span class="success-badge" aria-hidden="true"><x-heroicon-o-check /></span>
    <h1 class="display-title">{{ $heading }}</h1>
    @if ($text)
        <p class="lead">{{ $text }}</p>
    @endif
</div>

<div class="contact-success">
    @if ($steps !== [])
        <div class="form-card">
            @if ($steps_title)
                <h2 class="contact-success__title">{{ $steps_title }}</h2>
            @endif
            <ol class="next-steps">
                @foreach ($steps as $step)
                    <li class="next-steps__item">
                        <span class="next-steps__number" aria-hidden="true">{{ $loop->iteration }}</span>
                        <span>
                            <strong>{{ $step['title'] ?? '' }}</strong>
                            @if (! empty($step['text']))
                                <span class="next-steps__text">{{ $step['text'] }}</span>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    <div class="link-cards">
        @if (app('App\Settings\LayoutSettings')->projects_enabled)
            <x-link-card :href="route('projects.index')" :eyebrow="$projects_eyebrow" :title="$projects_label" :image="$projects_image" />
        @endif
        @if (app('App\Settings\LayoutSettings')->blog_enabled)
            <x-link-card :href="route('posts.index')" :eyebrow="$blog_eyebrow" :title="$blog_label" :image="$blog_image" />
        @endif
    </div>
</div>
