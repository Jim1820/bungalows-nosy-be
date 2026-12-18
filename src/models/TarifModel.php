<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Dates;

/**
 * Niveau 2, première étape : le prix d'une nuit (exigences R5 et R6).
 *
 * Prix d'une nuit = base × saison% × week-end% / 10 000, arrondi à l'ariary le plus proche (0,5 vers le haut).
 * Tout se calcule en entiers : aucun nombre à virgule dans les montants.
 * La saison se décide nuit par nuit, d'après la date du soir.
 */
final class TarifModel
{
    public const HAUTE = 'haute';
    public const MOYENNE = 'moyenne';
    public const BASSE = 'basse';

    /** Saison d'une nuit (R5), bornes incluses. $nuit : « AAAA-MM-JJ ». */
    public static function saison(string $nuit): string
    {
        $md = substr($nuit, 5, 5); // « MM-JJ » : l'année ne compte pas, et le texte se compare comme les dates

        // Haute : 15 juillet - 15 septembre, et 15 décembre - 5 janvier (à cheval sur deux années).
        if (($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05') {
            return self::HAUTE;
        }
        // Moyenne : 1er mai - 14 juillet, et 16 septembre - 30 novembre.
        if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) {
            return self::MOYENNE;
        }
        // Basse : le reste (6 janvier - 30 avril, 1er - 14 décembre).
        return self::BASSE;
    }

    /** Pourcentage appliqué par la saison : haute 150, moyenne 120, basse 100. */
    public static function pourcentageSaison(string $saison): int
    {
        return match ($saison) {
            self::HAUTE => 150,
            self::MOYENNE => 120,
            default => 100,
        };
    }

    /** Vrai si la nuit est une nuit de vendredi ou de samedi (R6). */
    public static function estWeekEnd(string $nuit): bool
    {
        $date = Dates::lire($nuit);
        return $date !== null && in_array($date->format('N'), ['5', '6'], true); // 5 = vendredi, 6 = samedi
    }

    /** Prix d'une nuit, en ariary (R5 et R6 : les deux majorations se multiplient). */
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $saison = self::pourcentageSaison(self::saison($nuit));
        $weekEnd = self::estWeekEnd($nuit) ? 120 : 100;
        return intdiv($prixBase * $saison * $weekEnd + 5000, 10000); // + 5000 : la moitié du diviseur, pour arrondir
    }

    /**
     * Détail nuit par nuit d'un séjour : [[nuit, prix], ...] (la forme attendue par la vue).
     * Le jour du départ n'est pas une nuit.
     */
    public static function prixDesNuits(int $prixBase, string $arrivee, string $depart): array
    {
        $detail = [];
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $detail[] = [$nuit, self::prixNuit($prixBase, $nuit)];
        }
        return $detail;
    }

    /** Sous-total : somme des prix des nuits d'un détail produit par prixDesNuits(). */
    public static function sousTotal(array $detail): int
    {
        return (int) array_sum(array_column($detail, 1));
    }
}