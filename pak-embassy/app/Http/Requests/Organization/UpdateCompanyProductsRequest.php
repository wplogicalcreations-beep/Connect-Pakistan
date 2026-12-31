<?php

namespace App\Http\Requests\Organization;

/** Same product rules as sign-up, but the company is always the signed-in one. */
class UpdateCompanyProductsRequest extends StoreProductsInfoRequest
{
    public function rules(): array
    {
        return collect(parent::rules())->except('organization_id')->all();
    }
}
