<?php
  $servername = "appserver-01.alunos.di.fc.ul.pt";
  $username = "asw16";
  $password = "aswgrupo16";
  $dbname = "asw16";
  // Cria a ligação à BD
  $conn = new mysqli($servername, $username, $password, $dbname);
  // Verifica a ligação à BD
  if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
  }
?>