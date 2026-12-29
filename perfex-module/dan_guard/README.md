# Module Perfex CRM — DAN-GUARD

Module de gestion du financement de téléphones avec verrouillage à distance.

## Installation

1. Copiez le dossier `dan_guard/` dans `modules/` de votre installation Perfex :
   ```
   {perfex}/modules/dan_guard/
   ```
2. Dans l'admin Perfex : **Configuration → Modules**, activez **DAN-GUARD**.
   L'activation crée les tables (`tbldan_guard_*`) et les options par défaut.
3. Menu latéral → **DAN-GUARD**. Ouvrez **Réglages** et renseignez :
   - **Compte de service Firebase (JSON)** : Console Firebase → Paramètres du projet →
     Comptes de service → *Générer une nouvelle clé privée*. Collez le JSON obtenu ;
     il sert à l'API **FCM HTTP v1** pour réveiller les appareils. Gardez-le confidentiel.
   - **Jours de grâce** : délai après échéance avant verrouillage automatique.
   - **Intervalle de check-in** : fréquence des contacts de l'app (heures).
   - **Verrouillage auto après N jours hors ligne** : anti-mode-avion. L'app se
     verrouille d'elle-même si le téléphone reste injoignable au-delà de ce seuil (0 =
     désactivé). Le déverrouillage se fait au retour en ligne si tout est en règle.
   - **Alerte « reset suspecté »** : après N heures sans contact (48 par défaut, 0 =
     désactivée, au moins deux intervalles de check-in), les administrateurs reçoivent une
     notification Perfex et l'appareil apparaît sur le tableau de bord. C'est un soupçon :
     un téléphone éteint ou sans réseau produit le même silence.
   - **QR de provisioning** : URL de téléchargement de l'APK (HTTPS), checksum de
     signature de l'APK, et nom du composant Device Admin. Requis pour générer les QR.
     L'**URL de l'API pour l'app** est déduite automatiquement de cette installation
     (laissez vide) ou surchargeable ; elle est embarquée dans le QR, ce qui permet
     d'utiliser **un APK unique pour plusieurs installations Perfex**.
   - **Comptes FRP** (anti-réinitialisation, Android 11+) : identifiants Google (Gaia ID)
     que vous contrôlez ; après tout effacement, le téléphone reste bloqué à la
     configuration et n'est déblocable qu'avec l'un de ces comptes. Vide = désactivé.
     Seuls les Gaia ID numériques sont acceptés (pas les e-mails) et vider la liste demande
     une confirmation. La fiche appareil affiche l'état réel remonté par l'app (≥ 1.1.0).
   - **Notification SMS de préavis (L'Africa Mobile)** : activez, renseignez l'endpoint
     « Send via JSON », l'identifiant de compte, le mot de passe / clé API, le nom
     d'expéditeur, le délai de préavis (jours avant verrouillage) et le message
     (placeholder `{date}`). Un bouton **Envoyer un SMS de test** valide la configuration.
     Le préavis part du cron, une seule fois par échéance, dans la fenêtre précédant le
     verrouillage, au **numéro de téléphone du client Perfex** rattaché à l'appareil.

     > Endpoint par défaut : `https://lamsms.lafricamobile.com/api`. Le corps suit l'API
     > L'Africa Mobile « Send via JSON » (`accountid`, `password`, `sender`, `ret_id`,
     > `priority`, `text`, et `to` en tableau d'objets `{ret_id_1: numéro}`). Le retour
     > de l'API est journalisé (Journal d'activité + logs Perfex).

## Utilisation

1. **Nouvel appareil** : choisissez le **client** et l'**article Perfex** (le téléphone
   au catalogue). Le **nom**, le **modèle** (champ personnalisé d'article) et le **prix de
   vente** sont repris automatiquement de l'article ; **seul l'IMEI est saisi**.
   Éventuellement un nombre d'échéances + première date → un échéancier mensuel est
   généré automatiquement. Un **jeton d'enrôlement** unique est créé.

   > Le champ personnalisé qui porte le modèle se choisit dans **Réglages → Articles**
   > (détection automatique s'il s'appelle « Modèle »). Créez vos téléphones dans
   > **Ventes → Articles**, avec un champ personnalisé « Modèle » (Appartient à : Articles).
2. **Provisioning du téléphone** : sur la fiche appareil (état « en attente
   d'enrôlement »), cliquez sur **QR de provisioning**. Le module génère le QR code
   Device Owner avec le jeton déjà intégré (rendu dans votre navigateur — le jeton ne
   transite par aucun service externe). Boutons télécharger/copier le JSON en repli.
   Voir [`../../android-app/PROVISIONING.md`](../../android-app/PROVISIONING.md). À la
   première connexion, l'app échange ce jeton contre un jeton d'API.
3. **Tableau de bord** : la page d'accueil du module (menu **DAN-GUARD**) présente les
   impayés — montant en retard, encours total dû, appareils verrouillés / hors ligne,
   répartition par état, liste des appareils en retard et échéances à venir (7 jours).
   Onglet **Appareils** pour la liste complète.
4. **Suivi** : la fiche appareil affiche l'état, les échéances et le journal.
   Marquez une échéance **payée** → si un retard est régularisé, l'appareil est
   automatiquement déverrouillé ; solde entièrement payé → **libération** définitive.
5. **Facturation** : depuis la fiche appareil, **Facturer** une échéance crée une
   facture Perfex native liée à celle-ci ; **Facturer les échéances** génère les factures
   manquantes en lot. Quand la facture est **payée** dans Perfex (hook `after_payment_added`),
   l'échéance liée passe automatiquement à *payée* — ce qui déverrouille l'appareil si le
   retard est régularisé, ou le libère si le solde est soldé. Aucune double saisie.
6. **Actions manuelles** : boutons Verrouiller / Déverrouiller / Libérer.
7. **Automatique** : le cron Perfex évalue chaque jour les retards au-delà du délai de
   grâce et met en file les verrouillages.

## API (appelée par l'app Android)

Base : `{perfex_url}/dan_guard/api/`

| Méthode | Endpoint  | Auth | Corps | Réponse |
|---------|-----------|------|-------|---------|
| POST | `enroll`  | jeton d'enrôlement dans le corps | `{ enrollment_token, imei, serial, android_id, model, fcm_token }` | `{ device_id, api_token, checkin_interval }` |
| POST | `checkin` | `Authorization: Bearer <api_token>` | `{ status, fcm_token?, frp_status? }` | `{ status, should_lock, lock_message, commands[] }` |
| POST | `ack`     | `Authorization: Bearer <api_token>` | `{ command_id }` | `{ ok: true }` |

**Sécurité** : le jeton d'API n'est jamais stocké en clair côté serveur (seul son
hash SHA-256 l'est). Le jeton d'enrôlement est à usage unique. Servez Perfex en HTTPS.

## Cron Perfex

Le verrouillage automatique dépend du cron Perfex. Assurez-vous qu'il est configuré :
```
*/5 * * * * php {perfex}/index.php cron
```

## Tables créées

- `tbldan_guard_devices` — appareils, jetons, état, dernier check-in
- `tbldan_guard_installments` — échéances de paiement
- `tbldan_guard_commands` — file d'ordres (lock/unlock/release) et leur statut
- `tbldan_guard_logs` — journal d'événements
