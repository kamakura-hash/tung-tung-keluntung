//Pindah halaman di pop up sambutan
function showIntro(page){
    //Kedua halaman disembunyikan dan titiknya dimatikan dulu
    for(let i = 1; i <= 2; i++){
        document.getElementById("introPage" + i).style.display = "none";
        document.getElementById("introDot" + i).className = "intro-dot";
    }
    //Lalu yang dipilih ditampilkan beserta titik aktifnya. Konsepnya sama dengan PPT sesi 6, yaitu getElementById
    document.getElementById("introPage" + page).style.display = "block";
    //Titik yang sesuai page diberi class aktif
    document.getElementById("introDot" + page).className = "intro-dot intro-dot-active";
}
//Tutup pop up sambutan supaya home kelihatan
function closeIntro(){
    document.getElementById("intro").style.display = "none";
}
