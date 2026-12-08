<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Statuts d'un dépôt et transitions autorisées.
 * Correspondance avec le suivi : draft = deposited, validated = processing/ready,
 * delivered = collected, cancelled = cancelled.
 */
final class OrderStatus
{
    public const DEPOSITED = 'deposited';
    public const PROCESSING = 'processing';
    public const READY = 'ready';
    public const COLLECTED = 'collected';
    public const CANCELLED = 'cancelled';

    public const LABELS = [
        self::DEPOSITED => 'Déposé',
        self::PROCESSING => 'En traitement',
        self::READY => 'Prêt',
        self::COLLECTED => 'Retiré',
        self::CANCELLED => 'Annulé',
    ];

    /** Filtres de liste qui regroupent plusieurs statuts (liens du tableau de bord). */
    public const GROUPS = [
        'pending' => [
            'label' => 'En attente (déposé ou en traitement)',
            'statuses' => [self::DEPOSITED, self::PROCESSING],
        ],
        'not_cancelled' => [
            'label' => 'Tous sauf annulés',
            'statuses' => [self::DEPOSITED, self::PROCESSING, self::READY, self::COLLECTED],
        ],
    ];

    /** @return list<string> Statuts couverts par une valeur du filtre « statut » */
    public static function matching(string $filter): array
    {
        return self::GROUPS[$filter]['statuses'] ?? [$filter];
    }

    private const NEXT = [
        self::DEPOSITED => self::PROCESSING,
        self::PROCESSING => self::READY,
        self::READY => self::COLLECTED,
    ];

    /**
     * Statuts atteignables. L'annulation est réservée à la gestion.
     *
     * @return list<string>
     */
    public static function transitions(string $from, bool $canCancel): array
    {
        if (!isset(self::NEXT[$from])) {
            return [];
        }

        return $canCancel ? [self::NEXT[$from], self::CANCELLED] : [self::NEXT[$from]];
    }

    /** Les lignes ne changent plus une fois le linge prêt. */
    public static function isEditable(string $status): bool
    {
        return in_array($status, [self::DEPOSITED, self::PROCESSING], true);
    }
}
