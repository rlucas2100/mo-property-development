<?php

/*
 * On the live site, plain http:// visits go to the https:// address: sign-in and
 * form cookies only work over https.
 */

/** The page's address with http:// on the front, whatever the test settings. */
function plainHttp(string $url): string
{
    return 'http://localhost'.parse_url($url, PHP_URL_PATH);
}

beforeEach(function () {
    config(['app.url' => 'https://www.example.test/mohit']);
});

it('sends a plain http visit to the https address on the live site', function () {
    $this->app['env'] = 'production';
    $path = parse_url(route('privacy'), PHP_URL_PATH);

    $this->get(plainHttp(route('privacy')).'?from=an-old-link')
        ->assertStatus(301)
        ->assertRedirect('https://www.example.test'.$path.'?from=an-old-link');
});

it('keeps a form post a post when sending it to https', function () {
    $this->app['env'] = 'production';

    $this->post(plainHttp(route('enquiries.store')))->assertStatus(308);
});

it('leaves plain http alone away from the live site', function () {
    $this->get(plainHttp(route('privacy')))->assertOk();
});
