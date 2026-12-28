<?php

namespace App\Http\Controllers\Auth\v1;

use App\Enums\ProfileFocus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\v1\RegisterRequest;
use App\Models\Business;
use App\Models\User;
use App\Support\InvitationToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function showRegistrationForm(Request $request)
    {
        // Verificar si hay token de invitación
        $invitationToken = $request->query('invitation');
        $businessName = null;

        if ($invitationToken) {
            $businessId = InvitationToken::businessId($invitationToken);
            $businessName = $businessId ? Business::find($businessId)?->name : null;
        }

        return view('auth.register', [
            'invitationToken' => $invitationToken,
            'businessName' => $businessName,
        ]);
    }

    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        $businessId = InvitationToken::businessId($data['invitation_token'] ?? null);
        $isCoach = $request->boolean('is_coach');

        // VALIDACIÓN DE LÍMITES: Verificar si el business puede agregar más estudiantes
        if ($businessId) {
            $business = Business::find($businessId);

            if ($business && ! $business->canAddStudents(1)) {
                return back()->withErrors([
                    'invitation_token' => 'Este negocio '.lcfirst(subscriptionLimitMessage('students', $business)).
                                         ' El coach debe actualizar su plan para poder agregar más alumnos.',
                ])->withInput();
            }
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'business_id' => $businessId,
            'role' => $isCoach ? 'coach' : 'runner',
            'focus' => $isCoach ? ProfileFocus::Training : $data['focus'],
        ]);

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
