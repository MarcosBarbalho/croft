{{-- Home sem título próprio: o <title> fica só com o nome do site. Seções vêm do painel (Páginas → Home). --}}
@inject('appearance', 'App\Settings\AppearanceSettings')

<x-layouts.app :noindex="$isPreview ?? false">
    @if ($isPreview ?? false)
        <p class="preview-banner" role="status">{{ __('pages.preview_banner') }}</p>
    @endif

    <h1 class="visually-hidden">{{ $appearance->site_name }}</h1>

    @foreach ($sections as $section)
        @include($section->view, $section->data)
    @endforeach
</x-layouts.app>
