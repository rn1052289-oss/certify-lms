<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Plan;

use App\Models\Plan;
use App\Models\User;
use App\UseCases\Plan\ShowAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_plan(): void
    {
        $admin = User::factory()->admin()->create();

        $plan = Plan::factory()->draft()->create(['name' => '詳細表示テスト用プラン']);

        $response = $this->actingAs($admin)
            ->get(route('admin.plans.show', $plan));

        $response->assertStatus(200);
        $response->assertViewIs('plan.management.show');
        $response->assertViewHas('plan');
        $response->assertSee('詳細表示テスト用プラン');
    }

    public function test_coach_cannot_view_plan(): void
    {
        $coach = User::factory()->coach()->create();
        $plan = Plan::factory()->draft()->create();

        $response = $this->actingAs($coach)
            ->get(route('admin.plans.show', $plan));

        $response->assertStatus(403);
    }

    public function test_student_cannot_view_plan(): void
    {
        $student = User::factory()->student()->create();
        $plan = Plan::factory()->draft()->create();

        $response = $this->actingAs($student)
            ->get(route('admin.plans.show', $plan));

        $response->assertStatus(403);
    }

    public function test_plan_users_are_paginated_and_total_count_is_shown(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::factory()->draft()->create();
        $perPage = ShowAction::USERS_PER_PAGE;

        User::factory()->student()->count($perPage + 1)->create(['plan_id' => $plan->id]);

        $response = $this->actingAs($admin)
            ->get(route('admin.plans.show', $plan));

        $response->assertOk();
        $response->assertViewHas('users', fn ($users): bool => $users->count() === $perPage
            && $users->total() === $perPage + 1);
        $response->assertViewHas('plan', fn (Plan $viewPlan): bool => $viewPlan->users_count === $perPage + 1
            && ! $viewPlan->relationLoaded('users'));

        $this->actingAs($admin)
            ->get(route('admin.plans.show', ['plan' => $plan, 'page' => 2]))
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->count() === 1);
    }
}
