<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="mt-8 space-y-6 border border-warm-border bg-white/70 p-5 sm:p-8">
    @csrf
    @if($isUpdate ?? false)
        @method('PUT')
    @endif

    <div>
        <label class="mb-2 block text-sm font-bold" for="name">Department name</label>
        <input class="form-control" id="name" name="name" value="{{ old('name', $department->name) }}" maxlength="150" required>
        @error('name')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="mb-2 block text-sm font-bold" for="slug">Page slug</label>
        <input class="form-control" id="slug" name="slug" value="{{ old('slug', $department->slug) }}" maxlength="160" pattern="[A-Za-z0-9_-]+" required>
        <p class="mt-2 text-xs text-stone">Used in the department page URL. Slugs must be unique.</p>
        @error('slug')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="mb-2 block text-sm font-bold" for="description">Official department description</label>
        <textarea class="form-control min-h-40" id="description" name="description" maxlength="10000" required>{{ old('description', $department->description) }}</textarea>
        @error('description')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="mb-2 block text-sm font-bold" for="status">Department status</label>
        <select class="form-control" id="status" name="status" required>
            @foreach(['draft' => 'Draft', 'active' => 'Active', 'suspended' => 'Suspended'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $department->status) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
    </div>

    @if($isUpdate ?? false)
        <div>
            <label class="mb-2 block text-sm font-bold" for="reason">Reason for status change</label>
            <textarea class="form-control" id="reason" name="reason" minlength="10" maxlength="2000">{{ old('reason') }}</textarea>
            <p class="mt-2 text-xs text-stone">Required when activating, suspending or otherwise changing the department status.</p>
            @error('reason')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
        </div>
    @endif

    <div>
        <label class="mb-2 block text-sm font-bold" for="image">Approved department image</label>
        @if($department->image_path)
            <img class="mb-3 h-32 w-full max-w-sm object-cover" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($department->image_path) }}" alt="Current image for {{ $department->name }}">
        @endif
        <input class="form-control" id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        <p class="mt-2 text-xs text-stone">JPEG, PNG or WebP; maximum 5 MB. Prior images remain stored when replaced.</p>
        @error('image')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
    </div>

    @php
        $targetKobo = $department->funding_target_kobo;
        $targetInput = $targetKobo === null
            ? ''
            : intdiv((int) $targetKobo, 100).'.'.str_pad((string) ((int) $targetKobo % 100), 2, '0', STR_PAD_LEFT);
    @endphp
    <div>
        <label class="mb-2 block text-sm font-bold" for="funding_target">Published funding target (NGN)</label>
        <input class="form-control" id="funding_target" name="funding_target" type="text" inputmode="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" value="{{ old('funding_target', $targetInput) }}" placeholder="e.g. 5000000.00">
        <p class="mt-2 text-xs text-stone">Leave blank unless an official target has been supplied. Stored as exact integer kobo.</p>
        @error('funding_target')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
    </div>

    <label class="flex items-start gap-3 text-sm leading-6">
        <input class="mt-1 h-4 w-4 accent-[#B9975B]" type="checkbox" name="is_published" value="1" @checked((bool) old('is_published', $department->is_published))>
        <span>Publish this department’s approved description and eligible reports, offerings, announcements, and target.</span>
    </label>

    <div class="flex flex-wrap gap-3 border-t border-warm-border pt-6">
        <button class="button button-primary" type="submit">{{ ($isUpdate ?? false) ? 'Save department' : 'Create department' }}</button>
        <a class="button button-secondary" href="{{ route('admin.departments.index') }}">Cancel</a>
    </div>
</form>
