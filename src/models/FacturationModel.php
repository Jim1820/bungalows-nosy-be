<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Dates;
use PDO;

/**
 * Remises, taxe de séjour et acompte (R8 à R12). Tous les montants sont des entiers en ariary.
 *
 * Entrée commune avec la personne A : la liste des nuits, une ligne par nuit :
 *   ['nuit' => '2027-02-04', 'prix' => 180000, 'haute' => false]
 * « prix » est le prix de la nuit (R5, R6), « haute » vaut true si la nuit est de haute saison (150 %).
 * La date du jour est toujours un paramètre.
 */
final class FacturationModel
{
    private const TAXE_PAR_ADULTE_ET_NUIT = 2000;
    private const NUITS_TAXEES_MAX = 7;
    private const ACOMPTE_POURCENTAGE = 30;
    private const JOURS_ACOMPTE_TOTAL = 7;

    /** Pourcentage arrondi à l'ariary le plus proche (0,5 vers le haut), sans nombre à virgule. */
    public static function pourcentage(int $montant, int $pourcentage): int
    {
        return intdiv($montant * $pourcentage + 50, 100);
    }

    /** R8 : 10 % à partir de 7 nuits, 15 % à partir de 14 nuits. */
    public static function pourcentageDuree(int $nbNuits): int
    {
        if ($nbNuits >= 14) {
            return 15;
        }
        return $nbNuits >= 7 ? 10 : 0;
    }

    /** R9 : 5 % dès 2 séjours terminés, 8 % dès 5. Aucune remise si une nuit est de haute saison. */
    public static function pourcentageFidelite(int $sejoursTermines, bool $contientHauteSaison): int
    {
        if ($contientHauteSaison) {
            return 0;
        }
        if ($sejoursTermines >= 5) {
            return 8;
        }
        return $sejoursTermines >= 2 ? 5 : 0;
    }

    /**
     * R9 : séjours terminés du client = réservations CONFIRMEE dont le départ est à la date du jour ou avant.
     * Le courriel identifie le client, majuscules et espaces autour ignorés.
     */
    public static function sejoursTermines(PDO $db, string $email, string $jour): int
    {
        $st = $db->prepare(
            "SELECT COUNT(*) FROM reservation
              WHERE LOWER(TRIM(email)) = :email
                AND statut = 'CONFIRMEE'
                AND depart <= :jour"
        );
        $st->execute([':email' => strtolower(trim($email)), ':jour' => $jour]);
        return (int) $st->fetchColumn();
    }

    /**
     * R10 : les remises ne se cumulent pas, la plus forte l'emporte, la longue durée à égalité.
     *
     * @return array{type: string, pourcentage: int}
     */
    public static function choisirRemise(int $pctDuree, int $pctFidelite): array
    {
        if ($pctDuree === 0 && $pctFidelite === 0) {
            return ['type' => 'aucune', 'pourcentage' => 0];
        }
        if ($pctDuree >= $pctFidelite) {
            return ['type' => 'longue durée', 'pourcentage' => $pctDuree];
        }
        return ['type' => 'fidélité', 'pourcentage' => $pctFidelite];
    }

    /** R11 : 2 000 Ar par adulte et par nuit, sur les 7 premières nuits. Jamais remisée. */
    public static function taxe(int $adultes, int $nbNuits): int
    {
        return self::TAXE_PAR_ADULTE_ET_NUIT * $adultes * min($nbNuits, self::NUITS_TAXEES_MAX);
    }

    /**
     * R12 : 30 % du net, arrondi au millier supérieur, sans dépasser le net.
     * Arrivée dans moins de 7 jours : le net entier.
     */
    public static function acompte(int $net, string $arrivee, string $jour): int
    {
        if (Dates::ecartJours($jour, $arrivee) < self::JOURS_ACOMPTE_TOTAL) {
            return $net;
        }
        $trenteArrondiAuMillier = intdiv($net * self::ACOMPTE_POURCENTAGE + 99999, 100000) * 1000;
        return min($net, $trenteArrondiAuMillier);
    }

    /**
     * Calcul complet à partir des nuits (R8 à R12).
     *
     * @param array<int, array{nuit: string, prix: int, haute: bool}> $nuits
     * @return array{nb_nuits: int, sous_total: int, remise_type: string, remise_pct: int, remise: int,
     *               net: int, taxe: int, total: int, acompte: int, sejours_termines: int}
     */
    public static function calculer(PDO $db, array $nuits, int $adultes, string $email, string $arrivee, string $jour): array
    {
        $nbNuits = count($nuits);
        $sousTotal = array_sum(array_column($nuits, 'prix'));
        $hauteSaison = in_array(true, array_column($nuits, 'haute'), true);

        $termines = self::sejoursTermines($db, $email, $jour);
        $remise = self::choisirRemise(
            self::pourcentageDuree($nbNuits),
            self::pourcentageFidelite($termines, $hauteSaison)
        );
        $montantRemise = self::pourcentage($sousTotal, $remise['pourcentage']);
        $net = $sousTotal - $montantRemise;
        $taxe = self::taxe($adultes, $nbNuits);

        return [
            'nb_nuits' => $nbNuits,
            'sous_total' => $sousTotal,
            'remise_type' => $remise['type'],
            'remise_pct' => $remise['pourcentage'],
            'remise' => $montantRemise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $net + $taxe,
            'acompte' => self::acompte($net, $arrivee, $jour),
            'sejours_termines' => $termines,
        ];
    }
}