<?php
include_once "mail_config.php";

/* =====================================================
   PART 1 : SMTP  (email pathano)
   ===================================================== */

// server er reply porbo. Multi line reply hole ("250-...") last line porjonto porbo
function smtp_read($socket)
{
    $data = "";
    while ($line = fgets($socket, 515))
    {
        $data .= $line;
        // 4th character space hole eta last line
        if (substr($line, 3, 1) == " ")
        {
            break;
        }
    }
    return $data;
}

// server ke command pathai ar reply ferot nei
function smtp_send_cmd($socket, $cmd)
{
    fwrite($socket, $cmd . "\r\n");
    return smtp_read($socket);
}

/* =====================================================
   PART 2 : MIME  (email er sathe attachment)
   ===================================================== */

// Pura email ta (header + body + attachment) toiri kore
function build_mime_message($to, $subject, $body, $file_name, $file_data)
{
    $boundary = "==Campus_" . md5(uniqid(time()));

    $headers  = "From: " . MAIL_FROM_NAME . " <" . MAIL_USER . ">\r\n";
    $headers .= "To: <" . $to . ">\r\n";
    $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
    $headers .= "Date: " . date("r") . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";

    // attachment nai, shudhu text email
    if ($file_name == "")
    {
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $headers .= "Content-Transfer-Encoding: base64\r\n\r\n";
        return $headers . chunk_split(base64_encode($body));
    }

    // attachment ache, tai multipart/mixed
    $headers .= "Content-Type: multipart/mixed; boundary=\"" . $boundary . "\"\r\n\r\n";

    // 1st part : message text
    $message  = "--" . $boundary . "\r\n";
    $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $message .= chunk_split(base64_encode($body));

    // 2nd part : PDF file
    $message .= "--" . $boundary . "\r\n";
    $message .= "Content-Type: application/pdf; name=\"" . $file_name . "\"\r\n";
    $message .= "Content-Transfer-Encoding: base64\r\n";
    $message .= "Content-Disposition: attachment; filename=\"" . $file_name . "\"\r\n\r\n";
    $message .= chunk_split(base64_encode($file_data));

    // shesh
    $message .= "--" . $boundary . "--\r\n";

    return $headers . $message;
}

// Email pathanor main function
// Success hole true dey, na hole error message (text) dey
function send_mail($to, $subject, $body, $file_name = "", $file_data = "")
{
    if (!MAIL_ENABLED)
    {
        return "Email is turned off in mail_config.php";
    }

    $socket = @fsockopen(SMTP_HOST, SMTP_PORT, $errno, $errstr, 15);
    if (!$socket)
    {
        return "Could not connect to mail server (" . $errstr . ")";
    }
    stream_set_timeout($socket, 15);

    smtp_read($socket);                                   // welcome message
    smtp_send_cmd($socket, "EHLO localhost");
    smtp_send_cmd($socket, "AUTH LOGIN");
    smtp_send_cmd($socket, base64_encode(MAIL_USER));
    $reply = smtp_send_cmd($socket, base64_encode(str_replace(" ", "", MAIL_PASS)));

    if (substr($reply, 0, 3) != "235")
    {
        fclose($socket);
        return "Mail login failed. Check email and app password in mail_config.php";
    }

    smtp_send_cmd($socket, "MAIL FROM:<" . MAIL_USER . ">");
    $reply = smtp_send_cmd($socket, "RCPT TO:<" . $to . ">");
    if (substr($reply, 0, 3) != "250" && substr($reply, 0, 3) != "251")
    {
        fclose($socket);
        return "Receiver email address was not accepted.";
    }

    $reply = smtp_send_cmd($socket, "DATA");
    if (substr($reply, 0, 3) != "354")
    {
        fclose($socket);
        return "Mail server refused to take the message.";
    }

    $message = build_mime_message($to, $subject, $body, $file_name, $file_data);
    fwrite($socket, $message . "\r\n.\r\n");               // "." wala line mane email shesh
    $reply = smtp_read($socket);

    smtp_send_cmd($socket, "QUIT");
    fclose($socket);

    if (substr($reply, 0, 3) == "250")
    {
        return true;
    }
    return "Mail server did not accept the email.";
}

/* =====================================================
   PART 3 : POP3  (inbox theke email ana)
   ===================================================== */

// ekta command pathai, 1 line reply ferot nei (+OK ba -ERR)
function pop3_cmd($socket, $cmd)
{
    fwrite($socket, $cmd . "\r\n");
    return fgets($socket, 1024);
}

// multi line reply porbo ("." line ashar age porjonto)
function pop3_read_multi($socket)
{
    $data = "";
    while ($line = fgets($socket, 1024))
    {
        if ($line == ".\r\n")
        {
            break;
        }
        // POP3 line er shurute extra "." dey, seta kete dei
        if (substr($line, 0, 2) == "..")
        {
            $line = substr($line, 1);
        }
        $data .= $line;
    }
    return $data;
}

// server e connect kore login kori. Success hole socket dey, fail hole error text dey
function pop3_login()
{
    $socket = @fsockopen(POP_HOST, POP_PORT, $errno, $errstr, 15);
    if (!$socket)
    {
        return "Could not connect to POP3 server (" . $errstr . ")";
    }
    stream_set_timeout($socket, 20);
    fgets($socket, 1024);                                  // welcome message

    pop3_cmd($socket, "USER " . MAIL_USER);
    $reply = pop3_cmd($socket, "PASS " . str_replace(" ", "", MAIL_PASS));

    if (substr($reply, 0, 3) != "+OK")
    {
        fclose($socket);
        return "POP3 login failed. Check mail_config.php and make sure POP is enabled in Gmail.";
    }
    return $socket;
}

