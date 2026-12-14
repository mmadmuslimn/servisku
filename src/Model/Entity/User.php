<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\ORM\Entity;

class User extends Entity
{
    protected array $_accessible = [
        'workshop_id' => true,
        'name' => true,
        'email' => true,
        'phone' => true,
        'password' => true,
        'role' => true,
        'remember_token' => true,
        'created_at' => true,
        'updated_at' => true,
        'workshop' => true,
        'vehicles' => true,
    ];

    protected array $_hidden = [
        'password',
        'remember_token',
    ];

    protected function _setPassword(string $password): ?string
    {
        if (strlen($password) > 0) {
            return (new DefaultPasswordHasher())->hash($password);
        }

        return null;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isWorkshop(): bool
    {
        return $this->role === 'workshop';
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }
}
