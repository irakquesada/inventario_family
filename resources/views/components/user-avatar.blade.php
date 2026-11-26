@props(['user', 'preview' => null, 'name' => null])
@php
    $label = $name ?? $user->name;
    $words = preg_split('/\s+/u', trim($label), -1, PREG_SPLIT_NO_EMPTY);
    $first = $words[0] ?? '?';
    $last = count($words) > 1 ? end($words) : '';
    $initials = mb_strtoupper(mb_substr($first, 0, 1).mb_substr($last, 0, 1));
    $photo = $preview ?? ($user->avatar_path ? asset('storage/'.$user->avatar_path) : null);
@endphp
<span aria-hidden="true" {{ $attributes->class('relative inline-grid shrink-0 place-items-center overflow-hidden rounded-full bg-orange-700 font-bold text-white') }}>
    {{ $initials }}
    @if($photo)
        <img src="{{ $photo }}" alt="" onerror="this.style.display = 'none'" onload="this.style.display = ''" class="absolute inset-0 size-full object-cover object-center">
    @endif
</span>
