{{--
    Linha da galeria do projeto (App\Support\Projects\GalleryRow). As fotos abrem
    ampliadas (PhotoSwipe, via x-data="gallery" na seção); sem JS, o link abre a foto.
--}}
@props(['row'])

@if ($row->layout === 'compare')
    <div class="gallery-row gallery-row--compare">
        <x-before-after :compare="$row->compare" />
    </div>
@elseif ($row->layout === 'video')
    <div class="gallery-row gallery-row--video">
        @if ($row->video->title !== '' || $row->video->text !== '')
            <div class="gallery-row__text">
                @if ($row->video->title !== '')
                    <h2 class="heading-lg">{{ $row->video->title }}</h2>
                @endif
                @if ($row->video->text !== '')
                    <p class="text-soft">{{ $row->video->text }}</p>
                @endif
            </div>
        @endif
        @include('rich-content.embed', [
            'embed' => $row->video->embed,
            'thumbnailUrl' => $row->video->thumbnailUrl,
            'caption' => $row->video->caption,
            'isPreview' => false,
        ])
    </div>
@else
    <div class="gallery-row gallery-row--{{ $row->layout }}">
        @foreach ($row->photos as $photo)
            <figure class="gallery-photo">
                <a href="{{ $photo->image->src }}" data-gallery-item aria-label="{{ __('site.enlarge_photo') }}">
                    <x-section-image :image="$photo->image" :sizes="$row->layout === 'full' ? '100vw' : '(width >= 64rem) 60vw, 100vw'" />
                    <span class="zoom-badge" aria-hidden="true"><x-heroicon-o-magnifying-glass-plus /></span>
                </a>
                @if ($photo->caption !== '')
                    <figcaption>{{ $photo->caption }}</figcaption>
                @endif
            </figure>
        @endforeach
    </div>
@endif
