<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([GuidelineSeeder::class, SkillSeeder::class]);

        foreach (array_filter(explode(',', config('auth.admins'))) as $entry) {
            [$email, $name] = explode('=', $entry, 2);
            $user = User::firstOrNew(['email' => strtolower(trim($email))]);
            if (! $user->exists) {
                $user->password = Str::random(64);
            }
            $user->name = trim($name);
            $user->is_admin = true;
            $user->save();
        }
    }
}
