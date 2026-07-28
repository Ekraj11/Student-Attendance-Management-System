<?php
// includes/email_helper.php
// Email helper functions for sending password reset links

/**
 * Send password reset email
 */
function sendPasswordResetEmail($to_email, $to_name, $reset_link) {
    $subject = "Password Reset Request - Attendance Management System";
    
    $message = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f8fafc; padding: 30px; border: 1px solid #e2e8f0; }
            .button { display: inline-block; padding: 12px 30px; background: #6366f1; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { background: #1e293b; color: #94a3b8; padding: 20px; text-align: center; font-size: 12px; border-radius: 0 0 10px 10px; }
            .warning { background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🔐 Password Reset Request</h1>
            </div>
            <div class='content'>
                <p>Hello " . htmlspecialchars($to_name) . ",</p>
                
                <p>We received a request to reset your password for the Attendance Management System account.</p>
                
                <p>Click the button below to reset your password:</p>
                
                <div style='text-align: center;'>
                    <a href='" . htmlspecialchars($reset_link) . "' class='button'>Reset Password</a>
                </div>
                
                <p>Or copy and paste this link into your browser:</p>
                <p style='background: white; padding: 10px; border-radius: 5px; word-break: break-all; font-size: 12px;'>
                    " . htmlspecialchars($reset_link) . "
                </p>
                
                <div class='warning'>
                    <strong>⚠️ Important:</strong>
                    <ul style='margin: 10px 0; padding-left: 20px;'>
                        <li>This link will expire in 1 hour</li>
                        <li>If you didn't request this, please ignore this email</li>
                        <li>For security, never share this link with anyone</li>
                    </ul>
                </div>
            </div>
            <div class='footer'>
                <p>This is an automated message. Please do not reply to this email.</p>
                <p>&copy; " . date('Y') . " Attendance Management System</p>
            </div>
        </div>
    </body>
    </html>
    ";

    // Email headers
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Attendance System <noreply@" . $_SERVER['HTTP_HOST'] . ">" . "\r\n";
    $headers .= "Reply-To: noreply@" . $_SERVER['HTTP_HOST'] . "\r\n";
    
    // Try to send email
    $mail_sent = @mail($to_email, $subject, $message, $headers);
    
    return $mail_sent;
}





