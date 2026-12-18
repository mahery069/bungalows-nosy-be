<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Bungalows\Saisons;
use Bungalows\Dates;

/** Devis : sous-total, remises, non-cumul, net, taxe, acompte (R8 à R12, R9). */
final class Devis
{
    // Constantes pour éviter les valeurs en dur
    private const SEUIL_10 = 7;
    private const SEUIL_15 = 14;
    private const PCT_10 = 10;
    private const PCT_15 = 15;

    // R9 : fidélité
    private const PCT_FID_5 = 5;
    private const PCT_FID_8 = 8;
    private const SEUIL_FID_5 = 2;
    private const SEUIL_FID_8 = 5;

    // R11 : taxe de séjour
    private const TAXE_PAR_ADULTE_NUIT = 2000;
    private const TAXE_MAX_NUITS = 7;

    // R12 : acompte
    private const PCT_ACOMPTE = 30;
    private const SEUIL_ACOMPTE_NET = 7; // jours avant arrivée

    /** % remise durée : 0, 10 ou 15. */
    public static function pourcentageDuree(int $nbNuits): int
    {
        if ($nbNuits >= self::SEUIL_15) return self::PCT_15;
        if ($nbNuits >= self::SEUIL_10) return self::PCT_10;
        return 0;
    }

    /** Compte les séjours terminés (CONFIRMEE, depart <= jour). Email normalisé. */
    public static function compterSejoursTermines(PDO $db, string $email, string $jour): int
    {
        $emailNorm = strtolower(trim($email));
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM reservation
             WHERE LOWER(TRIM(email)) = :email
               AND statut = \'CONFIRMEE\'
               AND depart <= :jour'
        );
        $stmt->execute([':email' => $emailNorm, ':jour' => $jour]);
        return (int) $stmt->fetchColumn();
    }

    /** % fidélité : 0, 5 ou 8. Ne s'applique pas si nuit haute saison. */
    public static function pourcentageFidelite(int $sejoursTermines, bool $nuitHauteSaison): int
    {
        if ($nuitHauteSaison) return 0;
        if ($sejoursTermines >= self::SEUIL_FID_8) return self::PCT_FID_8;
        if ($sejoursTermines >= self::SEUIL_FID_5) return self::PCT_FID_5;
        return 0;
    }

    /** R10 : non-cumul. Choisit la remise la plus forte. Égalité -> durée. */
    public static function choisirRemise(int $pctDuree, int $pctFidelite): array
    {
        if ($pctDuree === 0 && $pctFidelite === 0) {
            return ['type' => 'aucune', 'pourcentage' => 0];
        }
        if ($pctDuree >= $pctFidelite) {
            return ['type' => 'duree', 'pourcentage' => $pctDuree];
        }
        return ['type' => 'fidelite', 'pourcentage' => $pctFidelite];
    }

    /** R11 : taxe de séjour. 2000 Ar/adulte/nuit, max 7 nuits, enfants exonérés. */
    public static function taxe(int $adultes, int $nbNuits): int
    {
        $nuitsTaxables = min($nbNuits, self::TAXE_MAX_NUITS);
        return $adultes * $nuitsTaxables * self::TAXE_PAR_ADULTE_NUIT;
    }

    /** R12 : acompte. 30% du net arrondi au millier supérieur, max net. Si arrivée < 7 jours -> net entier. */
    public static function acompte(int $net, string $arrivee, string $jour): int
    {
        $joursAvant = Dates::ecartJours($jour, $arrivee);
        if ($joursAvant < self::SEUIL_ACOMPTE_NET) {
            return $net;
        }
        $acompte = intdiv($net * self::PCT_ACOMPTE + 99999, 100000) * 1000;
        return min($net, $acompte);
    }

    /** Calcule le devis complet. */
    public static function calculer(PDO $db, array $demande, array $bungalow, string $jour): array
    {
        $arrivee = $demande['arrivee'];
        $depart = $demande['depart'];
        $adultes = $demande['adultes'];
        $enfants = $demande['enfants'];
        $email = $demande['email'];
        $prixBase = $bungalow['prix_base'];

        // Détail nuit par nuit
        $detail = Saisons::detailNuits($prixBase, $arrivee, $depart);
        $nbNuits = count($detail);
        $sousTotal = array_sum(array_column($detail, 1));

        // Remise durée
        $pctDuree = self::pourcentageDuree($nbNuits);

        // Remise fidélité
        $sejoursTermines = self::compterSejoursTermines($db, $email, $jour);
        $nuitHauteSaison = Saisons::contientHauteSaison($arrivee, $depart);
        $pctFidelite = self::pourcentageFidelite($sejoursTermines, $nuitHauteSaison);

        // Non-cumul
        $remiseChoisie = self::choisirRemise($pctDuree, $pctFidelite);
        $remise = self::montantRemise($sousTotal, $remiseChoisie['pourcentage']);

        // Net, taxe, total, acompte
        $net = $sousTotal - $remise;
        $taxe = self::taxe($adultes, $nbNuits);
        $total = $net + $taxe;
        $acompte = self::acompte($net, $arrivee, $jour);

        return [
            'nbNuits' => $nbNuits,
            'detail' => $detail,
            'sousTotal' => $sousTotal,
            'remiseDuree' => $pctDuree,
            'remiseFidelite' => $pctFidelite,
            'remiseType' => $remiseChoisie['type'],
            'remisePourcentage' => $remiseChoisie['pourcentage'],
            'remiseMontant' => $remise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
        ];
    }

    /** Montant remise en ariary, arrondi au plus proche. */
    private static function montantRemise(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }
}