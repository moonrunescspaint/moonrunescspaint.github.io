<?php

function setComments($conn) {

    if (isset($_POST['commentSubmit'])) {
        
        if (empty($uid = $_POST['uid'])) {
            
            $uid = 'Anonymous';

        } else {

            $leetSpeech = strtr(strtolower($uid), [
                '0' => 'o',
                '1' => 'i',
                '3' => 'e',
                '4' => 'a',
                '5' => 's',
                '7' => 't',
                '@' => 'a',
                '$' => 's'
            ]);

            $userRegex = preg_replace('/[^a-z]/', '', $leetSpeech);

            if (preg_match('/moonrunes|tridesert/i', $userRegex)) {
                echo "<div class='errorMessage'>You can't use our names.</div>";
                return;
            }

            $uid = htmlspecialchars($uid, ENT_QUOTES, 'UTF-8');

        }

        $colorCode = '';

        if (empty($colorCode = $_POST['colorCode'])) {
            $colorCode = '';
        } else if (str_contains($colorCode, '#')){
            $colorCode = str_replace('#', '', $colorCode);
        } else {
            $colorCode = filter_var($colorCode, ENT_QUOTES, 'UTF-8');
        }

        $date = $_POST['date'];
        
        if (empty($message = $_POST['message'])) {

            echo "<div class='errorMessage'>";
                echo "Error: Message field is required to comment.";
            echo "</div>";
            return;

        } else {

        $message = filter_var($message, ENT_QUOTES, 'UTF-8');

        }

        $uniqid = round(microtime(true));

        $config = require '/etc/prisounebound/turnstile.php';
        $secretKey = $config['turnstile_secret'] ?? '';
        $token = $_POST['cf-turnstile-response'] ?? '';

        $ch = curl_init('https://cloudflare.com');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'secret'   => $secretKey,
                'response' => $token,
                'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ]),
            CURLOPT_RETURNTRANSFER => true,
        ]);
        $result = json_decode(curl_exec($ch), true);
        curl_close($ch);

        if (empty($result['success'])) {
            echo "<div class='errorMessage'>CAPTCHA verification failed.</div>";
            return;
        }

        $sql = "INSERT INTO comments (uid, date, message, uniqid, colorCode) VALUES ('$uid', '$date', '$message', $uniqid, '$colorCode')";
        $result = $conn->query($sql);
    }
}

function getComments($conn) {

    $sql = "SELECT * FROM comments";
    $result = $conn->query($sql);

    if ($result->num_rows === 0) {
        echo "<div class='errorMessage'>";
        echo "No comments, yet. Be the first to comment!";
        echo "</div>";
    } else {

        while ($row = $result->fetch_assoc()) {

            $escapedMessage = htmlspecialchars($row['message'] ?? '', ENT_QUOTES, 'UTF-8');
            $quoteReplyRegex = '/&gt;&gt;([0-9]+)/';
            $processedText = preg_replace_callback($quoteReplyRegex, function ($matches) {
                $safeId = $matches[1];
                return '<a class="quotelink reply-link" href="#p' . $safeId . '">&gt;&gt;' . $safeId . '</a>';
            }, $escapedMessage);

            $greenTextEmbed = '/^&gt;(?!&gt;)(?=\S)[^\r\n]*/m';
            $processedText = preg_replace_callback($greenTextEmbed, function ($matches) {
                return '<span class="greentext">' . $matches[0] . '</span>';
            }, $processedText);


            $safeUniqid = htmlspecialchars($row['uniqid'] ?? '', ENT_QUOTES, 'UTF-8');
            $safeUid    = htmlspecialchars($row['uid'] ?? 'Anonymous', ENT_QUOTES, 'UTF-8');
            $safeDate   = htmlspecialchars($row['date'] ?? '', ENT_QUOTES, 'UTF-8');

            $rawColor  = ltrim($row['colorCode'] ?? '', '#');
            $safeColor = preg_match('/^[0-9a-fA-F]{6}$/', $rawColor) ? $rawColor : '000000';

            echo "<div class='commentBox'>";
                echo "<div id='{$safeUniqid}.postInfo'>";
                    echo "<div class='username'>";
                        echo "<span style='color: #{$safeColor};' class='u'>";
                            echo $safeUid;
                        echo "</span>";
                    echo "</div>";
                    echo "<div class='commentDate'>";
                        echo $safeDate;
                    echo "</div>";
                    echo "<div class='uniqid' id='p{$safeUniqid}'>";
                    echo "</div>";
                    echo "<span class='usersComment'>";
                        echo 'No.';
                    echo "</span>";    
                    echo "<span class='postNum' title='Reply to this post'>";
                        echo $safeUniqid;
                    echo "</span>";
                echo "</div>";
                echo "<div class='commentContent'>";
                    echo "<blockquote class='postMessage'>";
                        echo nl2br($processedText);
                    echo "</blockquote>";
                echo "</div>";
            echo "</div>";
        }
    }
}