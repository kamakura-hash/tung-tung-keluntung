<?php
//Jalankan query hitung, lalu ambil angka di kolom pertamanya
function countRows($conn, $query){
    //Jalankan query-nya, hasilnya diambil sebagai array bernomor (kolom pertama = indeks 0)
    $row = mysqli_fetch_row(mysqli_query($conn, $query));
    //(int) mengubah hasilnya jadi angka
    return (int) $row[0];
}
//Tulisan hari, tanggal, dan jam sekarang untuk pojok dashboard
function dashDate(){
    //Gabungkan nama hari, tanggal, bulan, tahun, dan jam jadi satu kalimat
    $now = dayName(date("l")) . ", " . date("j") . " " . monthName(date("F")) . " " . date("Y") . " &middot; " . date("H.i") . " WIB";
    //Dibungkus span supaya bisa diberi style
    return '<span class="dash-date">' . $now . '</span>';
}
//Judul panel beserta keterangan jumlah, dipakai Admin dan distributor
function dashTitle($heading, $count = ""){
    //Cetak judul, angka kecil di sebelahnya, lalu tanggal hari ini di kanan
    echo '<div class="panel-top"><h2>' . e($heading) . ' <span>' . e($count) . '</span></h2>' . dashDate() . '</div>';
}
//Kotak ringkasan: label, angka besar, titik warna, dan catatan kecil
function dashStat($label, $value, $dot, $note){
    //Susun kotaknya: label di atas, angka besar, lalu titik warna dan catatan
    echo '<div class="stat"><p>' . e($label) . '</p><b>' . e($value) . '</b><span class="key ' . $dot . '">' . e($note) . '</span></div>';
}
//Tab filter di atas table. Pilihan dikirim lewat URL (?filter=...). Referensinya PPT sesi 7 bagian perulangan (looping)
function dashTabs($page, $tabs, $count, $filter){
    //Buka wadah tab
    echo '<div class="filter-tabs">';
    //Satu tab dibuat untuk tiap isi $tabs. $key dipakai di URL, $label jadi tulisan tab-nya
    foreach($tabs as $key => $label){
        //Kalau tab ini yang lagi dipilih, dikasih class filter-active. Kalau bukan, dikosongkan (operator ternary)
        $active = $filter == $key ? ' class="filter-active"' : '';
        //Cetak link tab: URL-nya page?filter=key, isinya tulisan tab dan jumlah datanya
        echo '<a href="' . $page . '?filter=' . $key . '"' . $active . '>' . e($label) . ' <span>' . $count[$key] . '</span></a>';
    }
    //Tutup wadah tab
    echo '</div>';
}
?>
