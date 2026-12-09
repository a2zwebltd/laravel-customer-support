<?php

use A2ZWeb\CustomerSupport\Livewire\TicketsIndex;
use A2ZWeb\CustomerSupport\Models\SupportTicket;
use A2ZWeb\CustomerSupport\Tests\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    // The shipped views use Flux (host only); render a Flux-free stub instead.
    $factory = app('view');
    $hints = $factory->getFinder()->getHints()['customer-support'] ?? [];
    $factory->replaceNamespace('customer-support', array_merge([__DIR__.'/../stubs/views'], $hints));
});

it('sorts by priority without MySQL-only functions', function () {
    $user = User::factory()->create();
    foreach (['low', 'urgent', 'normal', 'high'] as $priority) {
        SupportTicket::factory()->create(['user_id' => $user->id, 'priority' => $priority]);
    }

    actingAs($user);

    Livewire::test(TicketsIndex::class)
        ->set('sort', 'priority')
        ->assertSeeInOrder([':urgent', ':high', ':normal', ':low']);
});

it('lists the newest tickets first by default, regardless of later activity', function () {
    $user = User::factory()->create();
    $old = SupportTicket::factory()->create(['user_id' => $user->id, 'created_at' => now()->subDays(3), 'last_activity_at' => now()]);
    $new = SupportTicket::factory()->create(['user_id' => $user->id, 'created_at' => now()->subDay(), 'last_activity_at' => now()->subDay()]);

    actingAs($user);

    Livewire::test(TicketsIndex::class)
        ->assertSeeInOrder([$new->ticket_number.':', $old->ticket_number.':']);
});

it('can still sort by most recent activity', function () {
    $user = User::factory()->create();
    $old = SupportTicket::factory()->create(['user_id' => $user->id, 'created_at' => now()->subDays(3), 'last_activity_at' => now()]);
    $new = SupportTicket::factory()->create(['user_id' => $user->id, 'created_at' => now()->subDay(), 'last_activity_at' => now()->subDay()]);

    actingAs($user);

    Livewire::test(TicketsIndex::class)
        ->set('sort', 'recent')
        ->assertSeeInOrder([$old->ticket_number.':', $new->ticket_number.':']);
});
