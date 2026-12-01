@extends('layouts.main')
@section('title', 'Textes et Arrêtés — ED-SEG / UAC')
@section('content')

<x-page-hero
    titre="Textes et Arrêtés"
    soustitre="Les textes officiels et les arrêtés qui régissent l'École Doctorale des Sciences Économiques et de Gestion"
    image="/images/slide.jpg"
    :breadcrumb="['Textes et Arrêtés' => null]"
/>

<section class="max-w-4xl mx-auto px-6 py-16">

    @forelse(\App\Models\Document::CATEGORIES_TEXTES as $categorie)
        @continue(! isset($documents[$categorie]))

        <div class="mb-12">
            <p class="text-[#C99000] text-xs font-semibold uppercase tracking-widest mb-2">Documents officiels</p>
            <h2 class="garamond text-3xl font-medium text-[#0B6E33] leading-snug">
                {{ $categorie === 'arrete' ? 'Arrêtés' : 'Textes' }}
            </h2>

            @foreach($documents[$categorie] as $doc)
            <div class="document-card">
                <div class="document-icon">🗎</div>
                <div class="document-content">
                    <span class="document-label">
                        {{ $categorie === 'arrete' ? 'Arrêté' : 'Texte' }}@if($doc->annee) — {{ $doc->annee }}@endif
                    </span>
                    <h5>{{ $doc->titre }}</h5>
                    @if($doc->description)
                    <p class="text-xs text-gray-500 mt-1 leading-relaxed">{{ $doc->description }}</p>
                    @endif
                </div>
                <a href="{{ route('documents.telecharger', $doc->id) }}" target="_blank" rel="noopener" class="document-btn">
                    Consulter le PDF
                </a>
            </div>
            @endforeach
        </div>
    @empty
    @endforelse

    @if($documents->isEmpty())
    <div class="py-16 text-center border border-dashed border-gray-200">
        <p class="text-sm text-gray-500 tracking-wide">Aucun texte ou arrêté publié pour le moment.</p>
    </div>
    @endif

</section>

@endsection
