<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use PDO;
use Bungalows\Base;
use Bungalows\Disponibilite;

echo "=== Démonstration concurrence (R15) ===\n\n";

// Copier la base pour ne pas toucher à l'appli
$source = __DIR__ . '/data/bungalows.sqlite';
$copie = __DIR__ . '/data/bungalows_concurrence.sqlite';
copy($source, $copie);
echo "Base de travail : $copie\n\n";

/**
 * Crée une connexion PDO avec timeout court.
 */
function creerConnexion(string $fichier): PDO
{
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 1000'); // 1 seconde
    return $db;
}

$demande = [
    'id_bungalow' => 2,
    'nom_client' => 'Client A',
    'email' => 'clientA@test.mg',
    'arrivee' => '2027-03-10',
    'depart' => '2027-03-15',
    'adultes' => 2,
    'enfants' => 0,
];
$jour = '2026-12-18';

// --- (a) SANS verrou : double réservation possible ---
echo "=== (a) SANS verrou (BEGIN simple) ===\n";
$dbA = creerConnexion($copie);
$dbB = creerConnexion($copie);

// A vérifie dispo
$libreA = Disponibilite::estLibre($dbA, (int) 2, $demande['arrivee'], $demande['depart']);
echo "A vérifie dispo : " . ($libreA ? "LIBRE" : "OCCUPÉ") . "\n";

// B vérifie dispo (en même temps, avant insertion de A)
$libreB = Disponibilite::estLibre($dbB, (int) 2, $demande['arrivee'], $demande['depart']);
echo "B vérifie dispo : " . ($libreB ? "LIBRE" : "OCCUPÉ") . "\n";

// A insère avec BEGIN simple (pas IMMEDIATE)
echo "A : BEGIN (simple)\n";
$dbA->exec('BEGIN');
$stmt = $dbA->prepare(
    'INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
     VALUES (:bid, :nom, :email, :arr, :dep, :ad, :enf, "CONFIRMEE", :net, :taxe, :verse, :jour)'
);
$stmt->execute([
    ':bid' => 2, ':nom' => 'Client A', ':email' => 'clientA@test.mg',
    ':arr' => '2027-03-10', ':dep' => '2027-03-15',
    ':ad' => 2, ':enf' => 0,
    ':net' => 500000, ':taxe' => 20000, ':verse' => 150000, ':jour' => $jour,
]);
$dbA->exec('COMMIT');
echo "A inséré : OK (ID " . $dbA->lastInsertId() . ")\n";

// B insère aussi (sans avoir re-vérifié après A) -> DOUBLE RÉSERVATION
echo "B : BEGIN (simple)\n";
$dbB->exec('BEGIN');
$stmt = $dbB->prepare(
    'INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
     VALUES (:bid, :nom, :email, :arr, :dep, :ad, :enf, "CONFIRMEE", :net, :taxe, :verse, :jour)'
);
$stmt->execute([
    ':bid' => 2, ':nom' => 'Client B', ':email' => 'clientB@test.mg',
    ':arr' => '2027-03-10', ':dep' => '2027-03-15',
    ':ad' => 2, ':enf' => 0,
    ':net' => 500000, ':taxe' => 20000, ':verse' => 150000, ':jour' => $jour,
]);
$dbB->exec('COMMIT');
echo "B inséré : OK (ID " . $dbB->lastInsertId() . ")  <-- **DOUBLE RÉSERVATION !**\n";

echo "\nRésultat (a) : **Double réservation obtenue** (les deux passent)\n\n";

// --- Remise à zéro de la base ---
copy($source, $copie);

// --- (b) AVEC protection BEGIN IMMEDIATE ---
echo "=== (b) AVEC protection (BEGIN IMMEDIATE) ===\n";
$dbA = creerConnexion($copie);
$dbB = creerConnexion($copie);

// A commence transaction IMMEDIATE
echo "A : BEGIN IMMEDIATE\n";
$dbA->exec('BEGIN IMMEDIATE');

$libreA = Disponibilite::estLibre($dbA, (int) 2, $demande['arrivee'], $demande['depart']);
echo "A vérifie dispo : " . ($libreA ? "LIBRE" : "OCCUPÉ") . "\n";

if ($libreA) {
    $stmt = $dbA->prepare(
        'INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
         VALUES (:bid, :nom, :email, :arr, :dep, :ad, :enf, "CONFIRMEE", :net, :taxe, :verse, :jour)'
    );
    $stmt->execute([
        ':bid' => 2, ':nom' => 'Client A', ':email' => 'clientA@test.mg',
        ':arr' => '2027-03-10', ':dep' => '2027-03-15',
        ':ad' => 2, ':enf' => 0,
        ':net' => 500000, ':taxe' => 20000, ':verse' => 150000, ':jour' => $jour,
    ]);
    echo "A inséré : OK (ID " . $dbA->lastInsertId() . ")\n";
}

// B tente BEGIN IMMEDIATE -> bloque (base verrouillée par A)
echo "B : BEGIN IMMEDIATE (attend...\n";
try {
    $dbB->exec('BEGIN IMMEDIATE');
    echo "B a obtenu le verrou (après COMMIT de A)\n";

    // B re-vérifie après avoir obtenu le verrou
    $libreB = Disponibilite::estLibre($dbB, 2, $demande['arrivee'], $demande['depart']);
    echo "B re-vérifie dispo : " . ($libreB ? "LIBRE" : "OCCUPÉ") . "\n";

    if ($libreB) {
        $stmt = $dbB->prepare(
            'INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
             VALUES (:bid, :nom, :email, :arr, :dep, :ad, :enf, "CONFIRMEE", :net, :taxe, :verse, :jour)'
        );
        $stmt->execute([
            ':bid' => 2, ':nom' => 'Client B', ':email' => 'clientB@test.mg',
            ':arr' => '2027-03-10', ':dep' => '2027-03-15',
            ':ad' => 2, ':enf' => 0,
            ':net' => 500000, ':taxe' => 20000, ':verse' => 150000, ':jour' => $jour,
        ]);
        echo "B inséré : OK (ID " . $dbB->lastInsertId() . ")\n";
    } else {
        echo "B refusé (occupé) <-- **Seconde demande refusée**\n";
        $dbB->exec('ROLLBACK');
    }
} catch (PDOException $e) {
    echo "B erreur (timeout/verrou) : " . $e->getMessage() . "\n";
    echo "B n'a pas pu obtenir le verrou -> **Seconde demande refusée**\n";
}

// A commit
$dbA->exec('COMMIT');
echo "A : COMMIT\n";

echo "\nRésultat (b) : **Seconde demande refusée** grâce à BEGIN IMMEDIATE\n\n";

echo "=== Conclusion ===\n";
echo "Sans BEGIN IMMEDIATE : A vérifie, B vérifie, A insère, B insère -> DOUBLE RÉSERVATION.\n";
echo "Avec BEGIN IMMEDIATE : A verrouille la base, B attend/échoue, A commit, B re-vérifie et voit l'occupation -> REFUSÉ.\n";