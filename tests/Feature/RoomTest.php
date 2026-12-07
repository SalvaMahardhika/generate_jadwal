<?php

namespace Tests\Feature;

use App\Models\Classes;
use App\Models\ClassSubject;
use App\Models\Room;
use App\Models\Subject;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RoomTest extends TestCase
{
    use DatabaseTransactions;

    public function test_can_list_rooms(): void
    {
        Room::create([
            'room_code' => 'TEST-LAB-1',
            'room_name' => 'Laboratorium Komputer Test',
            'room_type' => 'laboratorium',
            'capacity' => 36,
            'allow_multiclass' => false,
            'status' => 'active',
        ]);

        $response = $this->getJson('/api/v1/rooms');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonFragment(['room_code' => 'TEST-LAB-1']);
    }

    public function test_can_create_room_with_allow_multiclass(): void
    {
        $payload = [
            'room_code' => 'TEST-AULA-1',
            'room_name' => 'Aula Serbaguna Test',
            'room_type' => 'khusus',
            'capacity' => 200,
            'location' => 'Lantai 3 Gedung Utama',
            'allow_multiclass' => true,
            'status' => 'active',
        ];

        $response = $this->postJson('/api/v1/rooms', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.allow_multiclass', true);

        $this->assertDatabaseHas('rooms', [
            'room_code' => 'TEST-AULA-1',
            'allow_multiclass' => true,
        ]);
    }

    public function test_can_update_room(): void
    {
        $room = Room::create([
            'room_code' => 'TEST-R-10',
            'room_name' => 'Ruang Kelas 10 Test',
            'room_type' => 'kelas',
            'allow_multiclass' => false,
            'status' => 'active',
        ]);

        $response = $this->putJson("/api/v1/rooms/{$room->id}", [
            'room_code' => 'TEST-R-10',
            'room_name' => 'Ruang Kelas 10 Renovasi',
            'room_type' => 'kelas',
            'allow_multiclass' => true,
            'status' => 'active',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.room_name', 'Ruang Kelas 10 Renovasi')
            ->assertJsonPath('data.allow_multiclass', true);
    }

    public function test_cannot_delete_room_used_in_class_subject(): void
    {
        $room = Room::create([
            'room_code' => 'TEST-LAB-IPA',
            'room_name' => 'Lab IPA Test',
            'room_type' => 'laboratorium',
            'allow_multiclass' => false,
            'status' => 'active',
        ]);

        $subject = Subject::firstOrCreate(
            ['subject_code' => 'TEST-IPA'],
            ['subject_name' => 'IPA Test', 'category' => 'wajib', 'passing_grade' => 75, 'status' => 'active']
        );

        $class = Classes::first();
        if ($class) {
            ClassSubject::create([
                'class_id' => $class->id,
                'subject_id' => $subject->id,
                'room_id' => $room->id,
                'is_priority' => true,
                'total_jp' => 4,
                'max_jp_per_day' => 2,
                'status' => 'active',
            ]);

            $response = $this->deleteJson("/api/v1/rooms/{$room->id}");
            $response->assertStatus(422);
        }
    }
}
