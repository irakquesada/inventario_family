@props(['user'])
@if($user)
    <a href="{{ route('profile.show', $user) }}" class="inline-flex items-center gap-2 rounded-full text-sm font-semibold hover:underline">
        <x-user-avatar :user="$user" class="size-8 text-xs" />
        {{ $user->name }}
    </a>
@endif
