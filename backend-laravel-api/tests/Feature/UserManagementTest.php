<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test data
        $this->departments = Department::factory()->count(3)->create();
        $this->positions = Position::factory()->count(3)->create();
    }

    /** @test */
    public function superadmin_can_view_all_users()
    {
        // Arrange
        $superadmin = User::factory()->create([
            'role' => 'superadmin',
            'email' => 'superadmin@example.com',
            'password' => Hash::make('password123'),
        ]);

        $token = $superadmin->createToken('test-token')->plainTextToken;

        // Buat 5 user dengan role yang berbeda
        $users = User::factory()->count(5)->create();

        // Jangan menghitung database count karena mungkin ada user lain dari factory
        // yang dibuat secara otomatis

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/users');

        // Debug: Lihat response data
        // dd($response->json());

        // Assert
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'email',
                        'role',
                    ]
                ],
                'meta' => [
                    'current_page',
                    'per_page',
                    'total',
                ]
            ]);

        // Assert jumlah user dalam response minimal ada 6 (superadmin + 5 user)
        $responseData = $response->json();
        $this->assertGreaterThanOrEqual(6, count($responseData['data'] ?? []));
    }

    /** @test */
    public function hr_can_view_all_users()
    {
        // Arrange
        $hr = User::factory()->create(['role' => UserRole::HR]);
        Employee::factory()->create(['user_id' => $hr->id]);

        User::factory()->count(3)->create()->each(function ($user) {
            Employee::factory()->create(['user_id' => $user->id]);
        });

        $token = $hr->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/users');

        // Assert
        $response->assertStatus(200);
    }

    /** @test */
    public function finance_cannot_view_users()
    {
        // Arrange
        $finance = User::factory()->create(['role' => UserRole::FINANCE]);
        Employee::factory()->create(['user_id' => $finance->id]);

        $token = $finance->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/users');

        // Assert
        $response->assertStatus(403); // Forbidden
    }

    /** @test */
    public function worker_cannot_view_users()
    {
        // Arrange
        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        Employee::factory()->create(['user_id' => $worker->id]);

        $token = $worker->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/users');

        // Assert
        $response->assertStatus(403); // Forbidden
    }

    /** @test */
    public function hr_can_create_new_user()
    {
        // Arrange
        $hr = User::factory()->create([
            'role' => 'hr',
            'email' => 'hr@example.com',
            'password' => Hash::make('password123'),
        ]);

        $token = $hr->createToken('test-token')->plainTextToken;

        $department = Department::factory()->create();
        $position = Position::factory()->create();

        // Act - lengkapi semua field yang required
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/users', [
            'name' => 'John Doe',
            'email' => 'john.doe@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'worker',
            'employee_number' => 'EMP001',
            'nik' => '1234567890123456',
            'department_id' => $department->id,
            'position_id' => $position->id,
            'join_date' => now()->format('Y-m-d'),
            'date_of_birth' => '1990-01-01',
            'place_of_birth' => 'Jakarta',
            'gender' => 'male',
            'marital_status' => 'single',
            'hire_date' => now()->format('Y-m-d'),
            'phone' => '081234567890',
            'address' => 'Jl. Test No. 123',
            'emergency_contact' => '081298765432',
            'emergency_contact_relationship' => 'Family',
        ]);

        // Assert response
        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'email'
                ],
                'message',
            ]);

        // Assert database
        $this->assertDatabaseHas('users', [
            'email' => 'john.doe@example.com',
            'name' => 'John Doe',
        ]);
    }

    /** @test */
    public function validation_fails_when_creating_user_with_invalid_data()
    {
        // Arrange
        $hr = User::factory()->create(['role' => UserRole::HR]);
        Employee::factory()->create(['user_id' => $hr->id]);

        $token = $hr->createToken('test-token')->plainTextToken;

        $invalidData = [
            'name' => '', // Empty name
            'email' => 'invalid-email', // Invalid email
            'password' => 'short', // Too short password
            'role' => 'invalid-role', // Invalid role
        ];

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/users', $invalidData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'name',
                'email',
                'password',
                'role',
            ]);
    }

    /** @test */
    public function hr_can_update_user()
    {
        // Arrange
        $hr = User::factory()->create(['role' => UserRole::HR]);
        Employee::factory()->create(['user_id' => $hr->id]);

        $userToUpdate = User::factory()->create(['role' => UserRole::WORKER]);
        $employee = Employee::factory()->create(['user_id' => $userToUpdate->id]);

        $token = $hr->createToken('test-token')->plainTextToken;

        $updateData = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'department_id' => $this->departments->last()->id,
            'is_active' => false,
        ];

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/v1/users/{$userToUpdate->id}", $updateData);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'message' => 'User updated successfully',
                'data' => [
                    'name' => 'Updated Name',
                    'email' => 'updated@example.com',
                ]
            ]);

        // Assert database
        $this->assertDatabaseHas('users', [
            'id' => $userToUpdate->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'is_active' => false,
        ]);
    }

    /** @test */
    public function hr_can_delete_user()
    {
        // Arrange
        $hr = User::factory()->create(['role' => UserRole::HR]);
        Employee::factory()->create(['user_id' => $hr->id]);

        $userToDelete = User::factory()->create();
        $employee = Employee::factory()->create(['user_id' => $userToDelete->id]);

        $userId = $userToDelete->id;
        $token = $hr->createToken('test-token')->plainTextToken;

        // Act
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->deleteJson("/api/v1/users/{$userId}");

        // Assert
        $response->assertStatus(200)
            ->assertJson(['message' => 'User deleted successfully']);

        // Assert database
        $this->assertDatabaseMissing('users', ['id' => $userId]);
        $this->assertDatabaseMissing('employees', ['user_id' => $userId]);
    }

    /** @test */
    public function worker_can_only_update_their_own_profile()
    {
        // Arrange
        $worker = User::factory()->create(['role' => UserRole::WORKER]);
        $employee = Employee::factory()->create(['user_id' => $worker->id]);

        $otherUser = User::factory()->create();
        Employee::factory()->create(['user_id' => $otherUser->id]);

        $token = $worker->createToken('test-token')->plainTextToken;

        // Act - Try to update other user (should fail)
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson("/api/v1/users/{$otherUser->id}", [
            'name' => 'Hacked Name',
        ]);

        // Assert
        $response->assertStatus(403); // Forbidden

        // Act - Update own profile (should succeed)
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson('/api/v1/employees/profile', [
            'emergency_contact' => '08123456789',
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson(['message' => 'Profile updated successfully']);

        $this->assertDatabaseHas('employees', [
            'user_id' => $worker->id,
            'emergency_contact' => '08123456789',
        ]);
    }
}
