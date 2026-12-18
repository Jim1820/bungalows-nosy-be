<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Dates;

final class DateModel
{
    /** @return string[] liste des refus (vide si les dates sont acceptables) */
    public static function verifier(string $arrivee, string $depart, string $aujourdhui): array
    {
        // 1. Format et existence : si une date est invalide, SEUL ce refus s'affiche.
        $erreurs = [];
        if (Dates::lire($aujourdhui) === null) {
            $erreurs[] = "La date du jour « $aujourdhui » n'est pas une date valide (format AAAA-MM-JJ).";
        }
        if (Dates::lire($arrivee) === null) {
            $erreurs[] = "La date d'arrivée « $arrivee » n'est pas une date valide (format AAAA-MM-JJ).";
        }
        if (Dates::lire($depart) === null) {
            $erreurs[] = "La date de départ « $depart » n'est pas une date valide (format AAAA-MM-JJ).";
        }
        if ($erreurs !== []) {
            return $erreurs;
        }

        // 2. Cohérence : les dates sont valides, on peut les comparer comme du texte.
        if ($arrivee < $aujourdhui) {
            $erreurs[] = "L'arrivée ($arrivee) est dans le passé (date du jour : $aujourdhui).";
        }
        if ($depart <= $arrivee) {
            $erreurs[] = "Le départ ($depart) doit être strictement après l'arrivée ($arrivee).";
        }
        return $erreurs;
    }
}