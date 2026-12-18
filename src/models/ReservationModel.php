<?php
declare(strict_types=1);

namespace Bungalows\models;

use PDO;
use PDOException;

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

    /**
     * R15 : vérifie la disponibilité et enregistre dans UNE transaction verrouillée dès le début.
     * BEGIN IMMEDIATE prend le verrou d'écriture avant la vérification : un second client attend
     * ou est refusé, il ne peut pas s'intercaler entre la vérification et l'insertion.
     * La transaction est fermée dans tous les cas : COMMIT en cas de succès, ROLLBACK sinon
     * (refus ou exception, qui est alors relancée).
     *
     * @return array{ok: bool, id: int|null, erreurs: string[]}
     */
    public static function reserver(PDO $db, array $saisie, array $devis, string $jour): array
    {
        try {
            $db->exec('BEGIN IMMEDIATE');
        } catch (PDOException $e) {
            if (self::estVerrou($e)) {
                return ['ok' => false, 'id' => null, 'erreurs' => ['Un autre client est en train de réserver. Réessayez dans un instant.']];
            }
            throw $e;
        }

        $ouverte = true; // PDO::inTransaction() ne voit pas un BEGIN lancé avec exec() : on suit l'état nous-mêmes
        try {
            $erreurs = DisponibiliteModel::verifier($db, $saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart']);
            if ($erreurs) {
                return ['ok' => false, 'id' => null, 'erreurs' => $erreurs];
            }
            $id = self::enregistrer($db, $saisie, $devis, $jour);
            $db->exec('COMMIT');
            $ouverte = false;
            return ['ok' => true, 'id' => $id, 'erreurs' => []];
        } finally {
            if ($ouverte) {
                $db->exec('ROLLBACK');
            }
        }
    }

    /** Vrai si l'erreur vient d'une base verrouillée par une autre connexion (SQLITE_BUSY). */
    private static function estVerrou(PDOException $e): bool
    {
        return stripos($e->getMessage(), 'locked') !== false || stripos($e->getMessage(), 'busy') !== false;
    }
}