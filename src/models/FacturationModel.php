<?php
declare(strict_types=1);

namespace Bungalows\models;

use PDO;

/**
 * Remises (R8 à R10). Tous les montants sont des entiers en ariary.
 *
 * Entrée commune avec la personne A : la liste des nuits, une ligne par nuit :
 *   ['nuit' => '2027-02-04', 'prix' => 180000, 'haute' => false]
 * « prix » est le prix de la nuit (R5, R6), « haute » vaut true si la nuit est de haute saison (150 %).
 * La date du jour est toujours un paramètre.
 */
final class FacturationModel
{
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

    /**
     * Calcul à partir des nuits : sous-total, remise (R8 à R10) et net.
     *
     * @param array<int, array{nuit: string, prix: int, haute: bool}> $nuits
     * @return array{nb_nuits: int, sous_total: int, remise_type: string, remise_pct: int, remise: int,
     *               net: int, sejours_termines: int}
     */
    public static function calculer(PDO $db, array $nuits, string $email, string $jour): array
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

        return [
            'nb_nuits' => $nbNuits,
            'sous_total' => $sousTotal,
            'remise_type' => $remise['type'],
            'remise_pct' => $remise['pourcentage'],
            'remise' => $montantRemise,
            'net' => $sousTotal - $montantRemise,
            'sejours_termines' => $termines,
        ];
    }
}