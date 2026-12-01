@extends('layouts.main')
@section('title', "Conditions d'accès — ED-SEG / UAC")
@section('content')

<x-page-hero
    titre="Conditions d'accès & FAQ"
image="/images/slide.jpg"   
/>

<section class="max-w-7xl mx-auto px-6 py-16 grid grid-cols-1 md:grid-cols-3 gap-12">

    <div class="md:col-span-2 space-y-10">

       <div>
    <p class="text-[#C99000] text-xs font-semibold uppercase tracking-widest mb-2">Prérequis</p>
    <h2 class="text-2xl font-bold text-[#0B6E33] mb-5" style="font-family: 'Poppins', serif;">
        Conditions d'accès au doctorat
    </h2>
    <div class="space-y-3 text-sm text-[#1A1A1A]">
        @foreach([
            ['Diplôme requis', 'Être titulaire d\'un Master obtenu en Sciences Économiques et de Gestion.'],
            ['Moyenne requise et réussite au test', 'Obtenir une moyenne de 14/20 pour le diplôme requis.'],
            ['Aptitude au cours préparatoire', null],
            ['Formation doctorale proprement dite', 'À l\'issue des évaluations des cours préparatoires débute la formation doctorale proprement dite.'],
        ] as [$titre, $desc])
        <div class="flex gap-4 p-4 border-l-4 border-[#0B6E33] bg-gray-50">
            <div>
                <p class="font-semibold text-[#0B6E33] mb-1">{{ $titre }}</p>
                @if($desc)
                <p class="leading-relaxed text-[#1A1A1A]">{{ $desc }}</p>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>
        {{-- FAQ --}}
        <div>
            <h3 class="text-xl font-bold text-[#0B6E33] mb-6" style="font-family: 'Poppins', serif;">
                Questions fréquentes
            </h3>
            <div class="space-y-3" x-data="{ open: null }">
                @foreach([
                    ['Puis-je candidater sans avoir de directeur de thèse ?', 'Non. Il est indispensable d\'avoir préalablement contacté et obtenu l\'accord d\'un directeur de thèse habilité avant de soumettre votre candidature.'],
                    ['Peut-on faire le doctorat en étant salarié ?', 'Oui, l\'ED-SEG accepte des doctorants en régime partiel sous certaines conditions. Un accord spécifique doit être signé entre le doctorant, l\'employeur et l\'école doctorale.'],
                    ['Les candidats étrangers sont-ils acceptés ?', 'Oui, l\'ED-SEG accueille des étudiants étrangers, notamment dans le cadre de programmes de cotutelle. Les candidats doivent justifier d\'une maîtrise du français académique.'],
                    ['Existe-t-il des bourses pour les doctorants ?', 'L\'ED-SEG accompagne ses doctorants dans la recherche de financements. Des bourses de mobilité et des allocations de recherche sont disponibles selon les partenariats actifs.'],
                    ['Quel est le délai de traitement des candidatures ?', 'Les dossiers sont examinés dans un délai de 4 à 6 semaines après la clôture des candidatures. Les résultats sont publiés sur le site.'],
                ] as [$q, $r])
                <div class="border border-gray-200">
                    <button @click="open = open === {{ $loop->index }} ? null : {{ $loop->index }}"
                        class="w-full text-left px-5 py-4 flex justify-between items-center text-sm font-semibold text-[#0B6E33] hover:bg-gray-50 transition">
                        {{ $q }}
                        <span class="text-[#CE1126] ml-4" x-text="open === {{ $loop->index }} ? '−' : '+'"></span>
                    </button>
                    <div x-show="open === {{ $loop->index }}" x-transition
                         class="px-5 pb-4 text-sm text-[#1A1A1A] leading-relaxed border-t border-gray-100">
                        {{ $r }}
                    </div>
                </div>
                @endforeach
            </div>
        </div>

    </div>

    <aside class="space-y-6">
        <div class="bg-[#0B6E33] text-white p-6">
<h4 class="font-bold text-sm uppercase tracking-wide mb-1 text-[#CE1126]">Pièces du dossier</h4>
            <p class="text-xs text-emerald-200 mb-4">1ʳᵉ inscription en thèse en Économie et en Gestion</p>
            <ul class="space-y-2 text-sm text-emerald-100">
                @foreach([
                    'Demande d\'inscription adressée au Directeur de l\'École Doctorale',
                    'Fiche de renseignements à remplir',
                    'Lettre de motivation',
                    'Photocopie légalisée de l\'acte de naissance',
                    'Curriculum Vitae',
                    'Photocopies certifiées du baccalauréat (ou diplôme équivalent) et des autres diplômes universitaires obtenus',
                    'Photocopies certifiées des relevés de notes de toute la formation universitaire précédente',
                    'Attestation de connaissance en langue anglaise (HAPPY SCIENCE, TBC ou CEBELAE) ; authentification des diplômes étrangers',
                    'Copie du mémoire de recherche de Master ou du DEA',
                    'Avant-projet de recherche : titre provisoire, présentation soulignant les aspects originaux par rapport à l\'état de l\'art, plan de travail',
                    'Preuve de financement acquis pour le projet de recherche',
                    'Engagement écrit du Directeur de thèse pressenti',
                    'Une (01) photo d\'identité',
                    'Certificat de nationalité',
                    'Certificat d\'individualité (en cas d\'erreur sur le nom et les prénoms)',
                    'Récépissé de paiement de 20 000 FCFA : frais d\'étude de dossier, non remboursables',
                    'Récépissé de paiement de 2 000 FCFA : frais d\'étude de dossier du Conseil Universitaire d\'Orientation (CUO)',
                ] as $piece)
                <li class="flex gap-2"><span class="text-[#F5B400]">✓</span> {{ $piece }}</li>
                @endforeach
            </ul>
            <p class="text-xs text-emerald-200 mt-4 leading-relaxed">
                Dossier de candidature en version papier et numérique (clé USB), à mettre dans une chemise à sangle portant
                le nom et prénoms, les contacts / e-mail et la filière choisie. Les coordonnées de paiement sont précisées
                dans la liste officielle affichée à l'École Doctorale ; renseignements au Secrétariat Administratif : 01 97 77 50 79.
            </p>
        </div>
        <a href="{{ route('admission.candidature') }}"
           class="block text-center bg-[#F5B400] hover:bg-[#C99000] text-white text-sm font-bold px-4 py-4 transition">
            Déposer ma candidature →
        </a>
        <a href="{{ route('admission.calendrier') }}"
           class="block text-center border border-[#0B6E33] text-[#0B6E33] hover:bg-[#0B6E33] hover:text-white text-sm font-bold px-4 py-3 transition">
            Voir le calendrier →
        </a>
    </aside>

</section>
@endsection
