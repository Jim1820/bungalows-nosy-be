<?php
declare(strict_types=1);

namespace Bungalows\models;

use PDO;

/**
 * Étape 3 : disponibilité du bungalow (exigence R2).
 *
 * Deux séjours se chevauchent s'ils ont au moins une nuit en commun, c'est-à-dire si
 *     arrivée1 < départ2   ET   arrivée2 < départ1
 * (comparaisons strictes : un départ le jour J et une arrivée le jour J ne se chevauchent pas).
 * Seules les réservations CONFIRMEE comptent. Une fermeture bloque comme une réservation
 * (début inclus, fin exclue).
 */
final class DisponibiliteModel
{
    /**
     * @param int|null $ignorerReservation numéro d'une réservation à ne pas compter (utile pour modifier un séjour)
     * @return string[] liste des refus (vide si le bungalow est libre)
     */
    public static function verifier(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorerReservation = null
    ): array {
        $erreurs = [];

        // Réservations en conflit : UNE requête qui compte, paramètres liés.
        $sql = "SELECT COUNT(*) FROM reservation
                WHERE id_bungalow = :bungalow AND statut = 'CONFIRMEE'
                  AND arrivee < :depart AND depart > :arrivee";
        $parametres = [':bungalow' => $idBungalow, ':depart' => $depart, ':arrivee' => $arrivee];
        if ($ignorerReservation !== null) {
            $sql .= ' AND id <> :ignorer';
            $parametres[':ignorer'] = $ignorerReservation;
        }
        $requete = $db->prepare($sql);
        $requete->execute($parametres);
        $conflits = (int) $requete->fetchColumn();
        if ($conflits > 0) {
            $erreurs[] = "Bungalow occupé : $conflits réservation(s) confirmée(s) occupent déjà au moins une de ces nuits.";
        }

        // Fermetures en conflit : mêmes bornes.
        $requete = $db->prepare(
            'SELECT debut, fin, motif FROM fermeture
             WHERE id_bungalow = :bungalow AND debut < :depart AND fin > :arrivee
             ORDER BY debut'
        );
        $requete->execute([':bungalow' => $idBungalow, ':depart' => $depart, ':arrivee' => $arrivee]);
        foreach ($requete->fetchAll() as $fermeture) {
            $motif = $fermeture['motif'] ?? 'sans motif';
            $erreurs[] = "Bungalow indisponible : fermeture du {$fermeture['debut']} au {$fermeture['fin']} ($motif).";
        }

        return $erreurs;
    }
}