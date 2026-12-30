<?php

namespace App\Http\Requests\Organization;

/** Same company information rules as sign-up, but the company is always the signed-in one. */
class UpdateCompanyInfoRequest extends StoreCompanyInfoRequest
{
    public function rules(): array
    {
        return collect(parent::rules())->except('organization_id')->all();
    }
}
