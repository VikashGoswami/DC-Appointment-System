<?php

use App\Enums\MeetingType;
use App\Enums\RequestStatus;
use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\AppointmentRequests\Pages\ViewAppointmentRequest;
use App\Filament\Widgets\StatsOverview;
use App\Models\AppointmentRequest;
use App\Models\Purpose;
use App\Models\RequestPreference;
use App\Models\SlotRule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

it('enforces super_admin vs staff policies', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $staff = User::factory()->staff()->create();
    $req = AppointmentRequest::factory()->create(['status' => RequestStatus::Pending]);

    expect($superAdmin->can('approve', $req))->toBeTrue()
        ->and($superAdmin->can('reject', $req))->toBeTrue()
        ->and($superAdmin->can('override', $req))->toBeTrue()
        ->and($superAdmin->can('viewAny', Purpose::class))->toBeTrue()
        ->and($superAdmin->can('viewAny', SlotRule::class))->toBeTrue();

    expect($staff->can('viewAny', AppointmentRequest::class))->toBeTrue()
        ->and($staff->can('suggest', $req))->toBeTrue()
        ->and($staff->can('recommend', $req))->toBeTrue()
        ->and($staff->can('editPreferenceSlot', $req))->toBeTrue()
        ->and($staff->can('approve', $req))->toBeFalse()
        ->and($staff->can('reject', $req))->toBeFalse()
        ->and($staff->can('override', $req))->toBeFalse()
        ->and($staff->can('viewAny', Purpose::class))->toBeFalse()
        ->and($staff->can('viewAny', SlotRule::class))->toBeFalse();
});

it('renders Filament admin routes for super_admin and blocks staff from settings', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $staff = User::factory()->staff()->create();
    $req = AppointmentRequest::factory()->create();

    $this->actingAs($superAdmin);
    $this->get('/admin')->assertOk();
    $this->get('/admin/appointment-requests')->assertOk();
    $this->get('/admin/appointment-requests/'.$req->ref_no)->assertOk();
    $this->get('/admin/calendar-page')->assertOk();
    $this->get('/admin/reports-page')->assertOk();
    $this->get('/admin/site-settings')->assertOk();
    $this->get('/admin/slot-rules')->assertOk();
    $this->get('/admin/blocked-dates')->assertOk();
    $this->get('/admin/purposes')->assertOk();
    $this->get('/admin/users')->assertOk();
    $this->get('/admin/audit-logs')->assertOk();

    $this->actingAs($staff);
    $this->get('/admin')->assertOk();
    $this->get('/admin/appointment-requests')->assertOk();
    $this->get('/admin/site-settings')->assertForbidden();
    $this->get('/admin/slot-rules')->assertForbidden();
    $this->get('/admin/users')->assertForbidden();
});

it('serves uploaded documents only to authenticated active admin users', function (): void {
    Storage::fake('private');
    Storage::disk('private')->put('appointments/2026/12/doc.pdf', 'pdf-bytes');

    $req = AppointmentRequest::factory()->create([
        'document_path' => 'appointments/2026/12/doc.pdf',
        'document_original_name' => 'application.pdf',
    ]);

    $this->get(route('admin.requests.document', $req))
        ->assertRedirect('/admin/login');

    $staff = User::factory()->staff()->create();
    $this->actingAs($staff)
        ->get(route('admin.requests.document', $req))
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN');

    $this->actingAs($staff)
        ->get('/admin/appointment-requests/'.$req->ref_no)
        ->assertOk()
        ->assertSee('Citizen Form Submission')
        ->assertSee('Supporting Document')
        ->assertSee('View in Full Screen');
});

