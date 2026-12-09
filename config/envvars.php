<?php

return [
    'tns_connection' => env('DB_FIREBIRD_TNS_CONNECTION', ''),
    'mail_subject' => env('MAIL_SUBJECT', ''),
    'external_files_disk_name' => env('EXTERNAL_FILES_DISK_NAME', ''),
    'third_management_url' => env('THIRD_MANAGEMENT_URL', ''),
    'reset_password_url' => env('RESET_PASSWORD_URL', ''),
    'request_reset_password_url' => env('REQUEST_RESET_PASSWORD_URL', ''),
];

?>