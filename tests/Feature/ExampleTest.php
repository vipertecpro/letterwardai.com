<?php

test('returns a successful response', function () {
    $this->withoutVite();

    $response = $this->get(route('public.home'));

    $response->assertOk();
});
