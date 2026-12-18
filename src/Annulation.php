<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Penalite d'annulation (R13). Montants en ariary, entiers. */
final class Annulation
{
    // Seuils en jours avant l'arrivee
    public const SEUIL_GRATUIT = 14;   // 14 jours ou plus : 0 %
    public const SEUIL_30 = 7;         // 7 a 13 jours : 30 %
    public const SEUIL_70 = 2;         // 2 a 6 jours : 70 %, sinon 100 %

    /** Pourcentage de penalite selon le nombre de jours avant arrive. En haute saison (R14), les seuils en jours sont doubles. */
    public static function pourcentage(int $joursAvant, bool $hauteSaison = false): int
    {
        $gratuit = $hauteSaison ? 28 : self::SEUIL_GRATUIT;
        $palier30 = $hauteSaison ? 14 : self::SEUIL_30;
        $palier70 = $hauteSaison ? 4 : self::SEUIL_70;

        if ($joursAvant >= $gratuit) {
            return 0;
        }
        if ($joursAvant >= $palier30) {
            return 30;
        }
        if ($joursAvant >= $palier70) {
            return 70;
        }
        return 100;
    }

    /** Penalite en ariary : pourcentage du net, arrondi a l'entier le plus proche (0,5 vers le haut). */
    public static function montantPenalite(int $net, int $pourcentage): int
    {
        return intdiv($net * $pourcentage + 50, 100);
    }

   
    public static function calculer(int $net, int $verse, string $arrivee, string $dateAnnulation): array
    {
        $jours = Dates::ecartJours($dateAnnulation, $arrivee);
        // R14 : seule la nuit d'arrivee compte pour les seuils doubles
        $pourcentage = self::pourcentage($jours, Saisons::estHaute($arrivee));
        $penalite = self::montantPenalite($net, $pourcentage);

        return [
            'jours' => $jours,
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }

    /**
     * Annulation logique d'une reservation : statut ANNULEE, penalite,
     * remboursement et date d'annulation enregistres. Jamais de DELETE.
     * Retourne ['ok' => bool, 'texte' => string, ...champs du calcul].
     */
    public static function annuler(PDO $db, int $id, string $jour): array
    {
        $stmt = $db->prepare('SELECT * FROM reservation WHERE id = ?');
        $stmt->execute([$id]);
        $r = $stmt->fetch();

        if ($r === false) {
            return ['ok' => false, 'texte' => 'Reservation inconnue.'];
        }
        if ($r['statut'] === 'ANNULEE') {
            return ['ok' => false, 'texte' => 'Cette reservation est deja annulee.'];
        }
        if (Dates::lire($jour) === null) {
            return ['ok' => false, 'texte' => "Date d'annulation invalide."];
        }
        if ($jour >= $r['depart']) {
            return ['ok' => false, 'texte' => 'Sejour termine : annulation impossible.'];
        }

        $calcul = self::calculer((int) $r['net'], (int) $r['verse'], $r['arrivee'], $jour);

        $stmt = $db->prepare(
            "UPDATE reservation
             SET statut = 'ANNULEE', penalite = ?, remboursement = ?, annulee_le = ?
             WHERE id = ?"
        );
        $stmt->execute([$calcul['penalite'], $calcul['remboursement'], $jour, $id]);

        return $calcul + [
            'ok' => true,
            'texte' => sprintf(
                'Reservation annulee : penalite %d Ar, remboursement %d Ar, reste du %d Ar.',
                $calcul['penalite'],
                $calcul['remboursement'],
                $calcul['reste_du']
            ),
        ];
    }
}