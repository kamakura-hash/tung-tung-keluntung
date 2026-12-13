// dropdown kategori di kolom pencarian
function toggleCategory(){
    var menu = document.getElementById("categoryMenu");
    if(menu.style.display == "block"){
        menu.style.display = "none";
    } else {
        menu.style.display = "block";
    }
}

function chooseCategory(value, button){
    var items = document.querySelectorAll("#categoryMenu button");
    for(var i = 0; i < items.length; i++){
        items[i].className = "";
    }
    button.className = "category-active";
    document.getElementById("category_id").value = value;
    document.getElementById("categoryText").innerHTML = button.innerHTML;
    document.getElementById("categoryMenu").style.display = "none";
}
