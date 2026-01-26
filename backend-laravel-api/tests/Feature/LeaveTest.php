<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\LeaveStatus;
use App\Models\User;
use App\Models\Employee;
use App\Models\Leave;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Carbon\Carbon;

class LeaveTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    /** @test */
    public function worker_can_submit_leave_request()
    {
        // Arrange
        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        $token = $worker->createToken('test-token')->plainTextToken;

        $leaveData = [
            'type' => 'annual',
            'start_date' => Carbon::tomorrow()->format('Y-m-d'),
            'end_date' => Carbon::tomorrow()->addDays(2)->format('Y-m-d'),
            'reason' => 'Family vacation',
        ];

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/leaves', $leaveData);

        // Assert
        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'type',
                    'start_date',
                    'end_date',
                    'status',
                ]
            ])
            ->assertJson([
                'message' => 'Leave request submitted successfully',
                'data' => [
                    'type' => 'annual',
                    'status' => 'pending',
                ]
            ]);

        // Assert database
        $this->assertDatabaseHas('leaves', [
            'user_id' => $worker->id,
            'type' => 'annual',
            'status' => LeaveStatus::PENDING,
            'total_days' => 3,
        ]);
    }

    /** @test */
    public function validation_fails_for_invalid_leave_dates()
    {
        // Arrange
        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        $token = $worker->createToken('test-token')->plainTextToken;

        $invalidData = [
            'type' => 'annual',
            'start_date' => Carbon::yesterday()->format('Y-m-d'), // Past date
            'end_date' => Carbon::tomorrow()->format('Y-m-d'),
            'reason' => 'Test',
        ];

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/leaves', $invalidData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['start_date']);
    }

    /** @test */
    public function hr_can_approve_leave_request()
    {
        // Arrange
        $hr = User::factory()->create(['role' => UserRole::HR]);
        Employee::factory()->create(['user_id' => $hr->id]);

        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        $leave = Leave::factory()->create([
            'user_id' => $worker->id,
            'status' => LeaveStatus::PENDING,
        ]);

        $token = $hr->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/v1/leaves/{$leave->id}/approve");

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Leave approved successfully',
                'data' => [
                    'status' => LeaveStatus::APPROVED->value,
                ]
            ]);

        // Assert database
        $this->assertDatabaseHas('leaves', [
            'id' => $leave->id,
            'status' => LeaveStatus::APPROVED,
            'approved_by' => $hr->id,
        ]);

        $this->assertNotNull(Leave::find($leave->id)->approved_at);
    }

    /** @test */
    public function hr_can_reject_leave_request()
    {
        // Arrange
        $hr = User::factory()->create(['role' => UserRole::HR]);
        Employee::factory()->create(['user_id' => $hr->id]);

        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        $leave = Leave::factory()->create([
            'user_id' => $worker->id,
            'status' => LeaveStatus::PENDING,
        ]);

        $token = $hr->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/v1/leaves/{$leave->id}/reject", [
            'reason' => 'Insufficient leave balance',
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Leave rejected successfully',
                'data' => [
                    'status' => LeaveStatus::REJECTED->value,
                    'rejection_reason' => 'Insufficient leave balance',
                ]
            ]);

        // Assert database
        $this->assertDatabaseHas('leaves', [
            'id' => $leave->id,
            'status' => LeaveStatus::REJECTED,
            'rejection_reason' => 'Insufficient leave balance',
        ]);
    }

    /** @test */
    public function worker_can_cancel_pending_leave()
    {
        // Arrange
        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        $leave = Leave::factory()->create([
            'user_id' => $worker->id,
            'status' => LeaveStatus::PENDING,
        ]);

        $token = $worker->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/v1/leaves/{$leave->id}/cancel");

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Leave cancelled successfully',
                'data' => [
                    'status' => LeaveStatus::CANCELLED->value,
                ]
            ]);

        // Assert database
        $this->assertDatabaseHas('leaves', [
            'id' => $leave->id,
            'status' => LeaveStatus::CANCELLED,
        ]);
    }

    /** @test */
    public function worker_cannot_cancel_approved_leave()
    {
        // Arrange
        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        $leave = Leave::factory()->create([
            'user_id' => $worker->id,
            'status' => LeaveStatus::APPROVED,
        ]);

        $token = $worker->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/v1/leaves/{$leave->id}/cancel");

        // Assert
        $response->assertStatus(422); // Validation error
    }
}
