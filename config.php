<?php
// Скопируйте реквизиты базы из панели InfinityFree.
const DB_HOST = 'sql304.infinityfree.com';
const DB_NAME = 'if0_43715421_technosfera';
const DB_USER = 'if0_43715421';
const DB_PASS = '100XBoX100';

const SITE_NAME = 'Technosfera';
const BASE_URL = '';
date_default_timezone_set('Europe/Moscow');
ini_set('display_errors', '0');
set_exception_handler(static function (Throwable $e): void {
    error_log($e->getMessage());
    http_response_code(500);
    echo 'Не удалось выполнить запрос. Проверьте подключение к базе данных и импорт таблиц.';
});
