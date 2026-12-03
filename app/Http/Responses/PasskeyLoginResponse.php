<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToCurrentTeam;
use Illuminate\Http\JsonResponse;
<<<<<<< HEAD
=======
use Laravel\Fortify\Fortify;
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class PasskeyLoginResponse implements PasskeyLoginResponseContract
{
    use RedirectsToCurrentTeam;

    public function toResponse($request): Response
    {
<<<<<<< HEAD
        $redirect = $this->dashboardPath();

        return $request->wantsJson()
            ? new JsonResponse(['redirect' => url($redirect)], 200)
            : $this->dashboardRedirect($request);
=======
        $redirect = $this->redirectPathForCurrentTeam($request, Fortify::redirects('login'));

        return $request->wantsJson()
            ? new JsonResponse(['redirect' => redirect()->intended($redirect)->getTargetUrl()], 200)
            : redirect()->intended($redirect);
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
    }
}
