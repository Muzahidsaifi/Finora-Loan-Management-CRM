<?php
// Business defaults. Adjust before onboarding a new office.
return [
 'brand'=>'Finora',
 'products'=>['Home','Personal','Vehicle','Business'],
 // Optional exact labels, for example ['Identity proof','Income proof'].
 // Empty means at least one verified file, no pending files.
 'requiredDocuments'=>[]
];
