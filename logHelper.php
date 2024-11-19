<?php
function getDateForLog(): string {
    $currentDate = new DateTime();
    $day = $currentDate->format('d');
    $year = $currentDate->format('Y');

    // List of month names in Indonesian
    $indonesianMonths = [
        1 => "Januari", "Februari", "Maret", "April", "Mei", "Juni",
        "Juli", "Agustus", "September", "Oktober", "November", "Desember"
    ];

    // Get the month as an integer and map it to Indonesian month name
    $month = $indonesianMonths[(int)$currentDate->format('m')];

    return "$day $month $year";
}
function getTimeForLog(): string
{
    $now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
    return $now->format('H:i:s');
}
