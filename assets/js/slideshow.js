// slideshow berganti sendiri tiap 5 detik
var slideNumber = 0;
var slideTotal = 3;

function showSlide(){
    for(var i = 0; i < slideTotal; i++){
        document.getElementById("slide" + i).style.display = "none";
    }
    document.getElementById("slide" + slideNumber).style.display = "flex";
}

function nextSlide(){
    slideNumber = slideNumber + 1;
    if(slideNumber == slideTotal){
        slideNumber = 0;
    }
    showSlide();
}

setInterval(nextSlide, 5000);
