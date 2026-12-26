<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Statistic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class StatisticTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that middleware records statistics for guests.
     */
    public function test_tracks_guest_requests(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);

        $this->assertDatabaseHas('statistics', [
            'url' => url('/'),
            'http_method' => 'GET',
            'user_id' => null,
        ]);
    }

    /**
     * Test that middleware records statistics for authenticated users.
     */
    public function test_tracks_authenticated_user_requests(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertStatus(200);

        $this->assertDatabaseHas('statistics', [
            'url' => url('/'),
            'user_id' => $user->id,
        ]);
    }

    /**
     * Test that admin can view statistics page.
     */
    public function test_admin_can_view_statistics(): void
    {
        $admin = User::factory()->create(['admin' => true]);

        $response = $this->actingAs($admin)->get(route('admin.statistics'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.statistics');
    }

    /**
     * Test that non-admin cannot view statistics page.
     */
    public function test_non_admin_cannot_view_statistics(): void
    {
        $user = User::factory()->create(['admin' => false]);

        $response = $this->actingAs($user)->get(route('admin.statistics'));

        $response->assertForbidden();
    }

    /**
     * Test grouped statistics query scope.
     */
    public function test_grouped_statistics_scope(): void
    {
        $user = User::factory()->create();

        // Create 3 requests from same user/ip
        Statistic::create([
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'url' => 'http://localhost/1',
            'http_method' => 'GET',
        ]);
        Statistic::create([
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'url' => 'http://localhost/2',
            'http_method' => 'GET',
        ]);
        Statistic::create([
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'url' => 'http://localhost/3',
            'http_method' => 'GET',
        ]);

        // Create 1 request from different IP
        Statistic::create([
            'user_id' => $user->id,
            'ip_address' => '192.168.1.1',
            'url' => 'http://localhost/4',
            'http_method' => 'GET',
        ]);

        $stats = Statistic::getGroupedByUserAndIp()->get();

        $this->assertEquals(2, $stats->count());
        $this->assertEquals(3, $stats->first()->request_count);
    }

    /**
     * Test CSV export.
     */
    public function test_csv_export(): void
    {
        $admin = User::factory()->create(['admin' => true]);

        $response = $this->actingAs($admin)->get(route('admin.statistics.export.csv'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=utf-8');
    }

    public function test_statistics_table_is_grouped_paginated_and_filtered(): void
    {
        $admin = User::factory()->create(['admin' => true]);
        foreach (range(1, 25) as $i) {
            Statistic::create(['ip_address' => "10.0.0.{$i}", 'url' => 'http://localhost/x', 'http_method' => 'GET']);
        }

        $this->actingAs($admin)->get(route('admin.statistics'))
            ->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats->perPage() === 20 && $stats->total() >= 25);

        $this->actingAs($admin)->get(route('admin.statistics', ['user_id' => $admin->id]))
            ->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats->total() === 1);
    }

    public function test_details_return_only_the_requests_of_the_selected_row(): void
    {
        $admin = User::factory()->create(['admin' => true]);
        Statistic::create(['ip_address' => '10.0.0.1', 'url' => 'http://localhost/ospite', 'http_method' => 'GET']);
        Statistic::create(['ip_address' => '10.0.0.2', 'url' => 'http://localhost/altro-ip', 'http_method' => 'GET']);
        Statistic::create(['user_id' => $admin->id, 'ip_address' => '10.0.0.1', 'url' => 'http://localhost/utente', 'http_method' => 'GET']);

        // stesso formato dei campi datetime-local
        $period = ['start_date' => now()->subDay()->format('Y-m-d\TH:i'), 'end_date' => now()->addMinute()->format('Y-m-d\TH:i')];

        $this->actingAs($admin)
            ->getJson(route('admin.statistics.details', ['user_id' => 'guest', 'ip_address' => '10.0.0.1'] + $period))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.url', 'http://localhost/ospite');
    }
}
