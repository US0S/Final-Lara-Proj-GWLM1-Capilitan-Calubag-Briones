<style>
    .bb-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 14px 16px;
        border-top: 1px solid #e5e7eb;
    }

    .bb-pagination-summary {
        margin: 0;
        color: #6b7280;
        font-size: 0.85rem;
    }

    .bb-pagination-controls {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        font-size: 0.8rem;
    }

    .bb-pagination-controls a,
    .bb-page-disabled,
    .bb-page-current {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 34px;
        padding: 6px 10px;
        border: 1px solid #d1d5db;
        border-radius: 0;
        text-decoration: none;
    }

    .bb-pagination-controls a {
        background: #fff;
        color: #04391a;
        font-weight: 650;
    }

    .bb-pagination-controls a:hover {
        background: #f0f7f1;
    }

    .bb-page-disabled {
        background: #f9fafb;
        color: #9ca3af;
    }

    .bb-page-current {
        border-color: #04391a;
        background: #04391a;
        color: #fff;
    }

    @media (max-width: 600px) {
        .bb-pagination {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>

<div class="bb-pagination">
    <p class="bb-pagination-summary">
        @if ($paginator->total() > 0)
            Showing {{ $paginator->firstItem() ?? 0 }}
            to {{ $paginator->lastItem() ?? 0 }}
            of {{ $paginator->total() }} records
        @else
            Showing 0 records
        @endif
    </p>

    @if ($paginator->hasPages())
        <nav class="bb-pagination-controls"
             aria-label="Pagination">

            @if ($paginator->onFirstPage())
                <span class="bb-page-disabled"
                      aria-disabled="true">Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}"
                   rel="prev">Previous</a>
            @endif

            <span class="bb-page-current"
                  aria-current="page">
                Page {{ $paginator->currentPage() }}
                of {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}"
                   rel="next">Next</a>
            @else
                <span class="bb-page-disabled"
                      aria-disabled="true">Next</span>
            @endif

        </nav>
    @endif
</div>