<?php

namespace Tests\Feature;

use App\Models\ClinicSetting;
use App\Models\Invoice;
use App\Models\SessionPack;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UptowareSaasTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(User $educator, ?User $parent = null, string $adm = 'ADM-001'): Student
    {
        return Student::create([
            'admission_no' => $adm,
            'parent_user_id' => $parent?->id,
            'first_name' => 'Aarav',
            'last_name' => 'Sharma',
            'dob' => '2018-05-10',
            'gender' => 'Male',
            'admission_date' => '2026-01-01',
            'classroom_batch' => 'Early Intervention',
            'primary_educator_id' => $educator->id,
            'primary_diagnosis' => 'Autism Spectrum Disorder',
            'guardian_name' => 'Rajesh Sharma',
            'guardian_phone' => '9876543210',
            'status' => 'active',
        ]);
    }

    public function test_quick_login_route_is_removed(): void
    {
        $this->get('/quick-login/admin@example.com')->assertStatus(404);
    }

    public function test_rbac_isolation_for_parent_and_therapist(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.com', 'password' => Hash::make('secret123'), 'role' => 'admin', 'is_owner' => true]);
        $therapist1 = User::create(['name' => 'T1', 'email' => 't1@test.com', 'password' => Hash::make('secret123'), 'role' => 'therapist']);
        $therapist2 = User::create(['name' => 'T2', 'email' => 't2@test.com', 'password' => Hash::make('secret123'), 'role' => 'therapist']);
        $parent = User::create(['name' => 'P1', 'email' => 'p1@test.com', 'password' => Hash::make('secret123'), 'role' => 'parent']);

        $student = $this->createStudent($therapist1, $parent, 'ADM-101');

        // Parent cannot access staff dashboard or students list
        $this->actingAs($parent)->get('/dashboard')->assertStatus(403);
        $this->actingAs($parent)->get('/students')->assertStatus(403);

        // Unassigned therapist cannot view student or create invoices
        $this->actingAs($therapist2)->get("/students/{$student->id}")->assertStatus(403);
        $this->actingAs($therapist1)->post("/students/{$student->id}/invoices", [
            'item_description' => 'Monthly Fee',
            'amount' => 5000,
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-10',
            'status' => 'pending',
        ])->assertStatus(403);

        // Admin can access settings
        $this->actingAs($admin)->get('/settings')->assertStatus(200);
        $this->actingAs($therapist1)->get('/settings')->assertStatus(403);
    }

    public function test_room_and_therapist_conflict_guard(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin2@test.com', 'password' => Hash::make('secret123'), 'role' => 'admin']);
        $therapist = User::create(['name' => 'T1', 'email' => 't3@test.com', 'password' => Hash::make('secret123'), 'role' => 'therapist']);
        $student = $this->createStudent($therapist, null, 'ADM-102');

        $this->actingAs($admin)->post("/students/{$student->id}/therapy-sessions", [
            'therapy_type' => 'OT',
            'session_room' => 'Sensory Room A',
            'therapist_id' => $therapist->id,
            'session_date' => '2026-12-05',
            'start_time' => '10:00',
            'end_time' => '10:45',
            'duration_minutes' => 45,
            'engagement_level' => 'High',
            'parent_summary' => 'Good sensory regulation.',
        ])->assertRedirect();

        // Overlapping slot in same room should fail validation
        $this->actingAs($admin)->post("/students/{$student->id}/therapy-sessions", [
            'therapy_type' => 'Speech',
            'session_room' => 'Sensory Room A',
            'therapist_id' => $therapist->id,
            'session_date' => '2026-12-05',
            'start_time' => '10:30',
            'end_time' => '11:15',
            'duration_minutes' => 45,
            'engagement_level' => 'Moderate',
            'parent_summary' => 'Speech drill.',
        ])->assertSessionHasErrors('start_time');
    }

    public function test_session_pack_auto_deduction(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin3@test.com', 'password' => Hash::make('secret123'), 'role' => 'admin']);
        $therapist = User::create(['name' => 'T1', 'email' => 't4@test.com', 'password' => Hash::make('secret123'), 'role' => 'therapist']);
        $student = $this->createStudent($therapist, null, 'ADM-103');

        $pack = SessionPack::create([
            'student_id' => $student->id,
            'name' => '10-Session Pack',
            'total_sessions' => 10,
            'remaining_sessions' => 10,
            'amount' => 12000,
            'status' => 'active',
            'purchased_at' => '2026-12-01',
        ]);

        $this->actingAs($admin)->post("/students/{$student->id}/therapy-sessions", [
            'therapy_type' => 'ABA',
            'therapist_id' => $therapist->id,
            'session_date' => '2026-12-02',
            'duration_minutes' => 45,
            'engagement_level' => 'High',
            'parent_summary' => 'Completed ABA tasks.',
        ])->assertRedirect();

        $this->assertEquals(9, $pack->fresh()->remaining_sessions);
    }

    public function test_pdf_and_ca_csv_export(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin4@test.com', 'password' => Hash::make('secret123'), 'role' => 'admin']);
        $student = $this->createStudent($admin, null, 'ADM-104');

        $invoice = Invoice::create([
            'invoice_no' => 'INV-2026-001',
            'student_id' => $student->id,
            'item_description' => '10-Session Pack',
            'subtotal_amount' => 10000,
            'gst_rate' => 18,
            'cgst_amount' => 900,
            'sgst_amount' => 900,
            'amount' => 11800,
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-10',
            'status' => 'paid',
        ]);

        $this->actingAs($admin)->get("/invoices/{$invoice->id}/pdf")->assertStatus(200);
        $this->actingAs($admin)->get("/students/{$student->id}/progress-pdf")->assertStatus(200);
        $this->actingAs($admin)->get('/billing/export-ca')->assertStatus(200);
    }

    public function test_subscription_soft_lock_pauses_non_owner(): void
    {
        config(['uptoware.subscription_expires_at' => now()->subDays(10)->toDateString()]);
        config(['uptoware.subscription_grace_days' => 5]);

        $owner = User::create(['name' => 'Owner', 'email' => 'owner@test.com', 'password' => Hash::make('secret123'), 'role' => 'admin', 'is_owner' => true]);
        $staff = User::create(['name' => 'Staff', 'email' => 'staff@test.com', 'password' => Hash::make('secret123'), 'role' => 'receptionist', 'is_owner' => false]);

        $this->actingAs($staff)->get('/dashboard')->assertRedirect('/login');
        $this->actingAs($owner)->get('/dashboard')->assertStatus(200);
    }

    public function test_razorpay_webhook_marks_invoice_paid(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin5@test.com', 'password' => Hash::make('secret123'), 'role' => 'admin']);
        $student = $this->createStudent($admin, null, 'ADM-105');

        $invoice = Invoice::create([
            'invoice_no' => 'INV-2026-099',
            'student_id' => $student->id,
            'item_description' => 'Therapy Fee',
            'amount' => 5000,
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-10',
            'status' => 'pending',
            'razorpay_payment_link_id' => 'plink_test_123',
        ]);

        ClinicSetting::setValue('razorpay_webhook_secret', 'whsec_test', true);

        $payload = json_encode([
            'event' => 'payment_link.paid',
            'payload' => [
                'payment_link' => ['entity' => ['id' => 'plink_test_123', 'reference_id' => 'INV-2026-099']],
                'payment' => ['entity' => ['id' => 'pay_test_999']],
            ],
        ]);
        $sig = hash_hmac('sha256', $payload, 'whsec_test');

        $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'HTTP_X_RAZORPAY_SIGNATURE' => $sig,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertStatus(200);

        $this->assertEquals('paid', $invoice->fresh()->status);
        $this->assertEquals('pay_test_999', $invoice->fresh()->razorpay_payment_id);
    }

    public function test_demo_login_post_redirects_by_role(): void
    {
        config(['uptoware.demo_mode' => true]);

        // Test parent role redirects to parent.progress
        $response = $this->post('/demo-login', ['role' => 'parent']);
        $response->assertStatus(302);
        $response->assertRedirect('/parent/progress');

        // Test admin role redirects to dashboard
        $response = $this->post('/demo-login', ['role' => 'admin']);
        $response->assertStatus(302);
        $response->assertRedirect('/dashboard');

        // Test therapist role redirects to dashboard
        $response = $this->post('/demo-login', ['role' => 'therapist']);
        $response->assertStatus(302);
        $response->assertRedirect('/dashboard');

        // Test receptionist role redirects to dashboard
        $response = $this->post('/demo-login', ['role' => 'receptionist']);
        $response->assertStatus(302);
        $response->assertRedirect('/dashboard');

        // Test lead_therapist role redirects to dashboard
        $response = $this->post('/demo-login', ['role' => 'lead_therapist']);
        $response->assertStatus(302);
        $response->assertRedirect('/dashboard');
    }

    public function test_demo_login_get_never_returns_404(): void
    {
        config(['uptoware.demo_mode' => true]);

        // Guest user - should redirect to login (not 404)
        $response = $this->get('/demo-login');
        $response->assertStatus(302);
        $response->assertRedirect('/login');

        // Authenticated parent - should redirect to parent.progress
        $parent = User::create([
            'name' => 'Test Parent',
            'email' => 'parent@test.com',
            'password' => Hash::make('secret123'),
            'role' => 'parent',
        ]);
        $response = $this->actingAs($parent)->get('/demo-login');
        $response->assertStatus(302);
        $response->assertRedirect('/parent/progress');

        // Authenticated admin - should redirect to dashboard
        $admin = User::create([
            'name' => 'Test Admin',
            'email' => 'admin@test.com',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
            'is_owner' => true,
        ]);
        $response = $this->actingAs($admin)->get('/demo-login');
        $response->assertStatus(302);
        $response->assertRedirect('/dashboard');

        // Authenticated therapist - should redirect to dashboard
        $therapist = User::create([
            'name' => 'Test Therapist',
            'email' => 'therapist@test.com',
            'password' => Hash::make('secret123'),
            'role' => 'therapist',
        ]);
        $response = $this->actingAs($therapist)->get('/demo-login');
        $response->assertStatus(302);
        $response->assertRedirect('/dashboard');
    }

    public function test_demo_login_disabled_returns_404(): void
    {
        config(['uptoware.demo_mode' => false]);

        // POST should return 404 when disabled
        $response = $this->post('/demo-login', ['role' => 'parent']);
        $response->assertStatus(404);

        // GET should still work (fallback to login redirect)
        $response = $this->get('/demo-login');
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_post_demo_login_ignores_intended_url_and_redirects_by_role(): void
    {
        config(['app.demo_mode' => true, 'uptoware.demo_mode' => true]);

        // Even with a stale url.intended in session, POST /demo-login must redirect directly by role
        $this->withSession(['url.intended' => '/non-existent-stale-url'])
            ->post('/demo-login', ['role' => 'admin'])
            ->assertStatus(302)
            ->assertRedirect('/dashboard');

        $this->post('/logout');

        $this->withSession(['url.intended' => '/dashboard'])
            ->post('/demo-login', ['role' => 'parent'])
            ->assertStatus(302)
            ->assertRedirect('/parent/progress');
    }

    public function test_parent_without_linked_student_sees_empty_state_not_redirect_loop(): void
    {
        $parent = User::create(['name' => 'P2', 'email' => 'p2@test.com', 'password' => Hash::make('secret123'), 'role' => 'parent']);

        $response = $this->actingAs($parent)->get('/parent/progress');

        $response->assertStatus(200);
        $response->assertViewIs('parent.no-student');
    }

    public function test_demo_parent_login_links_a_demo_student(): void
    {
        config(['app.demo_mode' => true, 'uptoware.demo_mode' => true]);

        $this->post('/demo-login', ['role' => 'parent'])->assertRedirect('/parent/progress');

        $user = User::where('email', 'parent@specialcare.com')->firstOrFail();
        $this->assertTrue(Student::where('parent_user_id', $user->id)->exists());

        // Parent portal renders the student dashboard, not the empty state
        $response = $this->actingAs($user)->get('/parent/progress');
        $response->assertStatus(200);
        $response->assertViewIs('parent.progress');
    }
}
