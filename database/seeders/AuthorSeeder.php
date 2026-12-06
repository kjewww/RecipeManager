<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\User;
use Illuminate\Database\Seeder;

class AuthorSeeder extends Seeder
{
    /**
     * Demo users (Figma sample data). Every account uses the password "password".
     */
    public const USERS = [
        'ratna@example.com' => 'Ibu Ratna',
        'dimas@example.com' => 'Dimas',
        'sari@example.com' => 'Sari',
    ];

    /**
     * Run the database seeds. Safe to run again: existing accounts are kept.
     */
    public function run(): void
    {
        // The administrator comes from MAIL_FROM_ADDRESS / MAIL_FROM_NAME.
        $this->user((string) config('mail.from.address'), (string) config('mail.from.name'), admin: true);

        foreach (self::USERS as $email => $name) {
            $this->user($email, $name);
        }
    }

    private function user(string $email, string $name, bool $admin = false): void
    {
        if (User::query()->where('email', $email)->exists()) {
            return;
        }

        User::factory()->create([
            'author_id' => Author::query()->firstOrCreate(['name' => $name])->id,
            'email' => $email,
            'admin' => $admin,
        ]);
    }
}
