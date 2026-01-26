<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Attendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Carbon\Carbon;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function worker_can_check_in_success()
    {
        // Arrange
        $worker = User::factory()->create(['role' => 'worker']);
        Employee::factory()->create([
            'user_id' => $worker->id,
        ]);

        $token = $worker->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/attendance/check-in');

        // Assert response success
        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Checked in successfully',
            ])
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'date',
                    'check_in',
                    'check_out',
                    'status',
                    'user'
                ]
            ]);

        // Assert database
        $attendance = Attendance::where('user_id', $worker->id)
            ->whereDate('date', Carbon::today())
            ->first();

        $this->assertNotNull($attendance);
        $this->assertNotNull($attendance->check_in);
        $this->assertNull($attendance->check_out);
    }

    /** @test */
    public function non_worker_cannot_check_in_error()
    {
        // Test for HR role - update test karena controller mengembalikan "Forbidden"
        $hr = User::factory()->create(['role' => UserRole::HR]);
        Employee::factory()->create(['user_id' => $hr->id]);

        $token = $hr->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/attendance/check-in');

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Forbidden'
            ]);

        // Test for Supervisor role - jika ada role supervisor
        $supervisor = User::factory()->create(['role' => 'supervisor']); // ganti dengan enum jika ada
        Employee::factory()->create(['user_id' => $supervisor->id]);

        $token2 = $supervisor->createToken('test-token')->plainTextToken;

        $response2 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token2,
        ])->postJson('/api/v1/attendance/check-in');

        $response2->assertStatus(403)
            ->assertJson([
                'message' => 'Forbidden'
            ]);
    }

    /** @test */
    public function worker_cannot_check_in_twice_in_same_day_error()
    {
        // Arrange
        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        // Create existing attendance
        Attendance::factory()->create([
            'user_id' => $worker->id,
            'date' => Carbon::today(),
            'check_in' => '08:00:00',
        ]);

        $token = $worker->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/attendance/check-in');

        // Assert error
        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Validation failed'
            ]);
    }

    /** @test */
    public function worker_can_check_out_success()
    {
        // Arrange
        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        // Create check-in attendance
        $attendance = Attendance::factory()->create([
            'user_id' => $worker->id,
            'date' => Carbon::today(),
            'check_in' => '08:00:00',
            'check_out' => null,
            'status' => 'present',
        ]);

        $token = $worker->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/attendance/check-out');

        // Assert success
        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Checked out successfully',
            ]);

        // Assert database
        $attendance->refresh();
        $this->assertNotNull($attendance->check_out);
    }

    /** @test */
    public function worker_cannot_check_out_without_check_in_error()
    {
        // Arrange - worker without check-in
        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        $token = $worker->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/attendance/check-out');

        // Assert error
        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Validation failed'
            ]);
    }

    /** @test */
    public function worker_cannot_check_out_twice_error()
    {
        // Arrange
        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        // Create attendance already checked out
        $attendance = Attendance::factory()->create([
            'user_id' => $worker->id,
            'date' => Carbon::today(),
            'check_in' => '08:00:00',
            'check_out' => '17:00:00',
        ]);

        $token = $worker->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/attendance/check-out');

        // Assert error
        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Validation failed'
            ]);
    }

    /** @test */
    public function hr_can_view_all_attendances_success()
    {
        // Arrange
        $hr = User::factory()->create(['role' => UserRole::HR]);
        Employee::factory()->create(['user_id' => $hr->id]);

        // Create attendances for different dates to avoid unique constraint
        $workers = User::factory()->count(3)->create(['role' => UserRole::WORKER]);

        $dates = [
            Carbon::today(),
            Carbon::yesterday(),
            Carbon::today()->subDays(2)
        ];

        foreach ($workers as $index => $worker) {
            Employee::factory()->create(['user_id' => $worker->id]);
            Attendance::factory()->create([
                'user_id' => $worker->id,
                'date' => $dates[$index],
            ]);
        }

        $token = $hr->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/attendance');

        // Assert success
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'date',
                        'check_in',
                        'check_out',
                        'status',
                        'user',
                    ]
                ],
                'meta' => [
                    'total',
                    'per_page',
                    'current_page',
                    'last_page',
                ]
            ]);

        $responseData = $response->json();
        $this->assertCount(3, $responseData['data']);
    }

    /** @test */
    public function non_hr_cannot_view_all_attendances_error()
    {
        // Arrange - worker trying to access HR endpoint
        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        $token = $worker->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/attendance');

        // Assert error
        $response->assertStatus(403);
    }

    /** @test */
    public function worker_can_view_their_own_attendance_history_success()
    {
        // Arrange
        $worker = User::factory()->create(['role' => 'worker']);
        Employee::factory()->create(['user_id' => $worker->id]);

        $token = $worker->createToken('test-token')->plainTextToken;

        // Create attendances for different dates to avoid unique constraint
        Attendance::factory()->create([
            'user_id' => $worker->id,
            'date' => '2024-01-01',
        ]);

        Attendance::factory()->create([
            'user_id' => $worker->id,
            'date' => '2024-01-02',
        ]);

        Attendance::factory()->create([
            'user_id' => $worker->id,
            'date' => '2024-01-03',
        ]);

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/attendance/my-attendance?month=2024-01');

        // Assert success
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'summary',
                    'attendances'
                ],
            ]);

        $responseData = $response->json();
        $this->assertIsArray($responseData['data']['summary']);
        $this->assertIsArray($responseData['data']['attendances']);
        $this->assertCount(3, $responseData['data']['attendances']);
    }

    /** @test */
    public function today_status_returns_correct_data_success()
    {
        // Arrange
        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        // Create today's attendance
        $attendance = Attendance::factory()->create([
            'user_id' => $worker->id,
            'date' => Carbon::today(),
            'check_in' => '08:30:00',
            'check_out' => '17:30:00',
            'status' => 'present',
        ]);

        $token = $worker->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/attendance/today-status');

        // Assert success
        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'has_checked_in' => true,
                    'has_checked_out' => true,
                    'check_in_time' => '08:30',
                    'check_out_time' => '17:30',
                    'status' => 'present',
                ]
            ])
            ->assertJsonStructure([
                'data' => [
                    'has_checked_in',
                    'has_checked_out',
                    'check_in_time',
                    'check_out_time',
                    'status',
                    'attendance'
                ]
            ]);
    }

    /** @test */
    public function today_status_returns_empty_when_no_attendance_success()
    {
        // Arrange - worker with no attendance today
        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        $token = $worker->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/attendance/today-status');

        // Assert success with empty data
        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'has_checked_in' => false,
                    'has_checked_out' => false,
                    'check_in_time' => null,
                    'check_out_time' => null,
                    'status' => null,
                    'attendance' => null,
                ]
            ]);
    }

    /** @test */
    public function hr_can_view_user_attendance_success()
    {
        // Arrange
        $hr = User::factory()->create(['role' => UserRole::HR]);
        Employee::factory()->create(['user_id' => $hr->id]);

        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        // Create attendances for different dates
        Attendance::factory()->create([
            'user_id' => $worker->id,
            'date' => '2024-01-10',
        ]);

        Attendance::factory()->create([
            'user_id' => $worker->id,
            'date' => '2024-01-11',
        ]);

        Attendance::factory()->create([
            'user_id' => $worker->id,
            'date' => '2024-01-12',
        ]);

        $token = $hr->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/v1/attendance/user/{$worker->id}?month=2024-01");

        // Assert success
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'summary',
                    'attendances'
                ]
            ]);
    }

    /** @test */
    public function non_hr_cannot_view_user_attendance_error()
    {
        // Arrange - worker trying to view another worker's attendance
        $worker1 = User::factory()->create(['role' => UserRole::WORKER]);
        $worker2 = User::factory()->create(['role' => UserRole::WORKER]);

        Employee::factory()->create(['user_id' => $worker1->id]);
        Employee::factory()->create(['user_id' => $worker2->id]);

        $token = $worker1->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/v1/attendance/user/{$worker2->id}");

        // Assert error
        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Forbidden'
            ]);
    }

    /** @test */
    public function hr_can_view_department_attendance_success()
    {
        // Arrange
        $hr = User::factory()->create(['role' => UserRole::HR]);
        Employee::factory()->create(['user_id' => $hr->id]);

        $department = Department::factory()->create();

        // Buat workers dengan department_id di tabel users
        $worker1 = User::factory()->create([
            'role' => UserRole::WORKER,
            'department_id' => $department->id,
        ]);

        $worker2 = User::factory()->create([
            'role' => UserRole::WORKER,
            'department_id' => $department->id,
        ]);

        Employee::factory()->create(['user_id' => $worker1->id]);
        Employee::factory()->create(['user_id' => $worker2->id]);

        // Buat attendance untuk hari ini
        Attendance::factory()->create([
            'user_id' => $worker1->id,
            'date' => Carbon::today(),
        ]);

        Attendance::factory()->create([
            'user_id' => $worker2->id,
            'date' => Carbon::today(),
        ]);

        $token = $hr->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson("/api/v1/attendance/department/{$department->id}?date=" . date('Y-m-d'));

        // Assert success
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'date',
                        'check_in',
                        'check_out',
                        'status',
                        'user'
                    ]
                ]
            ]);

        $responseData = $response->json();
        $this->assertCount(2, $responseData['data']);
    }

    /** @test */
    public function check_in_with_custom_data_success()
    {
        // Arrange
        $worker = User::factory()->create(['role' => 'worker']);
        Employee::factory()->create(['user_id' => $worker->id]);

        $token = $worker->createToken('test-token')->plainTextToken;

        $checkInData = [
            'note' => 'Working from home today',
            'latitude' => -6.2088,
            'longitude' => 106.8456,
        ];

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/attendance/check-in', $checkInData);

        // Assert success
        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Checked in successfully',
            ]);

        // Assert database has the attendance
        $attendance = Attendance::where('user_id', $worker->id)
            ->whereDate('date', Carbon::today())
            ->first();

        $this->assertNotNull($attendance);
    }

    /** @test */
    public function attendance_with_filters_success()
    {
        // Arrange
        $hr = User::factory()->create(['role' => UserRole::HR]);
        Employee::factory()->create(['user_id' => $hr->id]);

        $department = Department::factory()->create();

        // Buat worker dengan department_id di tabel users
        $worker = User::factory()->create([
            'role' => UserRole::WORKER,
            'department_id' => $department->id,
        ]);

        Employee::factory()->create(['user_id' => $worker->id]);

        // Create attendance with specific date and status
        Attendance::factory()->create([
            'user_id' => $worker->id,
            'date' => '2024-01-15',
            'status' => 'present',
        ]);

        Attendance::factory()->create([
            'user_id' => $worker->id,
            'date' => '2024-01-16',
            'status' => 'late',
        ]);

        $token = $hr->createToken('test-token')->plainTextToken;

        // Test filter by date
        $response1 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/attendance?date=2024-01-15');

        $response1->assertStatus(200);
        $responseData1 = $response1->json();
        $this->assertCount(1, $responseData1['data']);

        // Test filter by status
        $response2 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/attendance?status=late');

        $response2->assertStatus(200);
        $responseData2 = $response2->json();
        $this->assertCount(1, $responseData2['data']);

        // Test filter by department - ini akan mengandalkan department_id di tabel users
        $response3 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/attendance?department_id=' . $department->id);

        $response3->assertStatus(200);
        $responseData3 = $response3->json();
        $this->assertCount(2, $responseData3['data']);
    }
}
