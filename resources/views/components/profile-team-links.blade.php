<div class="mt-3 flex flex-wrap gap-2">
    @if(app(App\Support\ModuleManager::class)->enabled('people') && auth()->user()->can('people.clock') && auth()->user()->employee)
        <a href="{{ route('people.clock') }}" class="rounded-xl bg-orange-700 px-4 py-2 font-semibold text-white">Ir a mi fichaje</a>
    @endif
    @if(app(App\Support\ModuleManager::class)->enabled('calendar'))
        <a href="{{ route('team.calendar') }}" class="rounded-xl border border-stone-300 px-4 py-2 font-semibold">Calendario de equipo</a>
    @endif
</div>
