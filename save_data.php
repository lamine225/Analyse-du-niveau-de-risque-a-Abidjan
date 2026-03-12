<?php
// ═══════════════════════════════════════════════════════════════════════════════
// ÉTAPE 1 — CONNEXION À LA BASE DE DONNÉES
// ═══════════════════════════════════════════════════════════════════════════════
// mysqli() ouvre une connexion MySQL avec les paramètres :
//   - hôte     : 127.0.0.1 (serveur local)
//   - user     : root
//   - password : root
//   - base     : aggression_db
//   - port     : 8889 (port MAMP par défaut, différent du port MySQL standard 3306)
$conn = new mysqli("127.0.0.1", "root", "root", "aggression_db", 8889);

// Si la connexion échoue, on arrête tout et on affiche le message d'erreur.
if ($conn->connect_error) die("Connexion échouée : " . $conn->connect_error);


// ═══════════════════════════════════════════════════════════════════════════════
// ÉTAPE 2 — RÉCUPÉRATION DES DONNÉES DU FORMULAIRE
// ═══════════════════════════════════════════════════════════════════════════════
// $_POST contient toutes les valeurs envoyées par le formulaire HTML (method="POST").
// Chaque clé correspond à l'attribut name="" du champ HTML correspondant.
$commune          = $_POST["commune"];
$quartier         = $_POST["quartier"];
$latitude         = $_POST["latitude"];
$longitude        = $_POST["longitude"];
$age              = $_POST["age"];
$genre            = $_POST["genre"];
$heure            = $_POST["heure"];
$jour             = $_POST["jour"];
$mode_deplacement = $_POST["mode_deplacement"];
$eclairage        = $_POST["eclairage"];
$presence_pluie   = $_POST["presence_pluie"];
$je_suis_seule    = $_POST["je_suis_seule"];


