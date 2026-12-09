<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\IepGoal;
use App\Models\TherapySession;
use App\Models\DailyCareLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ParentPortalController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // 1. If logged in as Parent, strictly enforce privacy: Parent can ONLY see their own child
        if ($user && $user->role === 'parent') {
            $myChildren = Student::where('parent_user_id', $user->id)
                ->orWhere('guardian_email', $user->email)
                ->with([
                    'educator',
                    'iepGoals.milestones',
                    'therapySessions.therapist',
                    'dailyCareLogs.loggedBy',
                    'attendances',
                    'invoices.feePackage'
                ])
                ->get();

            if ($myChildren->isEmpty() && $user->phone) {
                // Secondary check by phone if email didn't match
                $myChildren = Student::where('guardian_phone', $user->phone)
                    ->with([
                        'educator',
                        'iepGoals.milestones',
                        'therapySessions.therapist',
                        'dailyCareLogs.loggedBy',
                        'attendances',
                        'invoices.feePackage'
                    ])
                    ->get();
            }

            // Render an empty state view instead of redirecting to /login — the login
            // page bounces authenticated parents back here, causing an infinite loop.
            if ($myChildren->isEmpty()) {
                return view('parent.no-student');
            }

            // If parent has multiple children, they can switch only between their own children
            $allowedIds = $myChildren->pluck('id')->toArray();
            $requestedId = $request->query('student_id');

            if ($requestedId && in_array($requestedId, $allowedIds)) {
                $student = $myChildren->firstWhere('id', $requestedId);
            } else {
                $student = $myChildren->first();
            }

            // Only expose their own children in any dropdown
            $allStudents = $myChildren;
            $isParentRole = true;

        } else {
            // Staff / Administrator / Therapist Preview Mode
            $requestedId = $request->query('student_id');
            
            $query = Student::with([
                'educator',
                'iepGoals.milestones',
                'therapySessions.therapist',
                'dailyCareLogs.loggedBy',
                'attendances',
                'invoices.feePackage'
            ]);

            $student = $requestedId ? $query->find($requestedId) : $query->first();

            if (!$student) {
                return redirect()->route('students.index')->with('error', 'No enrolled students found yet.');
            }

            $allStudents = Student::select('id', 'first_name', 'last_name', 'admission_no')->get();
            $isParentRole = false;
        }

        // Calculate domain progress averages
        $domainProgress = [];
        $goalsByDomain = $student->iepGoals->groupBy('domain');
        foreach ($goalsByDomain as $domain => $goals) {
            $domainProgress[$domain] = (int) round($goals->avg('progress_percentage'));
        }

        $overallIepMastery = $student->iepGoals->count() > 0 
            ? (int) round($student->iepGoals->avg('progress_percentage')) 
            : 0;

        $latestCareLog = $student->dailyCareLogs->first();
        $recentSessions = $student->therapySessions->take(5);

        return view('parent.progress', compact(
            'student',
            'allStudents',
            'domainProgress',
            'overallIepMastery',
            'latestCareLog',
            'recentSessions',
            'isParentRole'
        ));
    }

    public function logHomePractice(Request $request)
    {
        $validated = $request->validate([
            'home_practice_id' => 'required|exists:home_practices,id',
            'student_id' => 'required|exists:students,id',
            'logged_date' => 'nullable|date',
            'completed' => 'nullable|boolean',
            'parent_notes' => 'nullable|string|max:500',
        ]);

        $student = Student::findOrFail($validated['student_id']);
        $user = Auth::user();
        if ($user->isParent() && $student->parent_user_id !== $user->id && $student->guardian_email !== $user->email) {
            abort(403, 'Unauthorized: You can only log home practice for your own child.');
        }

        $date = $validated['logged_date'] ?? now()->toDateString();

        \App\Models\HomePracticeLog::updateOrCreate(
            [
                'home_practice_id' => $validated['home_practice_id'],
                'logged_date' => $date,
            ],
            [
                'student_id' => $student->id,
                'completed' => $request->boolean('completed', true),
                'parent_notes' => $validated['parent_notes'] ?? null,
                'logged_by' => $user->id,
            ]
        );

        return back()->with('success', 'Home practice logged for ' . \Carbon\Carbon::parse($date)->format('d M Y') . '!');
    }
}
