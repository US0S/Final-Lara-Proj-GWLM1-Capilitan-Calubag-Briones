<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToCurrentTeam;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
<<<<<<< HEAD
=======
use Laravel\Fortify\Fortify;
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
use Symfony\Component\HttpFoundation\Response;

class TwoFactorLoginResponse implements TwoFactorLoginResponseContract
{
    use RedirectsToCurrentTeam;

    public function toResponse($request): Response
    {
<<<<<<< HEAD
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false], 200);
        }

        return $this->dashboardRedirect($request);
=======
        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false], 200)
            : redirect()->intended($this->redirectPathForCurrentTeam($request, Fortify::redirects('login')));
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
    }
}
