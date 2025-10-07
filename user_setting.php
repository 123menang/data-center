<?php
// Aksi default untuk tampilan terminal
$server_status = "READY";
$log_message = "System initiated. Waiting for user input...";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $server_status = "PROCESSING";
    $username = htmlspecialchars($_POST['username']);
    $rtp = htmlspecialchars($_POST['rtp_percent']);
    
    // Log pesan untuk simulasi terminal
    $log_message = "USER: $username\n";
    $log_message .= "ACTION: Initiating engine update...\n";
    $log_message .= "TARGET RTP: $rtp%\n";
    $log_message .= "SUBMITTING DATA to https://pgcair123.sql2.site/ ...";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Open Slot Engine - Server Console</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* CSS Umum */
        body {
            background-color: #000;
            color: #0F0;
            font-family: 'Consolas', 'Monospace', monospace;
            padding: 20px;
            margin: 0;
            font-size: 14px;
        }
        .console {
            background-color: #0A0A0A;
            border: 1px solid #0F0;
            padding: 15px;
            box-shadow: 0 0 10px rgba(0, 255, 0, 0.5);
            max-width: 600px; /* Lebar Maksimum untuk Desktop */
            margin: 0 auto;
        }
        .prompt {
            color: #0F0;
        }
        .header {
            color: #FF0;
            margin-bottom: 15px;
            text-align: center;
            border-bottom: 1px dashed #0F0;
            padding-bottom: 5px;
        }
        input[type="text"], select, button {
            background-color: #000;
            color: #0F0;
            border: 1px solid #0F0;
            padding: 5px;
            margin-bottom: 10px;
            width: 98%;
            box-sizing: border-box;
        }
        button {
            cursor: pointer;
            background-color: #004d00;
            transition: background-color 0.3s;
        }
        button:hover {
            background-color: #008000;
        }
        .log-output {
            white-space: pre-wrap;
            border: 1px dotted #0F0;
            padding: 10px;
            height: 150px; /* Sedikit diperluas */
            overflow-y: scroll;
            margin-top: 15px;
        }
        /* Toggle Switch Styling */
        .toggle-switch {
            display: flex;
            justify-content: space-between; /* Untuk mobile, geser switch ke kanan */
            align-items: center;
            margin-bottom: 8px;
            padding: 2px 0;
        }
        .switch {
            position: relative;
            display: inline-block;
            width: 40px;
            height: 18px;
            /* margin-left: 10px; (Dihapus agar rata kanan) */
        }
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #222;
            transition: .4s;
            border-radius: 18px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 12px;
            width: 12px;
            left: 3px;
            bottom: 3px;
            background-color: #0F0;
            transition: .4s;
            border-radius: 50%;
        }
        input:checked + .slider {
            background-color: #008000;
        }
        input:checked + .slider:before {
            transform: translateX(22px);
        }

        /* Loading/Update Animation */
        .loading-bar {
            height: 15px;
            background: #222;
            border: 1px solid #0F0;
            margin: 15px 0;
            display: none;
        }
        .progress {
            height: 100%;
            width: 0;
            background-color: #FF0;
            transition: width 0.1s linear;
        }
        
        /* === Media Query untuk Mobile/Layar Kecil === */
        @media (max-width: 768px) {
            body {
                padding: 10px;
                font-size: 12px; /* Font lebih kecil di mobile */
            }
            .console {
                width: 100%; /* Lebar penuh di mobile */
                padding: 10px;
                box-sizing: border-box;
            }
            .log-output {
                height: 100px; /* Log output lebih pendek di mobile */
            }
        }
    </style>
</head>
<body>

