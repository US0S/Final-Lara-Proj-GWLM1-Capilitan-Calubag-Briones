<?php

namespace App\Http\Responses\Concerns;

use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

trait RedirectsToCurrentTeam
{
    protected function redirectPathForCurrentTeam(Request $request, string $redirect): string
    {
        $team = $this->currentTeam($request);

        if (! $team) {
            return $redirect;
        }

        URL::defaults(['current_team' => $team->slug]);

        return "/{$team->slug}{$redirect}";
    }

    protected function dashboardPath(): string
    {
        return route('dashboard', absolute: false);
    }

    protected function dashboardRedirect(Request $request): Response
    {
        if ($request->header('X-Inertia')) {
            return Inertia::location(url($this->dashboardPath()));
        }

        return redirect($this->dashboardPath());
    }

    protected function currentTeam(Request $request): ?Team
    {
        $user = $request->user();

        return $user->currentTeam ?? $user->personalTeam();
    }
}
