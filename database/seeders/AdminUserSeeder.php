<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('manager.admin.email');

        // No built-in admin password: it must come from .env.
        if (! $email || ! config('manager.admin.password')) {
            $this->command?->warn('Admin not seeded: set MANAGER_ADMIN_EMAIL and MANAGER_ADMIN_PASSWORD in .env.');

            return;
        }

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => config('manager.admin.name'),
                'password' => config('manager.admin.password'),
                'is_admin' => true,
                'email_verified_at' => now(),
            ],
        );

        if (! $user->wasRecentlyCreated) {
            $user->forceFill([
                'name' => $user->name ?: config('manager.admin.name'),
                'is_admin' => true,
            ])->save();
        }
    }
}
