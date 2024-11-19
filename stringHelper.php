<?php
function getSnakeCase($str):string {
    return str_replace(' ', '_', $str);
}

function getSpacedString($str):string {
    return str_replace('_', ' ', $str);
}
