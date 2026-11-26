<section class="space-y-6">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div><h1 class="text-3xl font-black">Recetario</h1><p class="mt-2 text-stone-600 dark:text-stone-300">Consulta las recetas del equipo y guarda las tuyas.</p></div>
        <button wire:click="edit" class="rounded-xl bg-orange-700 px-5 py-3 font-bold text-white">Nueva receta</button>
    </header>
    @if(session('status'))<p role="status" class="rounded-xl bg-emerald-100 p-3 text-emerald-900">{{ session('status') }}</p>@endif
    @if($editing)
        <form wire:submit="save" wire:key="recipe-editor-{{ $editorVersion }}" class="space-y-4 rounded-2xl border border-stone-300 bg-white p-5 dark:border-stone-700 dark:bg-stone-900">
            <h2 class="text-xl font-bold">{{ $recipeId ? 'Editar receta' : 'Nueva receta' }}</h2>
            <div class="grid gap-3 sm:grid-cols-4">
                <label class="sm:col-span-2">Nombre<input wire:model="title" maxlength="160" class="mt-1 w-full rounded-xl border border-stone-300 bg-transparent p-2"></label>
                <label>Raciones<input wire:model="servings" type="number" min="1" class="mt-1 w-full rounded-xl border border-stone-300 bg-transparent p-2"></label>
                <label>Tiempo (minutos)<input wire:model="minutes" type="number" min="1" class="mt-1 w-full rounded-xl border border-stone-300 bg-transparent p-2"></label>
            </div>
            <x-rich-editor field="ingredients" label="Ingredientes" :value="$ingredients" />
            <x-rich-editor field="instructions" label="Preparación" :value="$instructions" />
            <label class="block">Colaboradores
                <select wire:model="contributors" multiple size="4" class="mt-1 block w-full rounded-xl border border-stone-300 bg-transparent p-2">
                    @foreach($colleagues as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach
                </select>
            </label>
            <label class="flex items-center gap-2"><input type="checkbox" wire:model="shared"> Añadir al recetario general</label>
            @if($errors->any())<ul class="text-sm text-red-600 dark:text-red-300">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
            <div class="flex flex-wrap gap-3"><button class="rounded-xl bg-orange-700 px-5 py-2 font-bold text-white" wire:loading.attr="disabled">Guardar receta</button><button type="button" wire:click="$set('editing', false)" class="rounded-xl border border-stone-300 px-5 py-2">Cancelar</button></div>
        </form>
    @endif
    <div class="flex flex-wrap items-center gap-3">
        @foreach(['shared' => 'Recetario general', 'mine' => 'Mis recetas'] as $key => $label)
            <button wire:click="$set('scope', '{{ $key }}')" aria-pressed="{{ $scope === $key ? 'true' : 'false' }}" class="rounded-full border border-stone-300 px-4 py-2 font-semibold {{ $scope === $key ? 'bg-orange-800 text-white' : '' }}">{{ $label }}</button>
        @endforeach
        <input type="search" wire:model.live.debounce.300ms="search" aria-label="Buscar recetas" placeholder="Buscar por nombre" class="min-w-0 flex-1 rounded-xl border border-stone-300 bg-transparent p-2">
    </div>
    <div class="grid items-start gap-4 lg:grid-cols-2">
        @forelse($recipes as $recipe)
            <article wire:key="recipe-{{ $recipe->id }}" class="rounded-2xl border border-stone-300 bg-white p-5 dark:border-stone-700 dark:bg-stone-900">
                <h2 class="break-words text-xl font-black">{{ $recipe->title }}</h2>
                <p class="my-2 text-sm">{{ $recipe->servings }} raciones · {{ $recipe->minutes }} min @if($scope === 'mine') · {{ $recipe->shared ? 'Compartida' : 'Privada' }} @endif</p>
                <x-colleague :user="$recipe->author" />
                @if($recipe->collaborators->isNotEmpty())
                    <div class="mt-2 flex flex-wrap items-center gap-2"><span class="text-sm">Con</span>@foreach($recipe->collaborators as $person)<x-colleague :user="$person" />@endforeach</div>
                @endif
                <details class="mt-4 border-t border-stone-300 pt-3">
                    <summary class="cursor-pointer font-bold">Ver receta</summary>
                    <h3 class="mt-4 font-bold">Ingredientes</h3><div class="formatted-content mt-2">{!! $recipe->ingredients !!}</div>
                    <h3 class="mt-4 font-bold">Preparación</h3><div class="formatted-content mt-2">{!! $recipe->instructions !!}</div>
                </details>
                @if($recipe->user_id === auth()->id())
                    <div class="mt-4 flex gap-4 text-sm font-semibold"><button wire:click="edit({{ $recipe->id }})" @click="window.scrollTo({top: 0, behavior: 'smooth'})">Editar</button><button wire:click="remove({{ $recipe->id }})" wire:confirm="¿Eliminar esta receta?" class="text-red-700 dark:text-red-300">Eliminar</button></div>
                @endif
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-stone-300 p-6">No hay recetas en esta vista.</p>
        @endforelse
    </div>
    {{ $recipes->links() }}
</section>
