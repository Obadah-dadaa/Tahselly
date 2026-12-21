<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SystemSetting;
use App\Support\NewYearOffer;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewYearOfferTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlatformSeeder::class);
        SystemSetting::query()->where('key', 'founding_offer_enabled')->update(['value' => '0']);
        SystemSetting::flush();
        config(['services.payment_sandbox' => true, 'services.stripe.secret' => null]);
    }

    private function subscribe(string $email = 'ny@biz.test'): Subscription
    {
        $this->post(route('subscribe.store', 'services'), [
            'cycle' => 'monthly', 'payment_method' => 'card', 'company_name' => 'NY Biz', 'name' => 'Owner',
            'email' => $email, 'phone' => '0501234567', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => '1',
        ]);
        $subscription = Subscription::query()->latest('id')->firstOrFail();
        $this->post(route('subscribe.sandbox.pay', $subscription), ['card_number' => '4242 4242 4242 4242', 'expiry' => '12/28', 'cvc' => '123']);

        return $subscription->fresh();
    }

    public function test_paying_during_the_offer_gets_the_discount_and_an_extra_month_once(): void
    {
        $this->travelTo(NewYearOffer::endsAt()->subDays(3));
        $this->withSession(['locale' => 'ar'])->get('/')->assertOk()->assertSee('عرض رأس السنة');

        $subscription = $this->subscribe();

        $this->assertEquals(round(199 * 0.75), $subscription->amount);
        $this->assertSame(1, $subscription->bonus_months);
        $this->assertTrue($subscription->ends_at->between(now()->addMonths(2)->subMinute(), now()->addMonths(2)->addMinute()));
        $this->assertNull($subscription->company->founding_discount, 'The offer is one payment, not a lifetime discount');
    }

    public function test_the_landing_page_has_the_offer_reminder_popup_for_guests_only_while_the_offer_runs(): void
    {
        $this->travelTo(NewYearOffer::endsAt()->subDays(3));
        $this->withSession(['locale' => 'ar'])->get('/')->assertOk()->assertSee('id="ny-popup"', false)->assertSee('ابتداءً من 74 درهم');

        $this->travelTo(NewYearOffer::endsAt());
        $this->get('/')->assertOk()->assertDontSee('id="ny-popup"', false);
    }

    public function test_the_offer_ends_after_the_first_of_january(): void
    {
        $this->travelTo(NewYearOffer::endsAt());
        $this->withSession(['locale' => 'ar'])->get('/')->assertOk()->assertDontSee('عرض رأس السنة');

        $subscription = $this->subscribe();

        $this->assertEquals(Plan::query()->where('code', 'services')->first()->price, $subscription->amount);
        $this->assertSame(0, $subscription->bonus_months);
    }
}
