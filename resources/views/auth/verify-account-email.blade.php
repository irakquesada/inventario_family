@extends('layouts.app', ['title' => 'Verificar correo'])

@section('slot')
    <section class="mx-auto max-w-lg rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
        <h1 class="text-2xl font-black">{{ $state === 'verified' ? 'Correo verificado' : 'Verificar correo' }}</h1>
        @if($state === 'confirm')
            <p class="mt-3 break-all text-stone-600">Confirma que <strong>{{ auth()->user()->email }}</strong> es la dirección de tu cuenta.</p>
            <form method="POST" action="{{ request()->fullUrl() }}" class="mt-5">
                @csrf
                <button class="rounded-xl bg-orange-700 px-5 py-3 font-bold text-white">Confirmar mi correo</button>
            </form>
        @elseif($state === 'verified')
            <p class="mt-3 text-stone-600">Tu dirección de correo está confirmada.</p>
        @elseif($state === 'wrong_account')
            <p class="mt-3 text-stone-600">Este enlace corresponde a otra cuenta. Cierra sesión, vuelve a abrir el enlace e inicia sesión con la cuenta a la que se envió.</p>
        @else
            <p class="mt-3 text-stone-600">El enlace ha caducado o ya no es válido. Pide a un administrador que te envíe uno nuevo.</p>
        @endif
        <a href="{{ route('dashboard') }}" class="mt-5 inline-block font-semibold underline">Volver al panel</a>
    </section>
@endsection