// ═══════════════════════════════════════════════════════════════════════════════
// ÉTAPE 3 — ENREGISTREMENT EN BASE DE DONNÉES
// ═══════════════════════════════════════════════════════════════════════════════
// On insère toutes les données reçues dans la table "risques_agression".
// ⚠️  Note : cette requête utilise des variables directement dans la chaîne SQL.
//     C'est fonctionnel mais vulnérable aux injections SQL.
//     Pour sécuriser, il faudrait utiliser des "prepared statements" ($conn->prepare()).
$conn->query("INSERT INTO risques_agression (commune, quartier, latitude, longitude, age, genre, heure, jour, mode_deplacement, eclairage, presence_pluie, je_suis_seule)
              VALUES ('$commune','$quartier','$latitude','$longitude','$age','$genre','$heure','$jour','$mode_deplacement','$eclairage','$presence_pluie','$je_suis_seule')");

// Fermeture propre de la connexion MySQL (libère les ressources serveur).
$conn->close();


// ═══════════════════════════════════════════════════════════════════════════════
// ÉTAPE 4 — DÉTECTION DE L'INTERPRÉTEUR PYTHON
// ═══════════════════════════════════════════════════════════════════════════════
// On cherche Python 3 dans les emplacements les plus courants selon l'OS :
//   - /opt/homebrew/bin/python3 → Mac Apple Silicon (Homebrew)
//   - /usr/local/bin/python3    → Mac Intel (Homebrew)
//   - /usr/bin/python3          → Linux / Mac système
// Dès qu'un chemin valide est trouvé, on l'utilise et on sort de la boucle.
$python = "";
foreach (["/opt/homebrew/bin/python3", "/usr/local/bin/python3", "/usr/bin/python3"] as $p) {
    if (file_exists($p)) { $python = $p; break; }
}


// ═══════════════════════════════════════════════════════════════════════════════
// ÉTAPE 5 — EXÉCUTION DU SCRIPT PYTHON DE CALCUL DU RISQUE
// ═══════════════════════════════════════════════════════════════════════════════
// shell_exec() exécute une commande système et retourne tout ce que le script
// affiche (stdout + stderr grâce à "2>&1").
// On passe les 5 paramètres utiles au calcul directement en arguments CLI.
// __DIR__ désigne le dossier où se trouve ce fichier PHP.
$resultat = shell_exec("$python \"" . __DIR__ . "/calcul_risque.py\" \"$commune\" \"$heure\" \"$eclairage\" \"$presence_pluie\" \"$je_suis_seule\" 2>&1");


// ═══════════════════════════════════════════════════════════════════════════════
// ÉTAPE 6 — ANALYSE DE LA SORTIE DU SCRIPT PYTHON
// ═══════════════════════════════════════════════════════════════════════════════
// Le script Python retourne plusieurs lignes de texte, chacune au format :
//   "Clé : valeur"
// On initialise les variables à vide, puis on parcourt chaque ligne pour
// extraire les valeurs qui nous intéressent.
$niveau      = "";
$pourcentage = 0;
$conseil     = "";
$historique  = "";

foreach (explode("\n", $resultat) as $ligne) {
    // Extrait le niveau de risque (ex: "ELEVE", "MOYEN", "FAIBLE")
    if (strpos($ligne, "Niveau de risque") !== false)
        $niveau = trim(explode(":", $ligne, 2)[1]);

    // Extrait le pourcentage sous forme d'entier (filtre les caractères non numériques)
    if (strpos($ligne, "Pourcentage") !== false)
        $pourcentage = (int) filter_var($ligne, FILTER_SANITIZE_NUMBER_INT);

    // Extrait le conseil personnalisé à afficher à l'utilisateur
    if (strpos($ligne, "Conseil") !== false)
        $conseil = trim(explode(":", $ligne, 2)[1]);

    // Extrait les données historiques de la zone (optionnel)
    if (strpos($ligne, "Historique") !== false)
        $historique = trim(explode(":", $ligne, 2)[1]);
}


// ═══════════════════════════════════════════════════════════════════════════════
// ÉTAPE 7 — CHOIX DES COULEURS ET ICÔNES SELON LE NIVEAU DE RISQUE
// ═══════════════════════════════════════════════════════════════════════════════
// Selon le niveau retourné par Python, on choisit :
//   - $couleur : couleur du texte et des bordures
//   - $bg      : couleur de fond (version très claire)
//   - $emoji   : icône affichée dans l'interface
if      (strpos($niveau, "ELEVE") !== false) { $couleur = "#dc2626"; $bg = "#fef2f2"; $emoji = "🚨"; } // Rouge
elseif  (strpos($niveau, "MOYEN") !== false) { $couleur = "#d97706"; $bg = "#fffbeb"; $emoji = "⚠️"; } // Orange
else                                          { $couleur = "#16a34a"; $bg = "#f0fdf4"; $emoji = "✅"; } // Vert
?>


<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Résultat — SafeMap</title>

  <!-- Deux polices DM Sans (texte) et DM Mono (chiffres du score) -->
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600&family=DM+Mono:wght@500&display=swap" rel="stylesheet">

  <style>
    /* ─── RESET & BASE ────────────────────────────────────────────────────── */
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'DM Sans', sans-serif; background: #f4f6f9; color: #1a2233; }

    /* ─── EN-TÊTE ─────────────────────────────────────────────────────────── */
    .header { background: white; border-bottom: 1px solid #e2e6ed; height: 56px; padding: 0 28px; display: flex; align-items: center; gap: 10px; }
    .logo { width: 30px; height: 30px; background: #2563eb; border-radius: 7px; display: grid; place-items: center; color: white; }

    /* ─── CONTENEUR PRINCIPAL ─────────────────────────────────────────────── */
    .page { max-width: 620px; margin: 32px auto; padding: 0 20px 60px; display: flex; flex-direction: column; gap: 16px; }

    /* ─── CARTE (BLOC BLANC) ──────────────────────────────────────────────── */
    .card { background: white; border: 1px solid #e2e6ed; border-radius: 10px; padding: 22px; }
    .card h2 { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; color: #6b7a96; margin-bottom: 16px; }

    /* ─── BLOC SCORE ──────────────────────────────────────────────────────── */
    /* Cercle + texte alignés côte à côte */
    .score-bloc { display: flex; align-items: center; gap: 18px; }

    /* Cercle coloré affichant le pourcentage de risque.
       Les couleurs sont injectées dynamiquement par PHP. */
    .cercle { width: 86px; height: 86px; border-radius: 50%; border: 5px solid; display: grid; place-items: center; flex-shrink: 0; font-family: 'DM Mono', monospace; font-size: 20px; }

    /* Badge coloré affiché sous le cercle (ex: "🚨 RISQUE ELEVE") */
    .badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; margin-bottom: 6px; }

    /* ─── BARRE DE PROGRESSION ────────────────────────────────────────────── */
    .barre-label { display: flex; justify-content: space-between; font-size: 12px; color: #6b7a96; margin: 18px 0 5px; }
    .barre-fond  { height: 7px; background: #e2e6ed; border-radius: 4px; overflow: hidden; }
    /* La barre démarre à 0% et s'anime jusqu'au pourcentage réel via le JS */
    .barre { height: 100%; border-radius: 4px; transition: width 1s ease; }

    /* ─── BLOC D'AVERTISSEMENT ────────────────────────────────────────────── */
    /* Trois variantes de style selon le niveau de risque */
    .avert { display: flex; gap: 14px; align-items: flex-start; padding: 16px; border-radius: 8px; border-left: 4px solid; }
    .avert.ok     { background: #f0fdf4; border-color: #16a34a; } /* Vert  — risque faible  */
    .avert.alerte { background: #fffbeb; border-color: #d97706; } /* Orange — risque moyen  */
    .avert.danger { background: #fef2f2; border-color: #dc2626; } /* Rouge  — risque élevé  */
    .avert strong { display: block; font-size: 14px; margin-bottom: 5px; }
    .avert p { font-size: 13px; color: #6b7a96; line-height: 1.6; }

    /* ─── GRILLE D'INFORMATIONS SAISIES ──────────────────────────────────── */
    .grille { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .info { background: #f4f6f9; border-radius: 7px; padding: 10px 13px; }
    .info small { font-size: 11px; color: #6b7a96; display: block; margin-bottom: 2px; }

    /* ─── BOUTON RETOUR ───────────────────────────────────────────────────── */
    .btn { display: inline-block; padding: 12px 22px; background: #2563eb; color: white; font-weight: 600; border-radius: 7px; text-decoration: none; font-size: 14px; }
    .btn:hover { background: #1d4ed8; }
  </style>
</head>
<body>

<!-- ─── EN-TÊTE ────────────────────────────────────────────────────────────── -->
<header class="header">
  <div class="logo">📍</div>
  <strong>SafeMap</strong>
  <span style="font-size:12px;color:#6b7a96">— Résultat de l'analyse</span>
</header>

<div class="page">

  <!-- ═══════════════════════════════════════════════════════════════════════
       SECTION 1 — SCORE DE RISQUE
       Affiche : cercle coloré + badge niveau + conseil + barre de progression
       Toutes les couleurs sont injectées depuis PHP via les variables
       $couleur, $bg, $pourcentage, $niveau, $conseil, $emoji.
  ════════════════════════════════════════════════════════════════════════ -->
  <div class="card">
    <!-- htmlspecialchars() protège contre les injections XSS (caractères HTML malveillants) -->
    <h2>Résultat · <?= htmlspecialchars($commune) ?></h2>

    <div class="score-bloc">
      <!-- Cercle avec le pourcentage, coloré dynamiquement par PHP -->
      <div class="cercle" style="color:<?= $couleur ?>;border-color:<?= $couleur ?>;background:<?= $bg ?>">
        <?= $pourcentage ?>%
      </div>
      <div>
        <!-- Badge : couleur + emoji + niveau textuel -->
        <div class="badge" style="color:<?= $couleur ?>;background:<?= $bg ?>">
          <?= $emoji ?> <?= $niveau ?>
        </div>
        <!-- Conseil issu du script Python -->
        <div style="font-size:13px;color:#6b7a96"><?= htmlspecialchars($conseil) ?></div>
      </div>
    </div>

    <!-- Barre de progression : part de 0% et s'anime côté JS après le chargement -->
    <div class="barre-label">
      <span>Niveau de risque</span>
      <span style="color:<?= $couleur ?>;font-weight:600"><?= $pourcentage ?>%</span>
    </div>
    <div class="barre-fond">
      <div class="barre" id="barre" style="width:0%;background:<?= $couleur ?>"></div>
    </div>

    <!-- Données historiques (affichées seulement si Python en a retourné) -->
    <?php if ($historique): ?>
    <div style="margin-top:14px;padding:10px 14px;background:#f4f6f9;border-radius:7px;font-size:12px;color:#6b7a96;">
      📊 <strong>Données historiques :</strong> <?= htmlspecialchars($historique) ?>
    </div>
    <?php endif; ?>
  </div>


  <!-- ═══════════════════════════════════════════════════════════════════════
       SECTION 2 — AVERTISSEMENT
       Affiche un message différent selon le niveau retourné par Python.
       La classe CSS (.danger / .alerte / .ok) change aussi le style visuel.
  ════════════════════════════════════════════════════════════════════════ -->
  <div class="card">
    <h2>Avertissement</h2>

    <?php if (strpos($niveau, "ELEVE") !== false): ?>
      <!-- Risque ÉLEVÉ : message rouge d'alerte forte -->
      <div class="avert danger">
        <span style="font-size:26px">🚨</span>
        <div>
          <strong>Zone dangereuse — restez chez vous si possible</strong>
          <p>Le risque est élevé. Si vous devez vous déplacer, informez un proche et privilégiez un taxi ou un VTC plutôt que de marcher.</p>
        </div>
      </div>

    <?php elseif (strpos($niveau, "MOYEN") !== false): ?>
      <!-- Risque MOYEN : message orange de vigilance -->
      <div class="avert alerte">
        <span style="font-size:26px">⚠️</span>
        <div>
          <strong>Restez vigilant pendant votre déplacement</strong>
          <p>Risque modéré. Évitez les zones sombres ou isolées et gardez vos affaires en sécurité.</p>
        </div>
      </div>

    <?php else: ?>
      <!-- Risque FAIBLE : message vert rassurant -->
      <div class="avert ok">
        <span style="font-size:26px">✅</span>
        <div>
          <strong>Conditions favorables pour votre déplacement</strong>
          <p>La zone est relativement sûre. Restez tout de même attentif à votre environnement.</p>
        </div>
      </div>
    <?php endif; ?>
  </div>


  <!-- ═══════════════════════════════════════════════════════════════════════
       SECTION 3 — RÉCAPITULATIF DES DONNÉES SAISIES
       Affiche en grille 2 colonnes toutes les informations que l'utilisateur
       a remplies dans le formulaire. Chaque valeur est protégée par
       htmlspecialchars() pour éviter les failles XSS.
  ════════════════════════════════════════════════════════════════════════ -->
  <div class="card">
    <h2>Informations saisies</h2>
    <div class="grille">
      <div class="info"><small>Commune</small>   <strong><?= htmlspecialchars($commune) ?></strong></div>
      <div class="info"><small>Quartier</small>   <strong><?= htmlspecialchars($quartier) ?></strong></div>
      <div class="info"><small>Âge</small>        <strong><?= htmlspecialchars($age) ?> ans</strong></div>
      <div class="info"><small>Genre</small>      <strong><?= htmlspecialchars($genre) ?></strong></div>
      <div class="info"><small>Heure</small>      <strong><?= $heure ?>h · <?= htmlspecialchars($jour) ?></strong></div>
      <div class="info"><small>Transport</small>  <strong><?= htmlspecialchars($mode_deplacement) ?></strong></div>
      <div class="info"><small>Éclairage</small>  <strong><?= htmlspecialchars($eclairage) ?></strong></div>
      <div class="info"><small>Pluie</small>      <strong><?= htmlspecialchars($presence_pluie) ?></strong></div>
      <div class="info"><small>Seul(e)</small>    <strong><?= htmlspecialchars($je_suis_seule) ?></strong></div>
    </div>
  </div>

  <!-- Lien retour vers le formulaire principal pour lancer une nouvelle analyse -->
  <a href="index.php" class="btn">← Nouvelle analyse</a>

</div>


<!-- ═══════════════════════════════════════════════════════════════════════════
     JAVASCRIPT — ANIMATION DE LA BARRE DE PROGRESSION
     On attend que la page soit complètement chargée (load),
     puis après 100ms (pour laisser le navigateur rendre la barre à 0%),
     on passe la largeur au vrai pourcentage.
     La transition CSS "width 1s ease" fait l'animation fluide.
════════════════════════════════════════════════════════════════════════════ -->
<script>
  window.addEventListener('load', function() {
    setTimeout(function() {
      // PHP injecte directement la valeur ici au moment du rendu côté serveur.
      document.getElementById('barre').style.width = '<?= $pourcentage ?>%';
    }, 100); // délai de 100ms pour que l'animation parte bien de 0%
  });
</script>

</body>
</html>