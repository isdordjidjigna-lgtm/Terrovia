@extends('layouts.app')

@section('titre', ($annonce ? 'Modifier' : 'Publier').' une annonce — Terrovia')

@section('contenu')
@php
    $categories = \App\Models\Categorie::orderBy('nom')->get(['id', 'nom']);
    $unites = ['kg', 'g', 'sac', 'panier', 'caisse', 'litre', 'bidon', 'botte', 'regime', 'unite'];
    $regions = ['Maritime', 'Plateaux', 'Centrale', 'Kara', 'Savanes'];
@endphp

<section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <h1 class="text-2xl font-bold mb-6">{{ $annonce ? 'Modifier l\'annonce' : 'Publier une récolte' }}</h1>

    <form method="POST" id="form-annonce" class="bg-white rounded-xl border border-encre/10 p-6 space-y-4" novalidate>
        @csrf
        @if($annonce) @method('PUT') @endif

        <div>
            <label class="block text-sm font-medium mb-1" for="titre">Titre <span class="text-terre">*</span></label>
            <input type="text" id="titre" name="titre" required maxlength="150"
                   value="{{ old('titre', $annonce?->titre) }}"
                   class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-foret/40">
            @error('titre')<p class="mt-1 text-xs text-terre">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-sm font-medium mb-1" for="description">Description <span class="text-terre">*</span></label>
            <textarea id="description" name="description" required rows="4"
                      class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-foret/40">{{ old('description', $annonce?->description) }}</textarea>
            @error('description')<p class="mt-1 text-xs text-terre">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1" for="categorie_id">Catégorie <span class="text-terre">*</span></label>
                <select id="categorie_id" name="categorie_id" required class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm bg-white">
                    <option value="">Choisir…</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected((string) old('categorie_id', $annonce?->categorie_id) === (string) $c->id)>{{ $c->nom }}</option>
                    @endforeach
                </select>
                @error('categorie_id')<p class="mt-1 text-xs text-terre">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1" for="quantite">Quantité disponible <span class="text-terre">*</span></label>
                <input type="number" id="quantite" name="quantite" required min="0.01" step="any"
                       value="{{ old('quantite', $annonce?->quantite_disponible) }}"
                       class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-foret/40">
                @error('quantite')<p class="mt-1 text-xs text-terre">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1" for="unite">Unité <span class="text-terre">*</span></label>
                <select id="unite" name="unite" required class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm bg-white">
                    @foreach($unites as $u)
                        <option value="{{ $u }}" @selected(old('unite', $annonce?->unite) === $u)>{{ $u }}</option>
                    @endforeach
                </select>
                @error('unite')<p class="mt-1 text-xs text-terre">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1" for="prix">Prix (FCFA) <span class="text-terre">*</span></label>
                <input type="number" id="prix" name="prix" required min="0.01" step="any"
                       value="{{ old('prix', $annonce?->prix_unitaire) }}"
                       class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-foret/40">
                @error('prix')<p class="mt-1 text-xs text-terre">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1" for="quantite_minimale">Quantité minimale</label>
                <input type="number" id="quantite_minimale" name="quantite_minimale" min="0" step="any"
                       value="{{ old('quantite_minimale', $annonce?->quantite_min) }}"
                       class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
                @error('quantite_minimale')<p class="mt-1 text-xs text-terre">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1" for="date_disponibilite">Date de disponibilité <span class="text-terre">*</span></label>
                <input type="date" id="date_disponibilite" name="date_disponibilite" required
                       value="{{ old('date_disponibilite', $annonce?->date_disponibilite?->format('Y-m-d') ?? $annonce?->date_disponibilite) }}"
                       class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
                @error('date_disponibilite')<p class="mt-1 text-xs text-terre">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1" for="localite">Localité <span class="text-terre">*</span></label>
                <input type="text" id="localite" name="localite" required maxlength="80"
                       value="{{ old('localite', $annonce?->localite) }}"
                       class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
                @error('localite')<p class="mt-1 text-xs text-terre">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1" for="region">Région <span class="text-terre">*</span></label>
                <select id="region" name="region" required class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm bg-white">
                    @foreach($regions as $r)
                        <option value="{{ $r }}" @selected(old('region', $annonce?->region) === $r)>{{ $r }}</option>
                    @endforeach
                </select>
                @error('region')<p class="mt-1 text-xs text-terre">{{ $message }}</p>@enderror
            </div>
        </div>

        <div id="zone-erreur" class="hidden"><x-alerte type="erreur" id="texte-erreur"></x-alerte></div>
        <div id="zone-succes" class="hidden"><x-alerte type="succes" id="texte-succes"></x-alerte></div>

        <div class="flex gap-3">
            <x-bouton type="submit" id="btn-submit">{{ $annonce ? 'Enregistrer' : 'Publier l\'annonce' }}</x-bouton>
            <a href="{{ route('mes-annonces') }}" class="px-5 py-2.5 rounded-lg border border-encre/20 text-sm font-medium hover:border-foret">Annuler</a>
        </div>
    </form>
</section>
@endsection

@push('scripts')
<script>
document.getElementById('form-annonce').addEventListener('submit', async function (e) {
    e.preventDefault();
    const btn = document.getElementById('btn-submit');
    btn.disabled = true;
    document.getElementById('zone-erreur').classList.add('hidden');

    const fd = new FormData(this);
    const corps = {};
    for (const [k, v] of fd.entries()) corps[k] = v;

    const annonceId = {{ $annonce?->id ?? 'null' }};
    const url = annonceId ? '/api/annonces/' + annonceId : '/api/annonces';
    const method = annonceId ? 'PUT' : 'POST';

    const { ok, data } = await api(url, { method, body: corps });
    if (ok) {
        document.getElementById('texte-succes').textContent = data?.message || 'Enregistré.';
        document.getElementById('zone-succes').classList.remove('hidden');
        setTimeout(() => location.href = '{{ route('mes-annonces') }}', 1200);
    } else {
        const msg = data?.message || (data?.errors ? Object.values(data.errors).flat()[0] : 'Erreur lors de l’enregistrement.');
        document.getElementById('texte-erreur').textContent = msg;
        document.getElementById('zone-erreur').classList.remove('hidden');
        btn.disabled = false;
    }
});
</script>
@endpush
