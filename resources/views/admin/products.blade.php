@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <span class="eyebrow">{{ __('ui.admin_inventory') }}</span>
                <h1 class="fw-bold mb-0">{{ __('ui.products_stock') }}</h1>
                <p class="text-muted mb-0">{{ __('ui.manage_menu_stock') }}</p>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-primary">{{ __('ui.back_to_dashboard') }}</a>
        </div>

        <form method="GET" action="{{ route('admin.products') }}" class="card summary-card p-3 p-md-4 mb-4">
            <label class="form-label fw-semibold" for="inventory-search">{{ __('ui.search_inventory') }}</label>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <input class="form-control" id="inventory-search" name="search" value="{{ $search }}" placeholder="{{ __('ui.search_inventory_placeholder') }}" maxlength="255">
                <button class="btn btn-primary flex-shrink-0" type="submit">{{ __('ui.search') }}</button>
                @if($search !== '')
                    <a href="{{ route('admin.products') }}" class="btn btn-outline-primary flex-shrink-0">{{ __('ui.clear_search') }}</a>
                @endif
            </div>
        </form>

        @if($errors->any())
            <div class="alert alert-danger">
                <div class="fw-semibold">{{ __('ui.check_product_details') }}</div>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card summary-card p-4 p-md-5 mb-4">
            <span class="eyebrow">{{ __('ui.expand_menu') }}</span>
            <h2 class="h4 fw-bold mt-2">{{ __('ui.add_inventory_item') }}</h2>
            <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" class="row g-3">
                @csrf
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="new-name">{{ __('ui.product_name') }}</label>
                    <input class="form-control" id="new-name" name="name" value="{{ old('name') }}" required maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="new-category">{{ __('ui.category') }}</label>
                    <select class="form-select" id="new-category" name="category_id" required>
                        <option value="">{{ __('ui.choose_category') }}</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold" for="new-price">{{ __('ui.price_rp') }}</label>
                    <input class="form-control" id="new-price" name="price" type="number" min="0" step="1" value="{{ old('price') }}">
                    <div class="form-text">{{ __('ui.leave_blank_price') }}</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold" for="new-stock">{{ __('ui.stock_quantity') }}</label>
                    <input class="form-control" id="new-stock" name="stock" type="number" min="0" step="1" value="{{ old('stock', 0) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold" for="new-image">{{ __('ui.product_photo') }}</label>
                    <input class="form-control" id="new-image" name="image" type="file" accept="image/*">
                    <div class="form-text">{{ __('ui.image_upload_limit') }}</div>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" for="new-description">{{ __('ui.description') }}</label>
                    <textarea class="form-control" id="new-description" name="description" rows="2" maxlength="2000">{{ old('description') }}</textarea>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit">{{ __('ui.add_product') }}</button>
                </div>
            </form>
        </div>

        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
            <div>
                <span class="eyebrow">{{ __('ui.current_catalog') }}</span>
                <h2 class="h4 fw-bold mb-0">{{ __('ui.update_stock_details') }}</h2>
            </div>
            <span class="text-muted small">{{ __('ui.inventory_status_note') }}</span>
        </div>

        <div class="d-flex gap-2 flex-wrap mb-4">
            @foreach($categories as $category)
                <a class="btn btn-sm btn-outline-primary" href="#inventory-category-{{ $category->id }}">{{ $category->name }} <span class="badge text-bg-light">{{ $category->products->count() }}</span></a>
            @endforeach
        </div>

        @forelse($categories as $category)
            <section id="inventory-category-{{ $category->id }}" class="inventory-category-section mb-5">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <span class="eyebrow">{{ __('ui.inventory_section') }}</span>
                        <h2 class="h4 fw-bold mb-0">{{ $category->name }}</h2>
                    </div>
                    <span class="badge badge-coffee">{{ __('ui.item_count', ['count' => $category->products->count()]) }}</span>
                </div>
                <div class="row g-4">
                    @forelse($category->products as $product)
                        <div class="col-xl-6">
                    <div class="card summary-card h-100 p-3 p-md-4">
                        <div class="d-flex gap-3 align-items-center mb-3">
                            @if($product->image_url)
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="admin-product-image">
                            @else
                                <div class="admin-product-image admin-product-image-empty">☕</div>
                            @endif
                            <div class="min-w-0">
                                <span class="badge badge-coffee mb-1">{{ $product->category->name ?? __('ui.menu') }}</span>
                                <h3 class="h5 fw-bold mb-1">{{ $product->name }}</h3>
                                <span class="badge {{ $product->stock_quantity > 0 ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $product->stock_quantity > 0 ? 'Available' : 'Unavailable' }}
                                </span>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.products.photo', $product) }}" enctype="multipart/form-data" class="mb-4 p-3 rounded-3 bg-light">
                            @csrf
                            <label class="form-label small fw-semibold" for="image-{{ $product->id }}">{{ __('ui.product_photo') }}</label>
                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <input class="form-control" id="image-{{ $product->id }}" name="image" type="file" accept="image/*" required>
                                <button class="btn btn-outline-primary flex-shrink-0" type="submit">{{ __('ui.upload_photo') }}</button>
                            </div>
                            <div class="form-text">{{ __('ui.upload_photo_help') }}</div>
                        </form>

                        <form method="POST" action="{{ route('admin.products.update', $product) }}" class="row g-3">
                            @csrf
                            @method('PUT')
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="name-{{ $product->id }}">{{ __('ui.product_name') }}</label>
                                <input class="form-control" id="name-{{ $product->id }}" name="name" value="{{ $product->name }}" required maxlength="255">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold" for="category-{{ $product->id }}">{{ __('ui.category') }}</label>
                                <select class="form-select" id="category-{{ $product->id }}" name="category_id" required>
                                    @foreach($categories as $optionCategory)
                                        <option value="{{ $optionCategory->id }}" @selected($product->category_id == $optionCategory->id)>{{ $optionCategory->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold" for="price-{{ $product->id }}">{{ __('ui.price_rp') }}</label>
                                <input class="form-control" id="price-{{ $product->id }}" name="price" type="number" min="0" step="1" value="{{ $product->price }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold" for="stock-{{ $product->id }}">{{ __('ui.stock_quantity') }}</label>
                                <input class="form-control" id="stock-{{ $product->id }}" name="stock" type="number" min="0" step="1" value="{{ $product->stock_quantity }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold" for="description-{{ $product->id }}">{{ __('ui.description') }}</label>
                                <textarea class="form-control" id="description-{{ $product->id }}" name="description" rows="2" maxlength="2000">{{ $product->description }}</textarea>
                            </div>
                            <div class="col-12 d-flex justify-content-between flex-wrap gap-2">
                                <button class="btn btn-primary btn-sm" type="submit">{{ __('ui.save_changes') }}</button>
                            </div>
                        </form>
                        <div class="d-flex justify-content-end mt-2">
                                <form method="POST" action="{{ route('admin.products.delete', $product) }}" onsubmit="return confirm(@js(__('ui.confirm_delete_product')))">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm" type="submit">{{ __('ui.delete_product') }}</button>
                                </form>
                        </div>
                    </div>
                </div>
                    @empty
                        <div class="col-12"><p class="text-muted mb-0">{{ __('ui.no_products_section') }}</p></div>
                    @endforelse
                </div>
            </section>
        @empty
                <div class="col-12">
                    <div class="empty-state">
                        <h3 class="h5 fw-bold">{{ __('ui.no_products_yet') }}</h3>
                        <p class="text-muted mb-0">{{ $search !== '' ? __('ui.no_inventory_search_results') : __('ui.add_first_item') }}</p>
                    </div>
                </div>
        @endforelse
    </div>
@endsection
