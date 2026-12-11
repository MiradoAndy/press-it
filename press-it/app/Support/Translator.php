<?php

declare(strict_types=1);

namespace App\Support;

use App\Repository\PreferenceRepository;

/**
 * Libellés dans la langue du compte connecté. Le texte français sert de clé :
 * un texte sans traduction reste affiché en français.
 */
class Translator
{
    private ?string $language = null;

    /** @var array<string,string>|null */
    private ?array $texts = null;

    public function __construct(private Auth $auth, private PreferenceRepository $preferences)
    {
    }

    public function language(): string
    {
        if ($this->language === null) {
            $id = $this->auth->id();
            $this->language = $id === 0 ? 'fr' : $this->preferences->get($id)['language'];
        }

        return $this->language;
    }

    public function translate(string $text): string
    {
        if ($this->texts === null) {
            $file = dirname(__DIR__) . '/lang/' . $this->language() . '.php';
            $this->texts = is_file($file) ? require $file : [];
        }

        return $this->texts[$text] ?? $text;
    }
}
