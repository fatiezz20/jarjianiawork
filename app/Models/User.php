<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'permissions', 'destination_ids', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'destination_ids' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public const ROLES = [
        'super' => 'Super Admin',
        'admin' => 'Admin',
        'manager' => 'Destination Manager',
    ];

    public const LEGACY_ROLE_ALIASES = [
        'staff' => 'manager',
    ];

    public const MODULES = [
        'voyages' => 'Voyages',
        'destinations' => 'Destinations',
        'agences' => 'Agences',
        'groupes' => 'Groupes',
        'programmes' => 'Programmes',
        'dossiers' => 'Dossiers clients',
        'hotels' => 'Hôtels',
        'transport' => 'Transport',
        'intervenants' => 'Guides & Accompagnateurs',
        'activites' => 'Entrées & Activités',
        'supplier-payments' => 'Paiements fournisseurs',
    ];

    public const DESTINATION_MANAGER_MODULES = [
        'voyages',
        'groupes',
        'programmes',
        'dossiers',
        'hotels',
        'transport',
        'intervenants',
        'activites',
        'supplier-payments',
    ];

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super', 'admin'], true);
    }

    public function isDestinationManager(): bool
    {
        return in_array($this->role, ['manager', 'staff'], true);
    }

    public function roleForForm(): string
    {
        return self::LEGACY_ROLE_ALIASES[$this->role] ?? ($this->role ?: 'manager');
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->roleForForm()] ?? ($this->role ?? 'manager');
    }

    public function profileInitials(): string
    {
        $nameParts = preg_split('/\s+/u', trim($this->name), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = array_map(
            fn (string $namePart): string => mb_strtoupper(mb_substr($namePart, 0, 1)),
            array_slice($nameParts, 0, 2)
        );

        return implode('', $initials) ?: '?';
    }

    public function canAccessModule(string $module): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isDestinationManager()) {
            return in_array($module, self::DESTINATION_MANAGER_MODULES, true);
        }

        return in_array($module, $this->permissions ?? [], true);
    }

    public function destinationIds(): array
    {
        if ($this->isAdmin()) {
            return [];
        }

        return array_values(array_filter($this->destination_ids ?? [], is_string(...)));
    }

    public function isScopedByDestination(): bool
    {
        return ! $this->isAdmin()
            && ($this->isDestinationManager() || $this->destinationIds() !== []);
    }

    public function canAccessDestination(string $destinationId): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return in_array($destinationId, $this->destinationIds(), true);
    }
}
