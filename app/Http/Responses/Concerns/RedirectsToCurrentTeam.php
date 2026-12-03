<?php

namespace App\Http\Responses\Concerns;

use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
<<<<<<< HEAD
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
=======
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553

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

<<<<<<< HEAD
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

=======
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
    protected function currentTeam(Request $request): ?Team
    {
        $user = $request->user();

        return $user->currentTeam ?? $user->personalTeam();
    }
}
