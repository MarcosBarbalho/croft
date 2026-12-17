<?php

it('returns a successful response on the home page', function (): void {
    $this->get('/')->assertOk();
});
