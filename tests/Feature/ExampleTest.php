<?php

test('root path redirects to the login page and renders updated favicons', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('login'));

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('assets/img/favicon/favicon-32x32.png', false)
        ->assertSee('assets/img/favicon/apple-touch-icon.png', false);

    expect(is_file(public_path('favicon.ico')))->toBeTrue()
        ->and(filesize(public_path('favicon.ico')))->toBeGreaterThan(0)
        ->and(is_file(public_path('assets/img/favicon/favicon.ico')))->toBeTrue()
        ->and(is_file(public_path('assets/img/favicon/favicon-32x32.png')))->toBeTrue();
});
