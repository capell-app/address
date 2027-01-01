<?php

declare(strict_types=1);

return [
    'delete_bulk_modal' => [
        'heading' => 'Diese Adressen löschen?',
        'description' => 'Jede Adresse verschwindet aus der Liste, und eine Website, die sie verwendet, zeigt keine Adresse mehr. Sie können sie über den Filter für gelöschte Datensätze wiederherstellen.',
    ],
    'delete_modal' => [
        'heading' => 'Diese Adresse löschen?',
        'description' => 'Die Adresse verschwindet aus der Liste. Sie können sie über den Filter für gelöschte Datensätze wiederherstellen.',
        'used_by' => 'Verwendet von :sites. Ohne sie zeigt diese Website keine Adresse, und ihre Einstellungen verlangen beim nächsten Speichern eine andere.',
    ],
    'force_delete_bulk_modal' => [
        'heading' => 'Diese Adressen endgültig löschen?',
        'description' => 'Jede Adresse wird endgültig gelöscht, und eine Website, die sie verwendet, zeigt keine Adresse mehr. Dies kann nicht rückgängig gemacht werden.',
    ],
];
