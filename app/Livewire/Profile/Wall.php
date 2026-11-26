<?php

namespace App\Livewire\Profile;

use App\Models\ProfileComment;
use App\Models\ProfilePost;
use App\Models\ProfileReaction;
use App\Models\User;
use App\Support\FormattedText;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Wall extends Component
{
    use WithPagination;

    #[Locked]
    public int $profileId;

    public string $body = '';

    public array $comments = [];

    public ?int $thread = null;

    #[Locked]
    public ?int $reactionPostId = null;

    public string $colleagueSearch = '';

    #[Locked]
    public int $editorVersion = 0;

    public function boot(): void
    {
        abort_unless(auth()->user()?->is_active, 403);
    }

    public function mount(User $user): void
    {
        abort_unless($user->is_active, 404);
        $this->profileId = $user->id;
    }

    public function publish(): void
    {
        abort_unless($this->profileId === auth()->id(), 403);
        $this->validate(['body' => 'required|string|max:12000']);
        $post = new ProfilePost(['body' => FormattedText::clean($this->body, 'body')]);
        $post->user_id = auth()->id();
        $post->save();
        $this->reset('body');
        $this->editorVersion++;
        $this->resetPage();
    }

    public function removePost(int $id): void
    {
        abort_unless($this->profileId === auth()->id(), 403);
        $this->post($id)->delete();
        $this->closeReactions();
        $this->resetPage();
    }

    public function comment(int $id): void
    {
        $post = $this->post($id);
        $this->validate(["comments.$id" => 'required|string|max:1000']);
        $post->comments()->create(['user_id' => auth()->id(), 'body' => trim($this->comments[$id])]);
        unset($this->comments[$id]);
    }

    public function removeComment(int $postId, int $commentId): void
    {
        $comment = $this->post($postId)->comments()->findOrFail($commentId);
        abort_unless($comment->user_id === auth()->id() || $this->profileId === auth()->id(), 403);
        $comment->delete();
    }

    public function react(int $id, bool $liked): void
    {
        DB::transaction(function () use ($id, $liked) {
            $post = $this->post($id, true);
            $query = $post->reactions()->where('user_id', auth()->id());
            $previous = $query->first();
            if ($previous && (bool) $previous->liked === $liked) {
                $query->delete();

                return;
            }
            ProfileReaction::query()->upsert([
                'profile_post_id' => $id, 'user_id' => auth()->id(), 'liked' => $liked,
            ], ['profile_post_id', 'user_id'], ['liked']);
        });
    }

    private function post(int $id, bool $lock = false): ProfilePost
    {
        abort_unless(User::query()->whereKey($this->profileId)->where('is_active', true)->exists(), 404);

        return ProfilePost::query()->where('user_id', $this->profileId)->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id);
    }

    public function render()
    {
        $profile = User::query()->where('is_active', true)->findOrFail($this->profileId);
        $posts = ProfilePost::query()->where('user_id', $profile->id)
            ->withCount(['comments', 'reactions as likes' => fn ($q) => $q->where('liked', true), 'reactions as dislikes' => fn ($q) => $q->where('liked', false)])
            ->with(['reactions' => fn ($q) => $q->where('user_id', auth()->id())])->latest('id')->paginate(10);
        $discussion = $this->thread && $posts->contains('id', $this->thread)
            ? ProfileComment::query()->where('profile_post_id', $this->thread)->with('author')->latest('id')->paginate(15, pageName: 'discussion')
            : null;
        $term = trim(mb_substr($this->colleagueSearch, 0, 100));
        $colleagues = mb_strlen($term) < 2 ? collect() : User::query()
            ->where('is_active', true)->whereKeyNot($profile->id)
            ->where('name', 'like', '%'.$term.'%')->orderBy('name')->limit(12)
            ->get(['id', 'name', 'avatar_path']);

        $reactors = $this->reactionPostId === null ? null : User::query()
            ->join('profile_reactions', 'users.id', '=', 'profile_reactions.user_id')
            ->where('profile_reactions.profile_post_id', $this->reactionPostId)
            ->orderBy('users.name')->orderBy('users.id')
            ->paginate(12, ['users.id', 'users.name', 'users.avatar_path', 'users.is_active', 'profile_reactions.liked'], 'reactors');

        return view('livewire.profile.wall', compact('profile', 'posts', 'discussion', 'colleagues', 'reactors'))->layout('layouts.app', ['title' => $profile->name]);
    }

    public function showReactions(int $id): void
    {
        $this->reactionPostId = $this->post($id)->id;
        $this->resetPage('reactors');
    }

    public function closeReactions(): void
    {
        $this->reactionPostId = null;
        $this->resetPage('reactors');
    }

    public function openThread(int $id): void
    {
        $this->thread = $this->thread === $id ? null : $this->post($id)->id;
        $this->resetPage('discussion');
    }
}
