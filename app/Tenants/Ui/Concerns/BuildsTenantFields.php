<?php
declare(strict_types=1);

namespace App\Tenants\Ui\Concerns;

use App\Tenants\Models\Tenant;
use App\Tenants\Support\TenantSlug;
use Lattice\Form\Components\TextInput;

trait BuildsTenantFields
{
    /** @return list<TextInput> */
    private function tenantFields(?Tenant $tenant): array
    {
        return [
            TextInput::make('name', __('tenants.fields.name.label'))
                ->value($tenant?->name, editable: true)
                ->required()
                ->rules(['string', 'max:255']),
            TextInput::make('slug', __('tenants.fields.slug.label'))
                ->value($tenant?->slug, editable: true)
                ->required($tenant instanceof Tenant)
                ->helperText(__('tenants.fields.slug.help-text'))
                ->rules(['nullable', 'string', 'max:64', 'regex:'.TenantSlug::PATTERN]),
        ];
    }
}
