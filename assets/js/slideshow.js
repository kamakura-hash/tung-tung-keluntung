//slideNumber = slide yang sedang tampil (pakai let karena berubah), slideTotal = jumlah slide (const). Materinya ada di PPT sesi 5, pas bahas variabel let dan const
let slideNumber = 0;
const slideTotal = 3;
//Sembunyikan semua slide dulu, lalu tampilkan yang nomornya sedang aktif. Ini pakai ilmu dari PPT sesi 6 soal getElementById
function showSlide(){
    //Sembunyikan semua slide
    for(let i = 0; i < slideTotal; i++){
        document.getElementById("slide" + i).style.display = "none";
    }
    //Tampilkan slide yang aktif
    document.getElementById("slide" + slideNumber).style.display = "flex";
}
//Penanda apakah banner sedang disorot mouse
var sedangDibaca = false;
//Dipanggil dari onmouseover dan onmouseout di banner
function jedaSlide(jeda){
    sedangDibaca = jeda;
}
//Pindah ke slide berikutnya. Kalau sedang dibaca, tidak usah pindah
function nextSlide(){
    if(sedangDibaca){
        return;
    }
    //Selama belum slide terakhir, nomornya ditambah 1. Kalau sudah di ujung, balik ke awal. Konsepnya sama dengan PPT sesi 5, yaitu operator logika
    if(slideNumber >= 0 && slideNumber < slideTotal - 1){
        slideNumber = slideNumber + 1;
    } else{
        slideNumber = 0;
    }
    //Tampilkan slide yang baru
    showSlide();
}
//setInterval menjalankan nextSlide terus-menerus setiap 5000 milidetik (5 detik)
setInterval(nextSlide, 5000);
