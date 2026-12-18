<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\AccessToken;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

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
            'is_admin' => 'boolean',
        ];
    }

    public function canUseLibrary(): bool
    {
        return in_array($this->libraryAccess(), ['read', 'write'], true);
    }

    public function canSaveArtifacts(): bool
    {
        return $this->libraryAccess() === 'write';
    }

    private function libraryAccess(): string
    {
        $token = $this->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            return self::tokenAccess($token);
        }
        if ($token instanceof AccessToken) {
            return DB::table('library_permissions')->where('user_id', $this->id)
                ->where('client_id', $token->oauth_client_id)->value('access') ?? 'none';
        }

        return 'none';
    }

    public static function tokenAccess(PersonalAccessToken $token): string
    {
        $abilities = $token->abilities ?? [];
        if (in_array('library:write', $abilities, true)) {
            return 'write';
        }

        return in_array('library:read', $abilities, true) ? 'read' : 'none';
    }

    public function setLibraryAccess(string $client, string $access): void
    {
        DB::table('library_permissions')->upsert([
            'user_id' => $this->id, 'client_id' => $client, 'access' => $access,
        ], ['user_id', 'client_id'], ['access']);
    }
}
