<section class="space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black">Calendario de equipo</h1>
            <p class="mt-1 text-stone-600">Tus eventos y las vacaciones aprobadas de tus equipos.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if(app(App\Support\ModuleManager::class)->enabled('people') && auth()->user()->can('people.clock') && auth()->user()->employee)
                <a href="{{ route('people.absences.mine') }}" class="rounded-xl border border-stone-300 px-4 py-2 font-semibold">Mis ausencias</a>
            @endif
            <button type="button" wire:click="openEvent" class="rounded-xl bg-orange-700 px-4 py-2 font-bold text-white">Nuevo evento</button>
        </div>
    </header>
    @if(session('status'))<p role="status" class="rounded-xl bg-emerald-100 p-3 text-emerald-900">{{ session('status') }}</p>@endif

    @can('people.manage')
        <details class="rounded-2xl border border-stone-300 bg-white p-4">
            <summary class="cursor-pointer font-bold">Administrar equipos de trabajo</summary>
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" wire:click="manageTeam" class="rounded-lg bg-orange-700 px-3 py-2 font-bold text-white">Nuevo equipo</button>
                @foreach($managedTeams as $team)
                    <button type="button" wire:key="manage-team-{{ $team->id }}" wire:click="manageTeam({{ $team->id }})" class="rounded-lg border border-stone-300 px-3 py-2">{{ $team->name }} · {{ $team->members_count }}</button>
                @endforeach
            </div>
        </details>
    @endcan

    @if($form)
        <form wire:submit="{{ $form === 'event' ? 'saveEvent' : 'saveTeam' }}" wire:key="calendar-form-{{ $form }}-{{ $editingId }}" x-data x-init="$nextTick(() => $el.scrollIntoView({block: 'nearest'}))" class="space-y-4 rounded-2xl border border-stone-300 bg-white p-5">
            <h2 class="text-xl font-black">{{ $form === 'event' ? ($editingId ? 'Editar evento' : 'Nuevo evento') : ($editingId ? 'Editar equipo' : 'Nuevo equipo') }}</h2>
            <label class="block font-semibold">{{ $form === 'event' ? 'Título' : 'Nombre del equipo' }}
                <input required wire:model="title" maxlength="{{ $form === 'event' ? 160 : 120 }}" class="mt-1 block w-full rounded-xl border border-stone-300 bg-transparent p-3">
            </label>
            @if($form === 'event')
                <label class="block font-semibold">Motivo o agenda
                    <textarea required wire:model="purpose" rows="3" maxlength="2500" class="mt-1 block w-full rounded-xl border border-stone-300 bg-transparent p-3"></textarea>
                </label>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block min-w-0 font-semibold">Fecha y hora de inicio
                        <input required wire:model="start" type="datetime-local" class="mt-1 block w-full rounded-xl border border-stone-300 bg-transparent p-3">
                    </label>
                    <label class="block font-semibold">Duración en minutos
                        <input required wire:model="duration" type="number" min="5" max="10080" class="mt-1 block w-full rounded-xl border border-stone-300 bg-transparent p-3">
                    </label>
                </div>
                <label class="block font-semibold">Lugar o enlace de la reunión
                    <input wire:model="location" maxlength="200" class="mt-1 block w-full rounded-xl border border-stone-300 bg-transparent p-3">
                </label>
            @endif
            <x-team-member-picker :selected="$selected" :matches="$matches" :search="$memberSearch" :label="$form === 'event' ? 'Invitados (opcional)' : 'Integrantes'" />
            @if($errors->any())<ul role="alert" class="text-sm text-red-700 dark:text-red-300">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
            <div class="flex flex-wrap gap-2">
                <button class="rounded-xl bg-orange-700 px-4 py-2 font-bold text-white" wire:loading.attr="disabled">Guardar {{ $form === 'event' ? 'evento' : 'equipo' }}</button>
                <button type="button" wire:click="closeForm" class="rounded-xl border border-stone-300 px-4 py-2">Cerrar</button>
                @if($form === 'team' && $editingId)
                    <button type="button" wire:click="deleteTeam({{ $editingId }})" wire:confirm="¿Eliminar este equipo? Las vacaciones y eventos se conservarán." class="px-3 py-2 text-red-700 dark:text-red-300">Eliminar equipo</button>
                @endif
            </div>
        </form>
    @endif

    <div class="space-y-4 rounded-2xl border border-stone-300 bg-white p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @foreach(['week' => 'Semana', 'month' => 'Mes', 'year' => 'Año'] as $value => $label)
                    <button wire:click="changePeriod('{{ $value }}')" aria-pressed="{{ $period === $value ? 'true' : 'false' }}" class="rounded-full border border-stone-300 px-3 py-2 text-sm font-bold {{ $period === $value ? 'bg-orange-800 text-white' : '' }}">{{ $label }}</button>
                @endforeach
            </div>
            @if($teams->isNotEmpty())
                <label class="flex w-full flex-wrap items-center gap-2 text-sm font-semibold sm:w-auto">Vacaciones de
                    <select wire:model.live="teamFilter" class="max-w-full rounded-xl border border-stone-300 bg-transparent p-2">
                        <option value="">Todos mis equipos</option>
                        @foreach($teams as $team)<option value="{{ $team->id }}">{{ $team->name }}</option>@endforeach
                    </select>
                </label>
            @endif
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-black capitalize">{{ match($period) {
                'week' => $from->format('d/m/Y').' – '.$to->subDay()->format('d/m/Y'),
                'year' => $from->format('Y'),
                default => $from->locale('es')->translatedFormat('F Y'),
            } }}</h2>
            <div class="flex gap-2">
                <button wire:click="move(-1)" aria-label="Periodo anterior" class="rounded-lg border border-stone-300 px-3 py-2">‹</button>
                <button wire:click="goToday" class="rounded-lg border border-stone-300 px-3 py-2">Hoy</button>
                <button wire:click="move(1)" aria-label="Periodo siguiente" class="rounded-lg border border-stone-300 px-3 py-2">›</button>
            </div>
        </div>
        <div class="flex flex-wrap gap-2 text-xs font-bold">
            <span class="rounded-full bg-blue-100 px-2 py-1 text-blue-900">Eventos</span>
            <span class="rounded-full bg-emerald-100 px-2 py-1 text-emerald-900">Vacaciones aprobadas</span>
        </div>
        @if($period === 'year')
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
                @for($month = 1; $month <= 12; $month++)
                    @php
                        $monthStart = $from->month($month);
                        $monthEntries = $entries->filter(fn ($entry) => $entry['start']->lt($monthStart->addMonth()) && $entry['end']->gt($monthStart));
                        $eventCount = $monthEntries->whereNotNull('event')->count();
                    @endphp
                    <button wire:click="openMonth({{ $month }})" class="rounded-xl border border-stone-300 p-3 text-left hover:bg-stone-100">
                        <span class="block font-bold capitalize">{{ $monthStart->locale('es')->translatedFormat('F') }}</span>
                        <span class="mt-1 block text-xs">{{ $eventCount }} eventos · {{ $monthEntries->count() - $eventCount }} vacaciones</span>
                    </button>
                @endfor
            </div>
        @else
            <div class="grid grid-cols-7 gap-1">
                @foreach(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $weekday)<span class="text-center text-xs font-semibold">{{ $weekday }}</span>@endforeach
                @for($blank = 1; $blank < $from->dayOfWeekIso; $blank++)<span aria-hidden="true"></span>@endfor
                @foreach($days as $cell)
                    @php($cellDate = $cell['date']->toDateString())
                    @php($eventCount = $cell['entries']->whereNotNull('event')->count())
                    <button wire:key="calendar-day-{{ $cellDate }}" wire:click="selectDay('{{ $cellDate }}')" aria-label="{{ $cell['date']->format('d/m/Y') }}" aria-pressed="{{ $day === $cellDate ? 'true' : 'false' }}" class="flex min-h-14 min-w-0 flex-col items-center rounded-lg border p-1 text-sm hover:bg-stone-100 sm:min-h-20 sm:items-start sm:p-2 {{ $day === $cellDate ? 'border-orange-600 ring-2 ring-orange-600' : 'border-stone-300' }}">
                        <span class="{{ $cell['date']->isToday() ? 'rounded-full bg-orange-700 px-1 text-white font-bold' : '' }}">{{ $cell['date']->day }}</span>
                        <span class="mt-1 flex flex-wrap justify-center gap-0.5">
                            @if($eventCount)<span title="Eventos" class="rounded bg-blue-100 px-1 text-xs text-blue-900">{{ $eventCount }}<span class="sr-only"> eventos</span></span>@endif
                            @if($cell['entries']->count() > $eventCount)<span title="Vacaciones" class="rounded bg-emerald-100 px-1 text-xs text-emerald-900">{{ $cell['entries']->count() - $eventCount }}<span class="sr-only"> vacaciones</span></span>@endif
                        </span>
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    @if($period !== 'year')
        <div class="space-y-2">
            <h2 class="text-xl font-black">{{ $day ? 'Agenda del '.\Carbon\CarbonImmutable::parse($day)->format('d/m/Y') : 'Agenda del periodo' }}</h2>
            @forelse($agenda as $entry)
                @php($event = $entry['event'])
                <article class="rounded-xl border border-stone-300 bg-white p-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full px-2 py-1 text-xs font-bold {{ $event ? 'bg-blue-100 text-blue-900' : 'bg-emerald-100 text-emerald-900' }}">{{ $event ? 'Evento' : 'Vacaciones' }}</span>
                        <h3 class="break-words font-bold">{{ $entry['title'] }}</h3>
                    </div>
                    <p class="mt-1 text-sm">{{ $event ? $entry['start']->format('d/m/Y H:i').' – '.$entry['end']->format('d/m/Y H:i') : $entry['start']->format('d/m/Y').' – '.$entry['end']->subDay()->format('d/m/Y') }}</p>
                    @if($event)
                        <details class="mt-2">
                            <summary class="cursor-pointer text-sm font-semibold">Detalles de la reunión</summary>
                            <p class="mt-2 whitespace-pre-wrap break-words">{{ $event->purpose }}</p>
                            @if($event->location)<p class="mt-1 break-words">Lugar o enlace: {{ $event->location }}</p>@endif
                            <p class="mt-2 text-sm">Organiza {{ $event->organizer->name }} · {{ $event->guests->count() }} invitados</p>
                            <div class="mt-2 flex flex-wrap gap-3">
                                @foreach($event->guests as $guest)
                                    @if($guest->is_active)<x-colleague :user="$guest" />@else<span class="text-sm">{{ $guest->name }}</span>@endif
                                @endforeach
                            </div>
                            @if($event->user_id === auth()->id())
                                <div class="mt-3 flex flex-wrap gap-3 text-sm font-bold">
                                    <button wire:click="openEvent({{ $event->id }})">Editar evento</button>
                                    <button wire:click="cancelEvent({{ $event->id }})" wire:confirm="¿Cancelar el evento y avisar a los invitados?" class="text-red-700 dark:text-red-300">Cancelar evento</button>
                                </div>
                            @endif
                        </details>
                    @endif
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-stone-300 p-5 text-stone-600">No hay eventos ni vacaciones aprobadas en estas fechas.</p>
            @endforelse
        </div>
    @endif
</section>
