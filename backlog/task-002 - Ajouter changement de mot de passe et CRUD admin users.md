---
id: 2
title: Ajouter changement de mot de passe et CRUD admin users
status: In Progress
priority: medium
assignees:
  - '@claude'
labels:
  - feature
  - auth
  - filament
subtasks: []
dependencies: []
blocked_by: []
created_date: '2026-02-23T17:39:18.691Z'
updated_date: '2026-02-23T17:42:40.228Z'
changelog:
  - timestamp: '2026-02-23T17:39:18.691Z'
    action: created
    details: Task created
    user: system
  - timestamp: '2026-02-23T17:39:27.150Z'
    action: modified
    details: Task updated
    user: AI
  - timestamp: '2026-02-23T17:39:31.771Z'
    action: updated
    details: 'status: To Do → In Progress'
    user: user
  - timestamp: '2026-02-23T17:42:30.419Z'
    action: modified
    details: Task updated
    user: AI
  - timestamp: '2026-02-23T17:42:31.079Z'
    action: modified
    details: Task updated
    user: AI
  - timestamp: '2026-02-23T17:42:31.702Z'
    action: modified
    details: Task updated
    user: AI
  - timestamp: '2026-02-23T17:42:32.300Z'
    action: modified
    details: Task updated
    user: AI
  - timestamp: '2026-02-23T17:42:40.228Z'
    action: modified
    details: Task updated
    user: AI
acceptance_criteria: []
ai_plan: >-
  ## Plan d'implementation


  ### Objectif

  Permettre aux utilisateurs connectés de changer leur mot de passe et créer un
  CRUD pour gérer les administrateurs.


  ### Etapes

  1. Activer la page profil Filament dans AdminPanelProvider (inclut changement
  de mot de passe)

  2. Créer un UserResource Filament avec formulaire (name, email, password)

  3. Créer les pages List/Create/Edit pour le UserResource


  ### Fichiers concernes

  - app/Providers/Filament/AdminPanelProvider.php (modify - ajouter ->profile())

  - app/Filament/Resources/UserResource.php (create)

  - app/Filament/Resources/UserResource/Pages/ListUsers.php (create)

  - app/Filament/Resources/UserResource/Pages/CreateUser.php (create)

  - app/Filament/Resources/UserResource/Pages/EditUser.php (create)


  ### Approche technique

  - Utiliser ->profile() de Filament qui intègre nativement le changement de mot
  de passe

  - Créer un UserResource standard avec les champs name, email, password

  - Le password est requis uniquement à la création, optionnel à l'édition
ai_notes: >
  **2026-02-23T17:42:30.419Z** - **18:40** - PROGRESS: Ajouté ->profile() dans
  AdminPanelProvider pour le changement de mot de passe

  **2026-02-23T17:42:31.079Z** - **18:40** - PROGRESS: Créé UserResource avec
  CRUD complet (name, email, password)

  **2026-02-23T17:42:31.701Z** - **18:40** - DECISION: Labels en néerlandais
  pour cohérence avec le reste de l'app (Klanten, etc.)

  **2026-02-23T17:42:32.299Z** - **18:40** - DECISION: Password optionnel à
  l'édition, requis à la création, min 8 caractères
ai_review: |-
  ## Self-Review

  ### Complete
  - [x] Page profil Filament activée (changement de mot de passe)
  - [x] UserResource créé avec formulaire (name, email, password)
  - [x] Pages List/Create/Edit créées
  - [x] Labels en néerlandais cohérents avec l'app
  - [x] Password hashé via Hash::make, optionnel à l'édition
  - [x] Email unique avec ignoreRecord
  - [x] Navigation dans groupe 'Instellingen' avec icône shield-check

  ### Qualité du code
  - Standards respectés: Oui (même patterns que CustomerResource)
  - Sécurité: Password hashé, min 8 chars, revealable

  ### Limitations connues
  - Pas de système de rôles (tous les users ont le même accès)
  - Pas de protection contre la suppression de son propre compte
---
Ajouter la page profil Filament pour le changement de mot de passe et créer un UserResource pour gérer les administrateurs
