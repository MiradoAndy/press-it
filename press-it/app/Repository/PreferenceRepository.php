<?php

declare(strict_types=1);

namespace App\Repository;

/** Préférences d'un compte. Sans ligne enregistrée : français et notifications activées. */
class PreferenceRepository extends Repository
{
    public const LANGUAGES = ['fr' => 'Français', 'en' => 'English'];

    /** @return array{language: string, notifications: bool} */
    public function get(int $userId): array
    {
        $row = $this->one('SELECT language, notifications FROM user_preferences WHERE user_id = ?', [$userId]);

        return [
            'language' => (string) ($row['language'] ?? 'fr'),
            'notifications' => (bool) ($row['notifications'] ?? true),
        ];
    }

    public function save(int $userId, string $language, bool $notifications): void
    {
        $this->run(
            'INSERT INTO user_preferences (user_id, language, notifications) VALUES (?, ?, ?)
             ON CONFLICT (user_id) DO UPDATE SET language = excluded.language, notifications = excluded.notifications',
            [$userId, $language, (int) $notifications]
        );
    }
}
