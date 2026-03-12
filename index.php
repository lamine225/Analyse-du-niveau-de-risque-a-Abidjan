<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SafeMap</title>

  <!-- Police Google Fonts : DM Sans, légère et lisible -->
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600&display=swap" rel="stylesheet">

  <!-- Feuille de style Leaflet (nécessaire pour afficher la carte correctement) -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css">

  <style>
    /* ─── RESET GLOBAL ───────────────────────────────────────────────────────
       Supprime les marges/padding par défaut de tous les éléments.
       box-sizing: border-box inclut le padding dans la largeur totale. */
    * { box-sizing: border-box; margin: 0; padding: 0; }

    /* ─── BASE DU CORPS DE PAGE ──────────────────────────────────────────────
       Fond gris clair, texte sombre, police DM Sans sur toute la page. */
    body { font-family: 'DM Sans', sans-serif; background: #f4f6f9; color: #1a2233; }

    /* ─── BARRE DE NAVIGATION EN HAUT ───────────────────────────────────────
       Fond blanc, bordure basse subtile, hauteur fixe de 56px.
       Flexbox pour aligner logo + texte horizontalement. */
    .header {
      background: white;
      border-bottom: 1px solid #e2e6ed;
      height: 56px;
      padding: 0 28px;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    /* ─── ICÔNE LOGO ─────────────────────────────────────────────────────────
       Carré bleu arrondi, centré avec CSS Grid. */
    .logo {
      width: 30px; height: 30px;
      background: #2563eb;
      border-radius: 7px;
      display: grid;
      place-items: center;
      color: white;
    }

    /* ─── CONTENEUR PRINCIPAL DE LA PAGE ────────────────────────────────────
       Limité à 860px, centré, avec espace vertical entre les cartes. */
    .page {
      max-width: 860px;
      margin: 32px auto;
      padding: 0 20px 60px;
      display: flex;
      flex-direction: column;
      gap: 16px; /* espace entre chaque carte */
    }

    /* ─── CARTE (BLOC BLANC ENCADRÉ) ─────────────────────────────────────────
       Chaque section du formulaire est dans une "card" blanche arrondie. */
    .card {
      background: white;
      border: 1px solid #e2e6ed;
      border-radius: 10px;
      padding: 22px;
    }

    /* Titre de section en petites majuscules espacées (style label discret) */
    .card h2 {
      font-size: 11px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 1px;
      color: #6b7a96;
      margin-bottom: 16px;
    }

    /* ─── CARTE LEAFLET ──────────────────────────────────────────────────────
       La div #map prend toute la largeur disponible, hauteur fixe de 280px. */
    #map {
      width: 100%;
      height: 280px;
      border-radius: 7px;
      border: 1px solid #e2e6ed;
      margin-bottom: 14px;
    }

    /* ─── GRILLES DE CHAMPS ──────────────────────────────────────────────────
       .grille   = 2 colonnes égales
       .grille-3 = 3 colonnes égales */
    .grille   { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .grille-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; }

    /* Labels au-dessus de chaque champ */
    label { font-size: 12px; color: #6b7a96; display: block; margin-bottom: 4px; }

    /* Style uniforme pour les champs texte et les listes déroulantes */
    input, select {
      width: 100%;
      padding: 9px 11px;
      font-family: 'DM Sans', sans-serif;
      font-size: 13px;
      background: #f4f6f9;
      border: 1px solid #e2e6ed;
      border-radius: 7px;
      color: #1a2233;
      appearance: none; /* supprime la flèche native du navigateur sur <select> */
    }

    /* Mise en évidence au clic (bordure bleue + fond blanc) */
    input:focus, select:focus {
      outline: none;
      border-color: #2563eb;
      background: white;
    }

    /* ─── BOUTON DE SOUMISSION ───────────────────────────────────────────────
       Bleu principal, pleine largeur, assombrit au survol. */
    button {
      width: 100%;
      padding: 13px;
      background: #2563eb;
      color: white;
      font-family: 'DM Sans', sans-serif;
      font-size: 14px;
      font-weight: 600;
      border: none;
      border-radius: 7px;
      cursor: pointer;
    }
    button:hover { background: #1d4ed8; }
  </style>
</head>
<body>

<!-- ═══════════════════════════════════════════════════════════════════════════
     EN-TÊTE : logo + nom de l'application + sous-titre contextuel
════════════════════════════════════════════════════════════════════════════ -->
<header class="header">
  <div class="logo">📍</div>
  <strong>SafeMap</strong>
  <span style="font-size:12px;color:#6b7a96">— Évaluation du risque, Abidjan</span>
</header>

<!-- ═══════════════════════════════════════════════════════════════════════════
     FORMULAIRE PRINCIPAL
     - method="POST" : envoie les données sans les afficher dans l'URL
     - action="save_data.php" : fichier PHP qui traitera les données côté serveur
════════════════════════════════════════════════════════════════════════════ -->
<form method="POST" action="save_data.php">
<div class="page">

  <!-- ─── SECTION 1 : LOCALISATION ──────────────────────────────────────── -->
  <div class="card">
    <h2>Localisation</h2>

    <!-- Carte interactive Leaflet.
         Le JS ci-dessous initialise la carte dans cette div. -->
    <div id="map"></div>

    <div class="grille">
      <!-- Sélecteur de commune : déclenche la mise à jour du quartier + carte -->
      <div>
        <label>Commune</label>
        <select id="commune" name="commune" required>
          <option value="">— Choisir —</option>
          <option>Abobo</option><option>Adjamé</option><option>Anyama</option>
          <option>Attécoubé</option><option>Bingerville</option><option>Cocody</option>
          <option>Koumassi</option><option>Marcory</option><option>Plateau</option>
          <option>Port-Bouët</option><option>Songon</option><option>Treichville</option>
          <option>Yopougon</option>
        </select>
      </div>

      <!-- Liste des quartiers : remplie dynamiquement selon la commune choisie -->
      <div>
        <label>Quartier</label>
        <select id="quartier" name="quartier" required>
          <option value="">— Choisir la commune d'abord —</option>
        </select>
      </div>

      <!-- Coordonnées GPS : remplies automatiquement (clic carte ou commune) -->
      <div>
        <label>Latitude</label>
        <input type="number" step="0.0001" name="latitude" id="latitude" required>
      </div>
      <div>
        <label>Longitude</label>
        <input type="number" step="0.0001" name="longitude" id="longitude" required>
      </div>
    </div>
  </div>

  <!-- ─── SECTION 2 : PROFIL & CONTEXTE ─────────────────────────────────── -->
  <div class="card">
    <h2>Profil &amp; Contexte</h2>
    <div class="grille-3">

      <!-- Données personnelles -->
      <div><label>Âge</label><input type="number" name="age" min="10" max="100" required></div>
      <div>
        <label>Genre</label>
        <select name="genre" required>
          <option value="">— Choisir —</option>
          <option>Femme</option><option>Homme</option>
        </select>
      </div>
      <div>
        <!-- "Seul(e)" influence le niveau de risque perçu -->
        <label>Je suis seul(e)</label>
        <select name="je_suis_seule" required>
          <option value="">— Choisir —</option>
          <option value="oui">Oui</option><option value="non">Non</option>
        </select>
      </div>

      <!-- Données temporelles -->
      <div><label>Heure (0–23)</label><input type="number" name="heure" min="0" max="23" required></div>
      <div>
        <label>Jour</label>
        <select name="jour" required>
          <option value="">— Choisir —</option>
          <option>Lundi</option><option>Mardi</option><option>Mercredi</option>
          <option>Jeudi</option><option>Vendredi</option><option>Samedi</option><option>Dimanche</option>
        </select>
      </div>

      <!-- Données de déplacement & environnement -->
      <div>
        <label>Transport</label>
        <select name="mode_deplacement" required>
          <option value="">— Choisir —</option>
          <option>A pied</option><option>Taxi</option><option>Moto</option>
          <option>VTC</option><option>Bus</option><option>Voiture</option>
        </select>
      </div>
      <div>
        <!-- L'éclairage est un facteur clé dans l'évaluation du risque nocturne -->
        <label>Éclairage</label>
        <select name="eclairage" required>
          <option value="">— Choisir —</option>
          <option>Faible</option><option>Moyen</option><option>Élevé</option>
        </select>
      </div>
      <div>
        <!-- La pluie peut réduire la visibilité et isoler davantage l'utilisateur -->
        <label>Pluie</label>
        <select name="presence_pluie" required>
          <option value="">— Choisir —</option>
          <option value="oui">Oui</option><option value="non">Non</option>
        </select>
      </div>

    </div>
  </div>

  <!-- Bouton de soumission → envoie toutes les données vers save_data.php -->
  <button type="submit">Analyser le risque →</button>

</div>
</form>

<!-- ─── SCRIPT LEAFLET (bibliothèque de cartographie open source) ─────────── -->
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script>
  // ── INITIALISATION DE LA CARTE ──────────────────────────────────────────────
  // Centre la carte sur Abidjan [lat, lng], niveau de zoom 11.
  const map = L.map('map').setView([5.36, -4.00], 11);

  // Couche de tuiles OpenStreetMap : fournit les images de fond de carte.
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap'
  }).addTo(map);

  // Variable globale pour stocker le marqueur actif (un seul à la fois sur la carte).
  let marker = null;

  // ── COORDONNÉES GPS DES COMMUNES ────────────────────────────────────────────
  // Associe chaque commune à ses coordonnées [latitude, longitude].
  // Sources : latitude.to, latlong.net, OpenStreetMap.
  const coords = {
    "Abobo":       [5.4161, -4.0159],
    "Adjamé":      [5.3617, -4.0219],
    "Anyama":      [5.4946, -4.0518],
    "Attécoubé":   [5.3583, -4.0418],
    "Bingerville": [5.3558, -3.8854],
    "Cocody":      [5.3567, -3.9786],
    "Koumassi":    [5.2842, -3.9614],
    "Marcory":     [5.2970, -3.9720],
    "Plateau":     [5.3196, -4.0169],
    "Port-Bouët":  [5.2547, -3.9364],
    "Songon":      [5.3453, -4.2153],
    "Treichville": [5.2917, -3.9833],
    "Yopougon":    [5.3478, -4.0736]
  };

  // ── QUARTIERS PAR COMMUNE ───────────────────────────────────────────────────
  // Dictionnaire : pour chaque commune, un tableau de ses quartiers.
  // Utilisé pour remplir dynamiquement le <select id="quartier">.
  const quartiers = {
    "Abobo":       ["Abobo Baoulé","Abobo PK18","Abobo Sagbé","Abobo N'Dotré","Abobo Avocatier","Abobo Anonkoua-Kouté","Abobo Clouetcha","Abobo Belleville","Abobo Akeikoi"],
    "Adjamé":      ["Adjamé 220 Logements","Adjamé Liberté","Adjamé Bromakoté","Adjamé Williamsville","Adjamé Dallas","Adjamé Mirador","Adjamé Agban","Adjamé Forum"],
    "Attécoubé":   ["Attécoubé Mossikro","Attécoubé Santé","Attécoubé Abobo-Doumé","Attécoubé Locodjoro","Attécoubé Banco Nord","Attécoubé Anonkoua-Kouté"],
    "Cocody":      ["Cocody Riviera","Cocody Angré","Cocody Deux-Plateaux","Cocody Danga","Cocody Mermoz","Cocody Palmeraie","Cocody Vallons","Cocody Aghien","Cocody Blockhaus","Cocody Bonoumin"],
    "Koumassi":    ["Koumassi Sicogi","Koumassi Remblais","Koumassi Divo","Koumassi Prodomo","Koumassi Campement","Koumassi Mosquée","Koumassi Zone Industrielle"],
    "Marcory":     ["Marcory Zone 4","Marcory Biétry","Marcory Résidentiel","Marcory Anoumabo","Marcory Sans Fil","Marcory Aliodan"],
    "Plateau":     ["Plateau Administratif","Plateau Indénié","Plateau Gallieni","Plateau Dokui"],
    "Port-Bouët":  ["Vridi","Gonzagueville","Adjouffou","Aéroport","Jean Folly","Derrière Wharf","Abouabou"],
    "Treichville": ["Treichville Avenue 8","Treichville Avenue 12","Treichville Arras","Treichville Belleville","Treichville Biafra","Treichville Port"],
    "Yopougon":    ["Yopougon Niangon","Yopougon Kouté","Yopougon Sideci","Yopougon Sicogi","Yopougon Gesco","Yopougon Toits Rouges","Yopougon Maroc","Yopougon Andokoi","Yopougon Banco"],
    "Bingerville": ["Bingerville Centre","Eloka","Akandjé","Adjamé-Bingerville","Gbagba"],
    "Anyama":      ["Anyama Centre","Anyama Adjamé","Anyama Ahouabo","Anyama Akoupé-Zeudji"],
    "Songon":      ["Songon Agban","Songon Dagbé","Songon Kassemblé","Songon M'Bratté","Songon Té"]
  };

  // ── ÉVÉNEMENT : CHANGEMENT DE COMMUNE ──────────────────────────────────────
  // Se déclenche chaque fois que l'utilisateur sélectionne une commune.
  document.getElementById('commune').addEventListener('change', function() {
    const commune = this.value; // nom de la commune choisie

    // 1. Récupère les coordonnées de la commune sélectionnée.
    const c = coords[commune];
    if (c) {
      // 2. Recentre la carte sur la commune, zoom niveau 14.
      map.setView(c, 14);

      // 3. Remplit automatiquement les champs latitude/longitude du formulaire.
      document.getElementById('latitude').value = c[0];
      document.getElementById('longitude').value = c[1];

      // 4. Supprime l'ancien marqueur s'il existe, puis place un nouveau.
      if (marker) map.removeLayer(marker);
      marker = L.marker(c).addTo(map).bindPopup(commune).openPopup();
    }

    // 5. Réinitialise la liste des quartiers, puis la remplit avec
    //    les quartiers correspondant à la commune choisie.
    const sel = document.getElementById('quartier');
    sel.innerHTML = '<option value="">— Choisir —</option>';
    (quartiers[commune] || []).forEach(function(q) {
      sel.innerHTML += '<option value="' + q + '">' + q + '</option>';
    });
  });

  // ── ÉVÉNEMENT : CLIC SUR LA CARTE ──────────────────────────────────────────
  // Permet à l'utilisateur de placer manuellement un marqueur en cliquant
  // n'importe où sur la carte. Met à jour lat/lng dans le formulaire.
  map.on('click', function(e) {
    // toFixed(4) arrondit à 4 décimales (~11 mètres de précision).
    document.getElementById('latitude').value = e.latlng.lat.toFixed(4);
    document.getElementById('longitude').value = e.latlng.lng.toFixed(4);

    // Supprime l'ancien marqueur et place un nouveau à l'endroit cliqué.
    if (marker) map.removeLayer(marker);
    marker = L.marker(e.latlng).addTo(map);
  });
</script>
</body>
</html>
