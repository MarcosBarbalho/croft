<section class="profile section-block">
    @if ($photo = $architect->photoImage())
        <x-section-image class="profile__photo bleed-left" :image="$photo" sizes="(width >= 64rem) 42vw, 100vw" />
    @else
        <div class="profile__photo bleed-left media-placeholder" aria-hidden="true"></div>
    @endif

    <div class="profile__content" data-line="right">
        {{-- No celular vira um card sobre a foto. --}}
        <div class="profile__card overlap-card">
            @if ($eyebrow)
                <p class="eyebrow">{{ $eyebrow }}</p>
            @endif
            <div>
                <h2 class="heading-xl">{{ $architect->name }}</h2>
                @if ($architect->credentials())
                    <p class="architect__credentials">{{ $architect->credentials() }}</p>
                @endif
            </div>
        </div>
        @foreach ($paragraphs as $paragraph)
            <p class="text-soft">{{ $paragraph }}</p>
        @endforeach

        @if ($timeline !== [])
            @if ($timeline_title)
                <h3 class="profile__timeline-title">{{ $timeline_title }}</h3>
            @endif
            <ol class="timeline">
                @foreach ($timeline as $entry)
                    <li class="timeline__item">
                        <span class="timeline__year">{{ $entry['year'] ?? '' }}</span>
                        <span class="text-soft">{{ $entry['text'] ?? '' }}</span>
                    </li>
                @endforeach
            </ol>
        @endif

        <x-social-links :links="$socialLinks" />
    </div>
</section>
