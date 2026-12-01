@extends('layouts.main')
@section('title', 'Partenariats Nationaux — ED-SEG / UAC')
@section('content')

<x-page-hero
    titre="Partenariats Nationaux"
    soustitre="Un réseau solide d'institutions académiques et publiques au Bénin"
    image="https://images.unsplash.com/photo-1521791136064-7986c2920216?w=1600&q=80"
    :breadcrumb="['Coopération' => null, 'Partenariats nationaux' => null]"
/>

<section class="max-w-screen-xl mx-auto px-8 py-20">

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-20 items-center mb-20">
        <div>
            <p class="text-[15px] font-semibold tracking-widest uppercase text-[#C99000] mb-4">Ancrage local</p>
            <h2 class="garamond text-4xl font-medium text-[#0B6E33] leading-snug mb-6">
                Des partenariats au service de la recherche béninoise
            </h2>
            <p class="text-[#1A1A1A] text-[15px] leading-relaxed">
                L'ED-SEG entretient des relations de coopération étroites avec les principales
                institutions académiques, les centres de recherche et les organismes publics du Bénin.
                Cliquez sur un partenaire pour découvrir le partenariat.
            </p>
        </div>
        <img src="https://images.unsplash.com/photo-1531482615713-2afd69097998?w=900&q=80"
             alt="Partenariats nationaux"
             class="w-full h-72 object-cover">
    </div>

    @if($partenaires->count())
    <x-grille-partenaires :partenaires="$partenaires" cliquable />
    @else
    <div class="py-24 text-center text-[#CE1126]">
        <p class="text-sm tracking-wide">Aucun partenaire national enregistré.</p>
    </div>
    @endif

</section>

@endsection

