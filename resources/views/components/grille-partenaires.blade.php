@props(['partenaires', 'cliquable' => false])

{{-- Présentation des partenaires, commune aux rubriques École et Coopération --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-6">
    @foreach($partenaires as $p)
    @php
        $libelleType = ['universite' => 'Université', 'institution' => 'Institution'][$p->type] ?? ucfirst((string) $p->type);
    @endphp
    <{{ $cliquable ? 'a' : 'div' }}
        @if($cliquable) href="{{ route('cooperation.partenaire', $p->id) }}" @endif
        class="carte-partenaire carte-survol block p-6 text-center">
        @if($p->logo || $p->image)
        <img src="{{ $p->logo_url }}" alt="{{ $p->nom }}" loading="lazy" class="mx-auto mb-4"
             style="width:100%; height:110px; object-fit:contain;">
        @else
        <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4 text-xl">🏛️</div>
        @endif
        <h4 class="font-semibold text-[#003366] text-sm mb-1">{{ $p->nom }}</h4>
        <p class="text-xs text-gray-500">{{ $p->pays ?? 'Bénin' }}</p>
        @if($libelleType)
        <span class="inline-block mt-2 text-xs px-2 py-0.5 bg-gray-100 text-gray-500 rounded">{{ $libelleType }}</span>
        @endif
    </{{ $cliquable ? 'a' : 'div' }}>
    @endforeach
</div>
