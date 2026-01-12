<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use App\Models\Room;
use App\Models\Timeslot;
use App\Models\Lecturer;
use App\Models\TeachingAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ScheduleGenerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedData();
    }

    private function seedData()
    {
        // Creates dummy data for GA to work with
        $course = Course::create(['code' => 'CS101', 'name' => 'Intro to CS', 'semester' => 1, 'sks' => 3]);
        $room = Room::create(['name' => 'R101', 'capacity' => 50, 'type' => 'theory']);
        $timeslot = Timeslot::create(['day' => 'Monday', 'start_time' => '08:00', 'end_time' => '10:00']);

        // Create User first
        $lecturerUser = User::create(['name' => 'Dr. Test', 'email' => 'lecturer@example.com', 'password' => bcrypt('password'), 'role' => 'dosen']);

        // Create Lecturer linked to User with required NIP
        $lecturer = Lecturer::create([
            'user_id' => $lecturerUser->id,
            'nip' => '123456789',
            'max_sks' => 12
        ]);

        TeachingAssignment::create([
            'lecturer_id' => $lecturer->id,
            'course_id' => $course->id,
            'class_name' => 'A',
            'academic_year' => '2025/2026'
        ]);
    }

    /**
     * Test Case 1: Validation Failure
     * Path 1: Input -> Validation Error -> Return
     */
    public function test_generation_validation_fails_with_invalid_input()
    {
        $admin = User::create(['role' => 'admin', 'name' => 'Admin2', 'email' => 'admin2@example.com', 'password' => bcrypt('password')]);

        $response = $this->actingAs($admin)
            ->post('/schedule/run', [
                'population_size' => 5, // Invalid (min 10)
                'generations' => 5,     // Invalid (min 10)
            ]);

        $response->assertSessionHasErrors(['population_size', 'generations']);
    }

    /**
     * Test Case 2: Successful Generation
     * Path 2: Input -> Valid -> GA Run -> Success -> Redirect
     */
    public function test_generation_runs_successfully_with_valid_input()
    {
        $admin = User::where('email', 'admin2@example.com')->first();
        if (!$admin) {
            $admin = User::create(['role' => 'admin', 'name' => 'Admin3', 'email' => 'admin3@example.com', 'password' => bcrypt('password')]);
        }

        $response = $this->actingAs($admin)
            ->post('/schedule/run', [
                'population_size' => 10,
                'generations' => 10,
                'mutation_rate' => 0.1,
                'crossover_rate' => 0.8,
            ]);

        $response->assertRedirect(route('schedules.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseCount('schedules', 1);
    }
}
