// slideshow dengan tombol sebelumnya dan berikutnya
var slideNumber = 0;
var slideTotal = 3;

function showSlide(){
    for(var i = 0; i < slideTotal; i++){
        document.getElementById("slide" + i).style.display = "none";
    }
    document.getElementById("slide" + slideNumber).style.display = "flex";
    document.getElementById("slideCount").innerHTML = (slideNumber + 1) + " / " + slideTotal;
}

function nextSlide(){
    slideNumber = slideNumber + 1;
    if(slideNumber == slideTotal){
        slideNumber = 0;
    }
    showSlide();
}

function previousSlide(){
    slideNumber = slideNumber - 1;
    if(slideNumber < 0){
        slideNumber = slideTotal - 1;
    }
    showSlide();
}
