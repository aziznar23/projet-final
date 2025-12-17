<?php
// Inclure PHPMailer manuellement - Adaptez le chemin selon votre structure
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class EmailService {
    private $mail;
    private $config;
    
    public function __construct() {
        $this->mail = new PHPMailer(true);
        $this->loadConfig();
        $this->configure();
    }
    
    private function loadConfig() {
        // Configuration Gmail - ⚠️ À MODIFIER AVEC VOS INFORMATIONS
        $this->config = [
            'host' => 'smtp.gmail.com',
            'username' => 'aziznar23@gmail.com',      // Votre email Gmail
            'password' => 'yklq jmcs fqdh nhqo',     // Mot de passe d'application Gmail
            'port' => 587,
            'encryption' => PHPMailer::ENCRYPTION_STARTTLS,
            'from_email' => 'aziznar23@gmail.com',   // Même email que l'expéditeur
            'from_name' => 'Electric Xtra'
        ];
    }
    
    private function configure() {
        try {
            // Configuration du serveur
            $this->mail->isSMTP();
            $this->mail->Host = $this->config['host'];
            $this->mail->SMTPAuth = true;
            $this->mail->Username = $this->config['username'];
            $this->mail->Password = $this->config['password'];
            $this->mail->SMTPSecure = $this->config['encryption'];
            $this->mail->Port = $this->config['port'];
            
            // Encodage
            $this->mail->CharSet = 'UTF-8';
            
            // Expéditeur
            $this->mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $this->mail->isHTML(true);
            
        } catch (Exception $e) {
            error_log("❌ Erreur configuration EmailService: " . $e->getMessage());
            throw new Exception("Erreur configuration email");
        }
    }
    
    /**
     * Envoyer un email d'activation de compte
     */
    public function sendActivationEmail($toEmail, $activationToken): bool {
        try {
            $activationLink = $this->generateActivationLink($activationToken);
            
            // Destinataire
            $this->mail->clearAddresses();
            $this->mail->addAddress($toEmail);
            
            // Sujet et contenu
            $this->mail->Subject = 'Activez votre compte Electric Xtra';
            $this->mail->Body = $this->getActivationEmailHTML($activationLink);
            $this->mail->AltBody = $this->getActivationEmailText($activationLink);
            
            // Envoi
            $result = $this->mail->send();
            
            if ($result) {
                error_log("✅ Email d'activation envoyé à: " . $toEmail);
                return true;
            } else {
                error_log("❌ Échec envoi email à: " . $toEmail);
                return false;
            }
            
        } catch (Exception $e) {
            error_log("🚨 Erreur EmailService: " . $this->mail->ErrorInfo);
            return false;
        }
    }
    
    /**
     * Envoyer un email de réinitialisation de mot de passe
     */
    public function sendPasswordResetEmail($toEmail, $resetToken): bool {
        try {
            $resetLink = $this->generateResetLink($resetToken);
            
            $this->mail->clearAddresses();
            $this->mail->addAddress($toEmail);
            
            $this->mail->Subject = 'Réinitialisation de votre mot de passe - Electric Xtra';
            $this->mail->Body = $this->getResetPasswordEmailHTML($resetLink);
            $this->mail->AltBody = $this->getResetPasswordEmailText($resetLink);
            
            $result = $this->mail->send();
            
            if ($result) {
                error_log("✅ Email de réinitialisation envoyé à: " . $toEmail);
                return true;
            } else {
                error_log("❌ Échec envoi email réinitialisation à: " . $toEmail);
                return false;
            }
            
        } catch (Exception $e) {
            error_log("🚨 Erreur sendPasswordResetEmail: " . $this->mail->ErrorInfo);
            return false;
        }
    }
    
    /**
     * Générer le lien d'activation
     */
    private function generateActivationLink($token): string {
        // Adaptez l'URL selon votre configuration
        $baseUrl = "http://localhost/user";
        return $baseUrl . "/view/frontoffice/activate.php?token=" . $token;
    }
    
    /**
     * Générer le lien de réinitialisation
     */
    private function generateResetLink($token): string {
        $baseUrl = "http://localhost/user";
        return $baseUrl . "/view/frontoffice/reset-password.php?token=" . $token;
    }
    
    /**
     * Template HTML pour l'email d'activation
     */
    private function getActivationEmailHTML($activationLink): string {
        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Activation de compte</title>
            <style>
                body { 
                    font-family: 'Arial', sans-serif; 
                    background: #f4f4f4;
                    color: #333; 
                    margin: 0; 
                    padding: 20px;
                    line-height: 1.6;
                }
                .container { 
                    max-width: 600px; 
                    margin: 0 auto; 
                    background: white;
                    border-radius: 10px;
                    overflow: hidden;
                    box-shadow: 0 0 10px rgba(0,0,0,0.1);
                }
                .header { 
                    background: linear-gradient(45deg, #FF5E00, #00B2FF);
                    padding: 30px; 
                    text-align: center;
                    color: white;
                }
                .content { 
                    padding: 30px; 
                }
                .button { 
                    display: inline-block; 
                    background: linear-gradient(45deg, #FF5E00, #00B2FF);
                    color: white; 
                    padding: 12px 24px; 
                    text-decoration: none; 
                    border-radius: 5px;
                    font-weight: bold;
                    margin: 20px 0;
                }
                .footer { 
                    text-align: center; 
                    padding: 20px; 
                    color: #666; 
                    font-size: 12px;
                    border-top: 1px solid #ddd;
                }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>ELECTRIC XTRA</h1>
                    <h2>Activation de votre compte</h2>
                </div>
                
                <div class='content'>
                    <p>Bonjour,</p>
                    <p>Merci de vous être inscrit sur <strong>Electric Xtra</strong> !</p>
                    <p>Pour activer votre compte, veuillez cliquer sur le bouton ci-dessous :</p>
                    
                    <div style='text-align: center;'>
                        <a href='$activationLink' class='button'>Activer mon compte</a>
                    </div>
                    
                    <p>Si le bouton ne fonctionne pas, copiez-collez ce lien dans votre navigateur :</p>
                    <p><code>$activationLink</code></p>
                    
                    <p><strong>Important :</strong> Ce lien expirera dans 24 heures.</p>
                </div>
                
                <div class='footer'>
                    <p>&copy; 2024 Electric Xtra. Tous droits réservés.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Template texte pour l'email d'activation
     */
    private function getActivationEmailText($activationLink): string {
        return "
        ACTIVATION DE VOTRE COMPTE ELECTRIC XTRA
        
        Bonjour,
        
        Merci de vous être inscrit sur Electric Xtra !
        
        Pour activer votre compte, veuillez cliquer sur le lien suivant :
        
        $activationLink
        
        Ce lien expirera dans 24 heures.
        
        Cordialement,
        L'équipe Electric Xtra
        ";
    }
    
    /**
     * Template HTML pour l'email de réinitialisation
     */
    private function getResetPasswordEmailHTML($resetLink): string {
        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Réinitialisation mot de passe</title>
            <style>
                body { 
                    font-family: 'Arial', sans-serif; 
                    background: #f4f4f4;
                    color: #333; 
                    margin: 0; 
                    padding: 20px;
                    line-height: 1.6;
                }
                .container { 
                    max-width: 600px; 
                    margin: 0 auto; 
                    background: white;
                    border-radius: 10px;
                    overflow: hidden;
                    box-shadow: 0 0 10px rgba(0,0,0,0.1);
                }
                .header { 
                    background: linear-gradient(45deg, #FF5E00, #00B2FF);
                    padding: 30px; 
                    text-align: center;
                    color: white;
                }
                .content { 
                    padding: 30px; 
                }
                .button { 
                    display: inline-block; 
                    background: linear-gradient(45deg, #FF5E00, #00B2FF);
                    color: white; 
                    padding: 12px 24px; 
                    text-decoration: none; 
                    border-radius: 5px;
                    font-weight: bold;
                    margin: 20px 0;
                }
                .footer { 
                    text-align: center; 
                    padding: 20px; 
                    color: #666; 
                    font-size: 12px;
                    border-top: 1px solid #ddd;
                }
                .warning {
                    background: #fff3cd;
                    border: 1px solid #ffeaa7;
                    color: #856404;
                    padding: 15px;
                    border-radius: 5px;
                    margin: 15px 0;
                }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>ELECTRIC XTRA</h1>
                    <h2>Réinitialisation de mot de passe</h2>
                </div>
                
                <div class='content'>
                    <p>Bonjour,</p>
                    <p>Vous avez demandé la réinitialisation de votre mot de passe.</p>
                    
                    <div class='warning'>
                        <strong>⚠️ Important :</strong> Si vous n'êtes pas à l'origine de cette demande, ignorez cet email.
                    </div>
                    
                    <p>Pour créer un nouveau mot de passe, cliquez sur le bouton ci-dessous :</p>
                    
                    <div style='text-align: center;'>
                        <a href='$resetLink' class='button'>Réinitialiser mon mot de passe</a>
                    </div>
                    
                    <p>Si le bouton ne fonctionne pas, copiez-collez ce lien dans votre navigateur :</p>
                    <p><code>$resetLink</code></p>
                    
                    <p><strong>Ce lien expirera dans 1 heure pour des raisons de sécurité.</strong></p>
                </div>
                
                <div class='footer'>
                    <p>&copy; 2024 Electric Xtra. Tous droits réservés.</p>
                    <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Template texte pour l'email de réinitialisation
     */
    private function getResetPasswordEmailText($resetLink): string {
        return "
        RÉINITIALISATION DE MOT DE PASSE - ELECTRIC XTRA
        ================================================
        
        Bonjour,
        
        Vous avez demandé la réinitialisation de votre mot de passe.
        
        Pour créer un nouveau mot de passe, cliquez sur le lien suivant :
        
        $resetLink
        
        ⚠️ Important : Si vous n'êtes pas à l'origine de cette demande, ignorez cet email.
        
        Ce lien expirera dans 1 heure pour des raisons de sécurité.
        
        Cordialement,
        L'équipe Electric Xtra
        
        ---
        Cet email a été envoyé automatiquement, merci de ne pas y répondre.
        ";
    }
    
    /**
     * Méthode pour envoyer un email générique
     */
    public function sendEmail($toEmail, $subject, $htmlBody, $textBody = ''): bool {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($toEmail);
            
            $this->mail->Subject = $subject;
            $this->mail->Body = $htmlBody;
            $this->mail->AltBody = $textBody ?: strip_tags($htmlBody);
            
            return $this->mail->send();
            
        } catch (Exception $e) {
            error_log("🚨 Erreur EmailService sendEmail: " . $this->mail->ErrorInfo);
            return false;
        }
    }
    
    /**
     * Tester la configuration email
     */
    public function testConfiguration(): array {
        $result = [
            'success' => false,
            'message' => '',
            'details' => []
        ];
        
        try {
            // Test de connexion SMTP
            $this->mail->smtpConnect();
            $result['details'][] = "✅ Connexion SMTP réussie";
            
            $result['success'] = true;
            $result['message'] = "Configuration email OK";
            
        } catch (Exception $e) {
            $result['message'] = "Erreur configuration: " . $e->getMessage();
            $result['details'][] = "❌ " . $e->getMessage();
        }
        
        return $result;
    }
    /**
 * Envoyer un email de notification de bannissement
 */
public function sendBanNotificationEmail($toEmail, $reason = "Violation des conditions d'utilisation"): bool {
    try {
        $this->mail->clearAddresses();
        $this->mail->addAddress($toEmail);
        
        $this->mail->Subject = 'Compte suspendu - Electric Xtra';
        $this->mail->Body = $this->getBanEmailHTML($reason);
        $this->mail->AltBody = $this->getBanEmailText($reason);
        
        $result = $this->mail->send();
        
        if ($result) {
            error_log("✅ Email de bannissement envoyé à: " . $toEmail);
            return true;
        } else {
            error_log("❌ Échec envoi email bannissement à: " . $toEmail);
            return false;
        }
        
    } catch (Exception $e) {
        error_log("🚨 Erreur sendBanNotificationEmail: " . $this->mail->ErrorInfo);
        return false;
    }
}

/**
 * Template HTML pour l'email de bannissement
 */
private function getBanEmailHTML($reason): string {
    return "
    <!DOCTYPE html>
    <html lang='fr'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Compte suspendu</title>
        <style>
            body { 
                font-family: 'Arial', sans-serif; 
                background: #f4f4f4;
                color: #333; 
                margin: 0; 
                padding: 20px;
                line-height: 1.6;
            }
            .container { 
                max-width: 600px; 
                margin: 0 auto; 
                background: white;
                border-radius: 10px;
                overflow: hidden;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
            }
            .header { 
                background: #dc3545;
                padding: 30px; 
                text-align: center;
                color: white;
            }
            .content { 
                padding: 30px; 
            }
            .warning {
                background: #f8d7da;
                border: 1px solid #f5c6cb;
                color: #721c24;
                padding: 15px;
                border-radius: 5px;
                margin: 15px 0;
            }
            .footer { 
                text-align: center; 
                padding: 20px; 
                color: #666; 
                font-size: 12px;
                border-top: 1px solid #ddd;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>ELECTRIC XTRA</h1>
                <h2>Notification importante</h2>
            </div>
            
            <div class='content'>
                <p>Bonjour,</p>
                
                <div class='warning'>
                    <strong>🚫 Votre compte a été suspendu</strong>
                </div>
                
                <p><strong>Raison :</strong> $reason</p>
                
                <p>En conséquence :</p>
                <ul>
                    <li>❌ Votre compte est désactivé</li>
                    <li>❌ Vous ne pouvez plus vous connecter</li>
                    <li>❌ L'accès à vos fonctionnalités est restreint</li>
                </ul>
                
                <p>Si vous pensez qu'il s'agit d'une erreur ou si vous souhaitez contester cette décision, 
                   veuillez contacter notre support.</p>
                
                <p><strong>Contact support :</strong> support@electric-xtra.com</p>
            </div>
            
            <div class='footer'>
                <p>&copy; 2024 Electric Xtra. Tous droits réservés.</p>
                <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
            </div>
        </div>
    </body>
    </html>
    ";
}

/**
 * Template texte pour l'email de bannissement
 */
private function getBanEmailText($reason): string {
    return "
    NOTIFICATION IMPORTANTE - COMPTE SUSPENDU
    =========================================
    
    Bonjour,
    
    🚫 VOTRE COMPTE A ÉTÉ SUSPENDU
    
    Raison : $reason
    
    En conséquence :
    - Votre compte est désactivé
    - Vous ne pouvez plus vous connecter
    - L'accès à vos fonctionnalités est restreint
    
    Si vous pensez qu'il s'agit d'une erreur ou si vous souhaitez contester cette décision, 
    veuillez contacter notre support.
    
    Contact support : support@electric-xtra.com
    
    ---
    Electric Xtra
    Cet email a été envoyé automatiquement, merci de ne pas y répondre.
    ";
}
}
?>