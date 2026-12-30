{{--
    Dialogue « action à motif obligatoire » (admin).
    À inclure dans un composant Alpine qui expose `dialogue` (window.motifDialog()).
    Usage : <x-dialogue-motif /> puis dialogue.ouvrir(titre, description, async (motif) => {...})
--}}
<div x-show="dialogue.ouvert" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4"
     role="dialog" aria-modal="true" aria-labelledby="dialogue-motif-titre">
    <div class="absolute inset-0 bg-encre/60" @click="dialogue.fermer()"></div>
    <div class="relative bg-white rounded-xl border border-encre/10 shadow-xl max-w-md w-full p-6"
         @keydown.escape.window="dialogue.fermer()">
        <h2 id="dialogue-motif-titre" class="text-lg font-bold" x-text="dialogue.titre"></h2>
        <p class="text-sm text-gris mt-1" x-text="dialogue.description"></p>

        <form @submit.prevent="dialogue.envoyer()" class="mt-4 space-y-3">
            <div>
                <label for="dialogue-motif" class="block text-sm font-medium mb-1">
                    Motif <span class="text-terre">*</span>
                </label>
                <textarea id="dialogue-motif" x-model="dialogue.motif" rows="3" required maxlength="500"
                          class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-foret/40"
                          placeholder="Expliquez la raison de cette action…"></textarea>
            </div>
            <p x-show="dialogue.erreur" x-text="dialogue.erreur" role="alert" class="text-xs text-terre font-medium"></p>
            <div class="flex gap-3 justify-end">
                <x-bouton variante="secondaire" type="button" @click="dialogue.fermer()">Annuler</x-bouton>
                <x-bouton type="submit" x-bind:disabled="dialogue.enCours || !dialogue.motif.trim()">
                    <span x-show="!dialogue.enCours">Confirmer</span>
                    <span x-show="dialogue.enCours">Envoi…</span>
                </x-bouton>
            </div>
        </form>
    </div>
</div>
