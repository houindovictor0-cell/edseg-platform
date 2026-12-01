{{-- Pagination du site, en français. Styles inclus pour fonctionner sur le site et dans l'administration. --}}
@if ($paginator->hasPages())
<div class="pagination-edseg" role="navigation" aria-label="Pagination">
    <p class="pagination-edseg__resume">
        Affichage de <strong>{{ $paginator->firstItem() }}</strong> à <strong>{{ $paginator->lastItem() }}</strong>
        sur <strong>{{ $paginator->total() }}</strong> résultats
    </p>

    <ul class="pagination-edseg__pages">
        <li>
            @if ($paginator->onFirstPage())
                <span class="pagination-edseg__inactif" aria-disabled="true">‹ Précédent</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Précédent</a>
            @endif
        </li>

        @foreach ($elements as $element)
            @if (is_string($element))
                <li><span class="pagination-edseg__points">…</span></li>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    <li>
                        @if ($page == $paginator->currentPage())
                            <span class="pagination-edseg__courante" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="Aller à la page {{ $page }}">{{ $page }}</a>
                        @endif
                    </li>
                @endforeach
            @endif
        @endforeach

        <li>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant ›</a>
            @else
                <span class="pagination-edseg__inactif" aria-disabled="true">Suivant ›</span>
            @endif
        </li>
    </ul>
</div>

@once
<style>
    .pagination-edseg { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; padding-top: 20px; border-top: 1px solid #e5e7eb; }
    .pagination-edseg__resume { margin: 0; font-size: 13px; color: #6b7280; }
    .pagination-edseg__resume strong { color: #111827; font-weight: 600; }
    .pagination-edseg__pages { display: flex; flex-wrap: wrap; gap: 6px; margin: 0; padding: 0; list-style: none; }
    .pagination-edseg__pages a,
    .pagination-edseg__pages span { display: inline-flex; align-items: center; justify-content: center; min-width: 38px; height: 38px; padding: 0 12px; border: 1px solid #e5e7eb; border-radius: 6px; background: #fff; font-size: 13px; font-weight: 600; color: #374151; text-decoration: none; transition: border-color .2s ease, color .2s ease, background-color .2s ease; }
    .pagination-edseg__pages a:hover { border-color: #0B6E33; color: #0B6E33; background: #f4faf6; }
    .pagination-edseg__pages a:focus-visible { outline: 2px solid #0B6E33; outline-offset: 2px; }
    .pagination-edseg__pages .pagination-edseg__courante { background: #0B6E33; border-color: #0B6E33; color: #fff; }
    .pagination-edseg__pages .pagination-edseg__inactif { color: #9ca3af; background: #f9fafb; cursor: default; }
    .pagination-edseg__pages .pagination-edseg__points { border-color: transparent; background: transparent; color: #9ca3af; }
</style>
@endonce
@endif
