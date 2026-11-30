@props(['selected', 'matches', 'search', 'label'])
<div class="space-y-2">
    <label class="block font-semibold">{{ $label }}
        <input type="search" wire:model.live.debounce.300ms="memberSearch" autocomplete="off" maxlength="100" placeholder="Busca por nombre" class="mt-1 block w-full rounded-xl border border-stone-300 bg-transparent p-3">
    </label>
    @if(trim($search) !== '')
        <ul class="max-h-56 divide-y divide-stone-300 overflow-y-auto rounded-xl border border-stone-300">
            @forelse($matches as $person)
                <li wire:key="match-{{ $person->id }}"><button type="button" wire:click="addMember({{ $person->id }})" class="flex w-full items-center gap-2 p-2 text-left hover:bg-stone-100"><x-user-avatar :user="$person" class="size-8 text-xs" /> {{ $person->name }} <span class="ml-auto">Añadir</span></button></li>
            @empty
                <li class="p-3 text-sm">No hay coincidencias disponibles.</li>
            @endforelse
        </ul>
    @endif
    <div class="flex flex-wrap gap-2">
        @foreach($selected as $person)
            <button type="button" wire:key="member-{{ $person->id }}" wire:click="removeMember({{ $person->id }})" aria-label="Quitar a {{ $person->name }}" class="inline-flex items-center gap-2 rounded-full bg-stone-100 py-1 pl-1 pr-3 text-sm"><x-user-avatar :user="$person" class="size-7 text-xs" /> {{ $person->name }} <span aria-hidden="true">×</span></button>
        @endforeach
    </div>
</div>
