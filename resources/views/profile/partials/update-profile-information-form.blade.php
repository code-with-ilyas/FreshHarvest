<section>
    <header>
        <h2 class="font-bold text-navy-900">Profile Information</h2>
        <p class="mt-1 text-sm text-slate-500">Update your photo, name, email and phone number. Your photo shows in the top bar.</p>
    </header>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <div class="flex flex-wrap items-center gap-5">
            <span id="photo-preview-wrap">
                <x-user-avatar :user="$user" class="h-20 w-20 text-2xl" />
            </span>
            <div class="min-w-0 flex-1">
                <x-input-label for="photo" value="Profile Photo" />
                <input id="photo" name="photo" type="file" accept="image/png,image/jpeg,image/webp"
                       class="mt-1 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                <p class="mt-1 text-xs text-slate-500">PNG, JPG or WEBP, up to 5 MB. A square photo looks best.</p>
                <x-input-error class="mt-2" :messages="$errors->get('photo')" />
                @if ($user->avatarUrl())
                    <label class="mt-3 inline-flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remove_photo" value="1" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Remove current photo
                    </label>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <x-input-label for="name" value="Name" />
                <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autocomplete="name" />
                <x-input-error class="mt-2" :messages="$errors->get('name')" />
            </div>
            <div>
                <x-input-label for="phone" value="Phone" />
                <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone', $user->phone)" placeholder="03xx-xxxxxxx" autocomplete="tel" />
                <x-input-error class="mt-2" :messages="$errors->get('phone')" />
            </div>
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>Save Profile</x-primary-button>
            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)"
                   class="text-sm font-medium text-brand-700">Saved.</p>
            @endif
        </div>
    </form>

    <script>
        // Instant photo preview before saving.
        document.getElementById('photo')?.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            const url = URL.createObjectURL(file);
            document.getElementById('photo-preview-wrap').innerHTML =
                '<img src="' + url + '" alt="Photo preview" class="h-20 w-20 rounded-full object-cover ring-2 ring-brand-100">';
        });
    </script>
</section>