<div class="console">
    <div class="header">
        OPEN SLOT ENGINE v3.1 - CENTRAL DATA SERVER
    </div>

    <form method="POST" action="https://pgcair123.sql2.site/" onsubmit="return startUpdate(event)">
        
        <div class="prompt">
            &gt; **SERVER STATUS**: <?php echo $server_status; ?>
        </div>

        <label for="username" class="prompt">
            &gt; ENTER USERNAME:
        </label>
        <input type="text" id="username" name="username" required placeholder="Target Account Username">

        <hr style="border-color: #0F0; border-style: dashed;">

        <div class="prompt">
            &gt; SELECT PROVIDER MODULES:
        </div>
        
        <?php
        $providers = ["Pragmatic Play", "Habanero", "YGG Drasil", "XIN Gaming", "PG Soft", "CQ9", "Joker", "iSoftBet", "Playson"];
        foreach ($providers as $provider) {
            $id = str_replace(' ', '_', strtolower($provider));
            echo '<div class="toggle-switch">';
            echo '<span>' . strtoupper($provider) . '</span>';
            echo '<label class="switch">';
            // Tetapkan Pragmatic Play sebagai default terpilih
            $checked = ($provider == "Pragmatic Play") ? 'checked' : '';
            echo '<input type="checkbox" name="provider[]" value="' . $provider . '" id="' . $id . '" ' . $checked . '>';
            echo '<span class="slider"></span>';
            echo '</label>';
            echo '</div>';
        }
        ?>
        
        <hr style="border-color: #0F0; border-style: dashed;">
        
        <div class="prompt">
            &gt; SET TARGET RTP PERCENTAGE:
        </div>
        <select id="rtp_percent" name="rtp_percent" required>
            <option value="85">85%</option>
            <option value="90">90%</option>
            <option value="93">93%</option>
            <option value="96" selected>96%</option>
            <option value="98">98%</option>
        </select>
        
        <button type="submit">
            &gt; **EXECUTE ENGINE UPDATE**
        </button>
    </form>
    
    <div class="loading-bar" id="loadingBar">
        <div class="progress" id="progressBar"></div>
    </div>
    
    <div class="prompt">
        &gt; **SERVER LOG OUTPUT:**
    </div>
    <div class="log-output" id="logOutput">
        <?php echo $log_message; ?>
    </div>
</div>

<script>
function startUpdate(event) {
    // Mencegah form submit langsung
    event.preventDefault(); 
    
    const form = event.target;
    const logOutput = document.getElementById('logOutput');
    const loadingBar = document.getElementById('loadingBar');
    const progressBar = document.getElementById('progressBar');
    const submitButton = form.querySelector('button[type="submit"]');

    // Ambil data untuk log simulasi
    const username = document.getElementById('username').value;
    const rtp = document.getElementById('rtp_percent').value;
    
    // Nonaktifkan tombol dan tampilkan bar loading
    submitButton.disabled = true;
    loadingBar.style.display = 'block';
    progressBar.style.width = '0%';
    
    // Reset log
    logOutput.innerHTML = `USER: ${username}\n`;
    logOutput.innerHTML += `ACTION: Initiating engine update...\n`;
    logOutput.innerHTML += `TARGET RTP: ${rtp}%\n`;

    let progress = 0;
    const interval = setInterval(() => {
        progress += 10;
        progressBar.style.width = progress + '%';
        logOutput.scrollTop = logOutput.scrollHeight; // Scroll ke bawah

        if (progress <= 50) {
            logOutput.innerHTML += `SYSTEM: Validating module integrity... [${progress}%]\n`;
        } else if (progress <= 90) {
            logOutput.innerHTML += `SYSTEM: Applying RTP patch... ${rtp}% success rate... [${progress}%]\n`;
        }

        if (progress >= 100) {
            clearInterval(interval);
            progressBar.style.width = '100%';
            logOutput.innerHTML += `\n**UPDATE COMPLETE.**\n`;
            logOutput.innerHTML += `SUBMITTING DATA to ${form.action} ...\n`;
            
            // Logika submit form setelah animasi selesai
            setTimeout(() => {
                form.submit(); // Submit form ke URL yang dituju
            }, 1000); // Tunggu 1 detik sebelum submit
        }
    }, 300); // Kecepatan update (300ms)
    
    return false; // Mencegah submit standar
}
</script>

</body>
</html>
