<?php

namespace App\Http\Requests\Organization;

/** Same service rules as sign-up, but the company is always the signed-in one. */
class UpdateCompanyServicesRequest extends StoreServiceInfoRequest
{
    public function rules(): array
    {
        return collect(parent::rules())->except('organization_id')->all();
    }
}
