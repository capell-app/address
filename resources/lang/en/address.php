<?php

declare(strict_types=1);

return [
    'delete_bulk_modal' => [
        'heading' => 'Delete these addresses?',
        'description' => 'Each address leaves the list, and a site that uses it no longer shows an address. You can restore them with the deleted records filter.',
    ],
    'delete_modal' => [
        'heading' => 'Delete this address?',
        'description' => 'The address leaves the list. You can restore it with the deleted records filter.',
        'used_by' => 'Used by :sites. Without it, that site shows no address, and its settings ask for another one the next time they are saved.',
    ],
    'force_delete_bulk_modal' => [
        'heading' => 'Permanently delete these addresses?',
        'description' => 'Each address is deleted for good, and a site that uses it no longer shows an address. This cannot be undone.',
    ],
];
