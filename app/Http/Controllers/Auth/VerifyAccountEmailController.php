<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class VerifyAccountEmailController
{
    public function __invoke(Request $request, int $userId, string $fingerprint): Response
    {
        if (! $request->hasValidSignature()) {
            return $this->page('invalid');
        }

        if ((int) $request->user()->getKey() !== $userId) {
            return $this->page('wrong_account');
        }

        if ($request->isMethod('GET')) {
            return $this->page($this->state($request->user(), $fingerprint));
        }

        $state = DB::transaction(function () use ($userId, $fingerprint): string {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $state = $this->state($user, $fingerprint);
            if ($state === 'confirm' && $user->markEmailAsVerified()) {
                DB::afterCommit(fn () => event(new Verified($user)));

                return 'verified';
            }

            return $state;
        });

        return $this->page($state);
    }

    private function state(User $user, string $fingerprint): string
    {
        if (! $user->is_active || ! hash_equals($user->emailVerificationFingerprint(), $fingerprint)) {
            return 'invalid';
        }

        return $user->hasVerifiedEmail() ? 'verified' : 'confirm';
    }

    private function page(string $state): Response
    {
        $status = in_array($state, ['invalid', 'wrong_account'], true) ? 403 : 200;

        return response()->view('auth.verify-account-email', ['state' => $state], $status)
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store');
    }
}
