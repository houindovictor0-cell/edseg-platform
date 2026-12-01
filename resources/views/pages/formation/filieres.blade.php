@extends('layouts.main')
@section('title', 'Filières de Doctorat — ED-SEG / UAC')
@section('content')

<x-page-hero
    titre="Mentions & Spécialités"
    soustitre="Deux mentions de doctorat — Économie et Gestion — déclinées en spécialités ancrées dans les réalités africaines"
image="/images/slide.jpg"
    :breadcrumb="['Formation' => null, 'Filières' => null]"
/>

<section class="max-w-screen-xl mx-auto px-8 py-20">

    {{-- Intro --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-20 items-center mb-24">
        <div>
            <h2 class="garamond text-4xl font-medium text-[#0B6E33] leading-snug mb-6">
                Deux mentions vers l'excellence
            </h2>
            <p class="text-gray-600 text-[15px] leading-relaxed">
                L'ED-SEG structure son offre doctorale autour de deux mentions — Économie et Gestion —
                chacune déclinée en spécialités encadrées par des enseignants-chercheurs de haut niveau.
            </p>
        </div>
        @php
            $totalSpecialites = $mentions->sum(fn($m) => $m->specialites->count());
            $statsFilieres = collect([
                [$chiffresEcole['doctorants_inscrits']->valeur ?? '0', 'Doctorants'],
                [$chiffresEcole['theses_soutenues']->valeur ?? '0', 'Thèses soutenues'],
                [$totalSpecialites, 'Spécialités'],
            ])->filter(fn($item) => (int) $item[0] > 0 || !is_numeric($item[0]));
        @endphp
        <div class="grid gap-px bg-gray-200" style="grid-template-columns:repeat({{ $statsFilieres->count() }}, 1fr);">
            @foreach($statsFilieres as [$val, $lbl])
            <div class="bg-white py-8 text-center">
                <p class="garamond text-4xl font-medium text-[#0B6E33]">{{ $val }}</p>
              <p class="text-[#CE1126] text-xs tracking-widest uppercase mt-2">{{ $lbl }}</p>
            </div>
            @endforeach
        </div>
    </div>

    {{-- BOUCLE PAR MENTION --}}
    @forelse($mentions as $mention)
    <div class="mb-24 last:mb-0">

        {{-- En-tête de mention --}}
        <div class="flex items-center gap-4 mb-10">
            <span class="w-3 h-3 rounded-full {{ $mention->code === 'ECO' ? 'bg-[#0B6E33]' : 'bg-[#F5B400]' }}"></span>
            <h3 class="garamond text-3xl font-medium text-[#0B6E33]">
                Mention {{ $mention->nom }}
            </h3>
            @if($mention->specialites->count() > 0)
            <span class="text-[#CE1126] text-xs tracking-widest uppercase ml-2">
             {{ $mention->specialites->count() }} spécialité{{ $mention->specialites->count() > 1 ? 's' : '' }}
            </span>
            @endif
        </div>

        @if($mention->specialites->isEmpty())
        <div class="py-12 text-center text-[#CE1126] border border-dashed border-gray-200">
         <p class="text-sm tracking-wide">Aucune spécialité publiée pour cette mention pour le moment.</p>
        </div>
        @else

        {{-- Toutes les spécialités de la mention, au même format --}}
        <div class="texte-non-justifie grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($mention->specialites as $s)
            <a href="{{ route('formation.filiere', $s->id) }}"
               class="group carte-survol block overflow-hidden">
                <div class="overflow-hidden h-48 relative">
                    <img src="{{ $s->image_url }}"
                         alt="{{ $s->nom }}"
                         class="carte-image w-full h-full object-cover">
                    <div class="carte-voile absolute inset-0"></div>
                    <div class="absolute bottom-4 left-5 right-5">
                        <span style="font-size:9px; font-weight:700; letter-spacing:0.15em; text-transform:uppercase; color:#F5B400;">
                            {{ $s->code }}
                        </span>
                    </div>
                </div>
                <div class="p-8">
                    <h3 class="font-semibold text-[#0B6E33] text-sm leading-snug mb-3">
                        {{ $s->nom }}
                    </h3>
                    @if($s->accroche)
                    <p class="text-gray-500 text-xs leading-relaxed mb-4 italic">
                        "{{ Str::limit($s->accroche, 80) }}"
                    </p>
                    @endif
                    <div style="font-size:10px;" class="text-gray-500">
                        <span>{{ $s->duree_annees }} ans</span>
                    </div>
                    <div class="flex items-center gap-3 mt-6">
                        <div class="h-px bg-[#F5B400] w-4 group-hover:w-8 transition-all duration-500"></div>
                        <span class="text-[15px] font-bold tracking-widest uppercase text-[#F5B400]">
                            En savoir plus
                        </span>
                    </div>
                </div>
            </a>
            @endforeach
        </div>

        @endif
    </div>
    @empty
    <div class="py-24 text-center text-gray-500">
        <p class="text-sm tracking-wide">Aucune mention disponible pour le moment.</p>
    </div>
    @endforelse

</section>

@endsection

