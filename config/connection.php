<?php
//Data untuk masuk ke MySQL: pakai environment variable jika di-hosting (Docker/Altare), atau default XAMPP lokal
$host = getenv("DB_HOST") ?: (getenv("MYSQL_HOST") ?: "localhost");
$user = getenv("DB_USER") ?: (getenv("MYSQL_USER") ?: "root");
$password = getenv("DB_PASS") !== false ? getenv("DB_PASS") : (getenv("MYSQL_PASSWORD") !== false ? getenv("MYSQL_PASSWORD") : "");
$database = getenv("DB_NAME") ?: (getenv("MYSQL_DATABASE") ?: "ttk_db");
$port = (int)(getenv("DB_PORT") ?: (getenv("MYSQL_PORT") ?: 3306));

//Sambungkan PHP ke database ttk_db. Gunakan TLS saat terhubung ke host remote (mis. Altare MySQL)
$conn = mysqli_init();
$useSsl = ($host !== "localhost" && $host !== "127.0.0.1") || getenv("DB_SSL") === "true" || strpos((string)getenv("MYSQL_URL"), "ssl-mode=REQUIRED") !== false;
if($useSsl){
    mysqli_ssl_set($conn, null, null, null, null, null);
    @mysqli_real_connect($conn, $host, $user, $password, $database, $port, null, MYSQLI_CLIENT_SSL | MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT);
}else{
    @mysqli_real_connect($conn, $host, $user, $password, $database, $port);
}
//Kalau gagal tersambung, program dihentikan dan penyebabnya ditampilkan
if(mysqli_connect_errno()){
    //die menghentikan script dan menampilkan pesan errornya
    die("Database connection failed: " . mysqli_connect_error());
}
?>
