{{-- Founding customers banner: shown while the offer has seats left (live site, not for companies already in it) --}}
@php
    $company = auth()->user()?->company;
    $show = \App\Support\FoundingOffer::open() && ! $company?->founding_discount && ! $company?->isDemo();
@endphp
@if($show)
    <div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-4 gap-y-2 rounded-2xl bg-gradient-to-r from-amber-50 to-amber-100 px-5 py-4 text-amber-900 ring-1 ring-amber-300/60 dark:from-amber-500/10 dark:to-amber-500/5 dark:text-amber-200']) }}>
        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-amber-500 text-lg font-bold text-white">%</span>
        <div class="min-w-0 flex-1">
            <p class="font-bold">{{ __('عرض المؤسسين: خصم :percent% مدى الحياة', ['percent' => \App\Support\FoundingOffer::percent()]) }}</p>
            <p class="text-sm">{{ __('لأول :seats شركة تشترك فقط، والخصم يبقى معك في كل تجديد. يُطبَّق تلقائياً عند الدفع.', ['seats' => \App\Support\FoundingOffer::seats()]) }}</p>
        </div>
        <span class="shrink-0 rounded-full bg-white px-3 py-1 text-sm font-bold shadow-sm ring-1 ring-amber-300 dark:bg-white/10">{{ __('باقي :count مكاناً', ['count' => \App\Support\FoundingOffer::seatsLeft()]) }}</span>
    </div>
@elseif(\App\Support\NewYearOffer::open() && ! $company?->founding_discount && ! $company?->isDemo())
    <div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-4 gap-y-2 rounded-2xl bg-gradient-to-r bg-night px-5 py-4 text-white ring-1 ring-amber-300/60']) }}>
        <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-amber-400 text-lg font-black text-night">2027</span>
        <div class="min-w-0 flex-1">
            <p class="font-bold">{{ __('عرض رأس السنة: خصم :percent% + شهر إضافي مجاناً', ['percent' => \App\Support\NewYearOffer::PERCENT]) }}</p>
            <p class="text-sm text-slate-300">{{ __('على كل الباقات، شهري أو ربع سنوي أو سنوي. يُطبَّق تلقائياً عند الدفع حتى نهاية 31 ديسمبر 2026.') }}</p>
        </div>
        {{-- Live countdown; the server-rendered day count shows until Alpine starts --}}
        <span class="shrink-0 rounded-full bg-amber-400 px-3 py-1 text-sm font-bold text-night tabular-nums"
              x-data="{ end: {{ \App\Support\NewYearOffer::endsAt()->getTimestamp() * 1000 }}, now: Date.now(),
                        get s() { return Math.max(0, Math.floor((this.end - this.now) / 1000)) },
                        get hms() { const p = n => String(n).padStart(2, '0'); return p(Math.floor(this.s % 86400 / 3600)) + ':' + p(Math.floor(this.s % 3600 / 60)) + ':' + p(this.s % 60) } }"
              x-init="setInterval(() => now = Date.now(), 1000)">{!! __('ينتهي خلال :days يوم', ['days' => '<span x-text="Math.floor(s / 86400)">'.\App\Support\NewYearOffer::daysLeft().'</span>']) !!} <span dir="ltr" x-text="hms"></span></span>
    </div>
@endif
