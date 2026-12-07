<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        Room::truncate();
        Schema::enableForeignKeyConstraints();

        $rooms = [
            // Ruang Kelas Teori (Eksklusif per kelas)
            [
                'room_code' => 'RK-01',
                'room_name' => 'Ruang Kelas 1',
                'room_type' => 'kelas',
                'capacity' => 30,
                'location' => 'Gedung A Lantai 1',
                'allow_multiclass' => false,
                'status' => 'active',
            ],
            [
                'room_code' => 'RK-02',
                'room_name' => 'Ruang Kelas 2',
                'room_type' => 'kelas',
                'capacity' => 30,
                'location' => 'Gedung A Lantai 1',
                'allow_multiclass' => false,
                'status' => 'active',
            ],
            [
                'room_code' => 'RK-03',
                'room_name' => 'Ruang Kelas 3',
                'room_type' => 'kelas',
                'capacity' => 32,
                'location' => 'Gedung A Lantai 2',
                'allow_multiclass' => false,
                'status' => 'active',
            ],
            [
                'room_code' => 'RK-04',
                'room_name' => 'Ruang Kelas 4',
                'room_type' => 'kelas',
                'capacity' => 32,
                'location' => 'Gedung A Lantai 2',
                'allow_multiclass' => false,
                'status' => 'active',
            ],
            [
                'room_code' => 'RK-05',
                'room_name' => 'Ruang Kelas 5',
                'room_type' => 'kelas',
                'capacity' => 32,
                'location' => 'Gedung B Lantai 1',
                'allow_multiclass' => false,
                'status' => 'active',
            ],
            [
                'room_code' => 'RK-06',
                'room_name' => 'Ruang Kelas 6',
                'room_type' => 'kelas',
                'capacity' => 32,
                'location' => 'Gedung B Lantai 1',
                'allow_multiclass' => false,
                'status' => 'active',
            ],

            // Laboratorium & Praktikum (Eksklusif)
            [
                'room_code' => 'LAB-KOMP',
                'room_name' => 'Laboratorium Komputer & AI',
                'room_type' => 'laboratorium',
                'capacity' => 36,
                'location' => 'Gedung C Lantai 2',
                'allow_multiclass' => false,
                'status' => 'active',
            ],
            [
                'room_code' => 'LAB-IPA',
                'room_name' => 'Laboratorium IPA & Praktikum Sains',
                'room_type' => 'laboratorium',
                'capacity' => 36,
                'location' => 'Gedung C Lantai 1',
                'allow_multiclass' => false,
                'status' => 'active',
            ],

            // Ruangan Khusus Seni & Budaya (Eksklusif)
            [
                'room_code' => 'R-SENI',
                'room_name' => 'Ruang Kesenian & Budaya',
                'room_type' => 'khusus',
                'capacity' => 35,
                'location' => 'Gedung B Lantai 2',
                'allow_multiclass' => false,
                'status' => 'active',
            ],

            // Ruangan Khusus Multi-Kelas (Dapat dipakai bersamaan)
            [
                'room_code' => 'PERPUS',
                'room_name' => 'Perpustakaan & Ruang Literasi',
                'room_type' => 'khusus',
                'capacity' => 50,
                'location' => 'Gedung Utama Lantai 1',
                'allow_multiclass' => true,
                'status' => 'active',
            ],
            [
                'room_code' => 'AULA',
                'room_name' => 'Aula Serbaguna',
                'room_type' => 'khusus',
                'capacity' => 200,
                'location' => 'Gedung Serbaguna',
                'allow_multiclass' => true,
                'status' => 'active',
            ],

            // Area Outdoor (Dapat menampung multi-kelas)
            [
                'room_code' => 'LAP-UTAMA',
                'room_name' => 'Lapangan Olahraga & Upacara',
                'room_type' => 'outdoor',
                'capacity' => 300,
                'location' => 'Area Terbuka Utama',
                'allow_multiclass' => true,
                'status' => 'active',
            ],
        ];

        foreach ($rooms as $room) {
            Room::updateOrCreate(
                ['room_code' => $room['room_code']],
                $room
            );
        }
    }
}
