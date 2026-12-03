<x-mail::message>
# Verifica tu correo

Hola, {{ $name }}:

Desde la administración de **{{ config('brand.name') }}** te han enviado un enlace para confirmar que este correo pertenece a tu cuenta.

<x-mail::button :url="$url" color="primary">
Verificar mi correo
</x-mail::button>

Inicia sesión con tu propia cuenta y confirma la dirección. El enlace caduca en una hora.

Si este correo no iba dirigido a ti, puedes ignorarlo.

Gracias,

{{ config('brand.name') }}

<x-slot:subcopy>
Si el botón no funciona, copia y pega este enlace en tu navegador: [{{ $url }}]({{ $url }})
</x-slot:subcopy>
</x-mail::message>
