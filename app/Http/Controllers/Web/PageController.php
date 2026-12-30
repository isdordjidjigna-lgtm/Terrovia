<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\Besoin;
use App\Models\Categorie;
use App\Models\Commande;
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

    // ---------------- F2 : espaces acheteur et producteur ----------------
    // Toutes ces pages sont des coquilles : les données viennent de /api/*
    // via fetch() (authentification stateful), aucune règle métier ici.

    /** GET /espace — redirige vers le tableau de bord du rôle. */
    public function espace(): RedirectResponse
    {
        return redirect()->route(match (Auth::user()->role) {
            'producteur' => 'espace.producteur',
            'admin' => 'admin.tableau-de-bord',
            default => 'espace.acheteur',
        });
    }

    /** GET /espace/acheteur — tableau de bord (maquette 11). */
    public function espaceAcheteur(): View
    {
        return view('pages.espace.acheteur');
    }

    /** GET /espace/producteur — tableau de bord (maquette 08). */
    public function espaceProducteur(): View
    {
        return view('pages.espace.producteur');
    }

    /** GET /mes-commandes — liste des commandes de l'acheteur (maquette 28). */
    public function mesCommandes(): View
    {
        return view('pages.commandes.index');
    }

    /** GET /commandes/{commande} — suivi d'une commande (maquettes 15/21/22/29). */
    public function commande(Commande $commande): View
    {
        return view('pages.commandes.show', ['commandeId' => $commande->id]);
    }

    /** GET /commande/nouvelle/{annonce} — demande de commande (maquette 14). */
    public function commandeNouvelle(Annonce $annonce): View
    {
        abort_if($annonce->statut !== 'active', 404);

        return view('pages.commandes.nouvelle', ['annonce' => $annonce]);
    }

    /** GET /mes-besoins — besoins de l'acheteur + création (maquettes 13/26). */
    public function mesBesoins(): View
    {
        return view('pages.besoins.index');
    }

    /** GET /besoins/{besoin}/propositions — propositions reçues (maquette 27). */
    public function besoinPropositions(Besoin $besoin): View
    {
        abort_if($besoin->acheteur_id !== Auth::id(), 403);

        return view('pages.besoins.propositions', ['besoinId' => $besoin->id]);
    }

    /** GET /mes-annonces — annonces du producteur (maquette 09 + actions). */
    public function mesAnnonces(): View
    {
        return view('pages.annonces.index');
    }

    /** GET /mes-annonces/{annonce}/modifier — édition (annonce ou nouvelle). */
    public function annonceForm(?Annonce $annonce = null): View
    {
        return view('pages.annonces.formulaire', ['annonce' => $annonce]);
    }

    /** GET /demandes — commandes reçues par le producteur (maquettes 10/21). */
    public function demandes(): View
    {
        return view('pages.commandes.demandes');
    }

    /** GET /besoins-achat — besoins ouverts des acheteurs (maquette 23). */
    public function besoinsAchat(): View
    {
        return view('pages.besoins.achat');
    }

    /** GET /besoins-achat/{besoin} — détail + proposition (maquette 24). */
    public function besoinAchat(Besoin $besoin): View
    {
        return view('pages.besoins.achat-show', ['besoinId' => $besoin->id]);
    }

    /** GET /mes-propositions — propositions du producteur. */
    public function mesPropositions(): View
    {
        return view('pages.besoins.propositions-producteur');
    }

    /** GET /notifications — notifications personnelles (maquettes 25/30). */
    public function notifications(): View
    {
        return view('pages.notifications');
    }

    // ---------------- F3 : administration ----------------
    // Coquilles Blade + fetch /api/admin/* (stateful). Aucune règle métier ici.

    /** GET /admin — tableau de bord (maquette 17). */
    public function adminTableauDeBord(): View
    {
        return view('pages.admin.tableau-de-bord');
    }

    /** GET /admin/utilisateurs — comptes (maquette 20). */
    public function adminUtilisateurs(): View
    {
        return view('pages.admin.utilisateurs');
    }

    /** GET /admin/annonces — toutes les annonces (maquette 32). */
    public function adminAnnonces(): View
    {
        return view('pages.admin.annonces');
    }

    /** GET /admin/annonces/{annonce} — détail (maquette 33). */
    public function adminAnnonce(Annonce $annonce): View
    {
        return view('pages.admin.annonce', ['annonceId' => $annonce->id]);
    }

    /** GET /admin/moderation — signalements + avis (maquette 18). */
    public function adminModeration(): View
    {
        return view('pages.admin.moderation');
    }

    /** GET /admin/commandes — lecture seule (maquette 34). */
    public function adminCommandes(): View
    {
        return view('pages.admin.commandes');
    }

    /** GET /admin/commandes/{commande} — détail + historique. */
    public function adminCommande(Commande $commande): View
    {
        return view('pages.admin.commande', ['commandeId' => $commande->id]);
    }

    /** GET /admin/journal — journal d'actions (maquette 35). */
    public function adminJournal(): View
    {
        return view('pages.admin.journal');
    }

    /** GET /admin/stocks — quantités restantes, lecture seule (maquette 19). */
    public function adminStocks(): View
    {
        return view('pages.admin.stocks');
    }
}
