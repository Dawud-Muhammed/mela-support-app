<?php

$disk = env('CASE_EVIDENCE_DISK', env('TICKET_EVIDENCE_DISK', 'local'));

return [
    'disk' => $disk,
    'max_upload_kib' => $disk === 'vercel-blob' ? 4096 : 20480,
    'blob_store_id' => env('BLOB_STORE_ID'),
    'blob_token' => env('BLOB_READ_WRITE_TOKEN'),
    'oidc_token' => env('VERCEL_OIDC_TOKEN'),
];
