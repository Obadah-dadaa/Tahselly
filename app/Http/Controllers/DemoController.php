<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\DemoAccount;
use App\Services\Telegram;
use App\Support\VisitorProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * "See it working" button on the landing page: logs the visitor into a fresh demo company.
 */
class DemoController extends Controller
{
    public function store(Request $request, DemoAccount $demo): RedirectResponse
    {
        $user = $demo->create(app()->getLocale());

        Auth::login($user);
        $request->session()->regenerate();

        $profile = VisitorProfile::of($request);
        // Each alert about this demo names the visitor, not the sample company every demo shares
        $request->session()->put('demo_visitor', "ديمو #{$user->company_id} · {$profile['device']} · {$profile['browser']} · {$profile['verdict']}");

        Telegram::notify('👀', 'زائر فتح الديمو #'.$user->company_id, [
            'لغة الموقع' => app()->getLocale(),
            ...VisitorProfile::lines($request),
        ], route('developer.companies.show', $user->company_id));

        return redirect()->route('home')->with('success', __('هذا حساب تجريبي فيه بيانات وهمية. جرّب كل شيء بحرية — لن تُرسل أي رسالة حقيقية.'))->with('conversion', 'demo_start');
    }

    /**
     * Leave the demo for the real sign-up form (or the request form when sign-ups are closed).
     */
    public function leave(Request $request): RedirectResponse
    {
        $locale = app()->getLocale();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('locale', $locale); // the sign-up form opens in the language they were using

        return SystemSetting::get('allow_signups', true)
            ? redirect()->route('trial.create')
            : redirect()->to(route('landing').'#interest');
    }
}
