<?php

use App\Enums\MeetingType;
use App\Enums\RequestStatus;
use App\Filament\Resources\AppointmentRequests\Pages\ViewAppointmentRequest;
use App\Models\Appointment;
use App\Models\AppointmentRequest;
use App\Models\SlotRule;
use App\Models\User;
use App\Services\AppointmentDecisionService;
use App\Services\Meet\MeetLinkProvider;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 09:00:00', 'Asia/Kolkata'));
});

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

it('protects google connect route and sets oauth state for super_admin', function (): void {
    config()->set('services.google.client_id', 'test-client-id');
    config()->set('services.google.client_secret', 'test-client-secret');
    config()->set('services.google.redirect', 'http://127.0.0.1:8000/google/callback');

    $this->get(route('google.connect'))->assertRedirect('/admin/login');

    $staff = User::factory()->staff()->create();
    $this->actingAs($staff)->get(route('google.connect'))->assertForbidden();

    $superAdmin = User::factory()->superAdmin()->create();
    $response = $this->actingAs($superAdmin)->get(route('google.connect'));
    $response->assertRedirect();
    expect($response->headers->get('Location'))->toContain('accounts.google.com')
        ->and(session('google_oauth_state'))->not->toBeEmpty();
});

it('rejects invalid oauth state on google callback', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->withSession(['google_oauth_state' => 'expected-state'])
        ->get(route('google.callback', ['state' => 'wrong-state', 'code' => 'abc']))
        ->assertRedirect('/admin/site-settings');
});

it('auto-generates google meet link via MeetLinkProvider when approving video appointment', function (): void {
    Mail::fake();

    SlotRule::factory()->create([
        'meeting_type' => MeetingType::Video,
        'weekday' => 3,
        'start_time' => '15:00:00',
        'end_time' => '17:00:00',
        'duration_min' => 10,
        'buffer_min' => 5,
    ]);

    $this->app->bind(MeetLinkProvider::class, fn (): MeetLinkProvider => new class implements MeetLinkProvider
    {
        public function createFor(Appointment $appointment): array
        {
            return [
                'link' => 'https://meet.google.com/auto-test-123',
                'event_id' => 'evt_auto_123',
            ];
        }
    });

    $admin = User::factory()->superAdmin()->create();
    $req = AppointmentRequest::factory()->video()->create();

    $appointment = app(AppointmentDecisionService::class)->approve(
        request: $req,
        slotDate: '2026-12-16',
        startTime: '15:00:00',
        endTime: '15:10:00',
        actor: $admin,
        meetLink: null,
    );

    expect($req->fresh()->status)->toBe(RequestStatus::Approved)
        ->and($appointment->meeting_link)->toBe('https://meet.google.com/auto-test-123')
        ->and($appointment->google_event_id)->toBe('evt_auto_123');
});

it('renders Google Meet integration section on SiteSettings page', function (): void {
    $superAdmin = User::factory()->superAdmin()->create([
        'google_refresh_token' => 'fake-refresh-token',
        'google_connected_email' => 'dc-office@gmail.com',
    ]);

    config()->set('services.google.client_id', 'test-client-id');
    config()->set('services.google.client_secret', 'test-client-secret');
    config()->set('services.google.redirect', 'http://127.0.0.1:8000/google/callback');

    $this->actingAs($superAdmin)
        ->get('/admin/site-settings')
        ->assertOk()
        ->assertSee('Google Meet & Calendar API Integration')
        ->assertSee('dc-office@gmail.com');
});

it('auto-generates Google Meet link from ViewAppointmentRequest approveRecommended without manual link input', function (): void {
    Mail::fake();
    config()->set('booking.meet_provider', 'google');
    config()->set('services.google.client_id', 'test-client-id');
    config()->set('services.google.client_secret', 'test-client-secret');
    config()->set('services.google.redirect', 'http://127.0.0.1:8000/google/callback');

    SlotRule::factory()->create([
        'meeting_type' => MeetingType::Video,
        'weekday' => 3,
        'start_time' => '15:00:00',
        'end_time' => '17:00:00',
        'duration_min' => 10,
        'buffer_min' => 5,
    ]);

    $superAdmin = User::factory()->superAdmin()->create([
        'google_refresh_token' => 'fake-refresh-token',
        'google_connected_email' => 'dc-office@gmail.com',
    ]);

    $this->app->bind(MeetLinkProvider::class, fn (): MeetLinkProvider => new class implements MeetLinkProvider
    {
        public function createFor(Appointment $appointment): array
        {
            return [
                'link' => 'https://meet.google.com/auto-from-admin',
                'event_id' => 'evt_admin_123',
            ];
        }
    });

    $req = AppointmentRequest::factory()->video()->create([
        'staff_recommendation' => 'approve',
        'recommended_date' => '2026-12-16',
        'recommended_start' => '15:00:00',
        'recommended_end' => '15:10:00',
    ]);

    Livewire::actingAs($superAdmin)
        ->test(ViewAppointmentRequest::class, ['record' => $req->ref_no])
        ->callAction('approveRecommended')
        ->assertHasNoActionErrors();

    expect($req->fresh()->status)->toBe(RequestStatus::Approved)
        ->and($req->fresh()->appointment->meeting_link)->toBe('https://meet.google.com/auto-from-admin');
});
