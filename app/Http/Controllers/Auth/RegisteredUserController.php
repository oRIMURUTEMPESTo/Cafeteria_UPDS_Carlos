<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */

    public function store(RegisteredUserRequest $request): RedirectResponse
    {
    $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class, 'regex:/@upds\.edu\.bo$/'],
        'student_code' => ['required', 'string', 'max:20', 'unique:users'],
        'carrera' => ['required', 'string', 'max:100'], // NUEVO CAMPO
        'password' => ['required', 'confirmed', Rules\Password::defaults()],
    ], [
        'email.regex' => 'El correo debe ser institucional @upds.edu.bo',
        'carrera.required' => 'La carrera es obligatoria',
    ]);

    $user = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'student_code' => $request->student_code,
        'carrera' => $request->carrera, // NUEVO CAMPO
        'password' => Hash::make($request->password),
    ]);

    event(new Registered($user));
    Auth::login($user);

    return redirect(route('dashboard', absolute: false));
    }
}