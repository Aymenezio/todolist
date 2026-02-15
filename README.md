# Gestionnaire de Tâches - Todo List PHP

## 📋 Description
Application de gestion de tâches (Todo List) développée en PHP pur (procédural) avec MySQL et Bootstrap. Projet académique respectant les contraintes d'un TP CRUD standard.

## ✨ Fonctionnalités

### Authentification
- ✅ Inscription utilisateur
- ✅ Connexion / Déconnexion
- ✅ Hashage des mots de passe (password_hash)
- ✅ Protection des pages par sessions

### Gestion Complète (CRUD)
- ✅ **Projets** : Créer, lire, modifier, supprimer
- ✅ **Tâches** : Créer, lire, modifier, supprimer, marquer comme terminé
- ✅ **Étiquettes** : Créer, lire, modifier, supprimer

### Fonctionnalités Avancées
- ✅ Filtres de tâches (par projet, priorité, statut)
- ✅ Historique des modifications (taches_historique)
- ✅ Association tâches-étiquettes
- ✅ Dashboard avec compteurs (total, terminées, en retard)
- ✅ Dates d'échéance avec indicateur de retard
- ✅ Interface Bootstrap responsive

## 🛠️ Technologies Utilisées
- **Backend** : PHP (procédural, pas de frameworks)
- **Base de données** : MySQL avec PDO
- **Frontend** : HTML, Bootstrap 5, Bootstrap Icons
- **Pas de AJAX** : Navigation classique avec POST-Redirect-GET

## 📁 Structure du Projet
```
todolist web/
├── config/
│   └── database.php           # Configuration PDO
├── includes/
│   ├── header.php             # En-tête et navigation
│   └── footer.php             # Pied de page
├── auth/
│   ├── login.php              # Page de connexion
│   ├── register.php           # Page d'inscription
│   └── logout.php             # Déconnexion
├── projets/
│   ├── liste.php              # Liste des projets
│   ├── ajouter.php            # Créer un projet
│   ├── modifier.php           # Modifier un projet
│   └── supprimer.php          # Supprimer un projet
├── taches/
│   ├── liste.php              # Liste des tâches (avec filtres)
│   ├── ajouter.php            # Créer une tâche
│   ├── voir.php               # Voir les détails d'une tâche
│   ├── modifier.php           # Modifier une tâche
│   ├── terminer.php           # Marquer comme terminé
│   └── supprimer.php          # Supprimer une tâche
├── etiquettes/
│   ├── liste.php              # Liste des étiquettes
│   ├── ajouter.php            # Créer une étiquette
│   ├── modifier.php           # Modifier une étiquette
│   └── supprimer.php          # Supprimer une étiquette
├── database.sql               # Script SQL complet
└── index.php                  # Dashboard
```

## 🚀 Installation

### Prérequis
- PHP 7.4 ou supérieur
- MySQL 5.7 ou supérieur
- Serveur web (Apache, Nginx, ou PHP built-in server)

### Étapes d'installation

1. **Cloner ou télécharger le projet**
   ```bash
   cd "/Users/aymen/Desktop/todolist web"
   ```

2. **Créer la base de données**
   - Ouvrir phpMyAdmin ou ligne de commande MySQL
   - Importer le fichier `database.sql`
   
   Ou via ligne de commande :
   ```bash
   mysql -u root -p < database.sql
   ```

3. **Configurer la connexion**
   - Ouvrir `config/database.php`
   - Modifier si nécessaire :
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'todo_list');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     ```

4. **Démarrer le serveur**
   
   **Option 1 : PHP Built-in Server (recommandé pour développement)**
   ```bash
   php -S localhost:8000
   ```
   Puis ouvrir : http://localhost:8000
   
   **Option 2 : XAMPP/MAMP**
   - Placer le dossier dans `htdocs/` (XAMPP) ou `htdocs/` (MAMP)
   - Accéder à : http://localhost/todolist%20web

## 📊 Base de Données

### Tables
- **users** : Utilisateurs (authentification)
- **projets** : Projets avec couleurs
- **taches** : Tâches avec priorité, statut, échéance
- **etiquettes** : Étiquettes/tags avec couleurs
- **taches_etiquettes** : Association many-to-many
- **taches_historique** : Historique des modifications

### Relations
- `taches.projet_id` → `projets.id` (ON DELETE CASCADE)
- `taches_etiquettes.tache_id` → `taches.id` (ON DELETE CASCADE)
- `taches_etiquettes.etiquette_id` → `etiquettes.id` (ON DELETE CASCADE)
- `taches_historique.tache_id` → `taches.id` (ON DELETE CASCADE)

## 🎯 Utilisation

1. **Première utilisation**
   - Créer un compte via "S'inscrire"
   - Se connecter avec vos identifiants

2. **Créer un projet**
   - Navigation → Projets → Nouveau projet
   - Choisir un nom et une couleur

3. **Créer une tâche**
   - Navigation → Tâches → Nouvelle tâche
   - Remplir les informations
   - Associer à un projet (optionnel)
   - Ajouter des étiquettes (optionnel)

4. **Filtrer les tâches**
   - Page "Liste des tâches"
   - Utiliser les filtres : Projet, Priorité, Statut
   - Cliquer sur "Filtrer"

5. **Voir l'historique**
   - Cliquer sur une tâche
   - L'historique s'affiche dans la sidebar

## 🔐 Sécurité
- ✅ Hashage des mots de passe avec `password_hash()`
- ✅ Requêtes préparées PDO (protection SQL injection)
- ✅ Validation des formulaires
- ✅ Protection des pages par sessions
- ✅ `htmlspecialchars()` pour l'affichage (protection XSS)

## 📝 Notes Académiques
- Code procédural simple (pas de POO, pas de MVC)
- Pas de frameworks PHP (Laravel, Symfony, etc.)
- Pas de JavaScript avancé ou AJAX
- Pattern POST-Redirect-GET pour éviter les doubles soumissions
- Bootstrap pour un design propre sans CSS custom complexe

## 🎨 Interface
- Design moderne avec Bootstrap 5
- Icônes Bootstrap Icons
- Cards colorées pour les projets
- Badges pour les priorités et statuts
- Alertes pour les messages utilisateur
- Interface responsive (mobile-friendly)

## 📌 Points Clés du Code
- **Transactions PDO** : Utilisées pour les opérations complexes (création/modification tâche)
- **Historique automatique** : Log à chaque création, modification, changement de statut, suppression
- **Cascade DELETE** : Nettoyage automatique des associations
- **Sessions Flash** : Messages utilisateur affichés une seule fois

## 👨‍🎓 Contact / Auteur
Projet académique - Gestionnaire de Tâches
