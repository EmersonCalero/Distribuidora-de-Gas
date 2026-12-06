<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

new class extends Component
{
    public $email = '';
    public $password = '';

    public function ingresar()
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required',
        ], [
            'email.required' => 'El correo es obligatorio.',
            'email.email' => 'El correo no tiene un formato válido.',
            'password.required' => 'La contraseña es obligatoria.',
        ]);

        // Máximo 5 intentos fallidos por correo; luego hay que esperar 60 segundos
        $clave = 'login:' . strtolower($this->email);

        if (RateLimiter::tooManyAttempts($clave, 5)) {
            $this->addError('email', 'Demasiados intentos. Espera '
                . RateLimiter::availableIn($clave) . ' segundos.');
            return;
        }

        if (Auth::attempt(['email' => $this->email, 'password' => $this->password])) {
            RateLimiter::clear($clave);
            session()->regenerate();

            return redirect()->route(auth()->user()->can('gestionar-clientes') ? 'clientes.index' : 'stock.index');
        }

        RateLimiter::hit($clave, 60);
        $this->reset('password');
        $this->addError('email', 'Correo o contraseña incorrectos.');
    }
};
?>

<div class="mx-auto max-w-sm rounded-xl bg-white p-6 shadow">
    <h1 class="mb-4 text-xl font-bold">Iniciar sesión</h1>

    <form wire:submit="ingresar" class="space-y-4">
        <div>
            <label for="email" class="block text-sm font-medium">Correo</label>
            <input id="email" type="email" wire:model="email" placeholder="Correo"
                   class="w-full rounded border px-3 py-2">
            @error('email')
                <span class="text-sm text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium">Contraseña</label>
            <input id="password" type="password" wire:model="password" placeholder="Contraseña"
                   class="w-full rounded border px-3 py-2">
            @error('password')
                <span class="text-sm text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="w-full rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
            Ingresar
        </button>
    </form>
</div>
