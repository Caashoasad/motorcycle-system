@extends($layout)

@section('title', __('Profile'))

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">{{ __('Profile') }}</li>
@endsection

@php
    $imageUrl = fn (?string $path) => $path ? \Illuminate\Support\Facades\Storage::disk('public')->url($path) : null;
    $links = array_filter([
        $user->hasRole('customer') ? ['bi-receipt', __('My orders'), route('customer.orders.index')] : null,
        $user->hasRole('customer') ? ['bi-geo-alt', __('Saved addresses'), route('customer.addresses.index')] : null,
        $user->hasRole('merchant') ? ['bi-shop', __('Shop profile'), route('merchant.profile.edit')] : null,
        ['bi-bell', __('Notifications'), route('notifications.index')],
        $user->hasRole('admin') ? null : ['bi-headset', __('Help'), route('support.index')],
    ]);
@endphp

@section('content')
    <h1 class="page-title mb-4"><i class="bi bi-person-circle page-ico" aria-hidden="true"></i>{{ __('My profile') }}</h1>

    <div class="profile">
        {{-- ================= Photos and name ================= --}}
        <section class="d-card profile-head" aria-label="{{ __('Profile photos') }}">
            <div class="profile-cover" id="cover-image-preview">
                @if ($user->cover_image)
                    <img src="{{ $imageUrl($user->cover_image) }}" alt="{{ __('Current cover image') }}">
                @else
                    <svg class="streaks" viewBox="0 0 200 300" preserveAspectRatio="none" aria-hidden="true" data-preview-fallback>
                        <polygon points="72,8 200,22 66,38"/><polygon points="60,66 200,84 52,104"/><polygon points="46,130 200,148 39,166"/><polygon points="33,192 200,212 24,236"/><polygon points="18,258 200,274 12,290"/>
                    </svg>
                @endif
                <button type="button" class="profile-cover-btn" data-file-picker="cover_image" aria-label="{{ __('Change cover photo') }}">
                    <i class="bi bi-camera-fill" aria-hidden="true"></i><span>{{ __('Change cover') }}</span>
                </button>
            </div>
            <div class="profile-id">
                <div class="profile-photo">
                    <div class="profile-photo-img" id="profile-image-preview">
                        @if ($user->profile_image)
                            <img src="{{ $imageUrl($user->profile_image) }}" alt="{{ __('Current profile photo') }}">
                        @else
                            <span data-preview-fallback>{{ mb_strtoupper(mb_substr($user->full_name, 0, 1)) }}</span>
                        @endif
                    </div>
                    <button type="button" class="profile-photo-btn" data-file-picker="profile_image" aria-label="{{ __('Change profile picture') }}">
                        <i class="bi bi-camera-fill" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="profile-who">
                    <h2>{{ $user->full_name }}</h2>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="chip chip-accent"><i class="bi {{ $user->role->icon() }}" aria-hidden="true"></i>{{ $user->role->label() }}</span>
                        <span class="chip"><i class="bi bi-calendar-check" aria-hidden="true"></i>{{ __('Member since :date', ['date' => $user->created_at->translatedFormat('M Y')]) }}</span>
                    </div>
                </div>
            </div>
            <input id="profile_image" name="profile_image" type="file" form="profile-form" accept="image/jpeg,image/png,image/webp" hidden
                   data-image-preview="#profile-image-preview" data-max-mb="2" aria-label="{{ __('Profile picture') }}">
            <input id="cover_image" name="cover_image" type="file" form="profile-form" accept="image/jpeg,image/png,image/webp" hidden
                   data-image-preview="#cover-image-preview" data-max-mb="5" aria-label="{{ __('Cover photo') }}">
            <p class="profile-photo-error" id="photo-error" role="alert" @if (! $errors->hasAny(['profile_image', 'cover_image'])) hidden @endif>{{ $errors->first('profile_image') ?: $errors->first('cover_image') }}</p>
        </section>

        <div class="row g-4">
            {{-- ================= Personal details ================= --}}
            <div class="col-lg-7">
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" id="profile-form" class="d-card" novalidate>
                    @csrf @method('PUT')
                    <div class="d-card-body">
                        <h2 class="d-card-title mb-3"><i class="bi bi-person-lines-fill" aria-hidden="true"></i>{{ __('Personal details') }}</h2>
                        <div class="mb-3">
                            <label for="full_name" class="form-label"><i class="bi bi-person" aria-hidden="true"></i>{{ __('Full name') }}</label>
                            <input id="full_name" name="full_name" value="{{ old('full_name', $user->full_name) }}" maxlength="150" required autocomplete="name"
                                   class="form-control @error('full_name') is-invalid @enderror">
                            @error('full_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label"><i class="bi bi-envelope" aria-hidden="true"></i>{{ __('Email address') }}</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email" aria-describedby="email-help"
                                   class="form-control @error('email') is-invalid @enderror">
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text" id="email-help">{{ __('You sign in with this email.') }}</div>
                        </div>
                        <div class="mb-4">
                            <label for="phone" class="form-label"><i class="bi bi-telephone" aria-hidden="true"></i>{{ __('Phone number') }} <span class="text-body-secondary fw-normal">({{ __('optional') }})</span></label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" autocomplete="tel"
                                   placeholder="+252 90 123 4567" class="form-control @error('phone') is-invalid @enderror">
                            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            @if ($user->hasRole('customer'))
                                <div class="form-text">{{ __('Pre-filled at checkout so drivers can call you.') }}</div>
                            @endif
                        </div>
                        <button class="btn btn-mdms" type="submit" id="profile-save"><i class="bi bi-check-lg me-1" aria-hidden="true"></i> {{ __('Save profile') }}</button>
                    </div>
                </form>
            </div>

            <div class="col-lg-5">
                {{-- ================= Password ================= --}}
                <form method="POST" action="{{ route('profile.password') }}" class="d-card mb-4" novalidate>
                    @csrf @method('PUT')
                    <div class="d-card-body">
                        <h2 class="d-card-title mb-3"><i class="bi bi-shield-lock" aria-hidden="true"></i>{{ __('Change password') }}</h2>
                        @foreach ([
                            'current_password' => [__('Current password'), 'current-password'],
                            'password' => [__('New password'), 'new-password'],
                            'password_confirmation' => [__('Confirm new password'), 'new-password'],
                        ] as $field => [$label, $autocomplete])
                            <div class="mb-3">
                                <label for="{{ $field }}" class="form-label"><i class="bi bi-lock" aria-hidden="true"></i>{{ $label }}</label>
                                <div class="input-group has-validation">
                                    <input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="{{ $autocomplete }}" required
                                           class="form-control @error($field, 'password') is-invalid @enderror" @if ($field === 'password') aria-describedby="password-rules" @endif>
                                    <button class="btn btn-outline-secondary" type="button" data-toggle-password="{{ $field }}" aria-label="{{ __('Show password') }}">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    @error($field, 'password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                @if ($field === 'password')
                                    <ul class="password-rules" id="password-rules">
                                        <li data-rule=".{8,}"><i class="bi bi-circle" aria-hidden="true"></i>{{ __('8 characters or more') }}</li>
                                        <li data-rule="\p{L}"><i class="bi bi-circle" aria-hidden="true"></i>{{ __('A letter') }}</li>
                                        <li data-rule="\p{N}"><i class="bi bi-circle" aria-hidden="true"></i>{{ __('A number') }}</li>
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                        <button class="btn btn-navy" type="submit"><i class="bi bi-key me-1" aria-hidden="true"></i> {{ __('Update password') }}</button>
                    </div>
                </form>

                {{-- ================= Shortcuts ================= --}}
                <nav class="d-card" aria-label="{{ __('Shortcuts') }}">
                    @foreach ($links as [$icon, $label, $href])
                        <a href="{{ $href }}" class="list-row text-decoration-none text-reset">
                            <i class="bi {{ $icon }} fs-5 text-mdms-orange" aria-hidden="true"></i>
                            <span class="flex-grow-1">{{ $label }}</span>
                            <i class="bi bi-chevron-right small text-body-secondary" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </nav>
            </div>
        </div>

        {{-- Follows the screen while there are changes and the main button is out of view. --}}
        <div class="save-bar" id="save-bar" hidden>
            <span role="status">{{ __('You have unsaved changes.') }}</span>
            <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-link">{{ __('Discard') }}</a>
            <button class="btn btn-sm btn-mdms" type="submit" form="profile-form"><i class="bi bi-check-lg me-1" aria-hidden="true"></i> {{ __('Save') }}</button>
        </div>
    </div>
@endsection

@push('scripts')
    @include('auth.partials.password-toggle')
    <script>
        (function () {
            var form = document.getElementById('profile-form');
            var bar = document.getElementById('save-bar');
            var photoError = document.getElementById('photo-error');
            var tooBig = @json(__('That photo is larger than :size MB. Choose a smaller one.', ['size' => 'SIZE']));
            var wrongType = @json(__('Choose a JPG, PNG or WebP photo.'));
            var changed = false;
            var saveVisible = true;

            function paintBar() { bar.hidden = !changed || saveVisible; }
            function markChanged() { changed = true; paintBar(); }

            form.addEventListener('input', markChanged);
            new IntersectionObserver(function (entries) {
                saveVisible = entries[0].isIntersecting;
                paintBar();
            }, { rootMargin: window.innerWidth < 992 ? '0px 0px -90px 0px' : '0px' }).observe(document.getElementById('profile-save'));

            document.querySelectorAll('[data-file-picker]').forEach(function (button) {
                button.addEventListener('click', function () { document.getElementById(button.dataset.filePicker).click(); });
            });

            document.querySelectorAll('[data-image-preview]').forEach(function (input) {
                var preview = document.querySelector(input.dataset.imagePreview);
                var savedImage = preview.querySelector('img');
                var savedUrl = savedImage ? savedImage.src : null;
                var previewUrl;

                input.addEventListener('change', function () {
                    var file = input.files[0];
                    var problem = !file ? '' : input.accept.split(',').indexOf(file.type) === -1 ? wrongType
                        : file.size > input.dataset.maxMb * 1024 * 1024 ? tooBig.replace('SIZE', input.dataset.maxMb) : '';
                    photoError.textContent = problem;
                    photoError.hidden = !problem;
                    if (problem) { input.value = ''; file = null; }

                    if (previewUrl) { URL.revokeObjectURL(previewUrl); }
                    previewUrl = file ? URL.createObjectURL(file) : null;

                    var image = preview.querySelector('img');
                    var source = previewUrl || savedUrl;
                    if (source && !image) {
                        image = document.createElement('img');
                        image.alt = '';
                        preview.prepend(image);
                    }
                    if (source) { image.src = source; } else if (image) { image.remove(); }
                    var fallback = preview.querySelector('[data-preview-fallback]');
                    if (fallback) { fallback.style.display = source ? 'none' : ''; }
                    if (file) { markChanged(); }
                });
            });

            document.getElementById('password').addEventListener('input', function () {
                var value = this.value;
                document.querySelectorAll('[data-rule]').forEach(function (rule) {
                    var ok = new RegExp(rule.dataset.rule, 'u').test(value);
                    rule.classList.toggle('ok', ok);
                    rule.querySelector('i').className = ok ? 'bi bi-check-circle-fill' : 'bi bi-circle';
                });
            });
        })();
    </script>
@endpush
