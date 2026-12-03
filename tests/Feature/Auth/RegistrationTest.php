<?php

test('registration screen is disabled and redirects to login', function () {
    $response = $this->get('/register');

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('info');
});

test('public users cannot self register without invitation', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertGuest();
    $response->assertRedirect(route('login'));
});

