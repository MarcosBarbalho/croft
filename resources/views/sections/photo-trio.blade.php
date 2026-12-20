<section class="container section-block">
    <h2 class="heading-lg photo-trio__title">{{ $title }}</h2>
    <div class="photo-trio" data-line="left">
        @foreach ($photos as $photo)
            @if ($photo)
                <x-section-image class="photo-trio__image" :image="$photo" sizes="(width >= 48rem) 40vw, 100vw" />
            @else
                <div class="photo-trio__image media-placeholder" aria-hidden="true"></div>
            @endif
        @endforeach
    </div>
</section>
