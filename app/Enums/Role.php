<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Formateur = 'formateur';
    case Etudiant = 'etudiant';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Formateur => 'Formateur',
            self::Etudiant => 'Étudiant',
        };
    }

    /** Route d'accueil de l'espace connecté pour ce rôle. */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Formateur => 'formateur.dashboard',
            self::Etudiant => 'etudiant.dashboard',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
