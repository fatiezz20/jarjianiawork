<?php

use App\Http\Controllers\AgenceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\DossierClientController;
use App\Http\Controllers\FicheActivitesController;
use App\Http\Controllers\GroupeController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\IntervenantController;
use App\Http\Controllers\PassagerController;
use App\Http\Controllers\PassagerDocumentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgrammeGroupeController;
use App\Http\Controllers\SupplierPaymentController;
use App\Http\Controllers\TarifHotelController;
use App\Http\Controllers\TransportCircuitController;
use App\Http\Controllers\TransportController;
use App\Http\Controllers\TransportDevisController;
use App\Http\Controllers\TransportPortailController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VoyageController;
use App\Http\Middleware\TransportShareAccess;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');
Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});
Route::prefix('settings')->name('settings.')->group(function (): void {
    Route::resource('users', UserController::class)
        ->except(['show'])
        ->parameters(['users' => 'user']);
});
Route::middleware('module.access:dossiers')->group(function (): void {
    Route::get('/dossiers/create', [DossierClientController::class, 'create'])->name('dossiers.create');
    Route::get('/dossiers/categorie/{categorie}', [DossierClientController::class, 'category'])->name('dossiers.category');
    Route::get('/dossiers/{dossier}/edit', [DossierClientController::class, 'edit'])->name('dossiers.edit');
    Route::put('/dossiers/{dossier}', [DossierClientController::class, 'update'])->name('dossiers.update');
    Route::delete('/dossiers/{dossier}', [DossierClientController::class, 'destroy'])->name('dossiers.destroy');
    Route::get('/dossiers/{dossier}', [DossierClientController::class, 'show'])->name('dossiers.show');
    Route::post('/dossiers', [DossierClientController::class, 'store'])->name('dossiers.store');
});
Route::get('/dossiers/{dossier}/passagers/create', [PassagerController::class, 'create'])
    ->middleware('module.access:dossiers')
    ->name('dossiers.passagers.create');
Route::post('/dossiers/{dossier}/passagers', [PassagerController::class, 'store'])
    ->middleware('module.access:dossiers')
    ->name('dossiers.passagers.store');
Route::get('/dossiers/{dossier}/passagers/{passager}/edit', [PassagerController::class, 'edit'])
    ->scopeBindings()
    ->middleware('module.access:dossiers')
    ->name('dossiers.passagers.edit');
Route::put('/dossiers/{dossier}/passagers/{passager}', [PassagerController::class, 'update'])
    ->scopeBindings()
    ->middleware('module.access:dossiers')
    ->name('dossiers.passagers.update');
Route::delete('/dossiers/{dossier}/passagers/{passager}', [PassagerController::class, 'destroy'])
    ->scopeBindings()
    ->middleware('module.access:dossiers')
    ->name('dossiers.passagers.destroy');
Route::get('/passagers/{passager}/documents/{document}/preview', [PassagerDocumentController::class, 'preview'])
    ->scopeBindings()
    ->middleware('module.access:dossiers')
    ->name('passager-documents.preview');
Route::get('/passagers/{passager}/documents/{document}/file', [PassagerDocumentController::class, 'file'])
    ->scopeBindings()
    ->middleware('module.access:dossiers')
    ->name('passager-documents.file');
Route::get('/dossiers', [DossierClientController::class, 'index'])
    ->middleware('module.access:dossiers')
    ->name('dossiers.index');
Route::resource('agences', AgenceController::class)->except('show')->middleware('module.access:agences');
Route::resource('destinations', DestinationController::class)->except('show')->middleware('module.access:destinations');
Route::resource('groupes', GroupeController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])->middleware('module.access:groupes');
Route::middleware('module.access:programmes')->group(function (): void {
    Route::get('/programmes', [ProgrammeGroupeController::class, 'index'])->name('programmes.index');
    Route::get('/programmes/edition', [ProgrammeGroupeController::class, 'edit'])->name('programmes.edit');
    Route::get('/programmes/{groupe}', [ProgrammeGroupeController::class, 'show'])->whereUuid('groupe')->name('programmes.show');
    Route::put('/programmes/{groupe}', [ProgrammeGroupeController::class, 'update'])->name('programmes.update');
});
Route::get('/voyages/{voyage}/programme', [VoyageController::class, 'downloadProgramme'])
    ->middleware('module.access:voyages')
    ->name('voyages.programme');
Route::resource('voyages', VoyageController::class)->except('show')->middleware('module.access:voyages');

