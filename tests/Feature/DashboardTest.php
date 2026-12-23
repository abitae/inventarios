<?php

use App\Models\Asset;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('statusTotals')
            ->has('movementTotals')
            ->has('branchTotals')
            ->has('recentMovements')
            ->has('assetTotal'),
        );
});

test('the dashboard summarizes value and warranties of active assets', function () {
    $this->travelTo('2026-06-01 12:00:00');
    Asset::factory()->create(['purchase_cost' => 100, 'warranty_expires_at' => '2026-07-01']);
    Asset::factory()->create(['purchase_cost' => 50, 'warranty_expires_at' => '2026-07-02']);
    Asset::factory()->retired()->create(['purchase_cost' => 900, 'warranty_expires_at' => '2026-06-15']);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('totalValue', fn (string $value) => (float) $value === 150.0)
            ->where('expiringWarrantyTotal', 1)
            ->has('expiringWarranties', 1));
});
