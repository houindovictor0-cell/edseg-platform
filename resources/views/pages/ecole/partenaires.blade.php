@extends('layouts.main')
@section('title', 'Partenaires — ED-SEG / UAC')
@section('content')

<x-page-hero
    titre="Partenaires Institutionnels"
    :image="'https://images.unsplash.com/photo-1521791136064-7986c2920216?w=1600&q=80'"
/>

<section class="max-w-7xl mx-auto px-6 py-16">
    @if($partenaires->count())
        <x-grille-partenaires :partenaires="$partenaires" />
    @else
        <div class="text-center py-16 text-gray-500">
            <p class="text-4xl mb-4">🤝</p>
            <p>Les partenaires seront bientôt disponibles.</p>
        </div>
    @endif
</section>
@endsection
