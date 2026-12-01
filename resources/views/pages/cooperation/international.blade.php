@extends('layouts.main')
@section('title', 'Partenariats Internationaux — ED-SEG / UAC')
@section('content')

<x-page-hero
    titre="Partenariats Internationaux"
    soustitre="Un réseau académique mondial pour offrir à nos doctorants une dimension internationale"
    image="https://images.unsplash.com/photo-1436491865332-7a61a109cc05?w=1600&q=80"
    :breadcrumb="['Coopération' => null, 'Partenariats internationaux' => null]"
/>

<section class="max-w-screen-xl mx-auto px-8 py-20">

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-20 items-center mb-20">
        <div>
            <p class="text-[15px] font-semibold tracking-widest uppercase text-[#C99000] mb-4">Ouverture internationale</p>
            <h2 class="garamond text-4xl font-medium text-[#0B6E33] leading-snug mb-6">
                L'ED-SEG connectée au monde académique
            </h2>
            <p class="text-[#1A1A1A] text-[15px] leading-relaxed">
                Des partenariats avec des universités et institutions en Europe, en Amérique
                et en Afrique. Cliquez sur un partenaire pour découvrir le partenariat
                et les opportunités disponibles.
            </p>
        </div>
        <div class="grid grid-cols-2 gap-px bg-gray-200">
            @foreach([
                [$partenaires->count(), 'Partenaires'],
                [$partenaires->pluck('pays')->unique()->count(), 'Pays'],
            ] as [$val, $lbl])
            <div class="bg-white py-10 text-center">
                <p class="garamond text-5xl font-medium text-[#0B6E33]">{{ $val }}</p>
                <p class="text-[#CE1126] text-xs tracking-widest uppercase mt-2">{{ $lbl }}</p>
            </div>
            @endforeach
        </div>
    </div>

    @if($partenaires->count())

    <x-grille-partenaires :partenaires="$partenaires" cliquable />

    @else
    <div class="py-24 text-center text-[#CE1126]">
        <p class="text-sm tracking-wide">Aucun partenaire international enregistré.</p>
    </div>
    @endif

</section>

@endsection

