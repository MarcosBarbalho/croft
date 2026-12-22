{{--
    Antes e depois (App\Support\Projects\GalleryCompare). A foto de antes define o
    formato; a de depois aparece inteira por cima (sem recorte). A alça é um campo
    de intervalo (mouse, toque e teclado). Sem JS, as duas fotos ficam lado a lado.
--}}
@props(['compare'])

<figure class="before-after" x-data="beforeAfter" x-bind:class="{ 'is-ready': ready }" x-bind:style="`--position: ${position}%`">
    <div class="before-after__frame">
        <div class="before-after__before">
            <x-section-image :image="$compare->before" sizes="(width >= 64rem) 70vw, 100vw" />
            <span class="before-after__label before-after__label--before">{{ $compare->beforeLabel }}</span>
        </div>
        <div class="before-after__after">
            <x-section-image :image="$compare->after" sizes="(width >= 64rem) 70vw, 100vw" />
            <span class="before-after__label before-after__label--after">{{ $compare->afterLabel }}</span>
        </div>
        <input
            class="before-after__range"
            type="range"
            min="0"
            max="100"
            step="1"
            x-model.number="position"
            aria-label="{{ __('projects.gallery.compare_handle') }}"
            hidden
            x-bind:hidden="false"
        >
        <span class="before-after__handle" aria-hidden="true"><x-heroicon-m-arrows-right-left /></span>
    </div>
    @if ($compare->caption !== '')
        <figcaption>{{ $compare->caption }}</figcaption>
    @endif
</figure>
