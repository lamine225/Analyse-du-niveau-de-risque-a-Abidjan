import sys
import mysql.connector

# ═══════════════════════════════════════════════════════════════════════════════
# ÉTAPE 0 — RÉCUPÉRATION DES ARGUMENTS PASSÉS PAR PHP
# ═══════════════════════════════════════════════════════════════════════════════
# PHP appelle ce script via shell_exec() en passant les valeurs en ligne de commande.
# sys.argv est la liste de ces arguments :
#   sys.argv[0] → nom du script (calcul_risque.py)  ← ignoré
#   sys.argv[1] → commune
#   sys.argv[2] → heure      (converti en entier pour les comparaisons)
#   sys.argv[3] → eclairage
#   sys.argv[4] → pluie
#   sys.argv[5] → seule
commune   = sys.argv[1]
heure     = int(sys.argv[2])   # int() permet de faire des comparaisons numériques (>= 22)
eclairage = sys.argv[3]
pluie     = sys.argv[4]
seule     = sys.argv[5]


# ═══════════════════════════════════════════════════════════════════════════════
# ÉTAPE 1 — CALCUL DU SCORE DE BASE (données saisies par l'utilisateur)
# ═══════════════════════════════════════════════════════════════════════════════
# Chaque facteur de risque ajoute un certain nombre de points.
# Plus le score est élevé, plus le risque est grand.
risque = 0

# ── Heure ──────────────────────────────────────────────────────────────────────
# La nuit (22h → minuit → 4h du matin) est la période la plus dangereuse.
# +40 points : c'est le facteur qui pèse le plus lourd.
if heure >= 22 or heure <= 4:
    risque += 40

# ── Éclairage ──────────────────────────────────────────────────────────────────
# Un mauvais éclairage favorise l'insécurité.
# Faible  → +30 pts  (risque fort)
# Moyen   → +15 pts  (risque modéré)
# Élevé   → +0 pt    (pas de pénalité)
if eclairage == "Faible":
    risque += 30
elif eclairage == "Moyen":
    risque += 15

# ── Pluie ──────────────────────────────────────────────────────────────────────
# La pluie réduit la visibilité et isole davantage la personne.
if pluie == "oui":
    risque += 10

# ── Seul(e) ────────────────────────────────────────────────────────────────────
# Se déplacer seul augmente la vulnérabilité.
if seule == "oui":
    risque += 20


# ═══════════════════════════════════════════════════════════════════════════════
# ÉTAPE 2 — BONUS HISTORIQUE (données réelles en base de données)
# ═══════════════════════════════════════════════════════════════════════════════
# On interroge la BDD pour savoir combien de signalements ont déjà été enregistrés
# dans cette commune, et dans quelles conditions.
# Ces données enrichissent le score de base avec un historique réel.
bonus_historique = 0
info_bdd         = "Historique non disponible"  # message par défaut si la BDD est inaccessible

try:
    # ── Connexion MySQL (mêmes paramètres que dans save_data.php) ──────────────
    conn = mysql.connector.connect(
        host="127.0.0.1", port=8889,
        user="root", password="root",
        database="aggression_db"
    )
    cursor = conn.cursor()   # curseur = outil pour envoyer des requêtes SQL

    # ── Requête 1 : nombre total de signalements dans cette commune ────────────
    # %s est un paramètre sécurisé (évite les injections SQL).
    cursor.execute("SELECT COUNT(*) FROM risques_agression WHERE commune = %s", (commune,))
    nb_total = cursor.fetchone()[0]   # fetchone() récupère la première ligne, [0] = la valeur

    # ── Requête 2 : signalements de nuit (22h–4h) dans cette commune ──────────
    cursor.execute(
        "SELECT COUNT(*) FROM risques_agression WHERE commune = %s AND (heure >= 22 OR heure <= 4)",
        (commune,)
    )
    nb_nuit = cursor.fetchone()[0]

    # ── Requête 3 : signalements avec éclairage faible ────────────────────────
    cursor.execute(
        "SELECT COUNT(*) FROM risques_agression WHERE commune = %s AND eclairage = 'Faible'",
        (commune,)
    )
    nb_eclairage_faible = cursor.fetchone()[0]

    # ── Requête 4 : signalements où la personne était seule ───────────────────
    cursor.execute(
        "SELECT COUNT(*) FROM risques_agression WHERE commune = %s AND je_suis_seule = 'oui'",
        (commune,)
    )
    nb_seule = cursor.fetchone()[0]

    # Fermeture du curseur et de la connexion (libère les ressources)
    cursor.close()
    conn.close()

    # ── Calcul du bonus historique ─────────────────────────────────────────────
    # +1 point par signalement dans la commune, plafonné à +20.
    # min() empêche que les communes très signalées ne faussent le score.
    bonus_historique += min(nb_total, 20)

    # +5 si la commune a plus de 3 signalements de nuit
    if nb_nuit > 3:
        bonus_historique += 5

    # +5 si la commune a plus de 3 signalements avec éclairage faible
    if nb_eclairage_faible > 3:
        bonus_historique += 5

    # +3 si la commune a plus de 3 signalements de personnes seules
    if nb_seule > 3:
        bonus_historique += 3

    # Message informatif qui sera affiché dans l'interface PHP
    info_bdd = f"{nb_total} signalement(s) historique(s) dans cette commune"

except Exception as e:
    # Si la BDD est inaccessible (serveur éteint, mauvais mot de passe...),
    # on continue sans bonus historique. Le score de base reste valide.
    info_bdd = "Historique non disponible"


# ═══════════════════════════════════════════════════════════════════════════════
# ÉTAPE 3 — SCORE FINAL
# ═══════════════════════════════════════════════════════════════════════════════
# On additionne le score de base (étape 1) et le bonus historique (étape 2).
# min(..., 100) plafonne le résultat à 100% maximum — un pourcentage ne peut
# pas dépasser 100.
risque_final = min(risque + bonus_historique, 100)


# ═══════════════════════════════════════════════════════════════════════════════
# ÉTAPE 4 — DÉTERMINATION DU NIVEAU ET DU CONSEIL
# ═══════════════════════════════════════════════════════════════════════════════
# Selon le score final, on classe le risque en 3 niveaux :
#   ≥ 70  → ÉLEVÉ  (zone rouge)
#   ≥ 40  → MOYEN  (zone orange)
#   < 40  → FAIBLE (zone verte)
# Le conseil est un message court affiché à l'utilisateur dans l'interface.
if risque_final >= 70:
    niveau  = "RISQUE ELEVE"
    conseil = "Zone a fort historique de risque — evitez de vous y rendre seul(e) la nuit."
elif risque_final >= 40:
    niveau  = "RISQUE MOYEN"
    conseil = "Restez vigilant(e), cette zone presente un risque modere selon les donnees."
else:
    niveau  = "RISQUE FAIBLE"
    conseil = "Zone relativement sure selon les donnees disponibles."


# ═══════════════════════════════════════════════════════════════════════════════
# ÉTAPE 5 — SORTIE DES RÉSULTATS (lus par PHP)
# ═══════════════════════════════════════════════════════════════════════════════
# PHP récupère ces lignes via shell_exec() et les analyse avec strpos() + explode().
# Format attendu : "Clé : valeur" — ne pas modifier les libellés sans mettre à
# jour le code PHP correspondant dans save_data.php.
print("Commune :", commune)
print("Niveau de risque :", niveau)
print("Pourcentage :", risque_final, "%")
print("Conseil :", conseil)
print("Historique :", info_bdd)