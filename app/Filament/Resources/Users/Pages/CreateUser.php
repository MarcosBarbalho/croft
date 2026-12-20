<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\Role;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Support\Value;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * `role` não é mass assignable; é definido explicitamente aqui.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $user = new User($data);
        $user->role = $data['role'] instanceof Role ? $data['role'] : Role::from(Value::string($data['role']));
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }
}
