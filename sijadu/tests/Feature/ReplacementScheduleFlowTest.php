<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Course;
use App\Models\Room;
use App\Models\Timeslot;
use App\Models\Lecturer;
use App\Models\Schedule;
use App\Models\ReplacementSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ReplacementScheduleFlowTest extends TestCase
{
    use RefreshDatabase;

    protected $lecturerUser;
    protected $adminUser;
    protected $schedule;
    protected $timeslot;
    protected $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedData();
    }

    private function seedData()
    {
        // Users
        $this->adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin'
        ]);

        $this->lecturerUser = User::create([
            'name' => 'Lecturer User',
            'email' => 'lecturer@test.com',
            'password' => bcrypt('password'),
            'role' => 'dosen'
        ]);

        // Fix: Use create with correct fields including NIP
        $lecturer = Lecturer::create([
            'user_id' => $this->lecturerUser->id,
            'nip' => '99887766',
            'max_sks' => 12
        ]);

        $this->lecturerUser->refresh();

        // Master Data
        $course = Course::create(['code' => 'CS202', 'name' => 'Advanced CS', 'semester' => 3, 'sks' => 3]);
        $this->room = Room::create(['name' => 'R202', 'capacity' => 40, 'type' => 'theory']);
        $this->timeslot = Timeslot::create(['day' => 'Tuesday', 'start_time' => '10:00', 'end_time' => '12:00']);

        // Existing Schedule
        $this->schedule = Schedule::create([
            'course_id' => $course->id,
            'lecturer_id_1' => $lecturer->id,
            'room_id' => $this->room->id,
            'timeslot_id' => $this->timeslot->id,
            'class_name' => 'B'
        ]);
    }

    /**
     * Test Case 1: Lecturer can create a replacement request
     */
    public function test_lecturer_can_submit_replacement_request()
    {
        $newTimeslot = Timeslot::create(['day' => 'Wednesday', 'start_time' => '13:00', 'end_time' => '15:00']);

        $response = $this->actingAs($this->lecturerUser)
            ->post(route('dosen.replacement-schedule.store'), [
                'schedule_id' => $this->schedule->id,
                'original_date' => now()->addDays(1)->format('Y-m-d'),
                'replacement_date' => now()->addDays(2)->format('Y-m-d'),
                'original_timeslot_id' => $this->timeslot->id,
                'replacement_timeslot_id' => $newTimeslot->id,
                'original_room_id' => $this->room->id,
                'replacement_room_id' => $this->room->id,
                'reason' => 'Sakit'
            ]);

        $response->assertRedirect(route('dosen.replacement-schedule'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('replacement_schedules', [
            'reason' => 'Sakit',
            'status' => 'pending'
        ]);
    }

    /**
     * Test Case 2: Admin can approve the request
     */
    public function test_admin_can_approve_replacement_request()
    {
        // Seed a pending replacement
        $replacement = ReplacementSchedule::create([
            'lecturer_id' => $this->lecturerUser->lecturer->id,
            'schedule_id' => $this->schedule->id,
            'original_date' => now()->addDays(1)->format('Y-m-d'),
            'replacement_date' => now()->addDays(2)->format('Y-m-d'),
            'original_timeslot_id' => $this->timeslot->id,
            'replacement_timeslot_id' => $this->timeslot->id, // Simplified
            'original_room_id' => $this->room->id,
            'replacement_room_id' => $this->room->id,
            'reason' => 'Emergency',
            'status' => 'pending'
        ]);

        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.replacement-schedules.approve', $replacement), [
                'admin_notes' => 'Approved by admin'
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('replacement_schedules', [
            'id' => $replacement->id,
            'status' => 'approved',
            'admin_notes' => 'Approved by admin'
        ]);
    }
}
