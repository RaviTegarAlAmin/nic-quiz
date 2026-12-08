{{--
    Pagination, B2 "Tinta" (mockup .foot with .pager): "Menampilkan 1–10 dari 34 siswa" on the
    left, the pages on the right. Long runs fold into an ellipsis around the current page; below
    `sm` only previous, "2 / 4" and next remain.

        <x-ui.pagination :paginator="$students" item-label="siswa" />                 links (?page=2)
        <x-ui.pagination :paginator="$students" item-label="siswa" livewire />        Livewire WithPagination
        <x-ui.pagination :current="2" :last="4" :total="34" :per-page="10" url="?halaman={page}" />

    Props:
    - paginator: a LengthAwarePaginator (fills current, last, total, per-page and the links), or a
      simple Paginator (previous and next only).
    - current, last, total, per-page: without a paginator.
    - url: link pattern with {page} (without a paginator). Ignored with livewire.
    - livewire: true renders buttons with wire:click="gotoPage(n, 'page')", previousPage and
      nextPage, so it works with Livewire's WithPagination trait. page-name defaults to the
      paginator's.
    - item-label: what is counted ("siswa", "ujian"); default "data".
    - summary: false hides the "Menampilkan" line.
    - loading: dims the pager and sets aria-busy. Live: wire:loading.class="is-loading".

    The current page has aria-current="page" and an ink fill; a page that does not exist
    (previous on page 1) is disabled, not hidden, so the row does not jump. Extra attributes land
    on the outer element. Renders nothing when there is nothing to page and no summary.
--}}
@props([
    'paginator' => null,
    'current' => 1,
    'last' => null,
    'total' => null,
    'perPage' => null,
    'url' => null,
    'livewire' => false,
    'pageName' => null,
    'itemLabel' => 'data',
    'summary' => true,
    'loading' => false,
])

@php
    if ($paginator !== null) {
        $current = $paginator->currentPage();
        $perPage = $paginator->perPage();
        $pageName ??= $paginator->getPageName();
        $isLengthAware = $paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
        $last = $isLengthAware ? $paginator->lastPage() : null;
        $total = $isLengthAware ? $paginator->total() : null;
        $hasNext = $paginator->hasMorePages();
        $firstItem = $paginator->firstItem();
        $lastItem = $paginator->lastItem();
    } else {
        $current = max(1, (int) $current);
        $last = $last !== null ? max(1, (int) $last) : null;
        $hasNext = $last !== null && $current < $last;
        $firstItem = $perPage && $total ? ($current - 1) * $perPage + 1 : null;
        $lastItem = $perPage && $total ? min($total, $current * $perPage) : null;
    }

    $pageName ??= 'page';
    $hasPrevious = $current > 1;
    $hasPages = $hasPrevious || $hasNext;

    $pageUrl = function (int $page) use ($paginator, $url): ?string {
        if ($paginator !== null) {
            return $paginator->url($page);
        }

        return $url !== null ? str_replace('{page}', (string) $page, $url) : null;
    };

    /** @var array<int, int|null> $pages page numbers, null for a fold */
    $pages = [];
    if ($last !== null) {
        if ($last <= 7) {
            $pages = range(1, $last);
        } else {
            $windowStart = max(2, min($current - 1, $last - 4));
            $windowEnd = min($last - 1, max($current + 1, 5));
            // A fold that would hide a single page shows that page instead.
            $windowStart = $windowStart === 3 ? 2 : $windowStart;
            $windowEnd = $windowEnd === $last - 2 ? $last - 1 : $windowEnd;
            $pages = [1, ...($windowStart > 2 ? [null] : []), ...range($windowStart, $windowEnd), ...($windowEnd < $last - 1 ? [null] : []), $last];
        }
    }

    $formatNumber = fn (int $number): string => number_format($number, 0, ',', '.');

    $itemClasses = 'grid h-8 min-w-8 place-items-center rounded-ui border-line-thin border-ink bg-sheet px-1.5 text-[13.5px] font-semibold leading-none text-ink no-underline transition-colors duration-100 ease-out motion-reduce:transition-none hover:bg-head focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo';
    $currentClasses = '!bg-ink !text-sheet';
    $disabledClasses = 'cursor-not-allowed !border-rule !bg-ground !text-idle';
@endphp

