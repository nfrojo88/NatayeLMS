<?php

namespace App\Http\Controllers\School\Students;

use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Actions\VerifyGuardianLink;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GuardianLinkController extends Controller
{
    public function store(Request $request, Student $student, LinkGuardian $linkGuardian): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'relationship' => ['required', 'string', 'max:50'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:32'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:255'],
            'is_primary' => ['boolean'],
            'can_pick_up' => ['boolean'],
            'can_view_academic' => ['boolean'],
            'can_receive_notifications' => ['boolean'],
        ]);

        $linkGuardian->handle($student, $data);

        return back()->with('status', __('Guardian linked. Verify the relationship to give portal access.'));
    }

    public function verify(Student $student, StudentGuardian $link, VerifyGuardianLink $verify): RedirectResponse
    {
        abort_unless($link->student_id === $student->id, 404);

        $verify->handle($link);

        return back()->with('status', $link->guardian->email
            ? __('Guardian verified and invited to the parent portal.')
            : __('Guardian verified. Add an email address to give them portal access.'));
    }

    public function destroy(Student $student, StudentGuardian $link): RedirectResponse
    {
        abort_unless($link->student_id === $student->id, 404);

        $link->delete();

        return back()->with('status', __('Guardian link removed.'));
    }
}
