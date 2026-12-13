// dropdown Tipe Usaha di halaman Register
function toggleDropdown(){
    var menu = document.getElementById("dropdownMenu");
    if(menu.style.display == "block"){
        menu.style.display = "none";
    } else {
        menu.style.display = "block";
    }
}

function chooseType(value, label){
    document.getElementById("business_type").value = value;
    document.getElementById("dropdownText").innerHTML = label;
    document.getElementById("dropdownMenu").style.display = "none";
}
