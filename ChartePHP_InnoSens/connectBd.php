<?php

try {
    $conn= new PDO ('mysql:host=localhost;dbname=innosens; charset=UTF8',$user, $pass, 
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
}
catch (PDOException $e) {
    echo "Erreur: ".$e->getMessage()."<br>" ;
    die() ;
}

?>