<?php
include "abreconexao.php";

$q = $_GET["q"];
$a = [];

$sql = "SELECT email FROM Utilizador";
$result = mysqli_query($conn, $sql);
while ($row = mysqli_fetch_assoc($result)) {
    $a[] = $row["email"];
}

mysqli_close($conn);

$hint = "";

if ($q !== "") {
    $q = strtolower($q);
    $len = strlen($q);
    foreach ($a as $email) {
        if (stristr($q, substr($email, 0, $len))) {
            if ($hint === "") {
                $hint = $email;
            } else {
                $hint .= ", $email";
            }
        }
    }
}

echo $hint === "" ? "no suggestion" : $hint;
?>