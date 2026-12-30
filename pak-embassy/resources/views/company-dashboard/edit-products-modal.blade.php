{{-- CR-013: products are optional at sign-up, so the company can add or change them here later --}}
<div class="modal fade" id="editProductsModal" tabindex="-1" aria-labelledby="editProductsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content rounded-3 profile-edit-form" id="editProductsForm" action="{{ route('company.products.update') }}">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold" id="editProductsModalLabel">Product Information</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4">
                <div id="productRows">
                    @forelse($organization->products as $product)
                        @include('company-dashboard.edit-products-row', ['product' => $product])
                    @empty
                        @include('company-dashboard.edit-products-row', ['product' => null])
                    @endforelse
                </div>
                <button type="button" class="btn btn-outline-success btn-sm" id="addProductRow">+ Add New Product</button>
                <div class="text-danger mt-3 profile-edit-error" role="alert"></div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-success rounded">Save</button>
            </div>
        </form>
    </div>
</div>
<template id="productRowTemplate">
    @include('company-dashboard.edit-products-row', ['product' => null])
</template>
