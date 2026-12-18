<?php

use App\Models\Product;

test('a product without an offer costs its normal price', function () {
    $p = new Product(['price' => '10.00']);

    expect($p->on_offer)->toBeFalse();
    expect($p->effective_price)->toBe('10.00');
});

test('an active offer lowers the price', function () {
    $p = new Product(['price' => '10.00', 'discount_percent' => 10]);

    expect($p->on_offer)->toBeTrue();
    expect($p->effective_price)->toBe('9.00');
});

test('an offer that has ended is ignored', function () {
    $p = new Product(['price' => '10.00', 'discount_percent' => 10, 'offer_ends_at' => '2020-01-01']);

    expect($p->on_offer)->toBeFalse();
    expect($p->effective_price)->toBe('10.00');
});

test('an offer that ends in the future is active', function () {
    $p = new Product(['price' => '20.00', 'discount_percent' => 25, 'offer_ends_at' => now()->addDays(3)->format('Y-m-d')]);

    expect($p->on_offer)->toBeTrue();
    expect($p->effective_price)->toBe('15.00');
});