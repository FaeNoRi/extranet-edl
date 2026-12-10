{{-- Bouton « Envoyer l'accès » d'un stagiaire : e-mail du lien de création du mot de passe, déclenché par
     l'administrateur (jamais à l'import). Inactif tant que les envois aux stagiaires sont bloqués. --}}
@props(['utilisateur'])

@php
    $ouverts = (bool) config('edl.envois.stagiaires');
    $libelle = $utilisateur->acces_envoye_at ? 'Renvoyer l\'accès' : 'Envoyer l\'accès';
    $question = $utilisateur->acces_envoye_at
        ? "Renvoyer le lien d'accès par e-mail à {$utilisateur->nom_complet} ({$utilisateur->email}) ? Le lien précédent ne fonctionnera plus."
        : "Envoyer le lien d'accès par e-mail à {$utilisateur->nom_complet} ({$utilisateur->email}) ?";
@endphp

<form method="POST" action="{{ route('admin.stagiaires.envoyer-acces', $utilisateur) }}" {{ $attributes->merge(['class' => 'inline']) }}
      x-data data-question="{{ $question }}" @submit="if (! confirm($el.dataset.question)) $event.preventDefault()">
    @csrf
    @if ($ouverts)
        <button class="text-edl-bleu hover:underline">{{ $libelle }}</button>
    @else
        <button disabled class="cursor-not-allowed text-gray-500" title="Envois aux stagiaires bloqués (phase de test)">{{ $libelle }}</button>
    @endif
</form>
