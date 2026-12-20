{{-- Prévia aproximada do site com as cores escolhidas (antes de salvar). --}}
@php
    $style = collect($variables)->map(fn ($value, $name) => "{$name}: {$value}")->implode('; ');
@endphp

<div class="theme-preview" style="{{ $style }}">
    <style>
        .theme-preview { border-radius: 12px; overflow: hidden; border: 1px solid var(--color-border); background: var(--color-bg); color: var(--color-text); font-family: 'Inter Tight', ui-sans-serif, system-ui, sans-serif; }
        .theme-preview__bar { display: flex; align-items: center; justify-content: space-between; padding: 14px 18px; border-bottom: 1px solid var(--color-border); font-weight: 700; }
        .theme-preview__nav { display: flex; gap: 14px; align-items: center; font-size: 12px; font-weight: 500; color: var(--color-text-muted); }
        .theme-preview__pill { padding: 6px 14px; border-radius: 999px; border: 1px solid var(--color-accent); color: var(--color-accent); }
        .theme-preview__hero { padding: 28px 18px; display: grid; gap: 10px; }
        .theme-preview__eyebrow { font-size: 11px; letter-spacing: .14em; text-transform: uppercase; color: var(--color-accent); }
        .theme-preview__title { font-size: 26px; line-height: 1.05; font-weight: 600; letter-spacing: -.03em; max-width: 18ch; }
        .theme-preview__muted { font-size: 13px; color: var(--color-text-muted); }
        .theme-preview__button { justify-self: start; padding: 9px 18px; border-radius: 999px; background: var(--color-accent); color: var(--color-accent-contrast); font-size: 13px; font-weight: 600; }
        .theme-preview__cards { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 0 18px 22px; }
        .theme-preview__card { border: 1px solid var(--color-border); border-radius: 12px; background: var(--color-surface); overflow: hidden; }
        .theme-preview__media { height: 64px; background: var(--color-placeholder); }
        .theme-preview__card-body { padding: 10px 12px; display: grid; gap: 4px; }
        .theme-preview__tag { justify-self: start; padding: 2px 8px; border-radius: 999px; background: var(--color-accent-soft); color: var(--color-accent); font-size: 10px; }
    </style>

    <div class="theme-preview__bar">
        <span>{{ $siteName ?: '—' }}</span>
        <span class="theme-preview__nav">
            <span>{{ __('site.nav.projects') }}</span>
            <span>{{ __('site.nav.blog') }}</span>
            <span class="theme-preview__pill">{{ __('site.nav.contact') }}</span>
        </span>
    </div>

    <div class="theme-preview__hero">
        <span class="theme-preview__eyebrow">{{ __('settings.appearance.preview_eyebrow') }}</span>
        <span class="theme-preview__title">{{ __('settings.appearance.preview_title') }}</span>
        <span class="theme-preview__muted">{{ __('settings.appearance.preview_text') }}</span>
        <span class="theme-preview__button">{{ __('settings.appearance.preview_button') }}</span>
    </div>

    <div class="theme-preview__cards">
        @foreach ([1, 2] as $card)
            <div class="theme-preview__card">
                <div class="theme-preview__media"></div>
                <div class="theme-preview__card-body">
                    <span class="theme-preview__tag">{{ __('settings.appearance.preview_tag') }}</span>
                    <strong style="font-size: 13px">{{ __('settings.appearance.preview_card') }}</strong>
                    <span class="theme-preview__muted" style="font-size: 11px">{{ __('settings.appearance.preview_meta') }}</span>
                </div>
            </div>
        @endforeach
    </div>
</div>
