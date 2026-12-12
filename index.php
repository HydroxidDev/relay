<?php

// Entry point: redirect to chat or login depending on session.
require_once 'config.php';
require_once 'functions.php';

startSession();

if (currentUser()) {
    redirect('chat.php');
} else {
    redirect('login.php');
}
