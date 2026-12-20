{{-- Contato: textos do painel (Páginas → Contato); o formulário de triagem chega na etapa de triagem. --}}
@inject('layout', 'App\Settings\LayoutSettings')
@inject('contact', 'App\Settings\ContactSettings')

<x-layouts.app :title="$layout->nav_contact" :description="$intro->data['lead'] ?? null">
    <section class="contact-layout container">
        @if ($wasSubmitted)
            @include($success->view, [...$success->data, 'name' => $submittedName])
        @else
            @include($intro->view, $intro->data)

            {{-- Sem formulário escolhido (ou antes da triagem), o espaço convida a escrever por email. --}}
            <div class="form-card form-card--fallback">
                <p class="heading-lg">{{ __('pages.contact.fallback_title') }}</p>
                <p class="text-soft">{{ __('pages.contact.fallback_text') }}</p>
                @if ($contact->email)
                    <a class="button button--large" href="mailto:{{ $contact->email }}">{{ $contact->email }}</a>
                @endif
            </div>
        @endif
    </section>
</x-layouts.app>