// email header theke ekta line ber kori (jemon From, Subject)
function get_header($headers, $name)
{
    $headers = preg_replace("/\r?\n[ \t]+/", " ", $headers);     // lomba header ek line kori
    if (preg_match("/^" . $name . ":\s*(.*)$/mi", $headers, $m))
    {
        return trim($m[1]);
    }
    return "";
}

// =?UTF-8?B?...?= type subject ke normal text banai
function decode_header_value($value)
{
    if (function_exists("iconv_mime_decode"))
    {
        $decoded = @iconv_mime_decode($value, 0, "UTF-8");
        if ($decoded !== false)
        {
            return $decoded;
        }
    }
    return $value;
}

// inbox er last kichu email er list (shudhu header, tai fast)
function pop3_get_list($limit = 10)
{
    $socket = pop3_login();
    if (is_string($socket))
    {
        return $socket;
    }

    $stat  = pop3_cmd($socket, "STAT");                    // "+OK 25 123456"
    $parts = explode(" ", trim($stat));
    $total = (int) $parts[1];

    $mails = array();
    $first = max(1, $total - $limit + 1);

    // notun email age dekhabo, tai pechon theke shuru
    for ($i = $total; $i >= $first; $i--)
    {
        pop3_cmd($socket, "TOP " . $i . " 0");             // shudhu header ana
        $headers = pop3_read_multi($socket);
        $mails[] = array(
            "no"      => $i,
            "from"    => decode_header_value(get_header($headers, "From")),
            "subject" => decode_header_value(get_header($headers, "Subject")),
            "date"    => get_header($headers, "Date")
        );
    }

    pop3_cmd($socket, "QUIT");
    fclose($socket);

    return array("total" => $total, "mails" => $mails);
}

// ekta email server theke delete kori (DELE). QUIT dile tabei asol delete hoy
function pop3_delete($no)
{
    $socket = pop3_login();
    if (is_string($socket))
    {
        return $socket;
    }

    $reply = pop3_cmd($socket, "DELE " . (int) $no);
    pop3_cmd($socket, "QUIT");
    fclose($socket);

    if (substr($reply, 0, 3) != "+OK")
    {
        return "Could not delete the email.";
    }
    return true;
}

// body ke decode kori (base64 / quoted-printable)
function decode_body($body, $encoding, $type)
{
    if ($encoding == "base64")
    {
        $body = base64_decode($body);
    }
    elseif ($encoding == "quoted-printable")
    {
        $body = quoted_printable_decode($body);
    }

    // utf-8 chara onno charset hole convert kori
    if (preg_match("/charset=\"?([^\";\s]+)/i", $type, $m))
    {
        if (strtolower($m[1]) != "utf-8" && function_exists("mb_convert_encoding"))
        {
            $body = @mb_convert_encoding($body, "UTF-8", $m[1]);
        }
    }

    // html hole tag gulo bad dei
    if (stripos($type, "text/html") !== false)
    {
        $body = strip_tags($body);
    }
    return trim($body);
}

// email theke porar moto text ber kori (multipart hole text/plain part khuji)
function get_text_body($headers, $body)
{
    $type     = get_header($headers, "Content-Type");
    $encoding = strtolower(get_header($headers, "Content-Transfer-Encoding"));

    if (stripos($type, "multipart") !== false && preg_match("/boundary=\"?([^\";]+)\"?/i", $type, $m))
    {
        $pieces   = explode("--" . $m[1], $body);
        $fallback = "";

        foreach ($pieces as $piece)
        {
            $sub = preg_split("/\r?\n\r?\n/", ltrim($piece), 2);
            if (count($sub) < 2)
            {
                continue;
            }
            $sub_type = get_header($sub[0], "Content-Type");

            if (stripos($sub_type, "text/plain") !== false || stripos($sub_type, "multipart") !== false)
            {
                $text = get_text_body($sub[0], $sub[1]);
                if ($text != "")
                {
                    return $text;
                }
            }
            elseif (stripos($sub_type, "text/html") !== false && $fallback == "")
            {
                $fallback = get_text_body($sub[0], $sub[1]);
            }
        }
        return $fallback;
    }

    return decode_body($body, $encoding, $type);
}

// ekta email puro ana (RETR)
function pop3_get_message($no)
{
    $socket = pop3_login();
    if (is_string($socket))
    {
        return $socket;
    }

    $reply = pop3_cmd($socket, "RETR " . (int) $no);
    if (substr($reply, 0, 3) != "+OK")
    {
        pop3_cmd($socket, "QUIT");
        fclose($socket);
        return "Email not found.";
    }

    $raw = pop3_read_multi($socket);
    pop3_cmd($socket, "QUIT");
    fclose($socket);

    // header ar body alada kori
    $parts   = preg_split("/\r?\n\r?\n/", $raw, 2);
    $headers = $parts[0];
    $body    = isset($parts[1]) ? $parts[1] : "";

    return array(
        "from"    => decode_header_value(get_header($headers, "From")),
        "subject" => decode_header_value(get_header($headers, "Subject")),
        "date"    => get_header($headers, "Date"),
        "text"    => get_text_body($headers, $body)
    );
}
?>
