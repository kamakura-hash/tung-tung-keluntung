<?php
// fungsi bantu halaman dashboard Admin dan distributor
function countRows($conn, $query){
    $row = mysqli_fetch_row(mysqli_query($conn, $query));
    return (int) $row[0];
}
// hari, tanggal, dan jam sekarang
function dashDate(){
    $now = dayName(date("l")) . ", " . date("j") . " " . monthName(date("F")) . " " . date("Y") . " &middot; " . date("H.i") . " WIB";
    return '<span class="dash-date">' . $now . '</span>';
}
// judul kotak utama, dengan hari dan tanggal di kanannya
function dashTitle($heading, $count = ""){
    echo '<div class="panel-top"><h2>' . e($heading) . ' <span>' . e($count) . '</span></h2>' . dashDate() . '</div>';
}

// kartu ringkasan angka di atas halaman
function dashStat($label, $value, $dot, $note){
    echo '<div class="stat"><p>' . e($label) . '</p><b>' . e($value) . '</b><span class="key ' . $dot . '">' . e($note) . '</span></div>';
}
// tab saringan: $tabs = kunci => nama, $count = kunci => jumlah
function dashTabs($page, $tabs, $count, $filter){
    echo '<div class="filter-tabs">';
    foreach($tabs as $key => $label){
        $active = $filter == $key ? ' class="filter-active"' : '';
        echo '<a href="' . $page . '?filter=' . $key . '"' . $active . '>' . e($label) . ' <span>' . $count[$key] . '</span></a>';
    }
    echo '</div>';
}
?>
