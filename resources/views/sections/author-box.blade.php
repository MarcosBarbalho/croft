<div class="author-box">
    @if ($photo = $architect->photoImage())
        <x-section-image class="author-box__photo" :image="$photo" sizes="4rem" />
    @else
        <span class="author-box__photo media-placeholder" aria-hidden="true"></span>
    @endif
    <div class="author-box__text">
        @if ($label)
            <span class="author-box__label">{{ $label }}</span>
        @endif
        <span class="author-box__name">{{ $architect->name }}</span>
        @if ($architect->credentials())
            <span class="author-box__credentials">{{ $architect->credentials() }}</span>
        @endif
    </div>
    <x-social-links class="social-links--boxed" :links="$socialLinks" />
</div>
