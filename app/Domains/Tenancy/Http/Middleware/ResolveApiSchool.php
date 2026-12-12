<?php

namespace App\Domains\Tenancy\Http\Middleware;

use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API version of ResolveCurrentSchool. The app names the school in the
 * X-School-Id header; it may be left out when the user belongs to one
 * school only. The user must have an active membership there.
 */
class ResolveApiSchool
{
    public const HEADER = 'X-School-Id';

    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function handle(Request $request, Closure $next): Response
    {
        $memberships = $request->user()->accessibleMemberships()->with('school')->get();
        $chosen = $request->header(self::HEADER);

        /** @var SchoolMembership|null $membership */
        $membership = $chosen !== null
            ? $memberships->firstWhere('school_id', (int) $chosen)
            : ($memberships->count() === 1 ? $memberships->first() : null);

        if ($membership === null) {
            return response()->json([
                'message' => $chosen === null
                    ? __('Choose a school: send its id in the :header header.', ['header' => self::HEADER])
                    : __('You do not have access to this school.'),
                'schools' => $memberships->map(fn (SchoolMembership $m) => ['id' => $m->school_id, 'name' => $m->school->name])->values(),
            ], $chosen === null ? 409 : 403);
        }

        $this->currentSchool->set($membership->school, $membership);

        return $next($request);
    }
}
