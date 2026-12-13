<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingStatus;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Widgets\BookingsChart;
use App\Filament\Widgets\LatestBookings;
use App\Filament\Widgets\PlatformStats;
use App\Models\Booking;
use App\Models\FacilityStaff;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The Filament admin panel at /admin: admins only, every page renders, and
 * the user editing rules (deactivating signs out, never yourself).
 */
class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_guests_are_sent_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }

    public function test_only_active_admins_can_open_the_panel(): void
    {
        $staff = FacilityStaff::factory()->create()->user;

        foreach ([
            User::factory()->customer()->create(),
            User::factory()->facilityOwner()->create(),
            $staff,
            User::factory()->admin()->inactive()->create(),
        ] as $user) {
            $this->actingAs($user)->get('/admin')->assertForbidden();
        }

        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();
    }

    public function test_every_admin_page_renders(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->create(['status' => BookingStatus::Confirmed]);
        FacilityStaff::factory()->for($booking->facility)->create();
        $customer = $booking->user;

        $this->actingAs($admin);

        foreach ([
            '/admin',
            '/admin/users',
            '/admin/users/create',
            "/admin/users/{$customer->id}",
            "/admin/users/{$customer->id}/edit",
            '/admin/facilities',
            '/admin/facilities/create',
            "/admin/facilities/{$booking->facility_id}",
            "/admin/facilities/{$booking->facility_id}/edit",
            '/admin/bookings',
            "/admin/bookings/{$booking->id}",
            '/admin/sports',
            '/admin/amenities',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_dashboard_widgets_show_platform_data(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Booking::factory()->at(now()->format('Y-m-d').' 10:00')->create(['total_amount' => '450.00', 'booking_number' => 'CC-TEST-1']);
        Booking::factory()->at(now()->format('Y-m-d').' 12:00')->status(BookingStatus::Cancelled)->create(['total_amount' => '999.00']);

        Livewire::test(PlatformStats::class)
            ->assertSee('Revenue this month')
            ->assertSee('450')
            ->assertDontSee('999');

        Livewire::test(BookingsChart::class)->assertOk();
        Livewire::test(LatestBookings::class)->assertSee('CC-TEST-1');
    }

    public function test_bookings_are_read_only_in_the_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $booking = Booking::factory()->create();

        $this->get('/admin/bookings/create')->assertNotFound();
        $this->get("/admin/bookings/{$booking->id}/edit")->assertNotFound();
    }

    public function test_admin_can_create_a_username_account(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $staffRole = Role::where('slug', 'facility-staff')->value('id');

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Juan Dela Cruz',
                'username' => 'juan.frontdesk',
                'password' => 'secret123',
                'is_active' => true,
                'roles' => [$staffRole],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('username', 'juan.frontdesk')->firstOrFail();
        $this->assertNull($user->email);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole('facility-staff'));
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_an_account_needs_an_email_or_a_username(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Nobody',
                'password' => 'secret123',
                'roles' => [Role::where('slug', 'customer')->value('id')],
            ])
            ->call('create')
            ->assertHasFormErrors(['email' => 'required_without']);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Bad', 'username' => 'Has Spaces', 'password' => 'secret123'])
            ->call('create')
            ->assertHasFormErrors(['username']);
    }

    public function test_deactivating_a_user_signs_them_out_of_the_app(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $customer = User::factory()->customer()->create();
        $customer->createToken('phone');

        Livewire::test(EditUser::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($customer->fresh()->is_active);
        $this->assertSame(0, $customer->tokens()->count());
    }

    public function test_a_new_password_from_the_admin_signs_the_person_out(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $customer = User::factory()->customer()->create();
        $customer->createToken('phone');

        Livewire::test(EditUser::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['password' => 'brand-new-pass'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('brand-new-pass', $customer->fresh()->password));
        $this->assertSame(0, $customer->tokens()->count());

        // Leaving the password empty keeps it.
        $customer->createToken('phone');
        Livewire::test(EditUser::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['name' => 'Renamed'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('brand-new-pass', $customer->fresh()->password));
        $this->assertSame(1, $customer->tokens()->count());
    }

    public function test_admins_cannot_deactivate_or_delete_themselves(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $admin->getRouteKey()])
            ->assertFormFieldDisabled('is_active')
            ->assertActionHidden('delete')
            ->fillForm(['is_active' => false])
            ->call('save');

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertFalse($admin->fresh()->trashed());
    }
}
