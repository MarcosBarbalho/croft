{{-- Título de um card com o ícone que explica a métrica. --}}
@props(['title', 'info'])
<div class="tdash-title">
    <h2>{{ $title }}</h2>
    <x-dashboard.info :title="$title" :info="$info" />
</div>
