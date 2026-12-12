<?php

namespace Database\Seeders;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\CampusReport;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403);

        $student = User::firstOrCreate(['email' => 'ogrenci@kampus.test'], [
            'name' => 'Deniz Kaya',
            'password' => 'KampusDemo24!',
        ]);

        $staff = User::firstOrCreate(['email' => 'gorevli@kampus.test'], [
            'name' => 'Ece Yılmaz',
            'password' => 'KampusDemo24!',
        ]);
        $staff->forceFill(['is_staff' => true])->save();

        $examples = [
            [ReportType::Request, 'Mobilya ve donanım', 'Merkez Kütüphane', '2. kat', 'Sessiz çalışma alanına ek priz', 'Pencere kenarındaki çalışma masalarına iki ek priz takılması talep ediliyor.', ReportStatus::Handled, 'Pencere kenarındaki masalara iki priz eklendi.'],
            [ReportType::Fault, 'İnternet ve ağ', 'Mühendislik Fakültesi', 'B-108', 'Laboratuvarda Wi-Fi kesintisi', 'Laboratuvarda bağlantı birkaç dakikada bir kesiliyor.', ReportStatus::Received, 'Ağ ekibine aktarıldı.'],
            [ReportType::Fault, 'Elektrik ve aydınlatma', 'Mühendislik Fakültesi', 'A-302', 'Koridor aydınlatması çalışmıyor', 'A-302 önündeki iki tavan lambası yanmıyor.', ReportStatus::Pending, null],
        ];

        foreach ($examples as $index => [$type, $category, $building, $room, $title, $description, $status, $note]) {
            if (! CampusReport::withTrashed()->where('user_id', $student->id)->where('title', $title)->exists()) {
                CampusReport::factory()->for($student, 'reporter')->create([
                    'type' => $type, 'category' => $category, 'building' => $building, 'room' => $room,
                    'title' => $title, 'description' => $description, 'status' => $status, 'staff_note' => $note,
                    'created_at' => now()->subHours(3 - $index),
                ]);
            }
        }
    }
}
