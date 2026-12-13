// pop up sambutan sebelum masuk beranda
function showIntro(page){
    for(var i = 1; i <= 2; i++){
        document.getElementById("introPage" + i).style.display = "none";
        document.getElementById("introDot" + i).className = "intro-dot";
    }
    document.getElementById("introPage" + page).style.display = "block";
    document.getElementById("introDot" + page).className = "intro-dot intro-dot-active";
}

function closeIntro(){
    document.getElementById("intro").style.display = "none";
}
