<section class="mx-auto max-w-3xl space-y-5">
    <div class="rounded-2xl border border-stone-300 bg-white p-4 dark:border-stone-700 dark:bg-stone-900">
        <label class="block font-semibold">Buscar compañeros
            <input wire:model.live.debounce.300ms="colleagueSearch" type="search" maxlength="100" placeholder="Escribe al menos dos letras del nombre" class="mt-1 block w-full rounded-xl border border-stone-300 bg-transparent p-2 font-normal">
        </label>
        @if(mb_strlen(trim($colleagueSearch)) >= 2)
            <div class="mt-3 flex flex-wrap gap-3">
                @forelse($colleagues as $person)<x-colleague :user="$person" />@empty<p class="text-sm">No se encontraron compañeros.</p>@endforelse
            </div>
        @endif
    </div>
    <header class="rounded-3xl border border-stone-300 bg-white p-6 dark:border-stone-700 dark:bg-stone-900 sm:p-8">
        <div class="flex flex-wrap items-center gap-5">
            <x-user-avatar :user="$profile" class="size-20 text-3xl sm:size-24" />
            <div class="min-w-0 flex-1"><h1 class="break-words text-3xl font-black">{{ $profile->name }}</h1><p class="mt-1 break-words">{{ $profile->city }}</p></div>
        </div>
        @if($profile->bio)<p class="mt-5 whitespace-pre-wrap break-words text-stone-600 dark:text-stone-300">{{ $profile->bio }}</p>@endif
        @if($profile->id === auth()->id())<a href="{{ route('profile.edit') }}" class="mt-4 inline-block font-semibold underline">Editar mi perfil</a>
            <x-profile-team-links />
        @endif
    </header>
    @if($profile->id === auth()->id())
        <form wire:submit="publish" wire:key="post-editor-{{ $editorVersion }}" class="space-y-3 rounded-2xl border border-stone-300 bg-white p-5 dark:border-stone-700 dark:bg-stone-900">
            <x-rich-editor field="body" label="Nueva publicación" />
            <button class="rounded-xl bg-orange-700 px-5 py-2 font-bold text-white" wire:loading.attr="disabled">Publicar</button>
        </form>
    @endif
    <h2 class="text-xl font-black">Publicaciones</h2>
    @forelse($posts as $post)
        <article wire:key="wall-post-{{ $post->id }}" class="space-y-4 rounded-2xl border border-stone-300 bg-white p-5 dark:border-stone-700 dark:bg-stone-900">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <x-colleague :user="$profile" />
                <time datetime="{{ $post->created_at->toAtomString() }}" class="text-sm">{{ $post->created_at->format('d/m/Y H:i') }}</time>
            </div>
            <div class="formatted-content">{!! $post->body !!}</div>
            <div class="flex flex-wrap gap-2 border-t border-stone-300 pt-3 text-sm font-semibold">
                @foreach([true, false] as $liked)
                    @php($selected = $post->reactions->isNotEmpty() && (bool) $post->reactions->first()->liked === $liked)
                    <button wire:click="react({{ $post->id }}, {{ $liked ? 'true' : 'false' }})" aria-pressed="{{ $selected ? 'true' : 'false' }}" aria-label="{{ $liked ? 'Me gusta' : 'No me gusta' }}" title="{{ $liked ? 'Me gusta' : 'No me gusta' }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-stone-300 px-2.5 {{ $selected ? 'bg-orange-800 text-white' : '' }}">
                        <x-reaction-icon :liked="$liked" /> {{ $liked ? $post->likes : $post->dislikes }}
                    </button>
                @endforeach
                @if($post->likes + $post->dislikes > 0)
                    <button wire:click="showReactions({{ $post->id }})" aria-haspopup="dialog" class="px-2 underline">Ver reacciones</button>
                @endif
                <button wire:click="openThread({{ $post->id }})" aria-expanded="{{ $thread === $post->id ? 'true' : 'false' }}" class="rounded-lg border border-stone-300 px-3 py-2">Comentarios · {{ $post->comments_count }}</button>
                @if($profile->id === auth()->id())<button wire:click="removePost({{ $post->id }})" wire:confirm="¿Eliminar la publicación y sus comentarios?" class="px-3 py-2 text-red-700 dark:text-red-300">Eliminar</button>@endif
            </div>
            @if($thread === $post->id && $discussion)
                <form wire:submit="comment({{ $post->id }})" class="space-y-2">
                    <label class="block">Tu comentario<textarea wire:model="comments.{{ $post->id }}" rows="2" maxlength="1000" class="mt-1 w-full rounded-xl border border-stone-300 bg-transparent p-2"></textarea></label>
                    @error('comments.'.$post->id)<p class="text-sm text-red-600 dark:text-red-300">{{ $message }}</p>@enderror
                    <button class="rounded-lg bg-orange-700 px-4 py-2 font-bold text-white">Comentar</button>
                </form>
                @foreach($discussion as $comment)
                    <div wire:key="comment-{{ $comment->id }}" class="rounded-xl bg-stone-100 p-3">
                        <x-colleague :user="$comment->author" />
                        <p class="mt-2 whitespace-pre-wrap break-words">{{ $comment->body }}</p>
                        @if($comment->user_id === auth()->id() || $profile->id === auth()->id())
                            <button wire:click="removeComment({{ $post->id }}, {{ $comment->id }})" wire:confirm="¿Eliminar el comentario?" class="mt-2 text-sm text-red-700 dark:text-red-300">Eliminar comentario</button>
                        @endif
                    </div>
                @endforeach
                {{ $discussion->links() }}
            @endif
        </article>
    @empty
        <p class="rounded-xl border border-dashed border-stone-300 p-6">Todavía no hay publicaciones.</p>
    @endforelse
    {{ $posts->links() }}
    @if($reactors !== null)
        <dialog wire:key="reactions-{{ $reactionPostId }}" x-data x-init="$nextTick(() => $el.showModal())" @close="$wire.closeReactions()" aria-labelledby="reactions-title" class="m-auto max-h-[85dvh] w-11/12 max-w-md overflow-y-auto rounded-2xl bg-white p-5 text-stone-900 shadow-xl backdrop:bg-black/60">
            <header class="mb-4 flex items-center justify-between gap-3">
                <h2 id="reactions-title" class="text-xl font-black">Reacciones</h2>
                <button type="button" autofocus @click="$el.closest('dialog').close()" class="rounded-lg border border-stone-300 px-3 py-2">Cerrar</button>
            </header>
            <ul class="mb-4 divide-y divide-stone-300">
                @forelse($reactors as $person)
                    <li class="flex items-center justify-between gap-3 py-2">
                        @if($person->is_active)
                            <x-colleague :user="$person" />
                        @else
                            <span class="inline-flex items-center gap-2"><x-user-avatar :user="$person" class="size-8 text-xs" />{{ $person->name }}</span>
                        @endif
                        <span class="flex items-center gap-2 text-sm"><x-reaction-icon :liked="(bool) $person->liked" /><span class="sr-only">{{ $person->liked ? 'Me gusta' : 'No me gusta' }}</span></span>
                    </li>
                @empty
                    <li>Todavía no hay reacciones.</li>
                @endforelse
            </ul>
            {{ $reactors->links() }}
        </dialog>
    @endif
</section>
