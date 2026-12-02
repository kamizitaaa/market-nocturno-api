<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Firebase / Google Cloud
    |--------------------------------------------------------------------------
    | The backend talks to Firebase with a service account (server credentials).
    | The JSON file must NEVER be committed. Keep it outside the repository or in
    | storage/app/private/firebase/ (ignored by git).
    */

    // Path to the service account JSON. Relative paths start at the project root.
    'credentials' => env('FIREBASE_CREDENTIALS'),

    // Optional. If empty, project_id is read from the credentials file.
    'project_id' => env('FIREBASE_PROJECT_ID'),

    // Example: my-project.firebasestorage.app
    'storage_bucket' => env('FIREBASE_STORAGE_BUCKET'),

    // Turn each service on only after the credentials are in place.
    'storage_enabled' => (bool) env('FIREBASE_STORAGE_ENABLED', false),
    'push_enabled' => (bool) env('FIREBASE_PUSH_ENABLED', false),

];
