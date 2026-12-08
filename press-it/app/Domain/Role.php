<?php

declare(strict_types=1);

namespace App\Domain;

/** Rôles des comptes. Le visiteur est une personne sans compte connecté. */
final class Role
{
    public const EMPLOYEE = 'employee';
    public const MANAGER = 'manager';
    public const ADMIN = 'admin';

    public const LABELS = [
        self::EMPLOYEE => 'Employé',
        self::MANAGER => 'Gestionnaire',
        self::ADMIN => 'Administrateur',
    ];

    /** Rôles autorisés pour les actions de gestion. */
    public const MANAGEMENT = [self::MANAGER, self::ADMIN];
}
