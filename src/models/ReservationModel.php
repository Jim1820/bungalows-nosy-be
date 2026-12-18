<?php
declare(strict_types=1);

namespace Bungalows\models;

use PDO;

/**
 * Enregistrement d'une réservation (R9, R15).
 * Tous les montants sont des entiers en ariary. La date du jour est un paramètre.
 */
final class ReservationModel
{
    /**
     * Insère une réservation CONFIRMEE. L'acompte est considéré comme versé (section 2.4).
     * Cette méthode ne vérifie rien : pour réserver sans risque de double réservation, utiliser reserver().
     *
     * @param array{id_bungalow: int, nom_client: string, email: string, arrivee: string, depart: string, adultes: int, enfants: int} $saisie
     * @param array{net: int, taxe: int, acompte: int} $devis résultat de FacturationModel::calculer()
     * @return int numéro de la réservation créée
     */
    public static function enregistrer(PDO $db, array $saisie, array $devis, string $jour): int
    {
        $st = $db->prepare(
            "INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
             VALUES
                (:bungalow, :nom, :email, :arrivee, :depart, :adultes, :enfants, 'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
        );
        $st->execute([
            ':bungalow' => $saisie['id_bungalow'],
            ':nom' => $saisie['nom_client'],
            ':email' => trim($saisie['email']),
            ':arrivee' => $saisie['arrivee'],
            ':depart' => $saisie['depart'],
            ':adultes' => $saisie['adultes'],
            ':enfants' => $saisie['enfants'],
            ':net' => $devis['net'],
            ':taxe' => $devis['taxe'],
            ':verse' => $devis['acompte'],
            ':cree_le' => $jour,
        ]);
        return (int) $db->lastInsertId();
    }
}