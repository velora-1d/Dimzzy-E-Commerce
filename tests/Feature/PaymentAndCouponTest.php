<?php

use App\Models\Admin;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Products;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('empty cart redirects from checkout to cart', function () {
    $response = $this->get('/checkout');
    $response->assertRedirect(route('cart.index'));
});

test('coupon generation enforces score threshold and daily limit', function () {
    $this->postJson('/coupons/generate', [
        'game_type' => 'pingpong',
        'score' => 500,
    ])->assertStatus(422);

    for ($i = 0; $i < 3; $i++) {
        $this->postJson('/coupons/generate', [
            'game_type' => 'pingpong',
            'score' => 2000,
        ])->assertOk()->assertJsonPath('success', true);
    }

    $this->postJson('/coupons/generate', [
        'game_type' => 'snake',
        'score' => 2000,
    ])->assertStatus(400)->assertJsonPath('success', false);
});

test('coupon apply rejects coupon not owned by current session', function () {
    $coupon = Coupon::create([
        'code' => 'GAME-OTHER',
        'player_name' => 'OtherPlayer',
        'game_type' => 'pingpong',
        'score' => 2000,
        'discount_percentage' => 10,
        'min_purchase' => 10000,
        'expired_at' => now()->addDays(7),
    ]);

    $this->postJson('/coupons/apply', ['code' => $coupon->code])
        ->assertStatus(403)
        ->assertJsonPath('success', false);
});

test('checkout reconciles db price, creates payment idempotently, and confirms atomically', function () {
    config([
        'services.yogateway.api_key' => 'test_yogateway_key',
        'services.yogateway.base_url' => 'https://yogateway.test/api.php',
    ]);

    $product = Products::create([
        'nama_produk' => 'Dimsum Keju',
        'harga' => 25000,
        'foto' => 'dimsum.jpg',
    ]);

    $coupon = Coupon::create([
        'code' => 'GAME-TEST1',
        'player_name' => 'Tester',
        'game_type' => 'pingpong',
        'score' => 2000,
        'discount_percentage' => 10,
        'min_purchase' => 10000,
        'expired_at' => now()->addDays(7),
    ]);

    Http::fake([
        'https://yogateway.test/api.php*' => Http::sequence()
            ->push([
                'status' => true,
                'result' => [
                    'trxid' => 'TRX-12345',
                    'qris_image' => 'https://example.test/qris.png',
                    'expired' => now()->addMinutes(15)->toIso8601String(),
                    'nominal' => 22500,
                ],
            ], 200)
            ->push([
                'status' => true,
                'result' => [
                    'status' => 'SUCCESS',
                ],
            ], 200),
    ]);

    // Simulate tampered price in session cart
    $this->withSession([
        'cart' => [
            $product->id => [
                'id' => $product->id,
                'nama_produk' => $product->nama_produk,
                'harga' => 100, // tampered low price
                'foto' => $product->foto,
                'quantity' => 1,
            ],
        ],
        'applied_coupon' => $coupon->code,
    ]);

    $payload = [
        'customer_name' => 'Budi Santoso',
        'customer_email' => 'budi@example.com',
        'customer_phone' => '08123456789',
    ];

    // First checkout creates order with DB price (25000 - 10% = 22500)
    $this->post('/payment/create', $payload)->assertOk();
    expect(Order::count())->toBe(1);
    $order = Order::first();
    expect((float) $order->subtotal)->toBe(25000.0);
    expect((float) $order->discount_amount)->toBe(2500.0);
    expect((float) $order->total_amount)->toBe(22500.0);

    // Second identical checkout reuses pending order (idempotency)
    $this->post('/payment/create', $payload)->assertOk();
    expect(Order::count())->toBe(1);

    // Check status confirms payment and marks coupon used
    $this->getJson("/payment/check-status/{$order->id}")
        ->assertOk()
        ->assertJsonPath('status', 'paid');

    $order->refresh();
    $coupon->refresh();
    expect($order->payment_status)->toBe('paid');
    expect($coupon->is_used)->toBeTrue();

    // Subsequent poll returns paid immediately without calling YoGateway again
    $this->getJson("/payment/check-status/{$order->id}")
        ->assertOk()
        ->assertJsonPath('status', 'paid');

    Http::assertSentCount(2);
});

test('payment check-status and success block unauthorized session (IDOR)', function () {
    $order = Order::create([
        'order_number' => 'ORD-IDOR1234',
        'customer_name' => 'Alice',
        'customer_email' => 'alice@example.com',
        'customer_phone' => '0811111111',
        'items' => [],
        'subtotal' => 20000,
        'discount_amount' => 0,
        'total_amount' => 20000,
        'payment_status' => 'paid',
        'yogateway_trxid' => 'TRX-IDOR',
        'paid_at' => now(),
    ]);

    $this->getJson("/payment/check-status/{$order->id}")->assertStatus(403);
    $this->get("/payment/success/{$order->id}")->assertStatus(403);
});

test('admin login and order status validation work', function () {
    Admin::create([
        'name' => 'Admin Test',
        'email' => 'admin-test@example.com',
        'password' => Hash::make('secret12345'),
    ]);

    $this->post('/admin/login', [
        'email' => 'admin-test@example.com',
        'password' => 'secret12345',
    ])->assertRedirect(route('admin.dashboard'));

    $order = Order::create([
        'order_number' => 'ORD-ADMIN01',
        'customer_name' => 'Bob',
        'customer_email' => 'bob@example.com',
        'customer_phone' => '0822222222',
        'items' => [],
        'subtotal' => 15000,
        'discount_amount' => 0,
        'total_amount' => 15000,
        'payment_status' => 'pending',
    ]);

    $this->put("/admin/orders/{$order->id}", [
        'payment_status' => 'unpaid',
    ])->assertSessionHasErrors('payment_status');

    $this->put("/admin/orders/{$order->id}", [
        'payment_status' => 'paid',
    ])->assertSessionHasNoErrors();

    expect($order->fresh()->payment_status)->toBe('paid');
});
