{{-- Add the self-contained styles directly to the component --}}
<style>
    .pagination-container {
        margin-top: 1.5rem;
        display: flex;
        justify-content: flex-end;
    }
    .pagination {
        display: flex;
        padding-left: 0;
        list-style: none;
        margin: 0;
    }
    .page-item {
        margin: 0 2px;
    }
    .page-link {
        display: block;
        padding: 0.5rem 0.9rem;
        text-decoration: none;
        color: #007BFF; /* Your theme color */
        background-color: #fff;
        border: 1px solid #dee2e6;
        border-radius: 5px;
        transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out;
    }
    .page-item:not(.active):not(.disabled) .page-link:hover {
        background-color: #f8f9fa;
        color: #007BFF;
    }
    .page-item.active .page-link {
        z-index: 3;
        color: #fff;
        background-color: #007BFF;
        border-color: #007BFF;
    }
    .page-item.disabled .page-link {
        color: #6c757d;
        pointer-events: none;
        background-color: #fff;
        border-color: #dee2e6;
    }
</style>

@if ($paginator->hasPages())
    <nav>
        <ul class="pagination">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <li class="page-item disabled" aria-disabled="true" aria-label="@lang('pagination.previous')">
                    <span class="page-link" aria-hidden="true">‹ Previous</span>
                </li>
            @else
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="@lang('pagination.previous')">‹</a>
                </li>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <li class="page-item disabled" aria-disabled="true"><span class="page-link">{{ $element }}</span></li>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="page-item active" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                        @else
                            <li class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="@lang('pagination.next')">›</a>
                </li>
            @else
                <li class="page-item disabled" aria-disabled="true" aria-label="@lang('pagination.next')">
                    <span class="page-link" aria-hidden="true">Next ›</span>
                </li>
            @endif
        </ul>
    </nav>
@endif