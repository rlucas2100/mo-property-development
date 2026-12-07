<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_opens_before_anything_is_set_up()
    {
        $this->withoutVite();

        $this->get(route('home'))->assertOk();
    }

    public function test_the_bare_domain_goes_to_the_site()
    {
        $prefix = trim((string) config('app.prefix'), '/');

        if ($prefix === '') {
            $this->markTestSkipped('The site is not under a prefix.');
        }

        $this->get('/')->assertRedirect('/'.$prefix);
    }
}
