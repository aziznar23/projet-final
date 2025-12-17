<?php
class User {
    private $id_user;
    private $nom;
    private $prenom;
    private $email;
    private $telephone;
    private $statut;
    private $password;
    private $role;
    private $etat; // 0 = non activé, 1 = activé
    private $activation_token; // Token d'activation

    public function __construct($nom, $email, $password, $role = 'user', $prenom = '', $telephone = '', $statut = '', $etat = 0, $activation_token = '') {
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->email = $email;
        $this->telephone = $telephone;
        $this->statut = $statut;
        $this->password = $password;
        $this->role = $role;
        $this->etat = $etat;
        $this->activation_token = $activation_token;
    }

    // Getters
    public function getIdUser() { return $this->id_user; }
    public function getNom() { return $this->nom; }
    public function getPrenom() { return $this->prenom; }
    public function getEmail() { return $this->email; }
    public function getTelephone() { return $this->telephone; }
    public function getStatut() { return $this->statut; }
    public function getPassword() { return $this->password; }
    public function getRole() { return $this->role; }
    public function getEtat() { return $this->etat; }
    public function setEtat($etat) { $this->etat = $etat; }

    // Setters
    public function setIdUser($id_user) { $this->id_user = $id_user; }
    public function setNom($nom) { $this->nom = $nom; }
    public function setPrenom($prenom) { $this->prenom = $prenom; }
    public function setEmail($email) { $this->email = $email; }
    public function setTelephone($telephone) { $this->telephone = $telephone; }
    public function setStatut($statut) { $this->statut = $statut; }
    public function setPassword($password) { $this->password = $password; }
    public function setRole($role) { $this->role = $role; }
     public function getActivationToken() { return $this->activation_token; }
    public function setActivationToken($activation_token) { $this->activation_token = $activation_token; }
}

?>
