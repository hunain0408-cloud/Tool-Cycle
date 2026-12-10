@extends('layouts.admin')
@section('title', 'Categories')
@section('admin')
    <h1 class="h3 mb-3">Categories</h1>
    <form method="POST" action="{{ route('admin.categories.store') }}" class="card card-body mb-4">
        @csrf
        <h2 class="h5 mb-3">Add new category</h2>
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label" for="new_cat_name">Category name</label>
                <input id="new_cat_name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="e.g. School Tools" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="new_cat_icon">Icon</label>
                <select id="new_cat_icon" name="icon" class="form-select">
                    @foreach ($icons as $iconKey => $iconLabel)
                        <option value="{{ $iconKey }}" @selected(old('icon') === $iconKey)>{{ $iconLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-accent w-100"><i class="bi bi-plus-lg"></i> Add category</button>
            </div>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table bg-white align-middle">
            <thead><tr><th>Icon</th><th>Name</th><th>Products</th><th>Update</th><th>Delete</th></tr></thead>
            <tbody>
            @foreach ($categories as $category)
                <tr>
                    <td><span class="cat-icon mb-0" style="width: 38px; height: 38px; font-size: 1.1rem;"><i class="bi bi-{{ $category->icon() }}"></i></span></td>
                    <td class="fw-semibold">{{ $category->name }}</td>
                    <td>{{ $category->products_count }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="d-flex flex-wrap gap-2">
                            @csrf @method('PATCH')
                            <input name="name" value="{{ $category->name }}" class="form-control form-control-sm" style="max-width: 180px" aria-label="Name for {{ $category->name }}" required>
                            <select name="icon" class="form-select form-select-sm" style="max-width: 170px" aria-label="Icon for {{ $category->name }}">
                                @foreach ($icons as $iconKey => $iconLabel)
                                    <option value="{{ $iconKey }}" @selected($category->icon() === $iconKey)>{{ $iconLabel }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-outline-primary">Save</button>
                        </form>
                    </td>
                    <td>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" @disabled($category->products_count > 0) title="{{ $category->products_count > 0 ? 'Move or delete products first' : 'Delete category' }}">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
