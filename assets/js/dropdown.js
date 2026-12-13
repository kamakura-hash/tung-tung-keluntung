// dipakai semua dropdown di website
function toggleDropdown(box){
    var menu = document.getElementById(box + "Menu");
    var open = menu.style.display == "block";
    var menus = document.querySelectorAll(".select-menu");
    for(var i = 0; i < menus.length; i++){
        menus[i].style.display = "none";
    }
    if(!open){
        menu.style.display = "block";
    }
}

function chooseDropdown(box, button){
    var items = document.querySelectorAll("#" + box + "Menu button");
    for(var i = 0; i < items.length; i++){
        items[i].className = "";
    }
    button.className = "select-active";
    document.getElementById(box + "Value").value = button.value;
    document.getElementById(box + "Text").innerHTML = button.innerHTML;
    document.getElementById(box + "Menu").style.display = "none";
}
