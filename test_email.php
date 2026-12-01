<?php

require_once "includes/send_email.php";

// Replace with your own email address
$recipient = "mysticala00000@gmail.com";

$name = "Test User";

$subject = "Lost and Found System Email Test";

$message = "
<h2>Email Test Successful!</h2>

<p>Your Student Lost-and-Found Management System
can now send email notifications.</p>

<p>This is a test email.</p>
";

if (sendEmail($recipient, $name, $subject, $message)) {

    echo "SUCCESS! Email sent successfully.";

} else {

    echo "ERROR! Email could not be sent.
    Check the email configuration and try again.";

}

?>