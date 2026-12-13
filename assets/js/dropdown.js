//Buka tutup daftar pilihan dropdown. Parameter box dipakai untuk tahu dropdown mana yang diklik
function toggleDropdown(box){
    //Ambil elemen daftar milik dropdown ini
    const menu = document.getElementById(box + "Menu");
    //Simpan dulu kondisinya, lagi terbuka atau tidak
    const open = menu.style.display == "block";
    //Semua dropdown ditutup dulu, supaya tidak ada dua daftar yang terbuka bersamaan. Code ini sama kayak materi PPT sesi 6 tentang querySelectorAll
    const menus = document.querySelectorAll(".select-menu");
    //Looping semua daftar dropdown di page
    for(let i = 0; i < menus.length; i++){
        menus[i].style.display = "none";
    }
    //Baru dibuka kalau tadinya tertutup
    if(!open){
        menu.style.display = "block";
    }
}
//Dipanggil waktu salah satu pilihan diklik
function chooseDropdown(box, button){
    //Ambil semua button pilihan di dalam dropdown ini
    const items = document.querySelectorAll("#" + box + "Menu button");
    //Tanda "sedang dipilih" dihapus dari semua button, lalu diberikan ke button yang baru
    for(let i = 0; i < items.length; i++){
        items[i].className = "";
    }
    button.className = "select-active";
    //Value-nya disimpan ke input hidden (ini yang dikirim form), tulisannya dipasang di button. Materinya ada di PPT sesi 6, pas bahas getElementById
    document.getElementById(box + "Value").value = button.value;
    document.getElementById(box + "Text").innerHTML = button.innerHTML;
    document.getElementById(box + "Menu").style.display = "none";
}
//Khusus dropdown kategori. Tulisannya diganti sesuai option yang dipilih
function chooseCategory(list){
    //innerHTML mengganti tulisan di dalam elemen
    document.getElementById("kategoriText").innerHTML = list.options[list.selectedIndex].innerHTML;
    //Daftar ditutup
    document.getElementById("kategoriMenu").style.display = "none";
    //Kalau dipakai di search bar, form langsung di-submit supaya produknya muncul tanpa klik Cari. Ini pakai ilmu dari PPT sesi 6 soal event di JavaScript
    if(list.form.className == "search-bar"){
        list.form.submit();
    }
}
