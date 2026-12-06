<?php

namespace Database\Seeders;

use App\Models\Cookbook;
use App\Models\CookbookInvitation;
use App\Models\User;
use Illuminate\Database\Seeder;

class CookbookSeeder extends Seeder
{
    /**
     * name => [owner e-mail, published]
     */
    public const COOKBOOKS = [
        'Family Sunday' => ['ratna@example.com', true],
        'Lebaran table' => ['sari@example.com', false],
        'Weeknight dinners' => ['dimas@example.com', false],
    ];

    /**
     * Cookbooks with a few members and open invitations, so sharing can be tried right away.
     */
    public function run(): void
    {
        foreach (self::COOKBOOKS as $name => [$owner, $published]) {
            Cookbook::query()->firstOrCreate(
                ['name' => $name, 'author_id' => $this->user($owner)->author_id],
                ['is_public' => $published],
            );
        }

        // Sari shares "Lebaran table" with Ratna, who may also edit; Dimas may read "Family Sunday".
        $this->member('Lebaran table', 'ratna@example.com', ['can_read' => true, 'can_update' => true]);
        $this->member('Family Sunday', 'dimas@example.com', ['can_read' => true]);

        // Open invitations to people without an account yet.
        $this->invite('Family Sunday', 'budi@example.com');
        $this->invite('Family Sunday', 'ani@example.com');
        $this->invite('Lebaran table', 'rina@example.com');
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    private function cookbook(string $name): Cookbook
    {
        return Cookbook::query()->where('name', $name)->firstOrFail();
    }

    /**
     * @param  array<string, bool>  $grants
     */
    private function member(string $cookbook, string $email, array $grants): void
    {
        $this->cookbook($cookbook)->members()->syncWithoutDetaching([$this->user($email)->id => $grants]);
    }

    private function invite(string $cookbook, string $email): void
    {
        $cookbook = $this->cookbook($cookbook);

        if ($cookbook->invitations()->where('email', $email)->exists()) {
            return;
        }

        $cookbook->invitations()->create([
            'invited_by_user_id' => User::query()->where('author_id', $cookbook->author_id)->value('id'),
            'email' => $email,
            'can_read' => true,
            // The plain token is thrown away: these invitations only show up as "pending".
            'token_hash' => CookbookInvitation::hash(CookbookInvitation::newToken()),
            'expires_at' => now()->addDays(14),
        ]);
    }
}
