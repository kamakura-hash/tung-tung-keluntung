// dipakai semua dropdown di website
function toggleDropdown(box){
    const menu = document.getElementById(box + "Menu");
    const open = menu.style.display == "block";
    const menus = document.querySelectorAll(".select-menu");
    for(let i = 0; i < menus.length; i++){
        menus[i].style.display = "none";
    }
    if(!open){
        menu.style.display = "block";
    }
}

function chooseDropdown(box, button){
    const items = document.querySelectorAll("#" + box + "Menu button");
    for(let i = 0; i < items.length; i++){
        items[i].className = "";
    }
    button.className = "select-active";
    document.getElementById(box + "Value").value = button.value;
    document.getElementById(box + "Text").innerHTML = button.innerHTML;
    document.getElementById(box + "Menu").style.display = "none";
}

// dropdown kategori: tulisan tombol mengikuti pilihan
function chooseCategory(list){
    document.getElementById("kategoriText").innerHTML = list.options[list.selectedIndex].innerHTML;
    document.getElementById("kategoriMenu").style.display = "none";
    // di kotak pencarian, memilih kategori langsung menampilkan produknya
    if(list.form.className == "search-bar"){
        list.form.submit();
    }
}
