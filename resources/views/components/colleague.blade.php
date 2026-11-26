@props(['user'])
@if($user)
    <a href="{{ route('profile.show', $user) }}" class="inline-flex items-center gap-2 rounded-full text-sm font-semibold hover:underline">
        @if($user->avatar_path)
            <img src="{{ asset('storage/'.$user->avatar_path) }}" alt="" loading="lazy" class="size-8 shrink-0 rounded-full object-cover">
        @else
            <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center rounded-full bg-orange-100 text-orange-900">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
        @endif
        {{ $user->name }}
    </a>
@endif
