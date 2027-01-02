<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SiteVisitsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlatformSeeder::class);
    }

    public function test_a_visitor_is_counted_once_a_day_without_storing_the_ip(): void
    {
        $browser = ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/130'];
        $this->withHeaders($browser)->get('/ar')->assertOk();
        $this->withHeaders($browser)->get('/ar/terms')->assertOk();
        $this->withHeaders($browser)->get('/ar', ['REMOTE_ADDR' => '10.0.0.9']);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->withHeaders($browser)->get('/ar');

        $this->assertSame(2, DB::table('site_visits')->count());
        $this->assertSame(0, DB::table('site_visits')->where('visitor', 'like', '%10.0.0.9%')->count());
    }

    public function test_visits_to_the_language_urls_are_counted(): void
    {
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/130'])->get('/ar')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.7'])->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/130'])->get('/en/contact')->assertOk();

        $this->assertSame(['/ar', '/en/contact'], DB::table('site_visits')->orderBy('id')->pluck('path')->all());
    }

    public function test_bots_and_signed_in_users_are_not_counted(): void
    {
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])->get('/ar');
        $this->actingAs(User::factory()->create(['role' => Role::Developer, 'company_id' => null]))->get('/terms');

        $this->assertSame(0, DB::table('site_visits')->count());
    }

    public function test_developer_dashboard_shows_visitors_trials_and_paying_subscribers(): void
    {
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/130'])->get('/ar');
        Company::factory()->create(['status' => 'trial', 'trial_ends_at' => today()->addDays(2)]);

        $this->actingAs(User::factory()->create(['role' => Role::Developer, 'company_id' => null]))
            ->get(route('developer.dashboard'))
            ->assertOk()
            ->assertSee(__('زوار الموقع اليوم'))
            ->assertSee(__('في التجربة المجانية الآن'))
            ->assertSee(__('مشتركون يدفعون'))
            ->assertSee(__(':count تنتهي تجربتهم خلال 3 أيام', ['count' => 1]));
    }

    public function test_each_visitor_gets_an_invisible_recaptcha_verdict_on_the_dashboard_and_telegram(): void
    {
        config(['services.recaptcha.site_key' => 'site-key', 'services.recaptcha.secret_key' => 'secret',
            'services.telegram.bot_token' => 'token', 'services.telegram.chat_id' => '1']);
        \Illuminate\Support\Facades\Http::fake([
            'www.google.com/recaptcha/*' => \Illuminate\Support\Facades\Http::response(['success' => true, 'action' => 'visit', 'score' => 0.9]),
            'api.telegram.org/*' => \Illuminate\Support\Facades\Http::response(['ok' => true]),
        ]);
        $browser = ['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) Version/27.3 Mobile Safari/604.1'];

        $this->withHeaders($browser)->get('/ar')->assertSee('grecaptcha.execute', false)->assertSee('visit-check', false)->assertSee('policies.google.com/terms', false);
        $this->withHeaders($browser)->post(route('visit.check'), ['token' => 'abc'])->assertNoContent();
        $this->withHeaders($browser)->post(route('visit.check'), ['token' => 'abc']); // once a day only

        $this->assertEquals(0.9, (float) DB::table('site_visits')->value('score'));
        $this->assertSame('iPhone · Safari', DB::table('site_visits')->value('device'));
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains($r['text'] ?? '', 'زائر: 👤 حقيقي') && str_contains($r['text'], '/ar'));
        \Illuminate\Support\Facades\Http::assertSentCount(2); // one Google check + one Telegram message

        $developer = User::factory()->create(['role' => Role::Developer, 'company_id' => null]);
        $this->actingAs($developer)->get(route('developer.dashboard'))->assertSee('👤 حقيقي');
    }
}
