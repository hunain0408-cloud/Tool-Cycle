@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.app')
@section('back', auth()->user()->isAdmin() ? route('manage.products.index') : route('dashboard'))
@section('title', $product->exists ? 'Edit product' : 'Add product')
@section(auth()->user()->isAdmin() ? 'admin' : 'content')
    <form method="POST" enctype="multipart/form-data" class="card card-body mx-auto" style="max-width: 760px"
          action="{{ $product->exists ? route('manage.products.update', $product) : route('manage.products.store') }}">
        @csrf
        @if ($product->exists) @method('PUT') @endif
        <h1 class="h3">{{ $product->exists ? 'Edit product' : 'Add product' }}</h1>
        @if (auth()->user()->isCustomer())
            <div class="note mb-3"><i class="bi bi-hourglass-split text-accent"></i> Customer listings are reviewed by our team before they go live. Changing the title, description, category, condition, WhatsApp number or photos needs a new review.</div>
        @endif
        <x-field name="title" label="Title" :value="$product->title" required />
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label class="form-label" for="category_id">Category</label>
                    <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                        <option value="">Choose a category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="col-md-6">
                <x-field name="new_category" label="Or create a new category" placeholder="e.g. School Tools" help="Leave blank to use the selected category." />
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="description">Description</label>
            <textarea id="description" name="description" rows="4" required class="form-control @error('description') is-invalid @enderror">{{ old('description', $product->description) }}</textarea>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="row">
            <div class="col-md-6"><x-choice name="condition" label="Condition" :options="$product::CONDITIONS" :value="$product->condition" required /></div>
            <div class="col-md-6"><x-choice name="status" label="Status" :options="$product::STATUSES" :value="$product->status" required /></div>
            <div class="col-md-6"><x-field name="price" label="Price (Rs.)" type="number" min="1" :value="$product->price" required /></div>
            <div class="col-md-6"><x-field name="quantity" label="Quantity" type="number" min="0" :value="$product->quantity" required /></div>
            <div class="col-md-6"><x-choice name="city" label="City" :options="array_combine(config('toolcycle.cities'), config('toolcycle.cities'))" :value="$product->city" required /></div>
            <div class="col-md-6"><x-field name="area" label="Area (optional)" :value="$product->area" /></div>
        </div>
        @if (auth()->user()->isCustomer())
            <x-field name="contact_whatsapp" label="WhatsApp number for buyers" :value="$product->contact_whatsapp ?? auth()->user()->phone" placeholder="03001234567" required help="Buyers will contact you on this WhatsApp number." />
        @endif
        @if (auth()->user()->isAdmin())
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_featured" value="1" id="is_featured" @checked(old('is_featured', $product->is_featured))><label class="form-check-label" for="is_featured">Featured on the home page</label></div>
        @endif
        @foreach ($product->images as $image)
            <div class="form-check"><input class="form-check-input" type="checkbox" name="remove_images[]" value="{{ $image->id }}" id="image{{ $image->id }}"><label class="form-check-label" for="image{{ $image->id }}"><img src="{{ $image->url() }}" alt="" height="60" loading="lazy"> Remove</label></div>
        @endforeach
        <div class="mb-3">
            <label class="form-label" for="images">Photos (up to 5, 4 MB each)</label>
            <input id="images" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="form-control">
            @foreach ($errors->get('images') as $message)<div class="text-danger small">{{ $message }}</div>@endforeach
            @foreach ($errors->get('images.*') as $messages)<div class="text-danger small">{{ $messages[0] }}</div>@endforeach
        </div>
        <button class="btn btn-accent">Save</button>
    </form>
@endsection
@push('scripts')
<script>
    const categorySelect = document.getElementById('category_id');
    const newCategoryInput = document.getElementById('new_category');
    const syncCategory = () => {
        const hasNew = newCategoryInput.value.trim().length > 0;
        categorySelect.required = !hasNew;
    };
    newCategoryInput?.addEventListener('input', syncCategory);
    syncCategory();
</script>
@endpush
