@props([
    'variant' => 'card-advokat',
    'count' => 3,
])

@if ($variant === 'chat')
    <div {{ $attributes->merge(['class' => 'space-y-4', 'role' => 'status', 'aria-live' => 'polite']) }}>
        <span class="sr-only">Memuat percakapan konsultasi...</span>
        @for ($i = 0; $i < max(1, (int) $count); $i++)
            @php $kanan = $i % 2 === 1; @endphp
            <div class="flex {{ $kanan ? 'justify-end' : 'justify-start' }} animate-pulse" aria-hidden="true">
                <div class="w-4/5 sm:w-3/5 max-w-md space-y-2 rounded-[18px] border p-4 {{ $kanan ? 'border-accent/20 bg-accent-soft/60 rounded-br-xs' : 'border-line bg-paper rounded-bl-xs' }}">
                    <div class="h-3 w-3/4 rounded-full bg-line"></div>
                    <div class="h-3 w-full rounded-full bg-line/80"></div>
                    <div class="h-2.5 w-16 rounded-full bg-line/60 {{ $kanan ? 'ml-auto' : '' }}"></div>
                </div>
            </div>
        @endfor
    </div>
@elseif ($variant === 'list')
    <div {{ $attributes->merge(['class' => 'space-y-3', 'role' => 'status', 'aria-live' => 'polite']) }}>
        <span class="sr-only">Memuat daftar data...</span>
        @for ($i = 0; $i < max(1, (int) $count); $i++)
            <div class="rounded-[16px] border border-line bg-paper p-4 shadow-card animate-pulse space-y-2.5" aria-hidden="true">
                <div class="flex items-center justify-between gap-3">
                    <div class="h-4 w-1/3 rounded-full bg-line"></div>
                    <div class="h-5 w-20 rounded-full bg-line/70"></div>
                </div>
                <div class="h-3 w-5/6 rounded-full bg-line/80"></div>
                <div class="h-3 w-2/3 rounded-full bg-line/60"></div>
            </div>
        @endfor
    </div>
@else
    {{-- Default: card-advokat sesuai baselineui.md §6 & §7 --}}
    <div {{ $attributes->merge(['class' => 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6', 'role' => 'status', 'aria-live' => 'polite']) }}>
        <span class="sr-only">Memuat daftar advokat terverifikasi...</span>
        @for ($i = 0; $i < max(1, (int) $count); $i++)
            <div class="flex flex-col justify-between rounded-[20px] border border-line bg-paper p-5 shadow-card animate-pulse" aria-hidden="true">
                <div class="space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="h-16 w-16 shrink-0 rounded-[16px] bg-line/80"></div>
                        <div class="flex-1 space-y-2 pt-1">
                            <div class="h-4 w-3/4 rounded-full bg-line"></div>
                            <div class="flex gap-1.5">
                                <div class="h-5 w-20 rounded-full bg-line/70"></div>
                                <div class="h-5 w-16 rounded-full bg-accent-soft"></div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <div class="h-6 w-24 rounded-full bg-ivory border border-line"></div>
                        <div class="h-6 w-20 rounded-full bg-ivory border border-line"></div>
                    </div>

                    <div class="space-y-2">
                        <div class="h-3 w-1/2 rounded-full bg-line/70"></div>
                        <div class="h-3 w-2/5 rounded-full bg-line/60"></div>
                    </div>
                </div>

                <div class="mt-5 border-t border-line pt-4 space-y-3">
                    <div class="h-4 w-32 rounded-full bg-line"></div>
                    <div class="flex gap-2">
                        <div class="h-11 flex-1 rounded-full bg-ivory border border-line"></div>
                        <div class="h-11 flex-1 rounded-full bg-accent-soft"></div>
                    </div>
                </div>
            </div>
        @endfor
    </div>
@endif
