<?php

/**
 * @throws Exception
 */
function getDateFromString($dateString): string
{
    try {
        $indonesianMonths = [
            "Januari", "Februari", "Maret", "April", "Mei", "Juni",
            "Juli", "Agustus", "September", "Oktober", "November", "Desember"
        ];
        // Split the string into parts
        list($day, $monthName, $year) = explode(' ', $dateString);
        // Find the corresponding month number
        $monthNumber = array_search($monthName, $indonesianMonths);
        if ($monthNumber === false) {
            throw new Exception("Bulan tidak valid!");
        }
        $date =  DateTime::createFromFormat('Y-m-d', "$year-$monthNumber-$day");

        if ($date) {
            return $date->format('Y-m-d'); // Output in ISO format
        } else {
            throw new Exception("Terjadi kesalahan ketika parsing tanggal!");
        }
    }catch (Exception $e){
        throw new Exception($e->getMessage());
    }
}

/**
 * @throws Exception
 */
function getStringFromDate($date): string
{
    try {
        $indonesianMonths = [
            "Januari", "Februari", "Maret", "April", "Mei", "Juni",
            "Juli", "Agustus", "September", "Oktober", "November", "Desember"
        ];
        $day = $date->format('d');
        $year = $date->format('Y');
        $month = $indonesianMonths[(int)$date->format('m')];
        return "$day $month $year";
    }catch (Exception $e){
        throw new Exception($e->getMessage());
    }
}