@extends('layouts.main')
@section('title', 'Calendrier & Résultats — ED-SEG / UAC')
@section('content')

<x-page-hero
    titre="Calendrier & Résultats"
    soustitre="Suivez les étapes de l'admission et téléchargez les résultats officiels"
image="/images/slide.jpg" 
    :breadcrumb="['Admission' => null, 'Calendrier' => null]"
/>

<section class="max-w-4xl mx-auto px-6 py-16">
    <div class="mb-10">
        <p class="text-[#C99000] text-xs font-semibold uppercase tracking-widest mb-2">Année académique 2025–2026</p>
        <h2 class="text-2xl font-bold text-[#0B6E33]" style="font-family: 'Poppins', serif;">
            Dernier appel à candidature
        </h2>
    </div>

    <div class="space-y-4">
        @foreach([
            ['Communiqué d\'appel à candidature', '28 août 2025', 'termine', 'Appel ouvert aux titulaires d\'un Diplôme d\'Études Approfondies (DEA) ou d\'un Master recherche en Économie ou en Gestion souhaitant s\'inscrire en première année de thèse de doctorat (communiqué n°597-2025/UAC/ED-SEG/D/DA/SA).'],
            ['Dépôt des dossiers de candidature', 'Du 8 au 30 septembre 2025, 16 h', 'termine', 'Les dossiers étaient reçus au Secrétariat Administratif de l\'École, au Campus Universitaire de Cotonou – Gbégamey. Le 30 septembre à 16 h était un délai de rigueur.'],
            ['Prochaine campagne d\'admission', 'Dates à annoncer', 'a_venir', 'Les dates de la prochaine campagne seront publiées par communiqué officiel de l\'École Doctorale.'],
        ] as [$etape, $date, $statut, $detail])
        <div class="flex gap-5 p-5 border border-gray-200 hover:border-[#0B6E33] transition items-start">
            <div class="flex-shrink-0 w-3 h-3 rounded-full mt-1.5
                {{ $statut === 'termine' ? 'bg-[#0B6E33]' : ($statut === 'en_cours' ? 'bg-[#F5B400]' : 'bg-gray-300') }}">
            </div>
            <div class="flex-1">
                <div class="flex flex-wrap justify-between items-start gap-2">
                    <h4 class="font-semibold text-[#0B6E33] text-sm">{{ $etape }}</h4>
                    <span class="text-xs font-bold
                        {{ $statut === 'termine' ? 'text-[#0B6E33]' : ($statut === 'en_cours' ? 'text-[#C99000]' : 'text-[#1A1A1A]') }}">
                        {{ $date }}
                    </span>
                </div>
                <p class="text-xs text-[#1A1A1A] mt-1 leading-relaxed">{{ $detail }}</p>
            </div>
        </div>
        @endforeach
    </div>

    <div class="mt-10 bg-[#F5F7FA] border border-gray-200 p-6 text-sm text-[#1A1A1A]">
        <p class="font-semibold text-[#0B6E33] mb-2">📌 Note importante</p>
        <p class="leading-relaxed">
            Les candidats sont invités à consulter régulièrement cette page pour connaître les dates de la
            prochaine campagne. Pour tout renseignement, adressez-vous au Secrétariat Administratif
            (tél. 01 97 77 50 79) ou écrivez-nous à <a href="mailto:ecoledoctoraleseguac@gmail.com"
            class="text-[#0B6E33] underline">ecoledoctoraleseguac@gmail.com</a>.
        </p>
    </div>
</section>

<div class="border-t border-gray-100"></div>

