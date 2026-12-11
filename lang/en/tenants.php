<?php
declare(strict_types=1);

return [
    'scope' => 'Act in the tenant :tenant',
    'heading' => 'Tenants',
    'description' => 'Organizations inside :realm. A token acts in one tenant at a time.',
    'created' => 'Tenant created.',
    'updated' => 'Tenant updated.',
    'deleted' => 'Tenant deleted.',
    'columns' => [
        'name' => 'Name',
        'slug' => 'Slug',
        'personal' => 'Personal',
        'members' => 'Members',
        'member' => 'Member',
        'roles' => 'Roles',
        'joined' => 'Joined',
    ],
    'create' => [
        'label' => 'Add tenant',
    ],
    'edit' => [
        'label' => 'Edit tenant',
    ],
    'delete' => [
        'label' => 'Delete tenant',
        'confirm' => [
            'title' => 'Delete this tenant?',
            'description' => 'Deletes the tenant, its memberships and the roles it owns. Tokens can no longer act in it.',
        ],
    ],
    'fields' => [
        'name' => [
            'label' => 'Name',
        ],
        'slug' => [
            'label' => 'Slug',
            'help-text' => 'Lowercase letters, digits and dashes. Names the tenant in the tenant:{slug} scope; derived from the name when left empty.',
        ],
        'owner' => [
            'label' => 'Owner email',
            'help-text' => 'Optional. A user of this realm who becomes the first member and holds the owner roles.',
        ],
        'member' => [
            'label' => 'Email',
            'help-text' => 'The user must already belong to this realm.',
        ],
        'roles' => [
            'label' => 'Roles in the tenant',
        ],
    ],
    'members' => [
        'add' => ['label' => 'Add member'],
        'edit' => ['label' => 'Edit roles'],
        'remove' => [
            'label' => 'Remove member',
            'confirm' => [
                'title' => 'Remove this member?',
                'description' => 'The user loses every role in this tenant and can no longer act in it.',
            ],
        ],
        'added' => 'Member saved.',
        'updated' => 'Roles updated.',
        'removed' => 'Member removed.',
    ],
    'detail' => [
        'description' => 'Tenant of :realm.',
        'scope' => 'Scope',
        'yes' => 'Yes',
        'no' => 'No',
        'settings' => [
            'heading' => 'Tenant',
            'subtitle' => 'Clients request this scope to act in the tenant.',
        ],
        'members' => [
            'heading' => 'Members',
            'empty' => 'No members yet.',
        ],
    ],
];
