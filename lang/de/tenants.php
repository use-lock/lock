<?php
declare(strict_types=1);

return [
    'scope' => 'Im Tenant :tenant handeln',
    'heading' => 'Tenants',
    'description' => 'Organisationen in :realm. Ein Token handelt immer in genau einem Tenant.',
    'created' => 'Tenant angelegt.',
    'updated' => 'Tenant aktualisiert.',
    'deleted' => 'Tenant gelöscht.',
    'columns' => [
        'name' => 'Name',
        'slug' => 'Slug',
        'personal' => 'Persönlich',
        'members' => 'Mitglieder',
        'member' => 'Mitglied',
        'roles' => 'Rollen',
        'joined' => 'Beigetreten',
    ],
    'create' => [
        'label' => 'Tenant anlegen',
    ],
    'edit' => [
        'label' => 'Tenant bearbeiten',
    ],
    'delete' => [
        'label' => 'Tenant löschen',
        'confirm' => [
            'title' => 'Diesen Tenant löschen?',
            'description' => 'Löscht den Tenant, seine Mitgliedschaften und seine eigenen Rollen. Tokens können danach nicht mehr in ihm handeln.',
        ],
    ],
    'fields' => [
        'name' => [
            'label' => 'Name',
        ],
        'slug' => [
            'label' => 'Slug',
            'help-text' => 'Kleinbuchstaben, Ziffern und Bindestriche. Benennt den Tenant im Scope tenant:{slug}; leer gelassen wird er aus dem Namen abgeleitet.',
        ],
        'owner' => [
            'label' => 'E-Mail des Owners',
            'help-text' => 'Optional. Ein User dieses Realms, der erstes Mitglied wird und die Owner-Rollen erhält.',
        ],
        'member' => [
            'label' => 'E-Mail',
            'help-text' => 'Der User muss bereits zu diesem Realm gehören.',
        ],
        'roles' => [
            'label' => 'Rollen im Tenant',
        ],
    ],
    'members' => [
        'add' => ['label' => 'Mitglied hinzufügen'],
        'edit' => ['label' => 'Rollen bearbeiten'],
        'remove' => [
            'label' => 'Mitglied entfernen',
            'confirm' => [
                'title' => 'Dieses Mitglied entfernen?',
                'description' => 'Der User verliert alle Rollen in diesem Tenant und kann nicht mehr in ihm handeln.',
            ],
        ],
        'added' => 'Mitglied gespeichert.',
        'updated' => 'Rollen aktualisiert.',
        'removed' => 'Mitglied entfernt.',
    ],
    'detail' => [
        'description' => 'Tenant von :realm.',
        'scope' => 'Scope',
        'yes' => 'Ja',
        'no' => 'Nein',
        'settings' => [
            'heading' => 'Tenant',
            'subtitle' => 'Clients fordern diesen Scope an, um im Tenant zu handeln.',
        ],
        'members' => [
            'heading' => 'Mitglieder',
            'empty' => 'Noch keine Mitglieder.',
        ],
    ],
];