{{-- RÉSULTATS TÉLÉCHARGEABLES --}}
<section class="max-w-4xl mx-auto px-6 py-16" x-data="{ tab: 'preselection' }">

    <div class="mb-10">
        <p class="text-[#C99000] text-xs font-semibold uppercase tracking-widest mb-2">Documents officiels</p>
        <h2 class="text-2xl font-bold text-[#0B6E33]" style="font-family: 'Poppins', serif;">
            Résultats
        </h2>
        <p class="text-[#1A1A1A] text-sm mt-2 leading-relaxed">
            Consultez et téléchargez les résultats officiels publiés par l'École Doctorale, au format PDF.
        </p>
    </div>

    {{-- Onglets --}}
    <div class="flex gap-2 flex-wrap mb-8 border-b border-gray-200">
        <button @click="tab = 'preselection'"
                :class="tab === 'preselection' ? 'border-[#0B6E33] text-[#0B6E33]' : 'border-transparent text-[#1A1A1A]'"
                class="px-5 py-3 text-xs font-semibold uppercase tracking-wide border-b-2 transition">
            Sélection après dépôt de dossier
        </button>
        <button @click="tab = 'test_prepa'"
                :class="tab === 'test_prepa' ? 'border-[#0B6E33] text-[#0B6E33]' : 'border-transparent text-[#1A1A1A]'"
                class="px-5 py-3 text-xs font-semibold uppercase tracking-wide border-b-2 transition">
            Test cours préparatoire
        </button>
        <button @click="tab = 'annuel'"
                :class="tab === 'annuel' ? 'border-[#0B6E33] text-[#0B6E33]' : 'border-transparent text-[#1A1A1A]'"
                class="px-5 py-3 text-xs font-semibold uppercase tracking-wide border-b-2 transition">
            Résultat annuel doctorants
        </button>
    </div>

    {{-- Contenu : Présélection --}}
    <div x-show="tab === 'preselection'" x-cloak class="space-y-4">
        @forelse(($resultats['preselection'] ?? []) as $doc)
        <div class="document-card">
            <div class="document-icon">🗎</div>
            <div class="document-content">
                <span class="document-label">{{ $doc->annee ?? 'Résultat' }}</span>
                <h5>{{ $doc->titre }}</h5>
            </div>
            <a href="{{ route('documents.telecharger', $doc->id) }}" class="document-btn">Télécharger</a>
        </div>
        @empty
        <div class="py-12 text-center text-[#CE1126] border border-dashed border-gray-200">
            <p class="text-sm tracking-wide">Aucun résultat de présélection publié pour le moment.</p>
        </div>
        @endforelse
    </div>

    {{-- Contenu : Test cours préparatoire --}}
    <div x-show="tab === 'test_prepa'" x-cloak class="space-y-4">
        @forelse(($resultats['test_prepa'] ?? []) as $doc)
        <div class="document-card">
            <div class="document-icon">🗎</div>
            <div class="document-content">
                <span class="document-label">{{ $doc->annee ?? 'Résultat' }}</span>
                <h5>{{ $doc->titre }}</h5>
            </div>
            <a href="{{ route('documents.telecharger', $doc->id) }}" class="document-btn">Télécharger</a>
        </div>
        @empty
        <div class="py-12 text-center text-[#CE1126] border border-dashed border-gray-200">
            <p class="text-sm tracking-wide">Aucun résultat de test de cours préparatoire publié pour le moment.</p>
        </div>
        @endforelse
    </div>

    {{-- Contenu : Résultat annuel --}}
    <div x-show="tab === 'annuel'" x-cloak class="space-y-4">
        @forelse(($resultats['annuel'] ?? []) as $doc)
        <div class="document-card">
            <div class="document-icon">🗎</div>
            <div class="document-content">
                <span class="document-label">{{ $doc->annee ?? 'Résultat' }}</span>
                <h5>{{ $doc->titre }}</h5>
            </div>
            <a href="{{ route('documents.telecharger', $doc->id) }}" class="document-btn">Télécharger</a>
        </div>
        @empty
        <div class="py-12 text-center text-[#CE1126] border border-dashed border-gray-200">
            <p class="text-sm tracking-wide">Aucun résultat annuel publié pour le moment.</p>
        </div>
        @endforelse
    </div>

</section>

@endsection