Route::prefix('hotels')->middleware('module.access:hotels')->name('hotels.')->group(function (): void {
    Route::resource('tarifs', TarifHotelController::class)
        ->parameters(['tarifs' => 'tarif'])
        ->except('index');
});
Route::resource('hotels', HotelController::class)->only(['index', 'show', 'edit', 'update', 'destroy'])->middleware('module.access:hotels');
Route::resource('intervenants', IntervenantController::class)->except('destroy')->middleware('module.access:intervenants');
Route::get('/supplier-payments/{supplier_payment}/documents/{field}', [SupplierPaymentController::class, 'document'])
    ->middleware('module.access:supplier-payments')
    ->name('supplier-payments.document');
Route::resource('supplier-payments', SupplierPaymentController::class)->middleware('module.access:supplier-payments');
Route::resource('activites', FicheActivitesController::class)
    ->parameters(['activites' => 'fiche'])
    ->middleware('module.access:activites');
Route::prefix('transport')->middleware('module.access:transport')->name('transport.')->group(function (): void {
    Route::get('/', [TransportController::class, 'index'])->name('index');
    Route::get('create', [TransportController::class, 'create'])->name('create');
    Route::post('/', [TransportController::class, 'store'])->name('store');
    Route::get('groupes/{groupe}/pays/{cle}', [TransportController::class, 'showPays'])->name('pays.show');
    Route::get('groupes/{groupe}/pays/{cle}/edit', [TransportController::class, 'showPays'])->name('pays.edit');
    Route::get('groupes/{groupe}/pays/{cle}/lien', [TransportDevisController::class, 'choisirLien'])->name('pays.lien');
    Route::delete('groupes/{groupe}/pays/{cle}', [TransportController::class, 'destroyPays'])->name('pays.destroy');
    Route::get('{transport}', [TransportController::class, 'show'])->name('show');
    Route::get('{transport}/edit', [TransportController::class, 'edit'])->name('edit');
    Route::put('{transport}', [TransportController::class, 'update'])->name('update');
    Route::put('{transport}/prix', [TransportController::class, 'updatePrix'])->name('prix.update');
    Route::put('{transport}/transporteur', [TransportController::class, 'updateTransporteur'])->name('transporteur.update');
    Route::get('{transport}/circuit', [TransportCircuitController::class, 'edit'])->name('circuit.edit');
    Route::put('{transport}/circuit', [TransportCircuitController::class, 'update'])->name('circuit.update');
    Route::get('{transport}/circuit/pdf', [TransportCircuitController::class, 'pdf'])->name('circuit.pdf');
    Route::get('{transport}/circuit/devis-pdf', [TransportCircuitController::class, 'pdf'])->name('circuit.devis-pdf');
    Route::post('{transport}/extras', [TransportCircuitController::class, 'ajouterExtra'])->name('extras.store');
    Route::patch('{transport}/extras/propositions/{proposition}', [TransportDevisController::class, 'deciderExtra'])->name('extras.decision');
    Route::post('{transport}/tips', [TransportCircuitController::class, 'enregistrerTip'])->name('tips.store');
    Route::put('{transport}/tips/{tip}', [TransportCircuitController::class, 'enregistrerTip'])->name('tips.update');
    Route::delete('{transport}/tips/{tip}', [TransportCircuitController::class, 'supprimerTip'])->name('tips.destroy');
    Route::get('{transport}/devis', [TransportDevisController::class, 'edit'])->name('devis.edit');
    Route::post('{transport}/devis', [TransportDevisController::class, 'update'])->name('devis.update');
    Route::get('{transport}/lien', [TransportDevisController::class, 'saisirLien'])->name('lien.edit');
    Route::post('{transport}/lien', [TransportDevisController::class, 'enregistrerLien'])->name('lien.update');
    Route::patch('{transport}/devis/{devis}/accepter', [TransportDevisController::class, 'accepter'])->name('devis.accepter');
    Route::post('{transport}/liens', [TransportDevisController::class, 'creerLien'])->name('liens.store');
    Route::delete('{transport}/liens/{lien}', [TransportDevisController::class, 'revoquerLien'])->name('liens.destroy');
});

Route::prefix('devis-transport/{token}')->where(['token' => '[a-f0-9]{64}'])
    ->name('transport.portail.')->middleware(['throttle:45,1', TransportShareAccess::class])->group(function (): void {
        Route::get('/', [TransportPortailController::class, 'show'])->name('show');
        Route::post('/', [TransportPortailController::class, 'update'])->name('update');
        Route::get('circuit.pdf', [TransportPortailController::class, 'pdf'])->name('pdf');
    });
