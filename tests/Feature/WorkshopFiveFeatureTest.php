<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkshopFiveFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_index_returns_the_view_without_loading_students(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('students.index'));

        $response->assertOk()->assertViewIs('student.list')->assertViewMissing('students');
    }

    public function test_student_data_searches_and_paginates_students(): void
    {
        $user = User::factory()->create();

        for ($index = 1; $index <= 12; $index++) {
            Student::create([
                'name' => $index === 1 ? 'John Smith' : "Student {$index}",
                'email' => "student{$index}@example.com",
                'phone' => "07000000{$index}",
            ]);
        }

        $response = $this->actingAs($user)->getJson(
            route('students.data', ['search' => 'john', 'page' => 1])
        );

        $response
            ->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonPath('students.0.name', 'John Smith')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1);

        $pagedResponse = $this->actingAs($user)->getJson(
            route('students.data', ['page' => 2])
        );

        $pagedResponse
            ->assertOk()
            ->assertJsonCount(2, 'students')
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 2);
    }

    public function test_normal_user_only_searches_owned_courses(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $user->courses()->create([
            'name' => 'Laravel Basics',
            'duration' => 8,
            'fee' => 120.00,
            'difficulty' => 'Easy',
        ]);
        $otherUser->courses()->create([
            'name' => 'Laravel Advanced',
            'duration' => 12,
            'fee' => 250.00,
            'difficulty' => 'Hard',
        ]);

        $response = $this->actingAs($user)->getJson(
            route('courses.search', ['search' => 'laravel'])
        );

        $response
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Laravel Basics');
    }

    public function test_admin_searches_all_courses(): void
    {
        $admin = User::factory()->create();
        $admin->role = 'admin';
        $admin->save();

        $otherUser = User::factory()->create();

        $admin->courses()->create([
            'name' => 'Laravel Basics',
            'duration' => 8,
            'fee' => 120.00,
            'difficulty' => 'Easy',
        ]);
        $otherUser->courses()->create([
            'name' => 'Laravel Advanced',
            'duration' => 12,
            'fee' => 250.00,
            'difficulty' => 'Hard',
        ]);

        $response = $this->actingAs($admin)->getJson(
            route('courses.search', ['search' => 'laravel'])
        );

        $response
            ->assertOk()
            ->assertJsonCount(2);
    }
}
