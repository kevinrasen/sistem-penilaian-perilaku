<?php

use Shuchkin\SimpleXLSX;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$book = SimpleXLSX::parseFile($argv[1]);
if (! $book || $book->sheetsCount() !== 1) {
    fwrite(STDERR, 'File tidak valid atau memiliki lebih dari satu sheet.');
    exit(1);
}
$rows = [];
foreach ($book->readRowsEx(0) as $row) {
    if (count($rows) >= 501) {
        fwrite(STDERR, 'Maksimal 500 baris data. Tidak ada baris yang diimpor sebagian.');
        exit(1);
    }
    foreach ($row as $cell) {
        if (! empty($cell['f'])) {
            fwrite(STDERR, 'Formula tidak diperbolehkan.');
            exit(1);
        }
    }
    $rows[] = array_map(fn ($cell) => ['value' => $cell['value'], 'type' => $cell['type']], $row);
}
echo json_encode($rows, JSON_THROW_ON_ERROR);
