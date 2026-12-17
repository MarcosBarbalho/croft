<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Único jeito de criar usuários: o site não tem cadastro público.
 * A senha é sempre perguntada (nunca por opção) para não ficar no histórico do shell.
 */
#[Signature('app:create-user
    {--name= : The user name}
    {--email= : The user email}
    {--role= : The user role (owner or support)}')]
#[Description('Create an admin panel user')]
class CreateUserCommand extends Command
{
    public function handle(): int
    {
        $name = $this->stringOption('name');
        $email = $this->stringOption('email');
        $role = $this->stringOption('role');

        foreach (['name' => $name, 'email' => $email, 'role' => $role] as $field => $value) {
            $error = $value === null ? null : $this->validationError($field, $value);

            if ($error !== null) {
                $this->components->error($error);

                return self::FAILURE;
            }
        }

        $name ??= text(label: 'Name', required: true, validate: fn (string $value): ?string => $this->validationError('name', $value));
        $email ??= text(label: 'Email', required: true, validate: fn (string $value): ?string => $this->validationError('email', $value));

        $password = password(label: 'Password', required: true, validate: fn (string $value): ?string => $this->validationError('password', $value));
        password(
            label: 'Confirm password',
            required: true,
            validate: fn (string $value): ?string => $value === $password ? null : 'The passwords do not match.',
        );

        $role ??= (string) select(
            label: 'Role',
            options: collect(Role::cases())->mapWithKeys(fn (Role $case): array => [$case->value => $case->getLabel()])->all(),
        );

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role = Role::from($role);
        $user->email_verified_at = now();
        $user->save();

        $this->components->info("User {$user->email} created with role {$user->role->value}.");

        return self::SUCCESS;
    }

    private function stringOption(string $name): ?string
    {
        $value = $this->option($name);

        return is_string($value) ? $value : null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::defaults()],
            'role' => ['required', Rule::enum(Role::class)],
        ];
    }

    private function validationError(string $field, string $value): ?string
    {
        $errors = Validator::make([$field => $value], [$field => $this->rules()[$field]])->errors();

        return $errors->has($field) ? $errors->first($field) : null;
    }
}
