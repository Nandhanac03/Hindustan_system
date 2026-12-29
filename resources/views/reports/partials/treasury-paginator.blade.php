@php
    $entityLabel = $entityLabel ?? 'entries';
    $activePerPage = (string) ($activePerPage ?? '10');
    $goToPageFn = $goToPageFn ?? 'goToPage';
    $setPerPageFn = $setPerPageFn ?? 'setPerPage';

    $isLengthAware = $paginator instanceof \Illuminate\Pagination\LengthAwarePaginator;
    $totalRows = $isLengthAware ? $paginator->total() : count($paginator);
    $curPage = $isLengthAware ? $paginator->currentPage() : 1;
    $lastPage = $isLengthAware ? max($paginator->lastPage(), 1) : 1;
    $firstItem = $isLengthAware ? ($paginator->firstItem() ?? ($totalRows > 0 ? 1 : 0)) : ($totalRows > 0 ? 1 : 0);
    $lastItem = $isLengthAware ? ($paginator->lastItem() ?? $totalRows) : $totalRows;
    $hasMore = $isLengthAware && $paginator->hasMorePages();

    $pageNums = [];
    if ($lastPage <= 7) {
        for ($pi = 1; $pi <= $lastPage; $pi++) {
            $pageNums[] = $pi;
        }
    } else {
        if ($curPage <= 4) {
            for ($pi = 1; $pi <= 5; $pi++) {
                $pageNums[] = $pi;
            }
            $pageNums[] = '...';
            $pageNums[] = $lastPage;
        } elseif ($curPage >= $lastPage - 3) {
            $pageNums[] = 1;
            $pageNums[] = '...';
            for ($pi = $lastPage - 4; $pi <= $lastPage; $pi++) {
                $pageNums[] = $pi;
            }
        } else {
            $pageNums[] = 1;
            $pageNums[] = '...';
            for ($pi = $curPage - 1; $pi <= $curPage + 1; $pi++) {
                $pageNums[] = $pi;
            }
            $pageNums[] = '...';
            $pageNums[] = $lastPage;
        }
    }
    $resolvedPerPage = (string) ($activePerPage ?: '10');
@endphp

@if($totalRows > 0)
<div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl print:hidden">
    {{-- Left: Entries Info --}}
    <div class="flex flex-wrap items-center gap-3">
        <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
            <span>
                Showing
                <span class="font-black text-slate-900 font-mono">{{ $firstItem }}</span>
                –
                <span class="font-black text-slate-900 font-mono">{{ $lastItem }}</span>
                of
                <span class="font-black text-[#8a7522] font-mono">{{ $totalRows }}</span>
                {{ $entityLabel }}
            </span>
        </div>
    </div>

    {{-- Right: Custom Gold Rows-Per-Page Dropdown + Pill Pagination Controls --}}
    <div class="flex flex-wrap items-center gap-3">
        <div class="relative flex items-center gap-2 text-[11px] font-bold text-slate-600" x-data="{ perPageOpen: false }" @click.outside="perPageOpen = false">
            <span class="text-[10px] uppercase tracking-wider text-slate-400 font-extrabold">Rows</span>
            <button type="button"
                    @click="perPageOpen = !perPageOpen"
                    aria-label="Rows per page"
                    class="h-8 min-w-[82px] px-3 bg-white border rounded-xl text-xs font-extrabold text-slate-800 flex items-center justify-between gap-2 shadow-2xs transition cursor-pointer"
                    :class="perPageOpen ? 'border-[#a38c29] ring-2 ring-[#a38c29]/15 text-[#8a7522]' : 'border-slate-200 hover:border-[#a38c29]/60'">
                <span class="font-mono">{{ $resolvedPerPage === 'all' ? 'All' : $resolvedPerPage }}</span>
                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0" :class="perPageOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <div x-show="perPageOpen"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                 style="display: none; bottom: calc(100% + 8px); right: 0;"
                 class="absolute w-36 bg-white rounded-2xl border border-[#a38c29]/30 shadow-xl py-1.5 z-50">
                <div class="px-3 py-1 text-[9px] font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 mb-1">
                    Rows / Page
                </div>
                @foreach([
                    ['value' => '10', 'label' => '10 rows'],
                    ['value' => '25', 'label' => '25 rows'],
                    ['value' => '50', 'label' => '50 rows'],
                    ['value' => '100', 'label' => '100 rows'],
                    ['value' => '250', 'label' => '250 rows'],
                    ['value' => 'all', 'label' => 'All rows'],
                ] as $opt)
                    <button type="button"
                            @click="perPageOpen = false; {{ $setPerPageFn }}('{{ $opt['value'] }}')"
                            class="w-full px-3 py-2 text-left text-xs flex items-center justify-between transition cursor-pointer {{ $resolvedPerPage === $opt['value'] ? 'bg-amber-50/90 text-[#8a7522] font-black' : 'text-slate-700 font-semibold hover:bg-slate-50' }}">
                        <span>{{ $opt['label'] }}</span>
                        @if($resolvedPerPage === $opt['value'])
                            <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>

        <div class="inline-flex items-center gap-1 p-1 bg-white rounded-xl border border-slate-200/90 shadow-2xs">
            @if($curPage <= 1)
                <span class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 inline-flex items-center gap-1 opacity-40 cursor-not-allowed">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </span>
            @else
                <button type="button" @click.prevent="{{ $goToPageFn }}({{ $curPage - 1 }})"
                        class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </button>
            @endif

            <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

            @foreach($pageNums as $p)
                @if($p === '...')
                    <span class="px-2 py-1 text-xs text-slate-400 font-bold select-none">...</span>
                @elseif((int) $p === $curPage)
                    <button type="button"
                            class="min-w-[28px] h-7 px-2 rounded-lg text-xs font-mono transition cursor-default bg-gradient-to-r from-[#a38c29] to-[#8a7522] text-white font-black shadow-sm shadow-[#a38c29]/30">{{ $p }}</button>
                @else
                    <button type="button" @click.prevent="{{ $goToPageFn }}({{ (int) $p }})"
                            class="min-w-[28px] h-7 px-2 rounded-lg text-xs font-mono transition cursor-pointer text-slate-600 font-bold hover:bg-amber-50/80 hover:text-[#8a7522]">{{ $p }}</button>
                @endif
            @endforeach

            <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

            @if($hasMore)
                <button type="button" @click.prevent="{{ $goToPageFn }}({{ $curPage + 1 }})"
                        class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition cursor-pointer">
                    <span>Next</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                </button>
            @else
                <span class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 inline-flex items-center gap-1 opacity-40 cursor-not-allowed">
                    <span>Next</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                </span>
            @endif
        </div>
    </div>
</div>
@endif
