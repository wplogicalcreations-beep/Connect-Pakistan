<?php

namespace App\Http\Requests\Concerns;

/** People usually type linkedin.com/in/name; accept that by adding the missing https:// (CR-005). */
trait CompletesLinkedinUrl
{
    protected function prepareForValidation(): void
    {
        $url = $this->input('linkedin_url');

        if (is_string($url) && preg_match('/^([\w-]+\.)+[a-z]{2,}(\/|$)/i', $url)) {
            $this->merge(['linkedin_url' => 'https://' . $url]);
        }
    }
}
