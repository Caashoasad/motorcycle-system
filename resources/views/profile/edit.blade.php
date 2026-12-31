@extends($layout)

@section('title', 'Profile')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Profile</li>
@endsection

@section('content')
    <div class="mb-4">
        <div class="page-eyebrow">Account</div>
        <h1 class="page-title">My profile</h1>
        <p class="page-sub">Keep your personal details and photos up to date.</p>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="d-card overflow-hidden" novalidate>
                @csrf @method('PUT')
                <div class="profile-cover-frame">
                    <div class="profile-cover-preview" id="cover-image-preview">
                        @if ($user->cover_image)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->cover_image) }}" alt="Current cover image">
                        @else
                            <div class="profile-cover-placeholder" data-preview-fallback>
                                <i class="bi bi-image"></i><span>Your cover photo will appear here</span>
                            </div>
                        @endif
                        <button type="button" class="profile-cover-action" data-file-picker="cover_image" aria-label="Change cover photo">
                            <i class="bi bi-camera-fill" aria-hidden="true"></i>
                            <span>Change cover</span>
                        </button>
                    </div>
                    <div class="profile-avatar-preview" id="profile-image-preview">
                        @if ($user->profile_image)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->profile_image) }}" alt="Current profile photo">
                        @else
                            <span class="profile-avatar-fallback" data-preview-fallback>{{ mb_strtoupper(mb_substr($user->full_name, 0, 1)) }}</span>
                        @endif
                        <button type="button" class="profile-avatar-action" data-file-picker="profile_image" aria-label="Change profile picture">
                            <i class="bi bi-camera-fill" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="profile-cover-summary">
                        <h2>{{ $user->full_name }}</h2>
                        <p>{{ $user->role->label() }} account</p>
                    </div>
                </div>
                <div class="d-card-body">
                    <div class="profile-image-fields">
                        <h2 class="d-card-title mb-1">Profile photos</h2>
                        <p class="small text-body-secondary mb-3">Update the photos shown on your account.</p>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <input id="profile_image" name="profile_image" type="file" accept="image/jpeg,image/png,image/webp" hidden
                                       data-image-preview="#profile-image-preview" aria-label="Profile picture">
                                <div class="profile-upload-card">
                                    <span class="profile-upload-icon"><i class="bi bi-person-circle" aria-hidden="true"></i></span>
                                    <span class="profile-upload-copy">
                                        <strong>Profile picture</strong>
                                        <small>JPG, PNG or WebP · 2 MB max</small>
                                        @error('profile_image') <small class="profile-upload-error">{{ $message }}</small> @enderror
                                    </span>
                                    <button type="button" class="profile-upload-action" data-file-picker="profile_image" aria-label="Change profile picture">
                                        <i class="bi bi-camera-fill" aria-hidden="true"></i><span>Edit</span>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <input id="cover_image" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp" hidden
                                       data-image-preview="#cover-image-preview" aria-label="Cover photo">
                                <div class="profile-upload-card">
                                    <span class="profile-upload-icon"><i class="bi bi-image" aria-hidden="true"></i></span>
                                    <span class="profile-upload-copy">
                                        <strong>Cover photo</strong>
                                        <small>JPG, PNG or WebP · 5 MB max</small>
                                        @error('cover_image') <small class="profile-upload-error">{{ $message }}</small> @enderror
                                    </span>
                                    <button type="button" class="profile-upload-action" data-file-picker="cover_image" aria-label="Change cover photo">
                                        <i class="bi bi-camera-fill" aria-hidden="true"></i><span>Edit</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h2 class="d-card-title mb-3"><i class="bi bi-person-circle text-mdms-orange me-1"></i> Personal details</h2>
                    <div class="mb-3">
                        <label for="full_name" class="form-label fw-medium">Full name</label>
                        <input id="full_name" name="full_name" value="{{ old('full_name', $user->full_name) }}" maxlength="150" required autocomplete="name"
                               class="form-control @error('full_name') is-invalid @enderror">
                        @error('full_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-medium">Email address</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email"
                                   class="form-control @error('email') is-invalid @enderror">
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">You sign in with this email.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-medium">Phone number <span class="text-body-secondary fw-normal">(optional)</span></label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" autocomplete="tel"
                                   placeholder="+252 90 123 4567" class="form-control @error('phone') is-invalid @enderror">
                            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Pre-filled at checkout so drivers can call you.</div>
                        </div>
                    </div>
                    <button class="btn btn-mdms" type="submit"><i class="bi bi-check-lg me-1"></i> Save profile</button>
                </div>
            </form>
        </div>

        <div class="col-xl-4">
            <form method="POST" action="{{ route('profile.password') }}" class="d-card mb-3" novalidate>
                @csrf @method('PUT')
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3"><i class="bi bi-shield-lock text-mdms-orange me-1"></i> Change password</h2>
                    @foreach ([
                        'current_password' => ['Current password', 'current-password'],
                        'password' => ['New password', 'new-password'],
                        'password_confirmation' => ['Confirm new password', 'new-password'],
                    ] as $field => [$label, $ac])
                        <div class="mb-3">
                            <label for="{{ $field }}" class="form-label fw-medium">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="{{ $ac }}" required
                                   class="form-control @error($field, 'password') is-invalid @enderror">
                            @error($field, 'password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    @endforeach
                    <div class="form-text mb-3">At least 8 characters, with letters and numbers.</div>
                    <button class="btn btn-navy" type="submit"><i class="bi bi-key me-1"></i> Update password</button>
                </div>
            </form>

            <div class="d-card">
                <div class="d-card-body small text-body-secondary">
                    <i class="bi bi-calendar-check me-1"></i> Member since {{ $user->created_at->format('F Y') }}
                    @if ($user->hasRole('customer'))
                        · <a href="{{ route('customer.addresses.index') }}">Manage saved addresses</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            document.querySelectorAll('[data-file-picker]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var input = document.getElementById(button.dataset.filePicker);
                    input.value = '';
                    input.click();
                });
            });

            document.querySelectorAll('[data-image-preview]').forEach(function (input) {
                input.addEventListener('change', function () {
                    var file = input.files[0];
                    if (!file) {
                        return;
                    }

                    var preview = document.querySelector(input.dataset.imagePreview);
                    var image = preview.querySelector('img');
                    if (!image) {
                        image = document.createElement('img');
                        image.alt = '';
                        preview.prepend(image);
                    } else if (input.dataset.previewUrl) {
                        URL.revokeObjectURL(input.dataset.previewUrl);
                    }

                    input.dataset.previewUrl = URL.createObjectURL(file);
                    image.src = input.dataset.previewUrl;
                    var fallback = preview.querySelector('[data-preview-fallback]');
                    if (fallback) {
                        fallback.hidden = true;
                    }
                });
            });
        })();
    </script>
@endpush
