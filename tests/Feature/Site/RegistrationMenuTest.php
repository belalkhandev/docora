<?php

declare(strict_types=1);

/** @return array{trigger: string, links: list<array{0: string, 1: string}>, drawer: list<array{0: string, 1: string}>} */
function registrationMenu(string $html): array
{
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    $xpath = new DOMXPath($dom);

    $text = fn (DOMNode $node): string => trim((string) preg_replace('/\s+/', ' ', $node->textContent));
    $links = fn (string $query): array => array_map(
        fn (DOMElement $link): array => [$link->getAttribute('href'), $text($link)],
        iterator_to_array($xpath->query($query)),
    );

    return [
        'trigger' => $text($xpath->query('//button[@aria-controls="register-menu"]')->item(0)),
        'links' => $links('//*[@id="register-menu"]//a'),
        'drawer' => $links('//div[@role="dialog"]//nav//button[contains(., "Registration") or contains(., "নিবন্ধন")]/following-sibling::div//a'),
    ];
}

it('lists every way to join in the header registration menu', function (): void {
    $menu = registrationMenu($this->withUnencryptedCookie('locale', 'en')->get('/')->assertOk()->getContent());

    $expected = [
        [locale_route('join'), 'Join as a doctor'],
        [locale_route('organizations.apply', ['type' => 'hospital']), 'Join as a hospital'],
        [locale_route('organizations.apply', ['type' => 'clinic']), 'Join as a clinic'],
        [locale_route('organizations.apply', ['type' => 'diagnostic']), 'Join as a diagnostic centre'],
        [locale_route('organizations.apply', ['type' => 'pharma']), 'Join as a pharmaceutical company'],
        [locale_route('organizations.apply', ['type' => 'other']), 'Join as another organization'],
        [url('/patient/login'), 'Join as a patient'],
    ];

    expect($menu['trigger'])->toBe('Registration')
        ->and(array_column($menu['links'], 0))->toBe(array_column($expected, 0));

    foreach ($expected as $index => [, $title]) {
        expect($menu['links'][$index][1])->toStartWith($title);
    }

    // The phone drawer offers the same links in the same order.
    expect(array_column($menu['drawer'], 0))->toBe(array_column($expected, 0));
});

it('shows the registration menu in Bangla', function (): void {
    $menu = registrationMenu($this->withUnencryptedCookie('locale', 'bn')->get('/')->assertOk()->getContent());

    expect($menu['trigger'])->toBe('নিবন্ধন')
        ->and($menu['links'])->toHaveCount(7)
        ->and($menu['links'][0][1])->toStartWith('ডাক্তার হিসেবে যোগ দিন')
        ->and($menu['links'][6][1])->toStartWith('রোগী হিসেবে যোগ দিন');
});
