<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Dates;

/**
 * Étape 1 : validation des dates d'une demande de séjour (exigence R1).
 *
 * - vraies dates, au format strict AAAA-MM-JJ (« 2027-2-5 » et « 2027-02-30 » refusées) ;
 * - arrivée pas dans le passé (arriver le jour même est permis) ;
 * - départ strictement après l'arrivée (départ = arrivée : refus).
 *
 * La date du jour est un paramètre : aucun date() dans la règle.
 */
final class DateModel
{
    /** Durée maximale d'un séjour, en nuits (R4). */
    public const NUITS_MAX = 30;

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

    /**
     * Durée maximale (R4) : 30 nuits au plus. Une nuit = une date de soir, le jour du départ n'en est pas une.
     * À appeler quand les dates sont déjà acceptées ; si une date est invalide, on ne contrôle rien ici.
     *
     * @return string[] liste des refus (vide si la durée est acceptable)
     */
    public static function verifierDuree(string $arrivee, string $depart): array
    {
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return [];
        }
        $nuits = Dates::ecartJours($arrivee, $depart);
        if ($nuits > self::NUITS_MAX) {
            return ["Le séjour dure $nuits nuits : le maximum est de " . self::NUITS_MAX . ' nuits.'];
        }
        return [];
    }
}