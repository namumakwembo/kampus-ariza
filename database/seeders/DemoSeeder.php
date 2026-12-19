<?php

namespace Database\Seeders;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $local = app()->environment('local', 'testing');
        $useLocalPassword = getenv('DEMO_USE_LOCAL_PASSWORD') === '1';
        $studentPassword = $local || $useLocalPassword ? 'KampusDemo24!' : getenv('DEMO_STUDENT_PASSWORD');
        $staffPassword = $local || $useLocalPassword ? 'KampusDemo24!' : getenv('DEMO_STAFF_PASSWORD');
        $generatedPasswords = ! $local && $studentPassword === false && $staffPassword === false;
        $rotatePassword = ! $local && ($useLocalPassword || getenv('DEMO_ROTATE_PASSWORD') === '1');

        if ($generatedPasswords) {
            $studentPassword = Str::random(24);
            $staffPassword = $studentPassword;
        }

        if (! $local && ! $useLocalPassword && (
            strlen((string) $studentPassword) < 16 ||
            strlen((string) $staffPassword) < 16
        )) {
            throw new RuntimeException('Set DEMO_STUDENT_PASSWORD and DEMO_STAFF_PASSWORD to passwords of at least 16 characters.');
        }

        DB::transaction(function () use ($studentPassword, $staffPassword, $local, $rotatePassword): void {
            $student = $this->seedAccount('ogrenci@kampus.test', 'Deniz Kaya', $studentPassword, false, $local, $rotatePassword);
            $this->seedAccount('gorevli@kampus.test', 'Ece Yılmaz', $staffPassword, true, $local, $rotatePassword);
            $this->seedReports($student);
        });

        if ($generatedPasswords || $useLocalPassword) {
            $this->command?->line("Öğrenci: ogrenci@kampus.test / {$studentPassword}");
            $this->command?->line("Görevli: gorevli@kampus.test / {$staffPassword}");
        }
    }

    private function seedAccount(string $email, string $name, string $password, bool $staff, bool $local, bool $rotatePassword): User
    {
        $user = User::firstOrCreate(['email' => $email], [
            'name' => $name,
            'password' => $password,
            'is_staff' => $staff,
        ]);

        if (! $local && ! $user->wasRecentlyCreated && (
            $user->isStaff() !== $staff ||
            (! $rotatePassword && ! Hash::check($password, $user->password))
        )) {
            throw new RuntimeException("Existing account {$email} does not match the demo role and password.");
        }

        if ($rotatePassword && ! $user->wasRecentlyCreated) {
            $user->forceFill(['password' => $password, 'remember_token' => null])->save();
        }

        if ($local && $staff && ! $user->isStaff()) {
            $user->forceFill(['is_staff' => true])->save();
        }

        return $user;
    }

    private function seedReports(User $student): void
    {
        $examples = [
            [ReportType::Request, 'Mobilya ve donanım', 'Merkez Kütüphane', '2. kat', 'Sessiz çalışma alanına ek priz', 'Pencere kenarındaki çalışma masalarına iki ek priz takılması talep ediliyor.', ReportStatus::Handled, 'Pencere kenarındaki masalara iki priz eklendi.'],
            [ReportType::Fault, 'İnternet ve ağ', 'Mühendislik Fakültesi', 'B-108', 'Laboratuvarda Wi-Fi kesintisi', 'Laboratuvarda bağlantı birkaç dakikada bir kesiliyor.', ReportStatus::Received, 'Ağ ekibine aktarıldı.'],
            [ReportType::Fault, 'Elektrik ve aydınlatma', 'Mühendislik Fakültesi', 'A-302', 'Koridor aydınlatması çalışmıyor', 'A-302 önündeki iki tavan lambası yanmıyor.', ReportStatus::Pending, null],
        ];

        foreach ($examples as $index => [$type, $category, $building, $room, $title, $description, $status, $note]) {
            $student->reports()->withTrashed()->firstOrCreate(
                ['title' => $title],
                [
                    'type' => $type, 'category' => $category, 'building' => $building, 'room' => $room,
                    'description' => $description, 'status' => $status, 'staff_note' => $note,
                    'created_at' => now()->subHours(3 - $index),
                ],
            );
        }
    }
}
