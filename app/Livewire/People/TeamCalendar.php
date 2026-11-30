<?php

namespace App\Livewire\People;

use App\Models\AbsenceRequest;
use App\Models\TeamEvent;
use App\Models\User;
use App\Models\WorkTeam;
use App\Notifications\TeamEventNotification;
use App\Support\ModuleManager;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TeamCalendar extends Component
{
    #[Locked]
    public string $period = 'month';

    #[Locked]
    public string $date;

    #[Locked]
    public ?string $day = null;

    #[Locked]
    public ?string $form = null;

    #[Locked]
    public ?int $editingId = null;

    public string $title = '';

    public string $purpose = '';

    public string $location = '';

    public string $start = '';

    public string $duration = '60';

    public string $memberSearch = '';

    #[Locked]
    public array $memberIds = [];

    public string $teamFilter = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->is_active && app(ModuleManager::class)->enabled('calendar'), 404);
    }

    public function mount(): void
    {
        $this->date = today()->toDateString();
        $requestedDate = request()->query('fecha');
        if (is_string($requestedDate) && validator(['date' => $requestedDate], ['date' => 'date_format:Y-m-d'])->passes()) {
            $this->date = $requestedDate;
            $this->day = $requestedDate;
        }
    }

    public function changePeriod(string $period): void
    {
        abort_unless(in_array($period, ['week', 'month', 'year'], true), 422);
        $this->period = $period;
        $this->day = null;
    }

    public function move(int $direction): void
    {
        $step = $direction < 0 ? -1 : 1;
        $date = CarbonImmutable::parse($this->date);
        $this->date = (match ($this->period) {
            'week' => $date->addWeeks($step),
            'year' => $date->addYearsNoOverflow($step),
            default => $date->addMonthsNoOverflow($step),
        })->toDateString();
        $this->day = null;
    }

    public function goToday(): void
    {
        $this->date = today()->toDateString();
        $this->day = null;
    }

    public function openMonth(int $month): void
    {
        abort_unless($month >= 1 && $month <= 12, 422);
        $this->date = CarbonImmutable::parse($this->date)->startOfYear()->month($month)->toDateString();
        $this->changePeriod('month');
    }

    public function selectDay(string $date): void
    {
        validator(['day' => $date], ['day' => 'required|date_format:Y-m-d'])->validate();
        [$from, $to] = $this->range();
        abort_unless($date >= $from->toDateString() && $date < $to->toDateString(), 422);
        $this->day = $this->day === $date ? null : $date;
    }

    public function openEvent(?int $id = null): void
    {
        $this->closeForm();
        if ($id !== null) {
            $event = $this->ownedEvent($id);
            $this->editingId = $event->id;
            $this->title = $event->title;
            $this->purpose = $event->purpose;
            $this->location = $event->location ?? '';
            $this->start = $event->starts_at->format('Y-m-d\TH:i');
            $this->duration = (string) (int) $event->starts_at->diffInMinutes($event->ends_at);
            $this->memberIds = $event->guests()->pluck('users.id')->all();
        } else {
            $this->start = CarbonImmutable::parse($this->day ?? $this->date)->setTime(9, 0)->format('Y-m-d\TH:i');
        }
        $this->form = 'event';
    }

    public function manageTeam(?int $id = null): void
    {
        $this->authorizeTeams();
        $this->closeForm();
        if ($id !== null) {
            $team = WorkTeam::query()->findOrFail($id);
            $this->editingId = $team->id;
            $this->title = $team->name;
            $this->memberIds = $team->members()->pluck('users.id')->all();
        }
        $this->form = 'team';
    }

    public function closeForm(): void
    {
        $this->reset(['form', 'editingId', 'title', 'purpose', 'location', 'start', 'duration', 'memberSearch', 'memberIds']);
        $this->resetValidation();
    }

    public function addMember(int $id): void
    {
        abort_unless($this->form !== null, 422);
        if ($this->form === 'team') {
            $this->authorizeTeams();
        }
        User::query()->where('is_active', true)
            ->when($this->form === 'event', fn ($query) => $query->whereKeyNot(auth()->id()))->findOrFail($id);

        if (! in_array($id, array_map('intval', $this->memberIds), true)) {
            $this->memberIds[] = $id;
        }
        $this->memberSearch = '';
    }

    public function removeMember(int $id): void
    {
        $this->memberIds = array_values(array_filter($this->memberIds, fn ($member) => (int) $member !== $id));
    }

    public function saveEvent(): void
    {
        abort_unless($this->form === 'event', 422);
        $data = $this->validate([
            'title' => 'required|string|max:160',
            'purpose' => 'required|string|max:2500',
            'location' => 'nullable|string|max:200',
            'start' => 'required|date_format:Y-m-d\TH:i',
            'duration' => 'required|integer|min:5|max:10080',
            'memberIds' => 'array',
            'memberIds.*' => ['integer', 'distinct', 'exists:users,id', Rule::notIn([auth()->id()])],
        ]);
        $start = CarbonImmutable::parse($data['start']);
        DB::transaction(function () use ($data, $start) {
            $event = $this->editingId ? $this->ownedEvent($this->editingId, true) : new TeamEvent;
            $created = ! $event->exists;
            $event->user_id = auth()->id();
            $event->fill([
                'title' => $data['title'], 'purpose' => $data['purpose'], 'location' => $data['location'] ?: null,
                'starts_at' => $start, 'ends_at' => $start->addRealMinutes((int) $data['duration']),
            ]);
            $updated = $event->isDirty();
            $event->save();
            $changes = $event->guests()->sync($data['memberIds']);
            $this->notifyMembers($event, $changes['attached'], 'Invitación a un evento');
            $this->notifyMembers($event, $changes['detached'], 'Invitación retirada');
            if (! $created && $updated) {
                $this->notifyMembers($event, array_diff($data['memberIds'], $changes['attached']), 'Evento actualizado');
            }
        });
        $this->date = $start->toDateString();
        $this->day = null;
        $this->closeForm();
        session()->flash('status', 'Evento guardado en el calendario.');
    }

    public function cancelEvent(int $id): void
    {
        DB::transaction(function () use ($id) {
            $event = $this->ownedEvent($id, true);
            $this->notifyMembers($event, $event->guests()->pluck('users.id')->all(), 'Evento cancelado');
            $event->delete();
        });
        $this->closeForm();
        session()->flash('status', 'Evento cancelado.');
    }

    public function saveTeam(): void
    {
        $this->authorizeTeams();
        abort_unless($this->form === 'team', 422);
        $name = Rule::unique('work_teams', 'name');
        if ($this->editingId !== null) {
            $name->ignore($this->editingId);
        }
        $data = $this->validate([
            'title' => ['required', 'string', 'max:120', $name],
            'memberIds' => 'array',
            'memberIds.*' => ['integer', 'distinct', 'exists:users,id'],
        ]);
        DB::transaction(function () use ($data) {
            $team = $this->editingId ? WorkTeam::query()->lockForUpdate()->findOrFail($this->editingId) : new WorkTeam;
            $team->fill(['name' => $data['title']])->save();
            $team->members()->sync($data['memberIds']);
        });
        $this->closeForm();
        session()->flash('status', 'Equipo guardado.');
    }

    public function deleteTeam(int $id): void
    {
        $this->authorizeTeams();
        WorkTeam::query()->findOrFail($id)->delete();
        $this->closeForm();
        session()->flash('status', 'Equipo eliminado.');
    }

    private function authorizeTeams(): void
    {
        abort_unless(auth()->user()->can('people.manage'), 403);
    }

    private function ownedEvent(int $id, bool $lock = false): TeamEvent
    {
        return TeamEvent::query()->where('user_id', auth()->id())
            ->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
    }

    private function notifyMembers(TeamEvent $event, array $ids, string $message): void
    {
        User::query()->whereKey($ids)->where('is_active', true)->chunkById(100, function ($users) use ($event, $message) {
            Notification::send($users, new TeamEventNotification($event, $message));
        });
    }

    private function range(): array
    {
        $date = CarbonImmutable::parse($this->date);

        return match ($this->period) {
            'week' => [$date->startOfWeek(), $date->startOfWeek()->addWeek()],
            'year' => [$date->startOfYear(), $date->startOfYear()->addYear()],
            default => [$date->startOfMonth(), $date->startOfMonth()->addMonth()],
        };
    }

    public function render()
    {
        [$from, $to] = $this->range();
        $userId = auth()->id();
        $teams = WorkTeam::query()->whereHas('members', fn (Builder $query) => $query->whereKey($userId))->orderBy('name')->get();
        $selectedTeam = $teams->first(fn (WorkTeam $team) => (string) $team->id === $this->teamFilter);
        $visibleMembers = DB::table('work_team_user')->select('user_id')
            ->whereIn('work_team_id', $selectedTeam ? [$selectedTeam->id] : $teams->modelKeys());
        $entries = TeamEvent::query()->with(['organizer:id,name', 'guests:id,name,avatar_path,is_active'])
            ->where(fn (Builder $query) => $query->where('user_id', $userId)->orWhereHas('guests', fn (Builder $guest) => $guest->whereKey($userId)))
            ->where('starts_at', '<', $to)->where('ends_at', '>', $from)->get()
            ->map(fn (TeamEvent $event) => ['title' => $event->title, 'start' => $event->starts_at, 'end' => $event->ends_at, 'event' => $event]);

        if (app(ModuleManager::class)->enabled('people')) {
            $vacations = AbsenceRequest::query()->select(['id', 'employee_id', 'starts_on', 'ends_on'])
                ->with('employee:id,name')
                ->where('status', 'approved')->whereHas('type', fn (Builder $query) => $query->where('code', 'VACACIONES'))
                ->whereHas('employee', fn (Builder $query) => $query->where('is_active', true)
                    ->where(fn (Builder $employee) => $employee->where('user_id', $userId)
                        ->orWhereIn('user_id', $visibleMembers)))
                ->whereDate('starts_on', '<', $to->toDateString())->whereDate('ends_on', '>=', $from->toDateString())->get();
            foreach ($vacations as $vacation) {
                $entries->push([
                    'title' => $vacation->employee->name,
                    'start' => $vacation->starts_on->toImmutable(),
                    'end' => $vacation->ends_on->toImmutable()->addDay(), 'event' => null,
                ]);
            }
        }
        $entries = $entries->sortBy('start')->values();
        $days = [];
        if ($this->period !== 'year') {
            for ($day = $from; $day->lt($to); $day = $day->addDay()) {
                $days[] = ['date' => $day, 'entries' => $entries->filter(fn ($entry) => $entry['start']->lt($day->addDay()) && $entry['end']->gt($day))];
            }
        }
        $agenda = $this->day === null ? $entries : collect($days)->first(fn ($day) => $day['date']->toDateString() === $this->day)['entries'] ?? $entries;
        $term = mb_substr(trim($this->memberSearch), 0, 100);
        $selected = $this->form ? User::query()->whereKey($this->memberIds)->orderBy('name')->get(['id', 'name', 'avatar_path']) : collect();
        $matches = $this->form && $term !== '' ? User::query()->where('is_active', true)
            ->when($this->form === 'event', fn ($query) => $query->whereKeyNot($userId))
            ->whereNotIn('id', $this->memberIds)->where('name', 'like', '%'.$term.'%')
            ->orderBy('name')->limit(12)->get(['id', 'name', 'avatar_path']) : collect();

        return view('livewire.people.team-calendar', [
            'from' => $from, 'to' => $to, 'days' => $days, 'entries' => $entries, 'agenda' => $agenda,
            'teams' => $teams, 'selected' => $selected, 'matches' => $matches,
            'managedTeams' => auth()->user()->can('people.manage') ? WorkTeam::query()->withCount('members')->orderBy('name')->get() : collect(),
        ])->layout('layouts.app', ['title' => 'Calendario de equipo']);
    }
}
