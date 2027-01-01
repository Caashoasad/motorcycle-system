@extends('layouts.dashboard')

@section('title', __('Categories'))

@section('content')
    <h1 class="page-title mb-1"><i class="bi bi-tags page-ico" aria-hidden="true"></i>{{ __('Categories') }}</h1>
    <p class="page-sub mb-4">{{ __('Product categories shared by all merchants, e.g. Grill, Drinks, Groceries.') }}</p>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="d-card">
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3"><i class="bi bi-plus-circle" aria-hidden="true"></i>{{ __('Add category') }}</h2>
                    <form method="POST" action="{{ route('admin.categories.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="category_name" class="form-label fw-medium"><i class="bi bi-tag" aria-hidden="true"></i>{{ __('Name') }}</label>
                            <input id="category_name" name="category_name" value="{{ old('category_name') }}" maxlength="100" required
                                   class="form-control @error('category_name') is-invalid @enderror">
                            @error('category_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label fw-medium"><i class="bi bi-text-left" aria-hidden="true"></i>{{ __('Description') }} <span class="text-body-secondary fw-normal">{{ __('(optional)') }}</span></label>
                            <textarea id="description" name="description" rows="2" maxlength="1000" class="form-control">{{ old('description') }}</textarea>
                        </div>
                        <button class="btn btn-mdms w-100" type="submit"><i class="bi bi-plus-lg me-1"></i> {{ __('Add category') }}</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="d-card">
                @if ($categories->isEmpty())
                    <div class="empty-state"><i class="bi bi-tags"></i>{{ __('No categories yet. Add the first one.') }}</div>
                @else
                    <div class="table-responsive">
                        <table class="table d-table">
                            <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Description') }}</th><th class="num">{{ __('Products') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
                            <tbody>
                            @foreach ($categories as $c)
                                <tr>
                                    <td class="fw-semibold">{{ $c->category_name }}</td>
                                    <td class="small text-body-secondary">{{ $c->description ?? '—' }}</td>
                                    <td class="num">{{ $c->products_count }}</td>
                                    <td class="text-end text-nowrap">
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse"
                                                data-bs-target="#edit-{{ $c->id }}" aria-expanded="false" aria-controls="edit-{{ $c->id }}">
                                            <i class="bi bi-pencil"></i> {{ __('Edit') }}
                                        </button>
                                        <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="d-inline"
                                              data-confirm="{{ __('Delete “:name”? Its products become uncategorised.', ['name' => $c->category_name]) }}"
                                              onsubmit="return confirm(this.dataset.confirm)">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="{{ __('Delete') }} {{ $c->category_name }}"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <tr class="collapse" id="edit-{{ $c->id }}">
                                    <td colspan="4">
                                        <form method="POST" action="{{ route('admin.categories.update', $c) }}" class="row g-2 align-items-end">
                                            @csrf @method('PUT')
                                            <div class="col-md-4">
                                                <label class="form-label small mb-1" for="name-{{ $c->id }}">{{ __('Name') }}</label>
                                                <input id="name-{{ $c->id }}" name="category_name" value="{{ $c->category_name }}" maxlength="100" required class="form-control form-control-sm">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small mb-1" for="desc-{{ $c->id }}">{{ __('Description') }}</label>
                                                <input id="desc-{{ $c->id }}" name="description" value="{{ $c->description }}" maxlength="1000" class="form-control form-control-sm">
                                            </div>
                                            <div class="col-md-2"><button class="btn btn-sm btn-navy w-100" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Save') }}</button></div>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
