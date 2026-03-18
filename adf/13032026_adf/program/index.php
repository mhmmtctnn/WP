<?php 


// Set no-cache headers to prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

function fetchAndSaveHTML($lang) {
    $url = "https://program.antalyadf.org/adf2025program?lang=" . $lang;
    $filename = "program_" . $lang . ".html";
    
    if (file_exists($filename)) {
        return $filename;
    }
    
}

function displayContent($filename) {
    if (file_exists($filename)) {
        $content = file_get_contents($filename);
        $content = str_replace("/Content/style.css", "style.css", $content);
        $content = str_replace("<body>","<style>body{background-color:white !important;} .modal {background-color: rgb(174 145 67 / 90%); } </style><body>",$content);
        echo $content;
    } else {
        echo "File not found: " . $filename;
    }
}

$trFile = fetchAndSaveHTML("tr");
$enFile = fetchAndSaveHTML("en");

$lang = isset($_GET['lang']) && $_GET['lang'] == 'tr' ? 'tr' : 'en';
displayContent($lang == 'tr' ? $trFile : $enFile);
?>
     <script>window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-T23QL0Y7LL');</script> 