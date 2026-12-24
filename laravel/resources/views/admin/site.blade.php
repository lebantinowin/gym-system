<x-layouts.app>
    <div class="page-heading"><h1>Site Administration</h1></div>
    @if (session('site-status'))
        <p class="status" role="status">{{ session('site-status') }}</p>
    @endif

    <form class="panel fields settings-panel" method="post" action="{{ route('admin.site.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <h2>Branding and business details</h2>
        @foreach (['name' => ['System name', 'text', 80], 'contact_email' => ['Contact email', 'email', 255], 'address' => ['Gym address', 'text', 255]] as $field => [$label, $type, $max])
            <label>{{ $label }}
                <input type="{{ $type }}" name="{{ $field }}" value="{{ old($field, $settings->$field) }}" maxlength="{{ $max }}" @required($field === 'name')>
                @error($field) <span class="error" role="alert">{{ $message }}</span> @enderror
            </label>
        @endforeach
        <div class="field-row">
            @foreach (['accent_color' => 'Accent color', 'sidebar_color' => 'Sidebar color'] as $field => $label)
                <label>{{ $label }}
                    <input type="color" name="{{ $field }}" value="{{ old($field, $settings->$field) }}" required>
                    @error($field) <span class="error" role="alert">{{ $message }}</span> @enderror
                </label>
            @endforeach
        </div>
        <label>POS currency
            <select name="currency">
                @foreach ($settings::CURRENCIES as $currency)
                    <option value="{{ $currency }}" @selected(old('currency', $settings->currency) === $currency)>{{ $currency }}</option>
                @endforeach
            </select>
            <small>Changes apply to future sales. Review your product prices if you switch currencies.</small>
            @error('currency') <span class="error" role="alert">{{ $message }}</span> @enderror
        </label>
        @if ($settings->logo_path)
            <img class="settings-logo" src="{{ route('site.logo', ['v' => $settings->updated_at->timestamp]) }}" alt="Current logo">
            <label class="check-field"><input type="checkbox" name="remove_logo" value="1"> Remove current logo</label>
            @error('remove_logo') <span class="error" role="alert">{{ $message }}</span> @enderror
        @endif
        <label>Upload logo
            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp">
            <small>PNG, JPEG, or WebP up to 2 MB and 2048 × 2048 pixels.</small>
            @error('logo') <span class="error" role="alert">{{ $message }}</span> @enderror
        </label>
        <div><button type="submit">Save settings</button></div>
    </form>
</x-layouts.app>
