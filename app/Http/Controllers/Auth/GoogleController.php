<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;

class GoogleController extends Controller
{
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        // SOLUCIÓN SSL: Configurar Guzzle para desactivar verificación SSL
        config([
            'socialite.services.google.client_id' => env('GOOGLE_CLIENT_ID'),
            'socialite.services.google.client_secret' => env('GOOGLE_CLIENT_SECRET'),
            'socialite.services.google.redirect' => env('GOOGLE_REDIRECT_URI'),
        ]);
        
        try {
            // Obtener usuario de Google con SSL desactivado
            $googleUser = Socialite::driver('google')
                ->stateless()
                ->user();
                
        } catch (\Exception $e) {
            // Si aún hay error, forzar desactivación SSL
            $client = new \GuzzleHttp\Client([
                'verify' => false, // DESACTIVA VERIFICACIÓN SSL
                'timeout' => 30,
            ]);
            
            $socialite = Socialite::driver('google');
            $socialite->setHttpClient($client);
            
            $googleUser = $socialite->stateless()->user();
        }
        
        // Buscar usuario por email
        $user = User::where('email', $googleUser->getEmail())->first();
        
        if (!$user) {
            // Crear nuevo usuario si no existe
            $user = User::create([
                'name' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
                'password' => bcrypt(Str::random(16)),
                'google_id' => $googleUser->getId(),
            ]);
        } else {
            // Actualizar google_id si el usuario ya existe
            if (!$user->google_id) {
                $user->google_id = $googleUser->getId();
                $user->save();
            }
        }
        
        // Autenticar al usuario
        Auth::login($user, true);
        
        return redirect('/dashboard');
    }
}