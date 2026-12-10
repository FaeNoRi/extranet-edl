<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdministrateurController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\EnvoiAccesController;
use App\Http\Controllers\Admin\FormateurController;
use App\Http\Controllers\Admin\GescofImportController;
use App\Http\Controllers\Admin\JournalController;
use App\Http\Controllers\Admin\LienAccesController;
use App\Http\Controllers\Admin\PurgeController;
use App\Http\Controllers\Admin\QuestionnaireController as AdminQuestionnaireController;
use App\Http\Controllers\Admin\ReferentielController;
use App\Http\Controllers\Admin\RgpdController;
use App\Http\Controllers\Admin\SeanceController as AdminSeanceController;
use App\Http\Controllers\Admin\ServeurController;
use App\Http\Controllers\Admin\SessionFormationController;
use App\Http\Controllers\Admin\SessionJourController;
use App\Http\Controllers\Admin\SessionStagiaireController;
use App\Http\Controllers\Admin\StagiaireController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Formateur\DashboardController as FormateurDashboardController;
use App\Http\Controllers\Formateur\RessourceController as FormateurRessourceController;
use App\Http\Controllers\Formateur\SeanceController as FormateurSeanceController;
use App\Http\Controllers\Formateur\SessionController as FormateurSessionController;
use App\Http\Controllers\PageLegaleController;
use App\Http\Controllers\PhotoFormateurController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Stagiaire\DashboardController as StagiaireDashboardController;
use App\Http\Controllers\Stagiaire\EmargementController as StagiaireEmargementController;
use App\Http\Controllers\Stagiaire\QuestionnaireController as StagiaireQuestionnaireController;
use App\Http\Controllers\Stagiaire\RessourcePedagogiqueController;
use App\Http\Controllers\Stagiaire\TelechargementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('accueil');

Route::get('/mentions-legales', [PageLegaleController::class, 'mentions'])->name('legal.mentions');
Route::get('/politique-de-confidentialite', [PageLegaleController::class, 'confidentialite'])->name('legal.confidentialite');
Route::get('/accessibilite', [PageLegaleController::class, 'accessibilite'])->name('legal.accessibilite');

Route::middleware('auth')->group(function () {
    // Point d'entrée unique : redirige vers le tableau de bord du rôle.
    Route::get('/tableau-de-bord', DashboardController::class)->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');

    // Photo d'un formateur (tableau de bord stagiaire, fiche admin), sans lien public/storage.
    Route::get('/photos/formateurs/{formateur}', PhotoFormateurController::class)->name('photos.formateur');
});

