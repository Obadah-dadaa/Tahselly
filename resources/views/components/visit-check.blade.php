{{-- Invisible reCAPTCHA v3 on every public page: Google scores how human the visitor looks (see VisitCheckController). Guests only. --}}
@if(\App\Support\Recaptcha::enabled() && ! auth()->check())
    <style>.grecaptcha-badge { visibility: hidden !important; }</style>
    {{-- Google requires this notice wherever its badge is hidden --}}
    <p class="px-4 pb-6 text-center text-[11px] leading-5 text-slate-400">
        {{ __('هذا الموقع محمي بـ reCAPTCHA وتنطبق عليه') }}
        <a href="https://policies.google.com/privacy" target="_blank" rel="noopener" class="underline">{{ __('سياسة الخصوصية') }}</a>
        {{ __('و') }}
        <a href="https://policies.google.com/terms" target="_blank" rel="noopener" class="underline">{{ __('شروط الخدمة') }}</a>
        {{ __('من Google.') }}
    </p>
    <script>
        window.addEventListener('load', function () {
            setTimeout(function () {
                var key = @json(config('services.recaptcha.site_key'));
                var run = function () {
                    grecaptcha.ready(function () {
                        grecaptcha.execute(key, { action: 'visit' }).then(function (token) {
                            fetch(@json(route('visit.check')), { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) }, body: JSON.stringify({ token: token }) });
                        });
                    });
                };
                if (window.grecaptcha && window.grecaptcha.execute) return run();
                var s = document.createElement('script');
                s.src = 'https://www.google.com/recaptcha/api.js?render=' + key;
                s.async = true;
                s.onload = run;
                document.head.appendChild(s);
            }, 1500);
        });
    </script>
@endif
