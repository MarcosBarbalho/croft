<?php

it('redirects guests from the panel to the login page', function (): void {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('renders the panel login page', function (): void {
    $this->get('/admin/login')->assertOk();
});