/*
|--------------------------------------------------------------------------
| Espaces réservés (scaffolding des phases suivantes)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('imports', [GescofImportController::class, 'index'])->name('imports.index');
        Route::post('imports/simuler', [GescofImportController::class, 'simuler'])->name('imports.simuler');
        Route::post('imports/{import}/appliquer', [GescofImportController::class, 'appliquer'])->name('imports.appliquer');
        Route::get('imports/{import}', [GescofImportController::class, 'show'])->name('imports.show');

        Route::resource('formateurs', FormateurController::class)->except('show')
            ->parameters(['formateurs' => 'formateur']);

        Route::resource('sessions', SessionFormationController::class)
            ->parameters(['sessions' => 'session']);
        Route::post('sessions/{session}/planning', [SessionJourController::class, 'sync'])->name('sessions.planning.sync');
        Route::post('sessions/{session}/planning/generer', [SessionJourController::class, 'generer'])->name('sessions.planning.generer');
        Route::get('sessions/{session}/archive', [SessionFormationController::class, 'archive'])->name('sessions.archive');
        Route::get('sessions/{session}/fiches', [SessionFormationController::class, 'fiches'])->name('sessions.fiches');

        // Fiche pédagogique (séance) : consultation/modification depuis l'administration.
        // Création réservée au formateur (attribution automatique de l'auteur).
        Route::get('seances/{seance}', [AdminSeanceController::class, 'show'])->name('seances.show');
        Route::get('seances/{seance}/modifier', [AdminSeanceController::class, 'edit'])->name('seances.edit');
        Route::put('seances/{seance}', [AdminSeanceController::class, 'update'])->name('seances.update');
        Route::delete('seances/{seance}', [AdminSeanceController::class, 'destroy'])->name('seances.destroy');
        Route::get('seances/{seance}/fiche', [AdminSeanceController::class, 'fiche'])->name('seances.fiche');
        Route::get('ressources/{ressource}', [FormateurRessourceController::class, 'download'])->name('ressources.download');
        Route::delete('ressources/{ressource}', [FormateurRessourceController::class, 'destroy'])->name('ressources.destroy');

        Route::get('stagiaires', [StagiaireController::class, 'index'])->name('stagiaires.index');
        Route::delete('stagiaires/{stagiaire}', [StagiaireController::class, 'destroy'])->name('stagiaires.destroy');
        Route::post('stagiaires/{stagiaire}/envoyer-acces', [EnvoiAccesController::class, 'stagiaire'])->name('stagiaires.envoyer-acces');
        Route::post('sessions/{session}/stagiaires', [SessionStagiaireController::class, 'store'])->name('sessions.stagiaires.store');
        Route::post('sessions/{session}/envoyer-acces', [EnvoiAccesController::class, 'session'])->name('sessions.envoyer-acces');

        Route::resource('referentiel', ReferentielController::class)->except('show');
        Route::post('referentiel/{referentiel}/documents', [ReferentielController::class, 'ajouterDocuments'])->name('referentiel.documents.store');
        Route::delete('referentiel/{referentiel}/documents/{ressource}', [ReferentielController::class, 'retirerDocument'])->name('referentiel.documents.destroy');

        Route::get('purges', [PurgeController::class, 'index'])->name('purges.index');
        Route::post('purges', [PurgeController::class, 'executer'])->name('purges.executer');

        Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::get('documents/{document}', [DocumentController::class, 'download'])->name('documents.download');
        Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

        Route::get('questionnaires/{questionnaire}/resultats', [AdminQuestionnaireController::class, 'resultats'])->name('questionnaires.resultats');
        Route::resource('questionnaires', AdminQuestionnaireController::class)->except('show');

        Route::get('journal', [JournalController::class, 'index'])->name('journal.index');

        Route::get('rgpd/registre', [RgpdController::class, 'registre'])->name('rgpd.registre');
        Route::get('rgpd/registre/pdf', [RgpdController::class, 'registrePdf'])->name('rgpd.registre.pdf');
        Route::get('rgpd/export/{utilisateur}', [RgpdController::class, 'export'])->withTrashed()->name('rgpd.export');

        // Comptes administrateurs et liens d'accès affichés (pas de SSH ni d'e-mail pendant le test).
        Route::resource('administrateurs', AdministrateurController::class)->except('show');
        Route::post('utilisateurs/{utilisateur}/lien-acces', LienAccesController::class)->name('lien-acces');

        // État du serveur et mise à jour de la base (hébergement mutualisé sans SSH).
        Route::get('serveur', [ServeurController::class, 'index'])->name('serveur.index');
        Route::post('serveur/migrer', [ServeurController::class, 'migrer'])->name('serveur.migrer');
    });

Route::middleware(['auth', 'role:formateur'])
    ->prefix('formateur')
    ->name('formateur.')
    ->group(function () {
        Route::get('/', FormateurDashboardController::class)->name('dashboard');

        Route::get('sessions', [FormateurSessionController::class, 'index'])->name('sessions.index');
        Route::get('sessions/{session}', [FormateurSessionController::class, 'show'])->name('sessions.show');

        Route::get('sessions/{session}/seances/creer', [FormateurSeanceController::class, 'create'])->name('seances.create');
        Route::post('seances', [FormateurSeanceController::class, 'store'])->name('seances.store');
        Route::get('seances/{seance}', [FormateurSeanceController::class, 'show'])->name('seances.show');
        Route::get('seances/{seance}/modifier', [FormateurSeanceController::class, 'edit'])->name('seances.edit');
        Route::put('seances/{seance}', [FormateurSeanceController::class, 'update'])->name('seances.update');
        Route::delete('seances/{seance}', [FormateurSeanceController::class, 'destroy'])->name('seances.destroy');
        Route::get('seances/{seance}/fiche', [FormateurSeanceController::class, 'fiche'])->name('seances.fiche');

        Route::get('ressources/{ressource}', [FormateurRessourceController::class, 'download'])->name('ressources.download');
        Route::delete('ressources/{ressource}', [FormateurRessourceController::class, 'destroy'])->name('ressources.destroy');
    });

Route::middleware(['auth', 'role:stagiaire_op,stagiaire_fpc'])
    ->prefix('espace')
    ->name('stagiaire.')
    ->group(function () {
        Route::get('/', StagiaireDashboardController::class)->name('dashboard');

        Route::get('ressources', [RessourcePedagogiqueController::class, 'index'])->name('ressources.index');
        Route::get('ressources/{seance}', [RessourcePedagogiqueController::class, 'show'])->name('ressources.show');

        Route::get('documents/{document}', [TelechargementController::class, 'document'])->name('documents.download');
        Route::get('documents/{document}/apercu', [TelechargementController::class, 'apercuDocument'])->name('documents.apercu');
        Route::get('fichiers/{ressource}', [TelechargementController::class, 'ressource'])->name('ressources.download');
        Route::get('fichiers/{ressource}/apercu', [TelechargementController::class, 'apercuRessource'])->name('ressources.apercu');

        Route::get('questionnaires', [StagiaireQuestionnaireController::class, 'index'])->name('questionnaires.index');
        Route::get('questionnaires/{questionnaire}', [StagiaireQuestionnaireController::class, 'show'])->name('questionnaires.show');
        Route::post('questionnaires/{questionnaire}', [StagiaireQuestionnaireController::class, 'store'])->name('questionnaires.store');

        Route::post('seances/{seance}/emargement', [StagiaireEmargementController::class, 'sign'])->name('emargement');
    });

require __DIR__.'/auth.php';
