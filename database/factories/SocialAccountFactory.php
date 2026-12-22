<?php

namespace Database\Factories;

use App\Enums\Platform;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialAccount>
 */
class SocialAccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'platform' => fake()->randomElement(Platform::cases()),
            'external_id' => fake()->unique()->uuid(),
            'display_name' => fake()->name(),
            'avatar_url' => fake()->imageUrl(),
            'access_token' => fake()->sha256(),
            'refresh_token' => fake()->sha256(),
            'token_expires_at' => now()->addHour(),
            'scopes' => fn (array $attributes) => $attributes['platform'] === Platform::Instagram
                ? ['instagram_business_basic', 'instagram_business_content_publish']
                : null,
        ];
    }

    /**
     * Indicate that the account is connected to the given platform.
     */
    public function forPlatform(Platform $platform): static
    {
        return $this->state(fn (array $attributes) => [
            'platform' => $platform,
            ...($platform === Platform::Instagram ? [
                'refresh_token' => null,
                'token_expires_at' => now()->addDays(60),
                'scopes' => ['instagram_business_basic', 'instagram_business_content_publish'],
            ] : []),
        ]);
    }

    /**
     * Indicate that the Instagram account connected directly, with a 60-day token and no Facebook Page.
     */
    public function instagramLogin(): static
    {
        return $this->forPlatform(Platform::Instagram);
    }

    /**
     * Indicate that the account's access token has expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'token_expires_at' => now()->subHour(),
        ]);
    }

    /**
     * Indicate that the platform revoked the account's access and the user must reconnect it.
     */
    public function needsReconnection(): static
    {
        return $this->state(fn (array $attributes) => [
            'reconnection_required_at' => now(),
        ]);
    }
}
