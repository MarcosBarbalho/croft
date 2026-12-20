<?php

use App\Support\Theme\Color;

it('normalizes valid colors and rejects anything else', function (?string $input, string $expected): void {
    expect(Color::normalize($input))->toBe($expected);
})->with([
    ['#ABC', '#aabbcc'],
    [' #7AA2C7 ', '#7aa2c7'],
    ['red', '#000000'],
    ['#7aa2c7;} body{display:none', '#000000'],
    [null, '#000000'],
]);

it('computes the WCAG contrast ratio', function (): void {
    expect(Color::contrast('#000000', '#ffffff'))->toEqualWithDelta(21.0, 0.01)
        ->and(Color::contrast('#7aa2c7', '#7aa2c7'))->toEqualWithDelta(1.0, 0.01)
        ->and(Color::contrast('#e6edf3', '#0b0d10'))->toBeGreaterThan(4.5);
});

it('mixes two colors', function (): void {
    expect(Color::mix('#000000', '#ffffff', 0.5))->toBe('#808080')
        ->and(Color::mix('#123456', '#ffffff', 0.0))->toBe('#123456');
});
