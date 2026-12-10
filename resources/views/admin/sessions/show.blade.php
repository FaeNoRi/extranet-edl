<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold leading-tight sm:text-3xl">Session</h1>
    </x-slot>

    <x-admin.shell active="sessions">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold text-edl-marron">{{ $session->nom }}</h2>
                <p class="text-sm text-gray-600">
                    <span class="font-mono">{{ $session->num_GESCOF }}</span> ·
                    {{ $session->code_produit->value }} · {{ $session->langue }}
                    @if ($session->distanciel) · <span class="font-medium text-edl-marron">distanciel</span> @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.sessions.fiches', $session) }}"
                   class="rounded-md border border-edl-bleu px-3 py-2 text-sm font-semibold text-edl-bleu hover:bg-edl-bleu/10">
                    Fiches pédagogiques (ZIP)
                </a>
                @if ($session->isFpc())
                    <a href="{{ route('admin.sessions.archive', $session) }}"
                       title="Fiches et ressources, un dossier par séance"
                       class="rounded-md border border-edl-bleu px-3 py-2 text-sm font-semibold text-edl-bleu hover:bg-edl-bleu/10">
                        Dossier complet (ZIP)
                    </a>
                @endif
                <a href="{{ route('admin.sessions.edit', $session) }}"
                   class="rounded-md bg-edl-bleu px-3 py-2 text-sm font-semibold text-white hover:bg-edl-vert-fonce">Modifier</a>
                <form method="POST" action="{{ route('admin.sessions.destroy', $session) }}"
                      x-data @submit="if (! confirm('Supprimer cette session et ses séances ?')) $event.preventDefault()">
                    @csrf @method('DELETE')
                    <button class="rounded-md border border-edl-rose px-3 py-2 text-sm font-semibold text-edl-rose hover:bg-edl-rose/10">Supprimer</button>
                </form>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <x-admin.card titre="Informations" class="lg:col-span-1">
                <dl class="space-y-2 text-sm">
                    <div><dt class="text-gray-500">Client</dt><dd>{{ $session->client?->nom ?? '—' }} @if($session->client?->email)<span class="text-gray-500">· {{ $session->client->email }}</span>@endif</dd></div>
                    <div><dt class="text-gray-500">Formateur référent</dt><dd>{{ $session->formateur?->nom_complet ?? '— à affecter —' }}</dd></div>
                    <div><dt class="text-gray-500">Équipe</dt><dd>{{ $session->formateurs->map->nom_complet->join(', ') ?: '—' }}</dd></div>
                    @if ($session->isOp())
                    @endif
                    @if ($session->isFpc() && $session->lien_teams)
                        <div><dt class="text-gray-500">Teams</dt><dd><a href="{{ $session->lien_teams }}" class="text-edl-bleu hover:underline" target="_blank" rel="noopener">Lien</a></dd></div>
                    @endif
                    @if ($session->objectifs)
                        <div><dt class="text-gray-500">Objectifs</dt><dd class="whitespace-pre-line">{{ $session->objectifs }}</dd></div>
                    @endif
                </dl>
            </x-admin.card>

            <x-admin.card titre="Planning" class="lg:col-span-2">
                <form method="POST" action="{{ route('admin.sessions.planning.sync', $session) }}" class="space-y-4">
                    @csrf
                    @if ($session->jours->isEmpty())
                        <p class="text-sm text-gray-500">Aucun jour. Ajoutez des dates ci-dessous.</p>
                    @else
                        <div class="flex flex-wrap gap-2">
                            @foreach ($session->jours as $jour)
                                <label @class([
                                    'flex items-center gap-1.5 rounded border px-2 py-1 text-sm',
                                    'border-edl-vert-fonce/40 bg-edl-vert-fonce/5' => $jour->actif,
                                    'border-gray-200 bg-gray-50 text-gray-500 line-through' => ! $jour->actif,
                                ])>
                                    <input type="checkbox" name="actifs[]" value="{{ $jour->id }}" @checked($jour->actif)
                                           class="rounded border-gray-300 text-edl-vert-fonce focus:ring-edl-vert-fonce">
                                    {{ $jour->date->format('d/m/Y') }}
                                </label>
                            @endforeach
                        </div>
                        <p class="text-xs text-gray-500">
                            {{ $session->jours->where('actif', true)->count() }} jour(s) de cours sur {{ $session->jours->count() }}.
                            Décochez les jours sans cours (fériés, vacances) puis enregistrez : ils restent affichés barrés.
                        </p>
                    @endif

                    <div>
                        <x-input-label for="nouvelles_dates" :value="__('Ajouter des dates (jj/mm/aaaa, séparées par des espaces ou virgules)')" />
                        <textarea id="nouvelles_dates" name="nouvelles_dates" rows="2"
                                  class="mt-1 block w-full rounded-md border-gray-300 text-sm focus:border-edl-bleu focus:ring-edl-bleu"></textarea>
                    </div>

                    <x-primary-button>Mettre à jour le planning</x-primary-button>
                </form>

                <form method="POST" action="{{ route('admin.sessions.planning.generer', $session) }}"
                      class="mt-6 space-y-3 border-t border-edl-sable pt-4">
                    @csrf
                    <h3 class="text-sm font-semibold">Générer les dates d'après l'intitulé</h3>
                    @if ($joursIntitule)
                        <p class="text-sm text-edl-texte-doux">
                            Jour repéré dans l'intitulé : <strong class="text-edl-marron">{{ $joursIntitule }}</strong>.
                            Une date par semaine est ajoutée sur la période ; les dates déjà présentes (même décochées) ne changent pas.
                        </p>
                        <div class="flex flex-wrap items-end gap-3">
                            <div>
                                <x-input-label for="generer_debut" :value="__('Du')" />
                                <x-text-input id="generer_debut" name="debut" type="date" class="mt-1 block"
                                              :value="old('debut', now()->toDateString())" required />
                            </div>
                            <div>
                                <x-input-label for="generer_fin" :value="__('Au')" />
                                <x-text-input id="generer_fin" name="fin" type="date" class="mt-1 block"
                                              :value="old('fin', $finAnneeScolaire->toDateString())" required />
                            </div>
                            <x-secondary-button type="submit">Générer les dates</x-secondary-button>
                        </div>
                        <x-input-error :messages="array_merge($errors->get('debut'), $errors->get('fin'))" class="mt-1" />
                    @else
                        <p class="text-sm text-edl-texte-doux">
                            Aucun jour de la semaine trouvé dans l'intitulé. Ajoutez-le en modifiant la session
                            (ex. « … - Mercredi 14h à 15h ») ou saisissez les dates ci-dessus.
                        </p>
                    @endif
                </form>
            </x-admin.card>
        </div>

        @php
            $envoisOuverts = (bool) config('edl.envois.stagiaires');
            $aEnvoyer = $session->stagiaires->filter(fn ($s) => ! $s->pivot->disparu_import_at && ! $s->acces_envoye_at)->count();
        @endphp
        <x-admin.card>
            <x-slot name="titre">Stagiaires ({{ $session->stagiaires->count() }})</x-slot>
            @if ($aEnvoyer > 0)
                <x-slot name="actions">
                    <form method="POST" action="{{ route('admin.sessions.envoyer-acces', $session) }}"
                          x-data data-question="Envoyer le lien d'accès par e-mail aux {{ $aEnvoyer }} stagiaire(s) qui ne l'ont pas encore reçu ?"
                          @submit="if (! confirm($el.dataset.question)) $event.preventDefault()">
                        @csrf
                        <button @disabled(! $envoisOuverts) @class([
                            'rounded-md px-3 py-2 text-sm font-semibold',
                            'bg-edl-bleu text-white hover:bg-edl-bleu-fonce' => $envoisOuverts,
                            'cursor-not-allowed border border-edl-sable text-gray-600' => ! $envoisOuverts,
                        ])>Envoyer les accès ({{ $aEnvoyer }})</button>
                    </form>
                </x-slot>
            @endif

            <p class="mb-4 text-sm text-gray-600">
                Aucun e-mail ne part à l'import ni à l'ajout d'un stagiaire : vérifiez la liste, puis envoyez les accès.
                @unless ($envoisOuverts)
                    <span class="mt-2 block rounded-md bg-edl-jaune/20 px-3 py-2 text-gray-800" role="status">
                        Envois aux stagiaires bloqués (phase de test) : utilisez « Lien d'accès » pour transmettre le lien vous-même.
                    </span>
                @endunless
            </p>

            @if ($session->stagiaires->isEmpty())
                <p class="text-sm text-gray-500">Aucun stagiaire inscrit.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-gray-200 text-left text-xs uppercase tracking-wide text-gray-500">
                            <tr><th class="py-2 pr-3">Nom</th><th class="py-2 pr-3">Identifiant</th><th class="py-2 pr-3">E-mail</th><th class="py-2 pr-3">Statut</th><th class="py-2 pr-3">Accès</th><th class="py-2"><span class="sr-only">Actions</span></th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($session->stagiaires as $stagiaire)
                                <tr @class(['text-gray-500' => $stagiaire->pivot->disparu_import_at])>
                                    <td class="py-2 pr-3 font-medium">{{ $stagiaire->nom_complet }}</td>
                                    <td class="py-2 pr-3">{{ $stagiaire->login }}</td>
                                    <td class="py-2 pr-3">{{ $stagiaire->email ?: '—' }}</td>
                                    <td class="py-2 pr-3">
                                        @if ($stagiaire->pivot->disparu_import_at)
                                            <span class="rounded bg-edl-jaune/20 px-1.5 py-0.5 text-xs text-edl-marron">absent du dernier import</span>
                                        @else
                                            <span class="text-xs text-edl-vert-fonce">actif</span>
                                        @endif
                                    </td>
                                    <td class="py-2 pr-3 text-xs">
                                        @if ($stagiaire->acces_envoye_at)
                                            envoyé le {{ $stagiaire->acces_envoye_at->format('d/m/Y') }}
                                        @else
                                            pas encore envoyé
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap py-2 text-right">
                                        @if (filter_var($stagiaire->email, FILTER_VALIDATE_EMAIL))
                                            <x-admin.bouton-envoi-acces :utilisateur="$stagiaire" class="mr-3" />
                                        @endif
                                        <x-admin.bouton-lien-acces :utilisateur="$stagiaire" class="mr-3" />
                                        <form method="POST" action="{{ route('admin.stagiaires.destroy', $stagiaire) }}" class="inline"
                                              x-data @submit="if (! confirm('Supprimer ce compte stagiaire ?')) $event.preventDefault()">
                                            @csrf @method('DELETE')
                                            <button class="text-edl-rose hover:underline">Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.sessions.stagiaires.store', $session) }}"
                  class="mt-6 space-y-3 border-t border-edl-sable pt-4">
                @csrf
                <h3 class="text-sm font-semibold">Ajouter un stagiaire</h3>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <x-input-label for="ajout_nom" :value="__('Nom')" />
                        <x-text-input id="ajout_nom" name="nom" class="mt-1 block w-full" :value="old('nom')" required autocomplete="off" />
                        <x-input-error :messages="$errors->get('nom')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="ajout_prenom" :value="__('Prénom')" />
                        <x-text-input id="ajout_prenom" name="prenom" class="mt-1 block w-full" :value="old('prenom')" required autocomplete="off" />
                        <x-input-error :messages="$errors->get('prenom')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="ajout_email" :value="__('E-mail (facultatif)')" />
                        <x-text-input id="ajout_email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" autocomplete="off" />
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>
                </div>
                <p class="text-xs text-gray-500">
                    Un compte {{ $session->isFpc() ? 'stagiaire FPC' : 'stagiaire OP' }} est créé pour cette session (identifiant
                    prénom.nom). Aucun e-mail n'est envoyé à l'ajout.
                </p>
                <x-secondary-button type="submit">Ajouter le stagiaire</x-secondary-button>
            </form>
        </x-admin.card>

        <x-admin.card>
            <x-slot name="titre">Séances ({{ $session->seances->count() }})</x-slot>
            @if ($session->seances->isEmpty())
                <p class="text-sm text-gray-500">Aucune séance enregistrée.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-gray-200 text-left text-xs uppercase tracking-wide text-gray-500">
                            <tr><th class="py-2 pr-3">Date</th><th class="py-2 pr-3">Formateur</th><th class="py-2 pr-3">Stagiaire</th><th class="py-2"><span class="sr-only">Actions</span></th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($session->seances as $seance)
                                <tr>
                                    <td class="py-2 pr-3 font-medium">{{ $seance->date->format('d/m/Y') }}</td>
                                    <td class="py-2 pr-3">{{ $seance->formateur?->nom_complet ?? '—' }}</td>
                                    <td class="py-2 pr-3">{{ $seance->stagiaire?->nom_complet ?? '—' }}</td>
                                    <td class="py-2 text-right">
                                        <a href="{{ route('admin.seances.show', $seance) }}" class="text-edl-bleu hover:underline">Consulter</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>

        <x-admin.card titre="Documents de la session (« Mes documents »)">
            <form method="POST" action="{{ route('admin.documents.store') }}" enctype="multipart/form-data"
                  class="mb-4 flex flex-wrap items-end gap-3">
                @csrf
                <input type="hidden" name="categorie" value="mes_documents">
                <input type="hidden" name="session_formation_id" value="{{ $session->id }}">
                <div>
                    <x-input-label for="nom" :value="__('Intitulé')" />
                    <select id="nom" name="nom"
                            class="mt-1 block rounded-md border-gray-300 text-sm focus:border-edl-bleu focus:ring-edl-bleu">
                        @foreach (\App\Http\Controllers\Admin\DocumentController::typesMesDocuments() as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="intitule-session" :value="__('Intitulé libre (facultatif, remplace le type)')" />
                    <x-text-input id="intitule-session" name="intitule" class="mt-1 block" maxlength="255" />
                </div>
                <input name="fichier" type="file" required aria-label="Fichier à ajouter"
                       class="w-full max-w-full text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-edl-bleu file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white">
                <x-primary-button>Ajouter</x-primary-button>
            </form>
            <x-input-error :messages="$errors->get('fichier')" class="mb-2" />

            @php $docs = \App\Models\Document::where('session_formation_id', $session->id)->orderBy('nom')->get(); @endphp
            @if ($docs->isEmpty())
                <p class="text-sm text-gray-500">Aucun document.</p>
            @else
                <ul class="divide-y divide-gray-100 text-sm">
                    @foreach ($docs as $doc)
                        <li class="flex items-center justify-between py-2">
                            <span>{{ $doc->nom }}</span>
                            <span class="flex gap-3">
                                <a href="{{ route('admin.documents.download', $doc) }}" class="text-edl-bleu hover:underline">Télécharger</a>
                                <form method="POST" action="{{ route('admin.documents.destroy', $doc) }}"
                                      x-data @submit="if (! confirm('Supprimer ?')) $event.preventDefault()">
                                    @csrf @method('DELETE')
                                    <button class="text-edl-rose hover:underline">Suppr.</button>
                                </form>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-admin.card>
    </x-admin.shell>
</x-app-layout>
