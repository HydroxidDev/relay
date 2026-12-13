<?php
// Entry point - redirect to chat if logged in, login if not
include 'functions.php';
startSession();
if (currentUser()) {
    redirect('chat.php');
} else {
    redirect('login.php');
}
