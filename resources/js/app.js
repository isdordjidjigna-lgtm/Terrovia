import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

/*
| Helper fetch pour les appels /api same-origin (mode stateful Sanctum).
| - credentials: 'same-origin' envoie le cookie de session httpOnly.
| - X-XSRF-TOKEN est lu depuis le cookie XSRF-TOKEN (posé par Laravel).
| Le jeton Bearer n'est JAMAIS stocké côté client.
| IMPORTANT : défini AVANT Alpine.start() — les init() des composants
| Alpine appellent api() immédiatement.
*/
window.api = async function (url, options = {}) {
    const estFormData = options.body instanceof FormData;
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(options.body && !estFormData ? { 'Content-Type': 'application/json' } : {}),
        ...(options.headers || {}),
    };

    const xsrf = document.cookie
        .split('; ')
        .find((c) => c.startsWith('XSRF-TOKEN='));
    if (xsrf) {
        headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrf.split('=')[1]);
    }

    const reponse = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers,
        body: estFormData ? options.body : (options.body ? JSON.stringify(options.body) : undefined),
    });

    let data = null;
    try {
        data = await reponse.json();
    } catch {
        /* réponse non JSON */
    }

    return { ok: reponse.ok, status: reponse.status, data };
};

/*
| Dialogue « action à motif obligatoire » — utilisé par les pages admin.
| motifDialog() retourne l'état Alpine ; action(motif) doit renvoyer
| true (succès) ou une chaîne = message d'erreur affiché dans le dialogue.
*/
window.motifDialog = function () {
    return {
        ouvert: false, titre: '', description: '', motif: '', erreur: '', enCours: false,
        _action: null,
        ouvrir(titre, description, action) {
            this.titre = titre;
            this.description = description;
            this._action = action;
            this.motif = '';
            this.erreur = '';
            this.ouvert = true;
        },
        fermer() {
            this.ouvert = false;
            this._action = null;
        },
        async envoyer() {
            if (!this.motif.trim() || this.enCours || !this._action) return;
            this.enCours = true;
            this.erreur = '';
            const resultat = await this._action(this.motif.trim());
            this.enCours = false;
            if (resultat === true) {
                this.fermer();
            } else {
                this.erreur = resultat || 'Action impossible.';
            }
        },
    };
};

Alpine.start();
