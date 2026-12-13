// petunjuk isian di halaman daftar
window.onload = function(){
    var kotak = document.querySelector("#password");
    cekPassword(kotak);
    console.log("Formulir daftar siap");
};

// dipanggil setiap kali tombol dilepas di kotak password
function cekPassword(kotak){
    var minimal = Number(kotak.minLength);
    var sisa = minimal - kotak.value.length;
    var petunjuk = document.getElementById("passwordHint");
    petunjuk.innerHTML = sisa > 0 ? "Minimal " + minimal + " karakter, kurang " + sisa + " lagi" : "Panjang password sudah cukup";
    petunjuk.className = sisa > 0 ? "field-hint" : "field-hint field-hint-ok";
}

function tampilPetunjukTelepon(){
    document.getElementById("phoneHint").innerHTML = "Angka saja, 10 - 13 digit";
    document.getElementById("phoneHint").className = "field-hint";
}

// setelah pindah dari kotak telepon, hitung berapa karakter yang bukan angka
function cekTelepon(kotak){
    var nomor = kotak.value;
    var salah = 0;
    var i = 0;
    while(i < nomor.length){
        if(nomor[i] < "0" || nomor[i] > "9"){
            salah = salah + 1;
        }
        i++;
    }
    var petunjuk = document.getElementById("phoneHint");
    if(salah > 0){
        petunjuk.innerHTML = "Ada " + salah + " karakter yang bukan angka";
        petunjuk.className = "field-hint field-hint-wrong";
    } else{
        petunjuk.innerHTML = "";
    }
}

// sebelum formulir dikirim
function cekDaftar(){
    var password = document.getElementById("password").value;
    var ulang = document.getElementById("confirm_password").value;
    if(password != ulang){
        alert("Konfirmasi password harus sama");
        return false;
    }
    return true;
}
