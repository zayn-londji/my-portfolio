<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Order;
use App\Models\Post;
use App\Models\User;
use App\Models\UserAccess;
use App\Services\FulfillOrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $adminPath = '/'.config('app.admin_path');

        $this->get('/admin')->assertNotFound();
        $this->get('/admin/login')->assertNotFound();
        $this->get($adminPath)
            ->assertRedirect($adminPath.'/login')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function test_non_admin_user_cannot_access_admin_panel(): void
    {
        $adminPath = '/'.config('app.admin_path');
        $member = User::factory()->create(['is_admin' => false, 'role' => 'member']);

        $this->actingAs($member)->get($adminPath)->assertForbidden();
    }

    public function test_admin_can_access_dashboard_and_all_resources(): void
    {
        $adminPath = '/'.config('app.admin_path');
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $this->actingAs($admin)->get($adminPath)
            ->assertOk()
            ->assertSee('zl-brand-logo', false)
            ->assertSee('zl-quick-create', false)
            ->assertSee('fi-body-has-sidebar-collapsible-on-desktop', false)
            ->assertSee($adminPath.'/posts/create', false)
            ->assertSee($adminPath.'/case-studies/create', false)
            ->assertSee($adminPath.'/courses/create', false)
            ->assertSee($adminPath.'/redirects/create', false)
            ->assertDontSee('/admin/posts/create', false)
            ->assertDontSee('/admin/case-studies/create', false)
            ->assertDontSee('/admin/courses/create', false)
            ->assertDontSee('/admin/redirects/create', false);
        $this->actingAs($admin)->get('/mon-espace/cv')
            ->assertOk()
            ->assertSee($adminPath.'/resumes', false)
            ->assertDontSee('href="/admin/resumes"', false);
        $this->actingAs($admin)->get($adminPath.'/courses')->assertOk();
        $this->actingAs($admin)->get($adminPath.'/posts')->assertOk();
        $this->actingAs($admin)->get($adminPath.'/case-studies')->assertOk();
        $this->actingAs($admin)->get($adminPath.'/case-studies/create')->assertOk();
        $this->actingAs($admin)->get($adminPath.'/inquiries')->assertOk();
        $this->actingAs($admin)->get($adminPath.'/orders')->assertOk();
        $this->actingAs($admin)->get($adminPath.'/users')->assertOk();
        $this->actingAs($admin)->get($adminPath.'/posts/create')->assertOk();
        $this->actingAs($admin)->get($adminPath.'/site-settings')->assertOk();
    }

    public function test_fulfill_order_service_is_idempotent_and_grants_access(): void
    {
        $course = Course::create([
            'slug' => 'formation-test',
            'title' => 'Formation Test',
            'description' => 'Description test',
            'price_cents' => 14900,
            'price_xaf' => 95000,
            'is_published' => true,
        ]);

        $order = Order::create([
            'customer_name' => 'Client Test',
            'customer_email' => 'client@example.com',
            'orderable_type' => 'course',
            'orderable_id' => $course->id,
            'amount' => 95000,
            'currency' => 'XAF',
            'gateway' => Order::GATEWAY_MANUAL,
            'status' => Order::STATUS_PENDING,
        ]);

        $service = app(FulfillOrderService::class);

        $fulfilledFirst = $service->fulfill($order, 'TX-001');
        $fulfilledSecond = $service->fulfill($order, 'TX-001');

        $this->assertTrue($fulfilledFirst->isPaid());
        $this->assertTrue($fulfilledSecond->isPaid());
        $this->assertNotNull($fulfilledFirst->user_id);
        $this->assertSame(1, UserAccess::where('user_id', $fulfilledFirst->user_id)->count());
        $this->assertTrue($fulfilledFirst->user->hasAccessTo('course', $course->id));
    }

    public function test_dual_pricing_eur_and_xaf_formats_correctly(): void
    {
        $course = Course::create([
            'slug' => 'dual-price-course',
            'title' => 'Dual Price',
            'description' => 'Desc',
            'price_cents' => 14900,
            'price_xaf' => 95000,
        ]);

        $post = Post::create([
            'slug' => 'dual-price-post',
            'title' => 'Dual Post',
            'content_markdown' => 'Hello',
            'is_premium' => true,
            'price_cents' => 1900,
            'price_xaf' => 12000,
        ]);

        $this->assertSame('149 € · 95 000 FCFA', $course->formattedDualPrice());
        $this->assertSame('19 €', $post->formattedPrice());
        $this->assertSame('12 000 FCFA', $post->formattedPriceXaf());
    }

    public function test_database_seeder_requires_a_strong_admin_password(): void
    {
        config()->set('app.admin_password', 'short');

        $this->expectException(RuntimeException::class);

        app(DatabaseSeeder::class)->run();
    }

    public function test_api_token_command_does_not_issue_tokens_to_members(): void
    {
        User::query()->update(['is_admin' => false]);
        $tokenCount = DB::table('personal_access_tokens')->count();

        $this->artisan('zayn:api-token')
            ->expectsOutput('Aucun administrateur trouvé. Lancez php artisan db:seed après avoir configuré ZAYN_ADMIN_PASSWORD.')
            ->assertExitCode(1);

        $this->assertSame($tokenCount, DB::table('personal_access_tokens')->count());
    }
}
