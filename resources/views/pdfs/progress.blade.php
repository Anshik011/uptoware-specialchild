<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>IEP Progress Report - {{ $student->full_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px; text-align: left; }
        th { background: #f1f5f9; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $clinicName }} — IEP Progress Report</div>
        <div>Student: <strong>{{ $student->full_name }}</strong> ({{ $student->admission_no }}) | Diagnosis: {{ $student->primary_diagnosis }}</div>
        @if($student->diagnosticAssessment)
            <div>CARS-2 Score: {{ $student->diagnosticAssessment->cars_score ?? 'N/A' }} | ISAA Score: {{ $student->diagnosticAssessment->isaa_score ?? 'N/A' }}</div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Domain</th>
                <th>Goal</th>
                <th>Progress</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($student->iepGoals as $goal)
                <tr>
                    <td>{{ $goal->domain }}</td>
                    <td>{{ $goal->title }}</td>
                    <td>{{ $goal->progress_percentage }}%</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $goal->status)) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
