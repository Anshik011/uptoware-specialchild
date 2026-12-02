<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\DiagnosticAssessment;
use App\Models\Enquiry;
use App\Models\User;
use App\Models\IepGoal;
use App\Models\TherapySession;
use App\Models\DailyCareLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class StudentController extends Controller
{
    protected function authorizeStudentAccess(Student $student): void
    {
        $user = auth()->user();
        if (!$user) {
            abort(403);
        }
        if ($user->isParent() && $student->parent_user_id !== $user->id) {
            abort(403, 'Unauthorized: Parents can only view their own child.');
        }
        if ($user->isTherapist()) {
            $assigned = $student->primary_educator_id === $user->id
                || $student->therapySessions()->where('therapist_id', $user->id)->exists();
            if (!$assigned) {
                abort(403, 'Unauthorized: You are not assigned to this student.');
            }
        }
    }

    public function index(Request $request)
    {
        $query = Student::with(['educator', 'iepGoals', 'sessionPacks'])->latest();

        if (auth()->user()?->isTherapist()) {
            $uid = auth()->id();
            $query->where(function ($q) use ($uid) {
                $q->where('primary_educator_id', $uid)
                  ->orWhereHas('therapySessions', fn ($sq) => $sq->where('therapist_id', $uid));
            });
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('admission_no', 'like', "%{$search}%")
                  ->orWhere('primary_diagnosis', 'like', "%{$search}%");
            });
        }

        if ($classroom = $request->query('classroom')) {
            $query->where('classroom_batch', $classroom);
        }

        $students = $query->paginate(12);
        $totalStudents = Student::count();
        $classrooms = Student::select('classroom_batch')->distinct()->pluck('classroom_batch');

        return view('students.index', compact('students', 'totalStudents', 'classrooms', 'search', 'classroom'));
    }

    public function create(Request $request)
    {
        $diagnosticId = $request->query('diagnostic_id');
        $diagnostic = $diagnosticId ? DiagnosticAssessment::with('enquiry')->find($diagnosticId) : null;
        $enquiry = $diagnostic ? $diagnostic->enquiry : null;

        $educators = User::whereIn('role', ['educator', 'therapist', 'admin'])->get();
        $nextAdmissionNo = 'SC-' . date('Y') . '-' . str_pad((Student::count() + 1), 3, '0', STR_PAD_LEFT);

        return view('students.create', compact('diagnostic', 'enquiry', 'educators', 'nextAdmissionNo'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'admission_no' => 'required|string|unique:students,admission_no',
            'diagnostic_assessment_id' => 'nullable|exists:diagnostic_assessments,id',
            'enquiry_id' => 'nullable|exists:enquiries,id',
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'dob' => 'required|date',
            'gender' => 'required|string',
            'blood_group' => 'nullable|string|max:10',
            'admission_date' => 'required|date',
            'classroom_batch' => 'required|string|max:255',
            'primary_educator_id' => 'nullable|exists:users,id',
            'shadow_teacher' => 'nullable|string|max:255',
            'primary_diagnosis' => 'required|string|max:255',
            'severity_level' => 'nullable|string|max:100',
            'communication_mode' => 'required|string',
            'sensory_triggers' => 'nullable|string',
            'calming_methods' => 'nullable|string',
            'comfort_item' => 'nullable|string|max:255',
            'food_texture_preferences' => 'nullable|string',
            'allergies' => 'nullable|string',
            'medical_notes' => 'nullable|string',
            'guardian_name' => 'required|string|max:255',
            'guardian_relation' => 'required|string',
            'guardian_phone' => 'required|string|max:50',
            'guardian_email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'emergency_contact_phone' => 'nullable|string|max:50',
        ]);

        // Auto-provision Parent User Account if email is provided
        $parentUserId = null;
        if (!empty($validated['guardian_email'])) {
            $parentUser = User::where('email', $validated['guardian_email'])->first();
            if (!$parentUser) {
                $parentUser = User::create([
                    'name' => $validated['guardian_name'],
                    'email' => $validated['guardian_email'],
                    'password' => Hash::make(\Illuminate\Support\Str::random(20)),
                    'role' => 'parent',
                    'phone' => $validated['guardian_phone'],
                ]);
                try {
                    \Illuminate\Support\Facades\Password::sendResetLink(['email' => $parentUser->email]);
                } catch (\Throwable) {
                    // SMTP may not be configured yet
                }
            }
            $parentUserId = $parentUser->id;
        }

        $student = Student::create(array_merge($validated, [
            'parent_user_id' => $parentUserId,
            'status' => 'active',
        ]));

        // Update Diagnostic and Enquiry status
        if (!empty($validated['diagnostic_assessment_id'])) {
            $diag = DiagnosticAssessment::find($validated['diagnostic_assessment_id']);
            if ($diag) {
                $diag->update(['status' => 'admitted']);
            }
        }
        if (!empty($validated['enquiry_id'])) {
            $enq = Enquiry::find($validated['enquiry_id']);
            if ($enq) {
                $enq->update(['status' => 'admitted']);
            }
        }

        // Initialize default baseline IEP goals
        IepGoal::create([
            'student_id' => $student->id,
            'domain' => 'Speech & Communication',
            'title' => 'Functional communication & requesting (' . $student->communication_mode . ')',
            'description' => 'Target spontaneous requests for everyday items with high independence.',
            'baseline' => 'Initial baseline established during diagnostic intake.',
            'target_date' => Carbon::now()->addMonths(3),
            'progress_percentage' => 15,
            'status' => 'in_progress',
        ]);

        IepGoal::create([
            'student_id' => $student->id,
            'domain' => 'Occupational & Sensory',
            'title' => 'Sensory regulation & coping with primary triggers',
            'description' => 'Tolerate classroom sensory stimulus using sensory diet & calming techniques.',
            'baseline' => $student->sensory_triggers ?? 'Sensory sensitivities observed during intake.',
            'target_date' => Carbon::now()->addMonths(3),
            'progress_percentage' => 20,
            'status' => 'in_progress',
        ]);

        return redirect()->route('students.show', $student)->with('success', "Student {$student->full_name} enrolled successfully! Initial IEP goals generated.");
    }

    public function show(Student $student)
    {
        $this->authorizeStudentAccess($student);
        $student->load([
            'educator',
            'parentUser',
            'diagnosticAssessment',
            'enquiry',
            'iepGoals.milestones',
            'therapySessions.therapist',
            'dailyCareLogs.loggedBy',
            'behavioralIncidents.loggedBy',
            'invoices.feePackage',
            'attendances',
        ]);

        $therapists = User::whereIn('role', ['therapist', 'admin'])->get();
        $educators = User::whereIn('role', ['educator', 'staff', 'admin'])->get();
        $feePackages = \App\Models\FeePackage::where('is_active', true)->get();

        return view('students.show', compact('student', 'therapists', 'educators', 'feePackages'));
    }

    public function markAttendance(Request $request, Student $student)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'status' => 'required|string|in:present,absent,late,sensory_recovery_day',
            'arrival_time' => 'nullable',
            'arrival_state' => 'required|string',
            'transport_mode' => 'required|string',
            'bus_route' => 'nullable|string',
            'transit_attendant' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $student->attendances()->updateOrCreate(
            ['date' => $validated['date']],
            $validated
        );

        return redirect()->route('students.show', ['student' => $student, 'tab' => 'attendance'])
            ->with('success', 'Attendance recorded for ' . Carbon::parse($validated['date'])->format('M d, Y') . '!');
    }

    public function addBehavioralIncident(Request $request, Student $student)
    {
        $validated = $request->validate([
            'incident_date' => 'required|date',
            'incident_time' => 'required',
            'location' => 'required|string',
            'antecedent' => 'required|string',
            'behavior_type' => 'required|string',
            'behavior_description' => 'nullable|string',
            'intensity' => 'required|string',
            'duration_minutes' => 'required|integer|min:1',
            'intervention_used' => 'required|string',
            'post_incident_state' => 'nullable|string',
        ]);

        $student->behavioralIncidents()->create(array_merge($validated, [
            'logged_by_id' => auth()->id() ?? $student->primary_educator_id,
            'notified_parent' => true,
        ]));

        return redirect()->route('students.show', ['student' => $student, 'tab' => 'abc'])
            ->with('success', 'Behavioral ABC Incident successfully logged!');
    }

    public function addInvoice(Request $request, Student $student)
    {
        abort_unless(auth()->user()->canAccessBilling(), 403, 'Unauthorized: Therapists cannot access billing.');

        $validated = $request->validate([
            'fee_package_id' => 'nullable|exists:fee_packages,id',
            'item_description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'gst_rate' => 'nullable|numeric|min:0|max:28',
            'invoice_date' => 'required|date',
            'due_date' => 'required|date',
            'status' => 'required|string',
            'payment_method' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $gstRate = (float) ($validated['gst_rate'] ?? 18);
        $subtotal = (float) $validated['amount'];
        $gstTotal = round($subtotal * ($gstRate / 100), 2);
        $cgst = round($gstTotal / 2, 2);
        $sgst = round($gstTotal - $cgst, 2);
        $grandTotal = round($subtotal + $gstTotal, 2);

        $invoiceNo = 'INV-' . date('Y') . '-' . str_pad((\App\Models\Invoice::withTrashed()->count() + 1), 3, '0', STR_PAD_LEFT);

        $invoice = $student->invoices()->create(array_merge($validated, [
            'invoice_no' => $invoiceNo,
            'subtotal_amount' => $subtotal,
            'gst_rate' => $gstRate,
            'cgst_amount' => $cgst,
            'sgst_amount' => $sgst,
            'igst_amount' => 0,
            'amount' => $grandTotal,
            'payment_mode' => $validated['payment_method'] ?? null,
            'paid_date' => ($validated['status'] === 'paid') ? date('Y-m-d') : null,
        ]));

        \App\Models\ActivityLog::record('created', "Generated invoice {$invoiceNo} (₹{$grandTotal}) for {$student->full_name}", $invoice);

        return redirect()->route('students.show', ['student' => $student, 'tab' => 'billing'])
            ->with('success', "Invoice {$invoiceNo} generated successfully!");
    }

    public function addIepGoal(Request $request, Student $student)
    {
        $validated = $request->validate([
            'domain' => 'required|string',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'baseline' => 'nullable|string',
            'target_date' => 'nullable|date',
            'progress_percentage' => 'required|integer|min:0|max:100',
            'status' => 'required|string',
            'evaluator_notes' => 'nullable|string',
        ]);

        $student->iepGoals()->create($validated);

        return redirect()->route('students.show', ['student' => $student, 'tab' => 'iep'])
            ->with('success', 'New IEP Goal added successfully!');
    }

    public function addTherapySession(Request $request, Student $student)
    {
        $this->authorizeStudentAccess($student);

        $validated = $request->validate([
            'therapy_type' => 'required|string',
            'session_room' => 'nullable|string|max:100',
            'therapist_id' => 'nullable|exists:users,id',
            'session_date' => 'required|date',
            'start_time' => 'nullable|string|max:10',
            'end_time' => 'nullable|string|max:10',
            'duration_minutes' => 'required|integer|min:15|max:180',
            'activities_performed' => 'nullable|string',
            'engagement_level' => 'required|string',
            'clinical_soap_notes' => 'nullable|string',
            'parent_summary' => 'required|string',
        ]);

        // Sensory Room & Therapist Conflict Guard
        if (!empty($validated['start_time']) && !empty($validated['end_time'])) {
            $conflict = \App\Models\TherapySession::whereDate('session_date', $validated['session_date'])
                ->whereNotNull('start_time')
                ->whereNotNull('end_time')
                ->where('start_time', '<', $validated['end_time'])
                ->where('end_time', '>', $validated['start_time'])
                ->where(function ($q) use ($validated) {
                    if (!empty($validated['therapist_id'])) {
                        $q->where('therapist_id', $validated['therapist_id']);
                    }
                    if (!empty($validated['session_room'])) {
                        $q->orWhere('session_room', $validated['session_room']);
                    }
                })
                ->first();

            if ($conflict) {
                return back()->withErrors([
                    'start_time' => 'Scheduling conflict: The selected therapist or sensory/therapy room is already booked during this time slot.',
                ])->withInput();
            }
        }

        $therapistName = null;
        if (!empty($validated['therapist_id'])) {
            $user = User::find($validated['therapist_id']);
            $therapistName = $user ? $user->name : null;
        }

        $session = $student->therapySessions()->create(array_merge($validated, [
            'therapist_name' => $therapistName,
        ]));

        // Auto-deduct 1 session from active prepaid Session Pack if available
        $pack = $student->activeSessionPack();
        $packNote = '';
        if ($pack && $pack->deductSession()) {
            $packNote = " (1 session deducted from {$pack->name}; {$pack->remaining_sessions} left)";
        }

        \App\Models\ActivityLog::record('created', "Logged {$session->therapy_type} session for {$student->full_name}", $session);

        return redirect()->route('students.show', ['student' => $student, 'tab' => 'therapy'])
            ->with('success', 'Therapy session logged!' . $packNote);
    }

    public function addDailyCareLog(Request $request, Student $student)
    {
        $validated = $request->validate([
            'log_date' => 'required|date',
            'morning_mood' => 'required|string',
            'afternoon_mood' => 'required|string',
            'meal_intake' => 'required|string',
            'meal_notes' => 'nullable|string',
            'potty_training_log' => 'required|string',
            'nap_minutes' => 'required|integer|min:0',
            'meltdown_count' => 'required|integer|min:0',
            'meltdown_triggers' => 'nullable|string',
            'teacher_notes_for_parent' => 'nullable|string',
        ]);

        $student->dailyCareLogs()->create(array_merge($validated, [
            'logged_by_id' => auth()->id() ?? $student->primary_educator_id,
        ]));

        return redirect()->route('students.show', ['student' => $student, 'tab' => 'daily_log'])
            ->with('success', 'Daily care sheet updated successfully!');
    }

    public function edit(Student $student)
    {
        $this->authorizeStudentAccess($student);
        $educators = User::whereIn('role', ['admin', 'lead_therapist', 'therapist'])->get();
        return view('students.edit', compact('student', 'educators'));
    }

    public function update(Request $request, Student $student)
    {
        $this->authorizeStudentAccess($student);
        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'classroom_batch' => 'nullable|string|max:100',
            'primary_educator_id' => 'nullable|exists:users,id',
            'primary_diagnosis' => 'nullable|string|max:255',
            'severity_level' => 'nullable|string|max:100',
            'communication_mode' => 'nullable|string|max:100',
            'guardian_name' => 'required|string|max:255',
            'guardian_phone' => 'required|string|max:50',
            'status' => 'nullable|string|max:50',
        ]);

        $student->update($validated);
        \App\Models\ActivityLog::record('updated', "Updated student profile {$student->full_name}", $student);

        return redirect()->route('students.show', $student)->with('success', 'Student profile updated.');
    }

    public function destroy(Student $student)
    {
        abort_unless(auth()->user()->isAdmin() || auth()->user()->isReceptionist(), 403);
        $name = $student->full_name;
        $student->delete();
        \App\Models\ActivityLog::record('archived', "Archived student {$name}", $student);

        return redirect()->route('students.index')->with('success', "Student {$name} archived.");
    }

    public function updateIepGoal(Request $request, Student $student, IepGoal $goal)
    {
        $this->authorizeStudentAccess($student);
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'progress_percentage' => 'required|integer|min:0|max:100',
            'status' => 'required|string',
            'evaluator_notes' => 'nullable|string',
        ]);
        $goal->update($validated);
        \App\Models\ActivityLog::record('updated', "Updated IEP goal '{$goal->title}' for {$student->full_name}", $goal);

        return redirect()->route('students.show', ['student' => $student, 'tab' => 'iep'])->with('success', 'IEP Goal updated.');
    }

    public function destroyIepGoal(Student $student, IepGoal $goal)
    {
        $this->authorizeStudentAccess($student);
        $goal->delete();
        \App\Models\ActivityLog::record('archived', "Archived IEP goal '{$goal->title}' for {$student->full_name}", $goal);

        return redirect()->route('students.show', ['student' => $student, 'tab' => 'iep'])->with('success', 'IEP Goal archived.');
    }

    public function destroyTherapySession(Student $student, \App\Models\TherapySession $session)
    {
        $this->authorizeStudentAccess($student);
        $session->delete();
        \App\Models\ActivityLog::record('archived', "Archived therapy session for {$student->full_name}", $session);

        return redirect()->route('students.show', ['student' => $student, 'tab' => 'therapy'])->with('success', 'Therapy session archived.');
    }

    public function destroyDailyCareLog(Student $student, \App\Models\DailyCareLog $log)
    {
        $this->authorizeStudentAccess($student);
        $log->delete();
        \App\Models\ActivityLog::record('archived', "Archived daily care log for {$student->full_name}", $log);

        return redirect()->route('students.show', ['student' => $student, 'tab' => 'daily_log'])->with('success', 'Daily care log archived.');
    }

    public function destroyInvoice(Student $student, \App\Models\Invoice $invoice)
    {
        abort_unless(auth()->user()->canAccessBilling(), 403);
        $invoice->delete();
        \App\Models\ActivityLog::record('archived', "Archived invoice {$invoice->invoice_no}", $invoice);

        return redirect()->route('students.show', ['student' => $student, 'tab' => 'billing'])->with('success', 'Invoice archived.');
    }

    public function addSessionPack(Request $request, Student $student)
    {
        abort_unless(auth()->user()->canAccessBilling() || auth()->user()->isLeadTherapist(), 403);
        $validated = $request->validate([
            'total_sessions' => 'required|integer|in:10,20,30',
            'amount' => 'required|numeric|min:0',
            'purchased_at' => 'required|date',
            'expires_at' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $pack = $student->sessionPacks()->create([
            'name' => $validated['total_sessions'] . '-Session Pack',
            'total_sessions' => $validated['total_sessions'],
            'remaining_sessions' => $validated['total_sessions'],
            'amount' => $validated['amount'],
            'status' => 'active',
            'purchased_at' => $validated['purchased_at'],
            'expires_at' => $validated['expires_at'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        \App\Models\ActivityLog::record('created', "Added {$pack->name} for {$student->full_name}", $pack);

        return redirect()->route('students.show', ['student' => $student, 'tab' => 'billing'])
            ->with('success', "{$pack->name} added ({$pack->remaining_sessions} sessions available).");
    }

    public function addHomePractice(Request $request, Student $student)
    {
        $this->authorizeStudentAccess($student);
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'instructions' => 'nullable|string',
            'video_url' => 'nullable|url|max:500',
            'frequency' => 'required|string|max:50',
        ]);

        $practice = $student->homePractices()->create(array_merge($validated, [
            'assigned_by' => auth()->id(),
            'is_active' => true,
        ]));

        \App\Models\ActivityLog::record('created', "Assigned home practice '{$practice->title}' to {$student->full_name}", $practice);

        return redirect()->route('students.show', ['student' => $student, 'tab' => 'iep'])
            ->with('success', 'Home practice activity assigned!');
    }
}
