<?php

declare(strict_types=1);

namespace App\Support;

/** Validation côté serveur : une erreur au maximum par champ. */
final class Validator
{
    /** @var array<string,string> */
    private array $errors = [];

    /** @param array<string,mixed> $data */
    public function __construct(private array $data)
    {
    }

    public function value(string $field): string
    {
        $value = $this->data[$field] ?? '';

        return is_scalar($value) ? trim((string) $value) : '';
    }

    public function text(string $field, string $label, int $max = 100, bool $required = true): string
    {
        $value = $this->value($field);
        if ($value === '' && $required) {
            $this->addError($field, "{$label} est obligatoire.");
        } elseif (mb_strlen($value) > $max) {
            $this->addError($field, "{$label} : {$max} caractères au maximum.");
        }

        return $value;
    }

    public function email(string $field, bool $required = true): string
    {
        $value = mb_strtolower($this->text($field, "L'e-mail", 150, $required));
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, "L'adresse e-mail n'est pas valide.");
        }

        return $value;
    }

    public function phone(string $field): string
    {
        $value = $this->text($field, 'Le téléphone', 20);
        if ($value !== '' && preg_match('/^\+?[0-9 ]{7,20}$/', $value) !== 1) {
            $this->addError($field, 'Téléphone : chiffres et espaces uniquement (7 à 20).');
        }

        return $value;
    }

    public function integer(string $field, string $label, int $min = 0, int $max = 100000000): int
    {
        $value = filter_var($this->value($field), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => $max],
        ]);
        if ($value === false) {
            $this->addError($field, "{$label} : nombre entier entre {$min} et {$max}.");

            return $min;
        }

        return $value;
    }

    public function date(string $field, string $label): string
    {
        $value = $this->value($field);
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            $this->addError($field, "{$label} : date non valide.");
        }

        return $value;
    }

    public function newPassword(string $field): string
    {
        $value = (string) ($this->data[$field] ?? '');
        // 8 caractères minimum (choix du projet, voir docs/note-recherche.md) ; 72 octets : limite de bcrypt.
        if (mb_strlen($value) < 8 || strlen($value) > 72) {
            $this->addError($field, 'Mot de passe : entre 8 et 72 caractères.');
        }

        return $value;
    }

    public function addError(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string,string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
