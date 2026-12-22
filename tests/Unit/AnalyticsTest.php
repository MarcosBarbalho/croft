<?php

use App\Enums\DeviceType;
use App\Enums\TrafficSource;
use App\Support\Analytics\TrafficClassifier;
use App\Support\Analytics\UserAgent;

it('classifies where a visit came from', function (?string $referrer, array $utm, TrafficSource $expected): void {
    expect(TrafficClassifier::classify($referrer, 'croft.test', ...$utm))->toBe($expected);
})->with([
    'direct' => [null, [], TrafficSource::Direct],
    'own site' => ['www.croft.test', [], TrafficSource::Internal],
    'google abroad' => ['google.com.br', [], TrafficSource::Search],
    'instagram link' => ['l.instagram.com', [], TrafficSource::Social],
    'instagram bio, no referrer' => [null, ['instagram', 'bio'], TrafficSource::Social],
    'whatsapp, only utm_source' => [null, ['whatsapp'], TrafficSource::Social],
    'paid campaign' => ['google.com', ['google', 'cpc', 'casa-nova'], TrafficSource::Campaign],
    'email signature' => [null, ['assinatura-email', 'email'], TrafficSource::Email],
    'webmail' => ['mail.google.com', [], TrafficSource::Email],
    'magazine' => ['archdaily.com.br', [], TrafficSource::Referral],
    'not google' => ['notgoogle.com', [], TrafficSource::Referral],
]);

it('reads the device, browser and system and spots bots', function (string $agent, bool $bot, DeviceType $device, ?string $browser, ?string $os): void {
    expect(UserAgent::parse($agent))
        ->isBot->toBe($bot)
        ->device->toBe($device)
        ->browser->toBe($browser)
        ->os->toBe($os);
})->with([
    ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36 Edg/126.0', false, DeviceType::Desktop, 'Edge', 'Windows'],
    ['Mozilla/5.0 (Linux; Android 14; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/25.0 Chrome/121.0 Mobile Safari/537.36', false, DeviceType::Mobile, 'Samsung Internet', 'Android'],
    ['Mozilla/5.0 (iPad; CPU OS 17_4 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Mobile/15E148 Safari/604.1', false, DeviceType::Tablet, 'Safari', 'iOS'],
    ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_4 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Instagram 330.0', false, DeviceType::Mobile, 'Instagram', 'iOS'],
    ['Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)', true, DeviceType::Desktop, null, null],
    ['', true, DeviceType::Desktop, null, null],
]);
