<div class="lg:col-span-2" x-data="{busy: false, error: ''}">
    <label class="block">
        <span class="mb-1 block font-bold">Foto de perfil <span class="font-normal">(opcional)</span></span>
        <input type="file" accept="image/jpeg,image/png,image/webp" :disabled="busy" @change="async (event) => {
            const file = event.target.files[0];
            if (!file) return;
            error = '';
            if (file.size > 20 * 1024 * 1024) {
                error = 'Elige una imagen de hasta 20 MB.';
                event.target.value = '';
                return;
            }
            busy = true;
            $dispatch('avatar-busy', {busy: true});
            try {
                const picture = await createImageBitmap(file);
                const side = Math.min(picture.width, picture.height);
                const canvas = document.createElement('canvas');
                canvas.width = canvas.height = Math.min(side, 768);
                const context = canvas.getContext('2d', {alpha: false});
                context.drawImage(picture, (picture.width - side) / 2, (picture.height - side) / 2, side, side, 0, 0, canvas.width, canvas.height);
                picture.close();
                const image = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.88));
                if (!image) throw new Error();
                await new Promise((resolve, reject) => $wire.upload('avatar', new File([image], 'perfil.jpg', {type: 'image/jpeg'}), resolve, reject, () => {}, reject));
            } catch {
                error = 'No pudimos preparar o subir la foto. Prueba con otra imagen.';
                event.target.value = '';
            } finally {
                busy = false;
                $dispatch('avatar-busy', {busy: false});
            }
        }" class="block w-full rounded-xl border border-stone-300 bg-white p-2">
    </label>
    <p class="mt-1 text-sm text-stone-600">JPG, PNG o WebP de hasta 20 MB. La foto se recorta al centro para mostrarla en círculo.</p>
    <p x-show="busy" role="status" class="text-sm">Preparando foto…</p>
    <p x-show="error" x-text="error" role="alert" class="text-sm text-red-700 dark:text-red-300"></p>
    @error('avatar')<p class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p>@enderror
</div>
