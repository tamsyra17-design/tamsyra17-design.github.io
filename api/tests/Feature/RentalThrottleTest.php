<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('limits rental bookings to ten a minute per visitor', function () {
    foreach (range(1, 10) as $_) {
        $this->postJson('/api/v1/rentals', [])->assertUnprocessable();
    }

    $this->postJson('/api/v1/rentals', [])->assertTooManyRequests();
});

it('limits rental lookups to thirty a minute per visitor', function () {
    foreach (range(1, 30) as $_) {
        $this->getJson('/api/v1/rentals/R-NOPE?phone=99999999')->assertNotFound();
    }

    $this->getJson('/api/v1/rentals/R-NOPE?phone=99999999')->assertTooManyRequests();
});

it('keeps rental throttles separate from order checkout', function () {
    foreach (range(1, 10) as $_) {
        $this->postJson('/api/v1/rentals', []);
    }

    $this->postJson('/api/v1/orders', [])->assertUnprocessable();
});