@if ($hasPages || ($summary && $total !== null))
    <div {{ $attributes->merge(['aria-busy' => $loading ? 'true' : null, 'data-loading' => $loading ? true : null])->class([
        'flex flex-wrap items-center justify-between gap-x-3 gap-y-2 text-[13.5px] text-ink-2',
        '[&:is([data-loading],.is-loading)]:cursor-wait [&:is([data-loading],.is-loading)_nav]:pointer-events-none [&:is([data-loading],.is-loading)_nav]:opacity-50',
    ]) }}>
        @if ($summary && $total !== null)
            <p class="m-0" aria-live="polite">
                @if ($total === 0)
                    Tidak ada {{ $itemLabel }}
                @elseif ($firstItem !== null && $lastItem !== null)
                    Menampilkan {{ $formatNumber($firstItem) }}–{{ $formatNumber($lastItem) }} dari {{ $formatNumber($total) }} {{ $itemLabel }}
                @else
                    {{ $formatNumber($total) }} {{ $itemLabel }}
                @endif
            </p>
        @endif

        @if ($hasPages)
            <nav aria-label="Halaman {{ $itemLabel }}" class="ml-auto">
                <ul class="m-0 flex list-none items-center gap-1 p-0">
                    {{-- Previous --}}
                    <li>
                        @if (! $hasPrevious)
                            @if ($livewire)
                                <button type="button" disabled aria-label="Halaman sebelumnya" class="{{ $itemClasses }} {{ $disabledClasses }}"><x-ui.icon name="chevron-left" size="sm" /></button>
                            @else
                                <a role="link" aria-disabled="true" aria-label="Halaman sebelumnya" class="{{ $itemClasses }} {{ $disabledClasses }}"><x-ui.icon name="chevron-left" size="sm" /></a>
                            @endif
                        @elseif ($livewire)
                            <button type="button" wire:click="previousPage('{{ $pageName }}')" aria-label="Halaman sebelumnya" class="{{ $itemClasses }} cursor-pointer"><x-ui.icon name="chevron-left" size="sm" /></button>
                        @else
                            <a href="{{ $pageUrl($current - 1) }}" rel="prev" aria-label="Halaman sebelumnya" class="{{ $itemClasses }}"><x-ui.icon name="chevron-left" size="sm" /></a>
                        @endif
                    </li>

                    {{-- Numbers (from sm) --}}
                    @foreach ($pages as $page)
                        <li class="hidden sm:block">
                            @if ($page === null)
                                <span class="grid h-8 min-w-6 place-items-center text-ink-2" aria-hidden="true">…</span>
                            @elseif ($page === $current)
                                @if ($livewire)
                                    <button type="button" aria-current="page" aria-label="Halaman {{ $page }}" class="{{ $itemClasses }} {{ $currentClasses }} cursor-default">{{ $page }}</button>
                                @else
                                    <a href="{{ $pageUrl($page) }}" aria-current="page" aria-label="Halaman {{ $page }}" class="{{ $itemClasses }} {{ $currentClasses }}">{{ $page }}</a>
                                @endif
                            @elseif ($livewire)
                                <button type="button" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')" aria-label="Halaman {{ $page }}" class="{{ $itemClasses }} cursor-pointer">{{ $page }}</button>
                            @else
                                <a href="{{ $pageUrl($page) }}" aria-label="Halaman {{ $page }}" class="{{ $itemClasses }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach

                    {{-- Compact position (below sm, or a simple paginator without a last page) --}}
                    <li @class(['px-2 font-semibold text-ink', 'sm:hidden' => $pages !== []])>
                        <span class="sr-only">Halaman</span>
                        {{ $current }}@if ($last !== null)<span aria-hidden="true"> / </span><span class="sr-only"> dari </span>{{ $last }}@endif
                    </li>

                    {{-- Next --}}
                    <li>
                        @if (! $hasNext)
                            @if ($livewire)
                                <button type="button" disabled aria-label="Halaman berikutnya" class="{{ $itemClasses }} {{ $disabledClasses }}"><x-ui.icon name="chevron-right" size="sm" /></button>
                            @else
                                <a role="link" aria-disabled="true" aria-label="Halaman berikutnya" class="{{ $itemClasses }} {{ $disabledClasses }}"><x-ui.icon name="chevron-right" size="sm" /></a>
                            @endif
                        @elseif ($livewire)
                            <button type="button" wire:click="nextPage('{{ $pageName }}')" aria-label="Halaman berikutnya" class="{{ $itemClasses }} cursor-pointer"><x-ui.icon name="chevron-right" size="sm" /></button>
                        @else
                            <a href="{{ $pageUrl($current + 1) }}" rel="next" aria-label="Halaman berikutnya" class="{{ $itemClasses }}"><x-ui.icon name="chevron-right" size="sm" /></a>
                        @endif
                    </li>
                </ul>
            </nav>
        @endif
    </div>
@endif
