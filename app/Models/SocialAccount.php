<?php

namespace App\Models;

use App\Enums\Platform;
use Database\Factories\SocialAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property Platform $platform
 * @property string $external_id
 * @property string $display_name
 * @property string $access_token
 * @property string|null $refresh_token
 * @property Carbon|null $token_expires_at
 * @property list<string>|null $scopes
 * @property string|null $avatar_url
 * @property Carbon|null $reconnection_required_at
 * @property Carbon|null $api_data_refreshed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['platform', 'external_id', 'display_name', 'scopes', 'avatar_url', 'access_token', 'refresh_token', 'token_expires_at', 'reconnection_required_at', 'api_data_refreshed_at'])]
#[Hidden(['access_token', 'refresh_token'])]
class SocialAccount extends Model
{
    /** @use HasFactory<SocialAccountFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'platform' => Platform::class,
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'reconnection_required_at' => 'datetime',
            'api_data_refreshed_at' => 'datetime',
            'scopes' => 'array',
        ];
    }

    /**
     * Whether this Instagram account connected directly, with a 60-day Instagram token, instead of through a Facebook Page.
     */
    public function usesInstagramLogin(): bool
    {
        return in_array('instagram_business_content_publish', $this->scopes ?? [], true);
    }

    /**
     * Whether publishing to this account is blocked until the user connects it again: the platform
     * revoked access, the token expired and the platform offers no way to refresh it afterwards, or
     * it is an Instagram account connected through a Facebook Page, which is no longer supported.
     */
    public function needsReconnection(): bool
    {
        if ($this->reconnection_required_at !== null) {
            return true;
        }

        if ($this->platform === Platform::Instagram && ! $this->usesInstagramLogin()) {
            return true;
        }

        if ($this->token_expires_at === null || $this->token_expires_at->isFuture()) {
            return false;
        }

        return match ($this->platform) {
            Platform::Instagram => true,
            Platform::Threads => true,
            Platform::LinkedIn => ! $this->refresh_token,
            Platform::YouTube, Platform::TikTok, Platform::Facebook => false,
        };
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Publication, $this>
     */
    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class);
    }
}
