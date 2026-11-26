@props(['field', 'label', 'value' => ''])
<div wire:ignore x-data="{ sync() { $wire.set(@js($field), $refs.editor.innerHTML, false) }, format(command, value = null) { $refs.editor.focus(); document.execCommand(command, false, value); this.sync() } }">
    <span id="editor-{{ $field }}" class="mb-1 block font-semibold">{{ $label }}</span>
    <div class="overflow-hidden rounded-xl border border-stone-300 dark:border-stone-600">
        <div role="toolbar" aria-label="Formato de texto" class="flex flex-wrap gap-1 border-b border-stone-300 bg-stone-100 p-2 dark:bg-stone-800">
            @foreach (['bold' => 'Negrita', 'italic' => 'Cursiva', 'underline' => 'Subrayado', 'insertUnorderedList' => 'Viñetas', 'insertOrderedList' => 'Numeración'] as $command => $caption)
                <button type="button" class="rounded px-2 py-1 text-sm font-semibold hover:bg-stone-200 dark:hover:bg-stone-700" @mousedown.prevent @click="format(@js($command))">{{ $caption }}</button>
            @endforeach
            <button type="button" class="rounded px-2 py-1 text-sm font-semibold" @mousedown.prevent @click="format('formatBlock', 'h2')">Título</button>
            <button type="button" class="rounded px-2 py-1 text-sm font-semibold" @mousedown.prevent @click="format('formatBlock', 'p'); format('removeFormat')">Texto normal</button>
        </div>
        <div x-ref="editor" role="textbox" aria-multiline="true" aria-labelledby="editor-{{ $field }}" contenteditable="true"
            @input="sync()" @paste.prevent="format('insertText', $event.clipboardData.getData('text/plain'))" @drop.prevent
            class="formatted-content min-h-32 p-4 outline-none focus:ring-2 focus:ring-inset focus:ring-orange-500">{!! App\Support\FormattedText::clean($value) !!}</div>
    </div>
</div>
@error($field)<p class="text-sm text-red-600 dark:text-red-300">{{ $message }}</p>@enderror