it('executes editPreferenceSlot for staff and approvePreference for super_admin via ViewAppointmentRequest actions', function (): void {
    Mail::fake();
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 09:00:00', 'Asia/Kolkata'));

    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 3,
        'start_time' => '11:00:00',
        'end_time' => '13:00:00',
        'duration_min' => 15,
        'buffer_min' => 5,
    ]);

    $req = AppointmentRequest::factory()->create();
    $pref = RequestPreference::factory()->create([
        'appointment_request_id' => $req->id,
        'priority' => 1,
        'preferred_date' => '2026-12-16',
        'preferred_start' => '11:00:00',
        'preferred_end' => '11:15:00',
    ]);

    $staff = User::factory()->staff()->create();
    Livewire::actingAs($staff)
        ->test(ViewAppointmentRequest::class, ['record' => $req->ref_no])
        ->assertSee('Edit Time Slot')
        ->assertSee('Forward Free Slot to Super Admin')
        ->callAction(TestAction::make('editPreferenceSlot')->arguments(['preference_id' => $pref->id]), [
            'slot_time' => '11:20:00|11:35:00',
            'use_custom_time' => false,
        ])
        ->assertHasNoActionErrors();

    expect($pref->fresh()->preferred_start)->toBe('11:20:00')
        ->and($pref->fresh()->preferred_end)->toBe('11:35:00');

    $superAdmin = User::factory()->superAdmin()->create();
    Livewire::actingAs($superAdmin)
        ->test(ViewAppointmentRequest::class, ['record' => $req->ref_no])
        ->assertSee('Preference Time Slot Updated')
        ->assertDontSee('{"preference_id":')
        ->assertSee('Approve Preference')
        ->callAction(TestAction::make('approvePreference')->arguments(['preference_id' => $pref->id]), [
            'location' => 'DC Chamber, Dhanbad',
            'token_no' => 'DCD-01',
        ])
        ->assertHasNoActionErrors();

    expect($req->fresh()->status)->toBe(RequestStatus::Approved)
        ->and($req->fresh()->appointment->start_time)->toBe('11:20:00');

    CarbonImmutable::setTestNow();
});

it('forces english locale and displays government emblems in admin panel and login', function (): void {
    $staff = User::factory()->staff()->create();
    $purpose = Purpose::factory()->create([
        'name_en' => 'Land Dispute',
        'name_hi' => 'भूमि विवाद',
    ]);
    $req = AppointmentRequest::factory()->create([
        'purpose_id' => $purpose->id,
    ]);

    $this->withSession(['locale' => 'hi'])
        ->get('/admin/login')
        ->assertOk()
        ->assertSee('Office of the Deputy Commissioner, Dhanbad')
        ->assertSee('emblem-india.svg')
        ->assertSee('emblem-jharkhand.png')
        ->assertSee('Security Verification')
        ->assertSee('Sign in')
        ->assertDontSee('उपायुक्त कार्यालय, धनबाद');

    $this->actingAs($staff)
        ->withSession(['locale' => 'hi'])
        ->get('/admin/appointment-requests/'.$req->ref_no)
        ->assertOk()
        ->assertSee('Office of the Deputy Commissioner, Dhanbad')
        ->assertSee('emblem-india.svg')
        ->assertSee('emblem-jharkhand.png')
        ->assertSee('View Appointment Request')
        ->assertSee('Land Dispute')
        ->assertDontSee('देखें')
        ->assertDontSee('भूमि विवाद')
        ->assertDontSee('उपायुक्त कार्यालय, धनबाद');
});

it('requires valid numeric captcha for admin login', function (): void {
    $user = User::factory()->superAdmin()->create([
        'email' => 'admin.captcha@dhanbad.gov.in',
        'password' => Hash::make('Secret@12345'),
    ]);

    session([
        'admin_login_captcha' => [
            'hash' => Hash::make('54321'),
            'expires_at' => now()->addMinutes(10)->timestamp,
        ],
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'admin.captcha@dhanbad.gov.in',
            'password' => 'Secret@12345',
            'captcha' => '00000',
        ])
        ->call('authenticate')
        ->assertHasFormErrors(['captcha']);

    $this->assertGuest();

    session([
        'admin_login_captcha' => [
            'hash' => Hash::make('54321'),
            'expires_at' => now()->addMinutes(10)->timestamp,
        ],
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'admin.captcha@dhanbad.gov.in',
            'password' => 'Secret@12345',
            'captcha' => '54321',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
});

it('moves signout to sidebar footer and hides completed and failed job stats on dashboard', function (): void {
    $superAdmin = User::factory()->superAdmin()->create([
        'name' => 'DC Office Super Admin',
    ]);

    DB::table('failed_jobs')->insert([
        'uuid' => (string) Str::uuid(),
        'connection' => 'database',
        'queue' => 'default',
        'payload' => '{}',
        'exception' => 'Simulated failure',
        'failed_at' => now(),
    ]);

    $this->actingAs($superAdmin)
        ->get('/admin')
        ->assertOk()
        ->assertSee(route('filament.admin.auth.logout'))
        ->assertSee('Sign out')
        ->assertDontSee('Welcome');

    Livewire::actingAs($superAdmin)
        ->test(StatsOverview::class)
        ->assertSee("Today's Appointments")
        ->assertSee('Pending Requests')
        ->assertSee('Approved (Upcoming)')
        ->assertDontSee('Completed')
        ->assertDontSee('Failed Mail/Queue Jobs');
});
