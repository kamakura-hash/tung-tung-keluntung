<?php
//File ini tidak punya tampilan, tugasnya cuma mengubah isi cart lalu mengalihkan page
require_once "includes/init.php";
//Cart hanya untuk toko yang membership-nya masih aktif
requireRole("member");
if(!hasActiveMembership($conn, $_SESSION['user_id'])){
    header("Location: paket.php");
    exit();
}

//Bagian pertama: perubahan yang datang dari page Keranjang. Cart disimpan di session, ID produk jadi key. Masih ingat session di PPT sesi 7? Nah, itu dipakai di sini
if($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['qty'])){
    //Jumlah yang diketik manual disimpan, asal angkanya lebih dari 0. Cara ini diajarkan di PPT sesi 7 tentang perulangan (looping)
    foreach($_POST['qty'] as $id => $value){
        //ID dipaksa jadi angka, isinya dibuang spasinya
        $id = (int) $id;
        $value = trim($value);
        //Hanya diproses kalau barangnya ada di cart dan angkanya valid
        if(isset($_SESSION['cart'][$id]) && isOnlyNumbers($value) && $value > 0){
            $_SESSION['cart'][$id] = (int) $value;
        }
    }
    //Button + menambah 1
    if(isset($_POST['plus']) && isset($_SESSION['cart'][(int) $_POST['plus']])){
        $id = (int) $_POST['plus'];
        $_SESSION['cart'][$id] = $_SESSION['cart'][$id] + 1;
    }
    //Button - mengurangi 1, tapi tidak boleh sampai di bawah 1
    if(isset($_POST['minus']) && isset($_SESSION['cart'][(int) $_POST['minus']])){
        $id = (int) $_POST['minus'];
        if($_SESSION['cart'][$id] > 1){
            $_SESSION['cart'][$id] = $_SESSION['cart'][$id] - 1;
        }
    }
    //Setelah diubah, dicek lagi supaya tidak melebihi stok. Kalau lebih, dipotong sesuai stok
    foreach($_SESSION['cart'] as $id => $qty){
        $id = (int) $id;
        //Ambil data produk untuk tahu stoknya
        $product = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE product_id = $id"));
        if($product && $qty > $product['stock']){
            //Jumlahnya disamakan dengan stok, lalu siapkan pesan peringatan
            $_SESSION['cart'][$id] = (int) $product['stock'];
            $_SESSION['cart_error'] = "Stok " . $product['brand'] . " tinggal " . $product['stock'] . " " . $product['unit'];
        }
    }
    //Hapus satu barang, atau kosongkan semuanya. unset artinya menghapus dari session
    if(isset($_POST['remove'])){
        //Keluarkan satu barang dari cart
        unset($_SESSION['cart'][(int) $_POST['remove']]);
    }
    if(isset($_POST['clear']) || count($_SESSION['cart']) == 0){
        //Cart dikosongkan
        unset($_SESSION['cart']);
    }
    //Redirect supaya kalau di-refresh, form tidak terkirim dua kali
    header("Location: order.php");
    exit();
}
//Bagian kedua: tambah produk dari home, katalog, atau detail produk
$back = "index.php";
if($_SERVER['REQUEST_METHOD'] == "POST"){
    //Tentukan mau dikembalikan ke page mana setelah ditambahkan
    if($_POST['from'] == "katalog.php"){
        //Dari katalog: kembali ke kategori yang sama
        $back = "katalog.php?category_id=" . (int) $_POST['category_id'];
    } else if($_POST['from'] == "order.php"){
        $back = "order.php";
    } else if($_POST['from'] == "beranda.php"){
        $back = "beranda.php";
    }
    $productId = (int) $_POST['product_id'];
    $product = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE product_id = $productId"));
    //Cuma bisa ditambah kalau kategorinya buka hari ini dan belum lewat jam tutup
    if($product && isOpenToday($conn, $product['category_id']) && date("H") < $deadlineHour){
        //Default tambah 1, kecuali user memilih jumlah sendiri
        $add = 1;
        if(isset($_POST['amount']) && isOnlyNumbers($_POST['amount']) && $_POST['amount'] > 0){
            //Jumlah yang dipilih user
            $add = (int) $_POST['amount'];
        }
        $qty = $add;
        //Kalau produknya sudah ada di cart, jumlahnya dijumlahkan. Referensinya PPT sesi 7 bagian array
        if(isset($_SESSION['cart'][$productId])){
            $qty = $_SESSION['cart'][$productId] + $add;
        }
        //Masuk cart kalau stok cukup, sekalian siapkan pesan yang akan muncul di pop up
        if($qty <= $product['stock']){
            //Simpan ke cart
            $_SESSION['cart'][$productId] = $qty;
            $_SESSION['flash'] = $product['brand'] . " " . $product['product_name'] . " masuk keranjang (" . $qty . " " . $product['unit'] . ")";
        } else{
            $_SESSION['cart_error'] = "Stok " . $product['brand'] . " tinggal " . $product['stock'] . " " . $product['unit'];
        }
    }
}
//Kembalikan user ke page asalnya
header("Location: " . $back);
exit();
?>
