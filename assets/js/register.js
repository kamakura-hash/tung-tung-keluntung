//Dijalankan otomatis begitu page register selesai dimuat
window.onload = function(){
    //Ambil input password lalu langsung tampilkan hint-nya. Bisa dilihat lagi di PPT sesi 6, materi querySelector
    var kotak = document.querySelector("#password");
    //Panggil sekali supaya hint langsung tampil
    cekPassword(kotak);
    //Pesan di console browser, buat ngecek script-nya jalan
    console.log("Formulir daftar siap");
};
//Petunjuk live waktu mengetik password
function cekPassword(kotak){
    //minLength diambil dari atribut input, diubah jadi angka
    var minimal = Number(kotak.minLength);
    //Selisih panjang minimal dengan jumlah huruf yang sudah diketik
    var sisa = minimal - kotak.value.length;
    //Elemen tempat hint ditulis
    var petunjuk = document.getElementById("passwordHint");
    //Operator ternary: kalau masih kurang tampilkan sisanya, kalau sudah cukup ganti tulisan dan warnanya. Masih ingat operator ternary (if singkat) di PPT sesi 5? Nah, itu dipakai di sini
    petunjuk.innerHTML = sisa > 0 ? "Minimal " + minimal + " karakter, kurang " + sisa + " lagi" : "Panjang password sudah cukup";
    //Class-nya ikut diganti supaya warnanya berubah
    petunjuk.className = sisa > 0 ? "field-hint" : "field-hint field-hint-ok";
}
//Muncul waktu kursor masuk ke input telepon (onfocus). Cara ini diajarkan di PPT sesi 6 tentang event di JavaScript
function tampilPetunjukTelepon(){
    document.getElementById("phoneHint").innerHTML = "Angka saja, 10 - 13 digit";
    document.getElementById("phoneHint").className = "field-hint";
}
//Dijalankan waktu kursor keluar dari input telepon (onblur)
function cekTelepon(kotak){
    var nomor = kotak.value;
    //salah = jumlah karakter yang bukan angka, i = posisi yang sedang dicek
    var salah = 0;
    var i = 0;
    //Pakai while untuk memeriksa nomor satu karakter demi satu, yang bukan angka dihitung. Referensinya PPT sesi 6 bagian validasi angka
    while(i < nomor.length){
        //Di luar rentang 0 sampai 9 berarti bukan angka
        if(nomor[i] < "0" || nomor[i] > "9"){
            salah = salah + 1;
        }
        //i++ supaya maju ke karakter berikutnya. Tanpa ini looping tidak berhenti
        i++;
    }
    var petunjuk = document.getElementById("phoneHint");
    //Kalau ada yang salah, kasih tahu jumlahnya. Kalau bersih, hint dikosongkan
    if(salah > 0){
        petunjuk.innerHTML = "Ada " + salah + " karakter yang bukan angka";
        petunjuk.className = "field-hint field-hint-wrong";
    } else{
        petunjuk.innerHTML = "";
    }
}
//Cek terakhir sebelum form dikirim. Code ini sama kayak materi PPT sesi 6 tentang validasi form pakai JavaScript
function cekDaftar(){
    //Ambil isi kedua input password
    var password = document.getElementById("password").value;
    var ulang = document.getElementById("confirm_password").value;
    //return false artinya form batal dikirim, jadi user tidak perlu reload untuk memperbaiki
    if(password != ulang){
        //alert memunculkan kotak peringatan di browser
        alert("Konfirmasi password harus sama");
        return false;
    }
    //return true artinya form boleh dikirim
    return true;
}
