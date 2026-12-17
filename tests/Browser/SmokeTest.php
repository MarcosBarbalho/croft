<?php

it('renders the home page without JavaScript errors or console logs', function (): void {
    visit('/')->assertNoSmoke();
});

it('renders the home page on mobile', function (): void {
    visit('/')->on()->mobile()->assertNoSmoke();
});

it('renders the panel login page without JavaScript errors or console logs', function (): void {
    visit('/admin/login')->assertNoSmoke();
});
