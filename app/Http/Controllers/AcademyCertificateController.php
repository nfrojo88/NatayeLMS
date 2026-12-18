<?php

namespace App\Http\Controllers;

use App\Domains\Academy\Certificates;
use App\Domains\Academy\Members;
use App\Domains\Academy\Models\AcademyCertificate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Certificates for finished academy courses (Decision #117): the student's
 * own and, for parents, their children's; and the public check by code.
 */
class AcademyCertificateController extends Controller
{
    public function __construct(private readonly Members $members, private readonly Certificates $certificates) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $children = $this->members->isParent() ? $this->members->children($user, academicOnly: true) : collect();

        return view('academy.certificates', [
            'certificates' => AcademyCertificate::whereIn('user_id', $children->pluck('id')->push($user->id))->with('course')->latest('issued_at')->get(),
            'forChildren' => $children->isNotEmpty(),
        ]);
    }

    public function show(Request $request, AcademyCertificate $certificate): View
    {
        $user = $request->user();
        $allowed = $certificate->user_id === $user->id
            || ($this->members->isParent() && $this->members->children($user, academicOnly: true)->contains(fn (User $c) => $c->id === $certificate->user_id));
        abort_unless($allowed, 404);

        return view('academy.certificate', ['certificate' => $certificate->load('course')]);
    }

    /**
     * Public: anyone with the code can check a certificate is real.
     */
    public function check(Request $request): View
    {
        $data = $request->validate(['code' => ['nullable', 'string', 'max:30']]);
        $code = trim($data['code'] ?? '');

        return view('academy.certificate-check', [
            'code' => $code,
            'certificate' => $code === '' ? null : $this->certificates->find($code)?->load('course'),
        ]);
    }
}
