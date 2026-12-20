<section class="manifesto container section-block">
    <p class="manifesto__statement" data-line="left">
        {{ $statement }}
        @if ($statement_muted)
            <span class="text-muted">{{ $statement_muted }}</span>
        @endif
    </p>
    @if ($column_left)
        <p class="manifesto__column">{{ $column_left }}</p>
    @endif
    @if ($column_right)
        <p class="manifesto__column">{{ $column_right }}</p>
    @endif
</section>
