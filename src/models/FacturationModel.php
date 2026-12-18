<?php
declare(strict_types=1);

namespace Bungalows\models;

use PDO;

/**
 * Remises (R8, R9). Tous les montants sont des entiers en ariary.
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
     * Calcul à partir des nuits : sous-total, remise de longue durée (R8) et net.
     *
     * @param array<int, array{nuit: string, prix: int, haute: bool}> $nuits
     * @return array{nb_nuits: int, sous_total: int, remise_type: string, remise_pct: int, remise: int, net: int}
     */
    public static function calculer(array $nuits): array
    {
        $nbNuits = count($nuits);
        $sousTotal = array_sum(array_column($nuits, 'prix'));

        $pct = self::pourcentageDuree($nbNuits);
        $remise = self::pourcentage($sousTotal, $pct);

        return [
            'nb_nuits' => $nbNuits,
            'sous_total' => $sousTotal,
            'remise_type' => $pct > 0 ? 'longue durée' : 'aucune',
            'remise_pct' => $pct,
            'remise' => $remise,
            'net' => $sousTotal - $remise,
        ];
    }
}