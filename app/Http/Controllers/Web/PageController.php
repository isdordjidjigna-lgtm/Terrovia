<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\Avis;
use App\Models\Categorie;
use App\Models\Utilisateur;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Contrôleurs des pages Blade.
 * Les listes dynamiques (catalogue filtré, profil, avis) sont chargées
 * par fetch() vers /api/* côté navigateur ; ces pages ne fournissent
 * que le shell et les données strictement nécessaires au premier affichage.
 */
class PageController extends Controller
{
    /** Règle commune « annonce visible publiquement » (comme l'API). */
    private function annoncesVisibles()
    {
        return Annonce::where('statut', 'active')->where('quantite_disponible', '>', 0);
    }

    /** GET / — accueil (maquette 01). */
    public function accueil(): View
    {
        return view('pages.accueil', [
            'categories' => Categorie::orderBy('nom')->get(['id', 'nom']),
            'dernieresAnnonces' => $this->annoncesVisibles()
                ->with(['categorie:id,nom', 'producteur:id,nom'])
                ->latest('created_at')
                ->limit(6)
                ->get(),
        ]);
    }

    /** GET /catalogue — catalogue public (maquette 02), liste via /api. */
    public function catalogue(): View
    {
        return view('pages.catalogue', [
            'categories' => Categorie::orderBy('nom')->get(['id', 'nom']),
        ]);
    }

    /** GET /annonces/{annonce} — détail public (maquette 03). */
    public function annonce(Annonce $annonce): View
    {
        // Même règle que l'API : une annonce non active est invisible.
        abort_if($annonce->statut !== 'active', 404);

        $annonce->loadMissing(['categorie', 'producteur.profilProducteur']);

        $statsAvis = $annonce->producteur->avisRecus()
            ->where('masque', false)
            ->selectRaw('COUNT(*) as total, AVG(note) as moyenne')
            ->first();

        return view('pages.annonce', [
            'annonce' => $annonce,
            'noteMoyenne' => $statsAvis->moyenne ? round((float) $statsAvis->moyenne, 2) : null,
            'nombreAvis' => (int) $statsAvis->total,
        ]);
    }

    /** GET /producteurs/{utilisateur} — profil public (maquette 04). */
    public function producteur(Utilisateur $utilisateur): View
    {
        abort_if($utilisateur->role !== 'producteur' || $utilisateur->statut !== 'actif', 404);

        /** @var LengthAwarePaginator $avis */
        $avis = $utilisateur->avisRecus()
            ->where('masque', false)
            ->with('auteur:id,nom')
            ->latest('created_at')
            ->paginate(10);

        return view('pages.producteur', [
            'producteur' => $utilisateur->loadMissing('profilProducteur'),
            'avis' => $avis,
        ]);
    }

    /** GET /connexion — formulaire de connexion (maquette 05). */
    public function connexion(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('profil');
        }

        return view('pages.connexion');
    }

    /** GET /inscription — formulaire d'inscription (maquette 06). */
    public function inscription(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('profil');
        }

        return view('pages.inscription');
    }

    /** GET /profil — espace personnel (maquette 07), session requise. */
    public function profil(): View
    {
        return view('pages.profil');
    }
}
