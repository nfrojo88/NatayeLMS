<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Report card</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h1 { font-size: 18px; margin: 0; }
        h2 { font-size: 13px; margin: 18px 0 6px; }
        .muted { color: #64748b; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
        th { background: #f1f5f9; }
        .num { text-align: right; }
        .header td { border: none; padding: 0; vertical-align: top; }
        .footer { margin-top: 40px; }
        .footer td { border: none; padding-top: 30px; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                @if ($school->logo_path && Storage::disk('local')->exists($school->logo_path))
                    <img src="data:{{ str_ends_with($school->logo_path, '.png') ? 'image/png' : 'image/jpeg' }};base64,{{ base64_encode(Storage::disk('local')->get($school->logo_path)) }}" alt="" style="height: 48px; float: left; margin-right: 10px">
                @endif
                <h1>{{ $school->name }}</h1>
                <div class="muted">{{ collect([$school->address, $school->city, $school->country])->filter()->implode(', ') }}</div>
            </td>
            <td style="text-align: right">
                <strong>Report card</strong><br>
                {{ $card->academicYear->name }} · {{ $card->term->name }}
            </td>
        </tr>
    </table>

    <h2>Student</h2>
    <table>
        <tr><th style="width: 25%">Name</th><td>{{ $card->student->fullName() }}</td></tr>
        <tr><th>Admission number</th><td>{{ $card->student->admission_number }}</td></tr>
        <tr><th>Class</th><td>{{ $card->section?->label() ?? '—' }}</td></tr>
        @if (! empty($summary['rank']))
            <tr><th>Rank in class</th><td>{{ $summary['rank'] }} of {{ $summary['ranked_of'] }}</td></tr>
        @endif
    </table>

    <h2>Subjects</h2>
    <table>
        <tr><th>Subject</th><th class="num">Score (%)</th><th>Grade</th><th>Teacher's remark</th></tr>
        @foreach ($card->items as $item)
            <tr>
                <td>{{ $item->subject->name }}</td>
                <td class="num">{{ number_format((float) $item->score, 1) }}</td>
                <td>{{ $item->grade_label ?? '—' }}</td>
                <td>{{ $item->remark }}</td>
            </tr>
        @endforeach
        <tr>
            <th>Average</th>
            <th class="num">{{ number_format($summary['average'], 1) }}</th>
            <th>{{ $summary['average_grade'] ?? '—' }}</th>
            <th></th>
        </tr>
    </table>

    @if (! empty($summary['year']))
        <h2>The year</h2>
        <table>
            <tr>
                @foreach ($summary['year']['terms'] as $t)
                    <th>{{ $t['name'] }}</th>
                @endforeach
                <th>Yearly average</th>
                <th>Decision</th>
            </tr>
            <tr>
                @foreach ($summary['year']['terms'] as $t)
                    <td class="num">{{ $t['average'] === null ? '—' : number_format((float) $t['average'], 1) }}</td>
                @endforeach
                <td class="num"><strong>{{ $summary['year']['average'] === null ? '—' : number_format((float) $summary['year']['average'], 1) }}</strong></td>
                <td>{{ \App\Domains\Grading\Enums\YearEndOutcome::tryFrom((string) $summary['year']['outcome'])?->label('en') ?? 'Not decided yet' }}</td>
            </tr>
        </table>
    @endif

    @if (! empty($summary['attendance']))
        <h2>Attendance this term</h2>
        <table>
            <tr>
                @foreach ($summary['attendance'] as $status => $total)
                    <th>{{ \App\Domains\Attendance\Enums\AttendanceStatus::tryFrom($status)?->label() ?? ucfirst($status) }}</th>
                @endforeach
            </tr>
            <tr>
                @foreach ($summary['attendance'] as $total)
                    <td class="num">{{ $total }}</td>
                @endforeach
            </tr>
        </table>
    @endif

    @if (! empty($summary['conduct']) || ! empty($summary['comment']))
        <h2>Class teacher's comment</h2>
        <table>
            @if (! empty($summary['conduct']))
                <tr><th style="width: 25%">Conduct</th><td>{{ \App\Domains\Grading\Enums\ConductGrade::tryFrom($summary['conduct'])?->title('en') ?? $summary['conduct'] }}</td></tr>
            @endif
            @if (! empty($summary['comment']))
                <tr><th style="width: 25%">Comment</th><td>{!! nl2br(e($summary['comment'])) !!}</td></tr>
            @endif
        </table>
    @endif

    @if ($scale)
        <h2>Grading scale</h2>
        <div class="muted">
            {{ $scale->bands->sortByDesc('min_percent')->map(fn ($b) => $b->label.' '.(float) $b->min_percent.'–'.(float) $b->max_percent.'%')->implode(' · ') }}
        </div>
    @endif

    <table class="footer">
        <tr>
            <td>Class teacher: {{ $summary['class_teacher'] ?? '' }} ____________________</td>
            <td>Principal: ____________________</td>
            <td class="muted" style="text-align: right">Issued {{ now($school->tz())->format('M j, Y') }}</td>
        </tr>
    </table>
</body>
</html>
