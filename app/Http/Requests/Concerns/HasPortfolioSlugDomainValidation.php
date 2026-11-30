<?php

namespace App\Http\Requests\Concerns;

use App\Models\PortfolioDomain;
use App\Services\PortfolioDomainService;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

trait HasPortfolioSlugDomainValidation
{
    /**
     * Verify that the normalized portfolio slug yields an available, unreserved platform hostname.
     */
    protected function validateSubdomainAvailability(Validator $validator, ?int $ignorePortfolioId = null): void
    {
        $rawSlug = $this->input('slug');
        if (! is_string($rawSlug) || trim($rawSlug) === '' || $validator->errors()->has('slug')) {
            return;
        }

        $domainService = app(PortfolioDomainService::class);

        try {
            $hostname = $domainService->buildSubdomainHostname($rawSlug);
        } catch (InvalidArgumentException $e) {
            $validator->errors()->add('slug', $e->getMessage());

            return;
        }

        $query = PortfolioDomain::query()->where('domain', $hostname);
        if ($ignorePortfolioId !== null) {
            $query->where('portfolio_id', '!=', $ignorePortfolioId);
        }

        if ($query->exists()) {
            $validator->errors()->add('slug', "The subdomain '{$hostname}' is already registered.");
        }
    }
}
