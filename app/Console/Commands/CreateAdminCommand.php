<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

#[Signature('recyclemate:create-admin
    {--name= : Nama lengkap admin}
    {--email= : Alamat email admin}
    {--password= : Kata sandi admin}')]
#[Description('Buat akun admin pertama untuk instalasi produksi')]
class CreateAdminCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nama lengkap admin');
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Alamat email admin'))));
        $password = $this->option('password') ?: $this->secret('Kata sandi admin (minimal 8 karakter)');

        $validated = $this->validateInput([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);

        if ($validated === null) {
            return self::FAILURE;
        }

        $admin = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        $admin->forceFill([
            'role' => UserRole::Admin,
            'point_balance' => 0,
            'email_verified_at' => now(),
        ])->save();

        $this->components->info("Akun admin {$admin->email} berhasil dibuat.");

        return self::SUCCESS;
    }

    /**
     * Validate the admin account input, reporting errors without throwing.
     *
     * @param  array<string, string|null>  $input
     * @return array{name: string, email: string, password: string}|null
     */
    private function validateInput(array $input): ?array
    {
        try {
            /** @var array{name: string, email: string, password: string} $validated */
            $validated = Validator::make($input, [
                'name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', Password::defaults()],
            ], [
                'email.unique' => 'Email ini sudah terdaftar.',
            ])->validate();
        } catch (ValidationException $exception) {
            foreach (Arr::flatten($exception->errors()) as $message) {
                $this->components->error($message);
            }

            return null;
        }

        return $validated;
    }
}
