<?php

declare(strict_types=1);

return [
    'delete_bulk_modal' => [
        'heading' => 'Delete these addresses?',
        'description' => 'Hides each selected address from address lists. Restore it from the deleted records filter. No formatted address copy is created for records that reference it.',
    ],
    'delete_modal' => [
        'heading' => 'Delete this address?',
        'description' => 'Hides the address from address lists. Restore it from the deleted records filter. No formatted address copy is created for records that reference it.',
    ],
    'force_delete_bulk_modal' => [
        'heading' => 'Permanently delete these addresses?',
        'description' => 'Permanently removes each selected address. Records that reference it can no longer load it, and no formatted address copy is created. This cannot be undone.',
    ],
];
