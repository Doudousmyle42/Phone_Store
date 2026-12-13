<?php
declare(strict_types=1);

use App\Core\Settings;
use App\Support\Checkout;

test('frais par mode depuis les réglages', function () {
    fresh_db();
    assert_same(2500, Checkout::deliveryFee('livraison-libreville'));
    assert_same(3000, Checkout::deliveryFee('livraison-akanda-owendo'));
    assert_same(0, Checkout::deliveryFee('retrait'));
    assert_same(0, Checkout::deliveryFee('reservation'));
    assert_same(0, Checkout::deliveryFee('nimporte'));
    Settings::save(['fee_libreville' => '2000', 'fee_akanda_owendo' => '3500']);
    assert_same(2000, Checkout::deliveryFee('livraison-libreville'));
    assert_same(3500, Checkout::deliveryFee('livraison-akanda-owendo'));
});

test('needsAddress / validité', function () {
    assert_true(Checkout::needsAddress('livraison-libreville'));
    assert_true(!Checkout::needsAddress('retrait'));
    assert_true(Checkout::isValidDelivery('retrait'));
    assert_true(!Checkout::isValidDelivery('drone'));
    assert_true(Checkout::isValidPayment('airtel'));
    assert_true(!Checkout::isValidPayment('bitcoin'));
});
