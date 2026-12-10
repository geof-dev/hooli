<?php

it('sends every old Estonian address to its English page, for good', function (string $from, string $to) {
    // The progestins guide stands until the pill list is out; HubTest has where its Estonian address leads after that.
    config(['hooli.topics.medicines' => []]);

    $this->get($from)->assertStatus(301)->assertRedirect($to)->assertHeaderMissing('Set-Cookie');
    $this->get($to)->assertOk();
})->with([
    ['/et', '/'],
    ['/et/juhendid', '/guides'],
    ['/et/juhendid/hormoonhairijad', '/guides/endocrine-disruptors'],
    ['/et/juhendid/progestiinid-meningeoom', '/guides/progestins-meningioma'],
    ['/et/juhendid/kosmeetika-koostisosad-hormoonid', '/guides/cosmetic-ingredients-hormones'],
    ['/et/juhendid/nothing-here', '/guides'],
    ['/et/anything/else', '/'],
]);

it('keeps the privacy policy in Estonian for the app\'s users, apart from the site', function () {
    $html = $this->get('/et/privaatsus')->assertOk()->assertHeaderMissing('Set-Cookie')
        ->assertSee('<html lang="et">', false)->assertSeeText('Privaatsuspoliitika')->getContent();
    expect($html)->toContain('<link rel="canonical" href="'.url('/et/privaatsus').'">')
        ->not->toContain('hreflang=')->not->toContain('href="'.url('/et').'"');
    $this->get('/sitemap.xml')->assertDontSee('/et/privaatsus');
});

it('speaks only English and French', function () {
    expect(array_keys(config('hooli.locales')))->toBe(['en', 'fr']);
    $html = $this->get('/')->getContent();
    expect($html)->not->toContain('hreflang="et"')->not->toContain('Eesti');
});
