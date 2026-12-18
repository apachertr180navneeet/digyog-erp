<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id', 'name', 'email', 'password', 'is_active', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role()
    {
        return $this->role_id ? DB::table('roles')->where('id', $this->role_id)->first() : null;
    }

    public function roleSlug(): string
    {
        return $this->role()?->slug ?? 'employee';
    }

    public function roleName(): string
    {
        return $this->role()?->name ?? 'Employee';
    }

    public function hasRole(string ...$slugs): bool
    {
        return in_array($this->roleSlug(), $slugs, true);
    }

    public function hasPermission(string $slug): bool
    {
        if ($this->roleSlug() === 'admin') {
            return true;
        }
        if (!$this->role_id) {
            return false;
        }
        return DB::table('role_permissions')
            ->join('permissions', 'role_permissions.permission_id', '=', 'permissions.id')
            ->where('role_permissions.role_id', $this->role_id)
            ->where('permissions.slug', $slug)
            ->exists();
    }

    public function employee()
    {
        return DB::table('employees')->where('user_id', $this->id)->first();
    }

    public function freelancer()
    {
        return DB::table('freelancers')->where('user_id', $this->id)->first();
    }
}
