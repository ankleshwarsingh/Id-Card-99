<?php
$conn = new mysqli("localhost","root","","live_id_card_99");
if($conn->connect_error){
    die("DB Error");
}