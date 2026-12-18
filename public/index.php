<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Sejour;
use Bungalows\Reservation;
use Bungalows\Disponibilite;
use Bungalows\Annulation;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function () {
    $demande = demande();
    $jour = jourDuFormulaire();
    $resultat = Sejour::evaluer(Base::ouvrir(), $demande, $jour);
    $message = $resultat['erreurs'] === []
        ? ['type' => 'ok', 'texte' => 'Demande acceptable.']
        : ['type' => 'erreur', 'texte' => 'La demande est refusee, voir ci-dessous.'];
    page(['saisie' => $demande, 'resultat' => $resultat, 'message' => $message]);
});

Flight::route('POST /reserver', function () {
    $demande = demande();
    $jour = jourDuFormulaire();
    $resultat = Reservation::enregistrer(Base::ouvrir(), $demande, $jour);
    $message = $resultat['ok']
        ? ['type' => 'ok', 'texte' => $resultat['message']]
        : ['type' => 'erreur', 'texte' => $resultat['message']];
    // Re-afficher le formulaire avec le message
    page(['saisie' => $demande, 'message' => $message]);
});

Flight::route('POST /prochaine-arrivee', function () {
    $d = Flight::request()->data;
    $idBungalow = (int) $d->id_bungalow;
    $nbNuits = (int) $d->nb_nuits;
    $dateDebut = (string) $d->date_debut;
    $jour = jourDuFormulaire();

    $prochaine = Disponibilite::prochaineArriveeLibre(Base::ouvrir(), $idBungalow, $nbNuits, $dateDebut);

    if ($prochaine) {
        $depart = date('Y-m-d', strtotime($prochaine . " + $nbNuits days"));
        $message = ['type' => 'ok', 'texte' => "Prochaine arrivée libre : $prochaine (départ $depart) pour $nbNuits nuit(s)."];
    } else {
        $message = ['type' => 'erreur', 'texte' => "Aucune arrivée libre trouvée dans l'année à partir du $dateDebut pour $nbNuits nuit(s)."];
    }

    page(['message' => $message, 'saisie' => ['id_bungalow' => $idBungalow, 'nb_nuits' => $nbNuits, 'date_debut' => $dateDebut]]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    $resultat = Annulation::annuler(Base::ouvrir(), (int) $id, jourDuFormulaire());
    page(['message' => ['type' => $resultat['ok'] ? 'ok' : 'erreur', 'texte' => $resultat['texte']]]);
});


Flight::start();
