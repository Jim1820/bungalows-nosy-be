<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Dates;

/**
 * Niveau 3, première étape : la pénalité d'annulation (exigence R13).
 *
 * La pénalité est un pourcentage du NET, selon le nombre de jours entre la date d'annulation et l'arrivée :
 *     14 jours ou plus : 0 %      7 à 13 jours : 30 %      2 à 6 jours : 70 %      0 ou 1 jour (ou arrivée dépassée) : 100 %
 * Pénalité arrondie à l'ariary le plus proche (0,5 vers le haut).
 *     remboursement = max(0, versé − pénalité)       reste dû = max(0, pénalité − versé)
 *
 * Tous les montants sont des entiers en ariary. La date d'annulation est un paramètre : aucun date() ici.
 * R14 : si la nuit d'arrivée est en haute saison, les seuils de jours sont doublés.
 */
final class AnnulationModel
{
    /** Nombre de jours de la date d'annulation à l'arrivée (négatif si l'arrivée est déjà dépassée). */
    public static function joursAvantArrivee(string $dateAnnulation, string $arrivee): int
    {
        return Dates::ecartJours($dateAnnulation, $arrivee);
    }

    /** Pourcentage de pénalité selon le nombre de jours avant l'arrivée (R13 et R14). */
    public static function pourcentagePenalite(int $jours, bool $hauteSaison = false): int
    {
        $seuilSansPenalite = $hauteSaison ? 28 : 14;
        $seuilTrente = $hauteSaison ? 14 : 7;
        $seuilSoixanteDix = $hauteSaison ? 4 : 2;

        if ($jours >= $seuilSansPenalite) {
            return 0;
        }
        if ($jours >= $seuilTrente) {
            return 30;
        }
        if ($jours >= $seuilSoixanteDix) {
            return 70;
        }
        return 100;
    }

    /** Pénalité en ariary : pourcentage du net, arrondi à l'ariary le plus proche (0,5 vers le haut). */
    public static function penalite(int $net, int $pourcentage): int
    {
        return intdiv($net * $pourcentage + 50, 100);
    }

    /** Somme rendue au client : ce qu'il a versé moins la pénalité, jamais négative. */
    public static function remboursement(int $verse, int $penalite): int
    {
        return max(0, $verse - $penalite);
    }

    /** Somme que le client doit encore payer : la partie de la pénalité que son versement ne couvre pas. */
    public static function resteDu(int $verse, int $penalite): int
    {
        return max(0, $penalite - $verse);
    }

    /**
     * Calcul complet d'une annulation (R13).
     *
     * @return array{jours: int, pourcentage: int, penalite: int, remboursement: int, reste_du: int}
     */
    public static function calculer(int $net, int $verse, string $arrivee, string $dateAnnulation): array
    {
        $jours = self::joursAvantArrivee($dateAnnulation, $arrivee);
        $hauteSaison = TarifModel::saison($arrivee) === TarifModel::HAUTE;
        $pourcentage = self::pourcentagePenalite($jours, $hauteSaison);
        $penalite = self::penalite($net, $pourcentage);

        return [
            'jours' => $jours,
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => self::remboursement($verse, $penalite),
            'reste_du' => self::resteDu($verse, $penalite),
        ];
    }
}