// slideshow berganti sendiri tiap 5 detik
let slideNumber = 0;
const slideTotal = 3;

function showSlide(){
    for(let i = 0; i < slideTotal; i++){
        document.getElementById("slide" + i).style.display = "none";
    }
    document.getElementById("slide" + slideNumber).style.display = "flex";
}

// selama kursor ada di atas banner, slide tidak berganti
var sedangDibaca = false;

function jedaSlide(jeda){
    sedangDibaca = jeda;
}

function nextSlide(){
    if(sedangDibaca){
        return;
    }
    if(slideNumber >= 0 && slideNumber < slideTotal - 1){
        slideNumber = slideNumber + 1;
    } else{
        slideNumber = 0;
    }
    showSlide();
}

setInterval(nextSlide, 5000);
