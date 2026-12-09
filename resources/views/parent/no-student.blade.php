@extends('layouts.app')

@section('title', 'No Student Linked - Parent Progress Portal')

@section('content')
<div class="space-y-6">
    <!-- Empty State Banner -->
    <div class="bg-gradient-to-r from-purple-800 via-indigo-800 to-blue-800 rounded-2xl p-8 sm:p-12 text-white shadow-xl relative overflow-hidden text-center">
        <div class="absolute -right-8 -bottom-8 opacity-10 pointer-events-none text-white">
            <i class="fa-solid fa-heart-pulse text-9xl"></i>
        </div>
        
        <div class="relative z-10 max-w-2xl mx-auto">
            <div class="w-24 h-24 rounded-full bg-white/20 backdrop-blur-md text-white font-black text-3xl flex items-center justify-center border border-white/30 shadow-inner mx-auto mb-6">
                <i class="fa-solid fa-user-plus text-4xl"></i>
            </div>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight mb-3">No Student Record Linked</h1>
            <p class="text-lg sm:text-xl text-purple-200 mb-6">
                Your parent account does not have any student profiles associated with it yet.
            </p>
            <div class="bg-white/10 backdrop-blur-md p-4 rounded-xl border border-white/20 text-left">
                <p class="text-sm text-purple-100 mb-2"><strong>What this means:</strong> You won't see therapy sessions, IEP goals, daily care logs, or progress reports until a student record is linked to your account.</p>
                <p class="text-sm text-purple-100"><strong>Next steps:</strong> Please contact your clinic administrator or primary educator to have your child's record linked to your parent account (by email or phone number on file).</p>
            </div>
        </div>
    </div>

    <!-- Helpful Links -->
    <div class="grid gap-4 md:grid-cols-2 max-w-3xl mx-auto">
        <a href="{{ route('dashboard') }}" class="block bg-white/5 border border-white/10 rounded-xl p-6 hover:bg-white/10 transition-all text-center">
            <i class="fa-solid fa-house text-3xl text-purple-400 mb-3"></i>
            <h3 class="text-lg font-bold text-white mb-1">Back to Dashboard</h3>
            <p class="text-sm text-purple-200">Return to the main application dashboard</p>
        </a>
        <a href="mailto:support@uptoware.com?subject=Parent%20Portal%20-%20Link%20Student%20Record" class="block bg-white/5 border border-white/10 rounded-xl p-6 hover:bg-white/10 transition-all text-center">
            <i class="fa-solid fa-envelope text-3xl text-purple-400 mb-3"></i>
            <h3 class="text-lg font-bold text-white mb-1">Contact Support</h3>
            <p class="text-sm text-purple-200">Request help linking your child's record</p>
        </a>
    </div>
</div>
@endsection