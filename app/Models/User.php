<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;
    use HasApiTokens;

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
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $u) {
            if ($u->role !== 'super_admin') {
                $u->branch_id ??= Branch::min('id');
            }
        });
    }

    // Super admin tidak terikat cabang, sehingga tidak bisa membuka data cabang mana pun
    public function activeBranchId(): ?int
    {
        return $this->role === 'super_admin' ? null : $this->branch_id;
    }

    public function profile(): array
    {
        $branch = Branch::with('cooperative')->find($this->branch_id);

        return $this->only('id', 'name', 'email', 'role', 'branch_id')
            + ['branch' => $branch?->name, 'cooperative' => $branch?->cooperative?->name];
    }
}
