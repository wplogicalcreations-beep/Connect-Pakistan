<div class="row g-2 mb-3 align-items-center product-row">
    <input type="hidden" name="product_id[]" value="{{ $product?->id }}">
    <div class="col-md-5">
        <input type="text" class="form-control" name="name[]" maxlength="255" placeholder="Product Name" aria-label="Product Name" value="{{ $product?->name }}">
    </div>
    <div class="col-md-5">
        <input type="text" class="form-control" name="capabilities[]" placeholder="Product Capabilities" aria-label="Product Capabilities" value="{{ $product?->capabilities }}">
    </div>
    <div class="col-md-2 text-end">
        <button type="button" class="btn btn-outline-danger btn-sm remove-product-row">Remove</button>
    </div>
</div>
