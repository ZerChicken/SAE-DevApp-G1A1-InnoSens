<?php

define("USERNAME","root");
define("PASSWORD","root");
define("HOST","localhost");
define("PORT","3306");
define("DBNAME","innosens");
define("CHARSET","UTF8");



try {
    $conn= new PDO ('mysql:host='.HOST.';dbname='.DBNAME.';charset='.CHARSET,USERNAME,PASSWORD, 
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
}
catch (PDOException $e) {
    echo "Erreur: ".$e->getMessage()."<br>" ;
    die() ;
}

?>