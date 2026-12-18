<?php
declare(strict_types=1);

namespace Bungalows\models;

use PDO;

/**
 * Disponibilité d'un bungalow (R2).
 *
 * Un séjour occupe les nuits de l'arrivée (incluse) au départ (exclu).
 * Deux séjours [a1, d1) et [a2, d2) ont au moins une nuit en commun
 * si et seulement si : a1 < d2 ET a2 < d1.
 * Les comparaisons strictes rendent compatibles un départ et une arrivée le même jour.
 */
final class DisponibiliteModel
{
    /**
     * Compte les conflits d'une période avec les réservations CONFIRMEE et les fermetures,
     * en une seule requête SQL à paramètres liés.
     *
     * @param int|null $ignorerReservation id d'une réservation à ne pas compter (modification d'un séjour existant)
     * @return array{reservations: int, fermetures: int}
     */
    public static function conflits(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorerReservation = null): array
    {
        $sql = "SELECT
                    (SELECT COUNT(*) FROM reservation
                      WHERE id_bungalow = :bungalow_r
                        AND statut = 'CONFIRMEE'
                        AND arrivee < :depart_r
                        AND depart  > :arrivee_r
                        AND (:ignorer IS NULL OR id <> :ignorer)) AS reservations,
                    (SELECT COUNT(*) FROM fermeture
                      WHERE id_bungalow = :bungalow_f
                        AND debut < :depart_f
                        AND fin   > :arrivee_f) AS fermetures";
        $st = $db->prepare($sql);
        $st->bindValue(':bungalow_r', $idBungalow, PDO::PARAM_INT);
        $st->bindValue(':bungalow_f', $idBungalow, PDO::PARAM_INT);
        $st->bindValue(':arrivee_r', $arrivee);
        $st->bindValue(':arrivee_f', $arrivee);
        $st->bindValue(':depart_r', $depart);
        $st->bindValue(':depart_f', $depart);
        $st->bindValue(':ignorer', $ignorerReservation, $ignorerReservation === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $st->execute();
        $ligne = $st->fetch();

        return ['reservations' => (int) $ligne['reservations'], 'fermetures' => (int) $ligne['fermetures']];
    }

    /** Vrai si aucune réservation confirmée ni fermeture ne touche une nuit du séjour. */
    public static function estLibre(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorerReservation = null): bool
    {
        $c = self::conflits($db, $idBungalow, $arrivee, $depart, $ignorerReservation);
        return $c['reservations'] + $c['fermetures'] === 0;
    }

    /**
     * Textes de refus (liste vide si le séjour est disponible), à afficher dans la page.
     * À appeler seulement si les dates sont valides (R1) : voir tp-etudiant.md, section 2.4.
     *
     * @return string[]
     */
    public static function refus(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorerReservation = null): array
    {
        $c = self::conflits($db, $idBungalow, $arrivee, $depart, $ignorerReservation);
        $erreurs = [];
        if ($c['reservations'] > 0) {
            $erreurs[] = 'Bungalow occupé : une réservation confirmée couvre au moins une nuit de ce séjour.';
        }
        if ($c['fermetures'] > 0) {
            $erreurs[] = 'Bungalow fermé : une période de fermeture couvre au moins une nuit de ce séjour.';
        }
        return $erreurs;
    }
}