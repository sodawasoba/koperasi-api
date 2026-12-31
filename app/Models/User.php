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

    // Super admin memilih cabang lewat header; pengguna lain terkunci di cabangnya
    public function activeBranchId(): ?int
    {
        if ($this->role !== 'super_admin') {
            return $this->branch_id;
        }
        $id = (int) request()->header('X-Branch-Id');

        return $id && Branch::whereKey($id)->exists() ? $id : null;
    }

    public function profile(): array
    {
        return $this->only('id', 'name', 'email', 'role', 'branch_id')
            + ['branch' => Branch::find($this->branch_id)?->name];
    }
}
