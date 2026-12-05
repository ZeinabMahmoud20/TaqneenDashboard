@php
    if (! isset($scrollTo)) {
        $scrollTo = 'body';
    }

    $scrollIntoViewJsSnippet = ($scrollTo !== false)
        ? <<<JS
           (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
        JS
        : '';

    $btn = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-line bg-white px-2.5 text-xs font-semibold text-ink transition hover:border-sage-300 hover:bg-sage-50 hover:text-sage-800 disabled:cursor-not-allowed disabled:opacity-40';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="التنقل بين الصفحات" class="flex flex-col items-center justify-between gap-3 sm:flex-row">
            <p class="text-xs text-muted">
                عرض
                <b class="font-semibold text-ink">{{ $paginator->firstItem() }}</b>
                —
                <b class="font-semibold text-ink">{{ $paginator->lastItem() }}</b>
                من
                <b class="font-semibold text-ink">{{ number_format($paginator->total()) }}</b>
                نتيجة
            </p>

            <div class="inline-flex items-center gap-1.5">
                {{-- السابق --}}
                @if ($paginator->onFirstPage())
                    <span class="{{ $btn }}" aria-disabled="true" aria-label="السابق">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
                    </span>
                @else
                    <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled"
                            class="{{ $btn }}" aria-label="السابق">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
                    </button>
                @endif

                {{-- الصفحات --}}
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg px-2 text-xs font-semibold text-muted">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            <span wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}">
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page" class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-sage-700 px-2.5 text-xs font-bold text-white shadow-glow">{{ $page }}</span>
                                @else
                                    <button type="button" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled"
                                            class="{{ $btn }}" aria-label="الصفحة {{ $page }}">{{ $page }}</button>
                                @endif
                            </span>
                        @endforeach
                    @endif
                @endforeach

                {{-- التالي --}}
                @if ($paginator->hasMorePages())
                    <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled"
                            class="{{ $btn }}" aria-label="التالي">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m15 5-7 7 7 7"/></svg>
                    </button>
                @else
                    <span class="{{ $btn }}" aria-disabled="true" aria-label="التالي">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m15 5-7 7 7 7"/></svg>
                    </span>
                @endif
            </div>
        </nav>
    @endif
</div>
