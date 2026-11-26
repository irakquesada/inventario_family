<?php

namespace App\Livewire;

use App\Models\Recipe;
use App\Models\User;
use App\Support\FormattedText;
use App\Support\ModuleManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Recipes extends Component
{
    use WithPagination;

    public string $scope = 'shared';

    public string $search = '';

    public bool $editing = false;

    #[Locked]
    public ?int $recipeId = null;

    #[Locked]
    public int $editorVersion = 0;

    public string $title = '';

    public string $servings = '4';

    public string $minutes = '30';

    public string $ingredients = '';

    public string $instructions = '';

    public bool $shared = false;

    public array $contributors = [];

    public string $contributorSearch = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->is_active && app(ModuleManager::class)->enabled('recipes'), 404);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedScope(): void
    {
        $this->resetPage();
    }

    public function edit(?int $id = null): void
    {
        $this->resetValidation();
        $this->reset(['recipeId', 'title', 'servings', 'minutes', 'ingredients', 'instructions', 'shared', 'contributors', 'contributorSearch']);
        if ($id !== null) {
            $recipe = $this->mine()->findOrFail($id);
            $this->fill($recipe->only(['title', 'ingredients', 'instructions']));
            $this->servings = (string) $recipe->servings;
            $this->minutes = (string) $recipe->minutes;
            $this->shared = (bool) $recipe->shared;
            $this->contributors = $recipe->collaborators()->pluck('users.id')->map(fn ($id) => (string) $id)->all();
            $this->recipeId = $recipe->id;
        }
        $this->editing = true;
        $this->editorVersion++;
    }

    public function save(): void
    {
        $data = $this->validate([
            'title' => 'required|string|max:160', 'servings' => 'required|integer|min:1|max:10000',
            'minutes' => 'required|integer|min:1|max:60000', 'ingredients' => 'required|string|max:12000',
            'instructions' => 'required|string|max:20000', 'shared' => 'boolean',
            'contributors' => 'array|max:30', 'contributors.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('is_active', true), Rule::notIn([auth()->id()])],
        ]);
        foreach (['ingredients', 'instructions'] as $field) {
            $data[$field] = FormattedText::clean($data[$field], $field);
        }
        $contributors = $data['contributors'];
        unset($data['contributors']);
        DB::transaction(function () use ($data, $contributors) {
            $recipe = $this->recipeId ? $this->mine()->findOrFail($this->recipeId) : new Recipe;
            $recipe->fill($data);
            $recipe->user_id = auth()->id();
            $recipe->save();
            $recipe->collaborators()->sync($contributors);
        });
        $this->editing = false;
        $this->scope = 'mine';
        $this->resetPage();
        session()->flash('status', 'Receta guardada.');
    }

    public function remove(int $id): void
    {
        $this->mine()->findOrFail($id)->delete();
        $this->editing = false;
        $this->resetPage();
    }

    public function addContributor(int $id): void
    {
        if (! $this->editing || count($this->contributors) >= 30 || in_array((string) $id, array_map('strval', $this->contributors), true)) {
            return;
        }

        User::query()->where('is_active', true)->whereKeyNot(auth()->id())->findOrFail($id);
        $this->contributors[] = (string) $id;
        $this->contributorSearch = '';
    }

    public function removeContributor(int $id): void
    {
        $this->contributors = array_values(array_filter($this->contributors, fn ($value) => (string) $value !== (string) $id));
    }

    private function mine()
    {
        return Recipe::query()->where('user_id', auth()->id());
    }

    public function render()
    {
        $query = $this->scope === 'mine' ? $this->mine() : Recipe::query()->where('shared', true);

        return view('livewire.recipes', [
            'recipes' => $query->with(['author', 'collaborators'])->when($this->search, fn ($q) => $q->where('title', 'like', '%'.mb_substr($this->search, 0, 160).'%'))->latest('id')->paginate(9),
            'selectedColleagues' => $this->editing ? User::query()->whereKey($this->contributors)->orderBy('name')->get(['id', 'name', 'avatar_path']) : collect(),
            'colleagues' => $this->editing && trim($this->contributorSearch) !== '' ? User::query()
                ->where('is_active', true)->whereKeyNot(auth()->id())->whereNotIn('id', $this->contributors)
                ->where('name', 'like', '%'.mb_substr(trim($this->contributorSearch), 0, 100).'%')
                ->orderBy('name')->limit(10)->get(['id', 'name', 'avatar_path']) : collect(),
        ])->layout('layouts.app', ['title' => 'Recetario']);
    }
}
