@extends('layouts.main')
@section('title', 'Thèses Soutenues — ED-SEG / UAC')
@section('content')

<x-page-hero
    titre="Bibliothèque Numérique des Thèses"
    soustitre="L'ensemble des thèses soutenues au sein de l'École Doctorale des Sciences Économiques et de Gestion"
    image="https://images.unsplash.com/photo-1481627834876-b7833e8f5570?w=1600&q=80"
    :breadcrumb="['Recherche' => null, 'Thèses soutenues' => null]"
/>

<section class="max-w-screen-xl mx-auto px-8 py-20">

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-20 items-center mb-16">
        <div>
            <p class="text-[10px] font-semibold tracking-widest uppercase text-[#C99000] mb-4">Production scientifique</p>
            <h2 class="garamond text-4xl font-medium text-[#0B6E33] leading-snug mb-6">
                {{ $totalSoutenues }} thèse(s) soutenue(s) à l'ED-SEG
            </h2>
            <p class="text-[#1A1A1A] text-[15px] leading-relaxed">
                Cette bibliothèque numérique recense l'ensemble des thèses soutenues.
                Chaque thèse représente une contribution originale à la connaissance scientifique.
                Cliquez sur une thèse pour accéder à sa fiche complète.
            </p>
        </div>
        <div>
            <form method="GET" action="{{ route('recherche.theses') }}" role="search"
                  class="flex gap-0 border border-gray-300 focus-within:border-[#0B6E33] transition">
                <input type="search" name="q" value="{{ $recherche }}" maxlength="150"
                       placeholder="Rechercher par titre ou auteur..." aria-label="Rechercher une thèse"
                       class="flex-1 px-6 py-4 text-sm text-[#1A1A1A] focus:outline-none bg-white">
                <button type="submit" class="bg-[#0B6E33] hover:bg-[#128A46] text-white text-xs font-semibold
                               tracking-widest uppercase px-8 transition">
                    Rechercher
                </button>
            </form>
            @if($recherche !== '')
            <p class="text-sm text-gray-500 mt-4">
                {{ $theses->total() }} résultat{{ $theses->total() > 1 ? 's' : '' }} pour « {{ $recherche }} » —
                <a href="{{ route('recherche.theses') }}" class="text-[#0B6E33] underline">Voir toutes les thèses</a>
            </p>
            @endif
        </div>
    </div>

    @if($theses->count())
    <div class="space-y-px bg-gray-200" id="thesesList">
        @foreach($theses as $these)
        <a href="{{ route('recherche.these', $these->id) }}" class="group ligne-survol bg-white block these-item">
            <div class="p-8 grid grid-cols-1 md:grid-cols-12 gap-6">
                <div class="md:col-span-9">
                    <p style="font-size:9px;font-weight:700;letter-spacing:0.15em;text-transform:uppercase;
                              color:#C99000;margin-bottom:10px;">
                        Thèse de doctorat — {{ $these->date_soutenance?->format('Y') }}
                        @if($these->mention) — {{ $these->mention }} @endif
                    </p>
                    <h4 class="garamond"
                        style="font-size:20px;font-weight:400;color:#0B6E33;line-height:1.3;margin-bottom:12px;">
                        {{ $these->titre }}
                    </h4>
                    <div style="display:flex;flex-wrap:wrap;gap:20px;font-size:11px;"
                         class="text-[#1A1A1A]">
                        @if($these->nom_auteur)
                        <span style="font-weight:600;">{{ $these->nom_auteur }}</span>
                        @endif
                        @if($these->nom_directeur)
                        <span>Dir. {{ $these->nom_directeur }}</span>
                        @endif
                    </div>
                    @if($these->mot_cles)
                    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:12px;">
                        @foreach(explode(',', $these->mot_cles) as $mc)
                        <span style="font-size:9px;letter-spacing:0.08em;border:1px solid rgba(0,0,0,0.08);
                                     color:#1A1A1A;padding:3px 10px;">
                            {{ trim($mc) }}
                        </span>
                        @endforeach
                    </div>
                    @endif
                </div>
                <div class="md:col-span-3 flex flex-col justify-between items-end">
                    <div style="font-size:10px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;
                                color:rgba(6,66,30,0.4);
                                text-align:right;line-height:1.3;"
                         class="ligne-lien">
                        Lire la thèse →
                    </div>
                    @if($these->fichier)
                    <span style="font-size:9px;font-weight:600;text-transform:uppercase;
                                 letter-spacing:0.1em;color:#C99000;">
                        PDF disponible
                    </span>
                    @endif
                </div>
            </div>
        </a>
        @endforeach
    </div>

    <div class="mt-12">{{ $theses->links() }}</div>

    @else
    <div class="bg-[#F5F7FA] py-24 text-center">
        <p class="text-gray-500 text-sm tracking-wide">
            {{ $recherche !== '' ? 'Aucune thèse ne correspond à votre recherche.' : 'Aucune thèse disponible pour le moment.' }}
        </p>
    </div>
    @endif

</section>

@endsection


