@if ($items !== [])
    <section class="container section-block">
        <dl class="numbers" data-line="right">
            @foreach ($items as $item)
                <div class="numbers__item">
                    <dt class="numbers__label">{{ $item['label'] ?? '' }}</dt>
                    <dd class="numbers__value">{{ $item['value'] ?? '' }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif
