# Jeu-vote.fr

## Table des matières

- 1. Pitch :	3
- 2. Overview du projet – Liste des features	3
  - 2.1 Gestion des utilisateurs :	3
  - 2.2 Liste des questionnaires :	3
    - 2.2.1 Classement par thème :	3
  - 2.3 Questionnaires :	4
  - 2.4 Résultats	4
  - 2.5 Comparateur :	4
  - 2.6 Accueil / Candidats / FAQ / À propos / Contact	4
- 3. Structure permanente du site	5
  - 3.1 Le header	5
  - 3.2 Le footer	5
- 4. Gestion du profil utilisateur	5
  - 4.1 Création d’un profil	5
  - 4.2 Chargement d’un profil	5
  - 4.3 Gestion d’un profil	6
- 5. Liste des questionnaires	6
  - 5.1 Questionnaires par thème	6
    - 5.1.1 Vue d’ensemble	6
    - 5.1.2 Thèmes généraux	6
    - 5.1.3 Questionnaires de chaque thème général	7
  - 5.2 Questionnaire transversaux	7
- 6. Questionnaire	8
  - 6.1. Fonctionnement des questionnaires	8
    - 6.1.1 Évaluation des propositions	8
    - 6.1.2 Retrait et réactivation d’un candidat	8
    - 6.1.3 Modification des propositions	8
    - 6.1.4 Validation des questionnaires	9
    - 6.1.5 Accès aux résultats	10
    - 6.1.6 Sauvegarde des réponses	10
  - 6.2. Questionnaires par thème	10
  - 6.3. Questionnaires transversaux	10
- 7. Pages de résultats	11
  - 7.1 Les différents types de résultat	11
    - 7.1.1 Le score d’affinité avec un candidat	11
    - 7.1.2 La répartition des réponses	11
    - 7.1.3 Le podium	11
    - 7.1.4 Prise en compte des candidats actifs	12
  - 7.2 Résultat d’un questionnaire	12
  - 7.3 Résultat d’un thème général	12
  - 7.4 Résultats globaux	13
- 8 Le comparateur	13
  - 8.1 Les différentes métriques de comparaison	13
    - 8.1.1 Le score d’affinité entre les deux profils	14
    - 8.1.2 Le taux de concordance	14
    - 8.1.3 Le taux d’opposition	14
    - 8.1.4 Le taux de neutralité divergente	14
    - 8.1.5 Les plus forts accords et désaccords	14
    - 8.1.6 Les résultats par candidat des deux profils	15
    - 8.1.7 Prise en compte des propositions actives	15
  - 8.2 Comparaison pour un questionnaire donnée	15
  - 8.3 Comparaison des résultats d’un thème général	16
  - 8.4 Comparaison des résultats globaux	16
- 9.Pages d’informations	17
  - 9.1 Page d’Accueil	17
  - 9.2 FAQ	17
  - 9.3 Page « À propos »	17
  - 9.4 Page « Contact »	18
  - 9.5 Page « Candidats »	18
- 10 Gestion du premier et du second tour	18
  - 10.1 Principe général	18
  - 10.2 Comportement du second tour	18
  - 10.3 Ancien utilisateur	19
    - 10.3.1 Si un questionnaire a été validé au premier tour (Validé)	19
    - 10.3.2 Questionnaire en cours au premier tour	19
    - 10.3.3 Questionnaire à faire au premier tour	20
    - 10.3.4 Validation des questionnaires entre les deux tours	20
  - 10.4 Nouvel utilisateur au second tour	20
  - 10.5 Cas particuliers des questionnaires	21
  - 10.6 Résultats au second tour	21
  - 10.7 Comparaisons au second tour	22
  - 10.8 Retour au premier tour	22
  - 10.9 Navigation entre les tours	23
- 11. Accessibilité	23
  - 11.1 Adaptation aux différents formats d’écran	23
  - 11.2 Gestion de l’affichage des questionnaires	23
  - 11.3 Cas d’une tentative de validation d’un questionnaire qui a échouée	23
- 12 Contenu du site	23
- 13 Autres projets similaires :	25

# 1. Pitch :

Le site permet aux utilisateurs d’évaluer des propositions issues des programmes des candidats à l’élection présidentielle française de 2027, sans connaître l’identité du candidat à l’origine de chacune d’elles.

Une fois un questionnaire terminé, l’identité des candidats associés aux propositions évaluées est révélée. L’utilisateur peut alors consulter son score d’affinité avec chaque candidat et la répartition de ses réponses.

Il peut également partager ses résultats et comparer son profil à celui d’autres utilisateurs de son choix. Le site fournit un moteur de comparaison qui permet aux utilisateurs de comparer leurs notes avec celles d’autres utilisateurs.

# 2. Overview du projet – Liste des features

Jeu-vote.fr est une application web de « civic tech » centrée sur les propositions des candidats à l’élection présidentielle française de 2027.

## 2.1 Gestion des utilisateurs :

L'inscription sur le site ne nécessite aucune adresse e-mail. L'utilisateur doit uniquement choisir un login et un mot de passe, puis compléter un CAPTCHA.

Chaque profil est accessible en lecture seule à partir d’un login et d’un token généré par le propriétaire du couple login / mot de passe. Cela permet de consulter les réponses et les résultats de son propriétaire. Pour accéder à son profil en lecture et en écriture, l'utilisateur doit s'authentifier avec son login et son mot de passe.

L'utilisateur peut à tout moment modifier son login ou son mot de passe, ainsi que supprimer définitivement son compte.

## 2.2 Liste des questionnaires :

### 2.2.1 Classement par thème :

Les questionnaires sont organisés par thèmes généraux, eux-mêmes divisés en thèmes. Chaque thème correspond à un questionnaire consacré à un domaine précis.

Exemples de thèmes : la décentralisation, la réforme territoriale, …

Pour chaque questionnaire, l’utilisateur peut voir sa progression, exprimée par le nombre de propositions déjà notées sur le nombre total de propositions (par exemple : 26/47).

Pour chaque thème général, il peut également voir le nombre de questionnaires validés sur le nombre total de questionnaires que contient le thème général considéré (par exemple : 7/11).

Depuis cette page, l’utilisateur peut accéder aux résultats disponibles et lancer des comparaisons avec d’autres profils, à l’échelle d’un questionnaire, d’un thème général ou de l’ensemble des questionnaires.

## 2.3 Questionnaires :

Chaque questionnaire porte sur un thème précis et rassemble l’ensemble des propositions des candidats qui s’y rapportent. L’utilisateur évalue chaque proposition sur une échelle allant de -3 à +3.

L’utilisateur peut sauvegarder ses réponses à tout moment et reprendre ultérieurement un questionnaire commencé. Une sauvegarde automatique est également effectuée à intervalles réguliers.

Une fois toutes les propositions notées, l’utilisateur peut valider définitivement le questionnaire et accéder à ses résultats. Après validation, les réponses ne sont plus modifiables.

## 2.4 Résultats

Le site propose trois niveaux de résultats :

- les résultats d’un questionnaire,
- les résultats d’un thème général regroupant plusieurs questionnaires
- les résultats globaux qui résument l’ensemble des notes produites par l’utilisateur

## 2.5 Comparateur :

Le site permet de comparer les résultats de deux utilisateurs à trois niveaux :

- pour un questionnaire donné,
- pour l’ensemble des questionnaires d’un thème général
- pour la totalité des propositions notées par l’utiliateur.

Le comparateur est accessible depuis le profil du propriétaire connecté ou depuis un profil partagé ouvert en lecture seule. La personne qui lance la comparaison renseigne le login actuel du profil recherché. Ce profil doit avoir autorisé les comparaisons. Les conditions propres à chaque niveau de comparaison sont décrites à la section 8.

## 2.6 Accueil / Candidats / FAQ / À propos / Contact

La page d’accueil présente le fonctionnement général du site et fournit aux utilisateurs les informations essentielles pour commencer à utiliser le site.

La page « Candidats » présente les candidats à l’élection présidentielle française de 2027, accompagnés de leurs principales informations et du nombre de propositions recensées pour chaque thème général.

La FAQ répond aux principales questions que les utilisateurs pourraient se poser concernant le fonctionnement du site.

La page « À propos » présente les objectifs du projet, sa méthodologie et les sources utilisées pour recueillir les propositions des candidats. Elle présente également l’équipe derrière le site.

Enfin, un formulaire de contact permet aux utilisateurs de signaler des erreurs, de formuler des remarques ou de contacter l’équipe du site.

# 3. Structure permanente du site

## 3.1 Le header

L’en-tête du site contient un menu de navigation permanent donnant accès aux pages suivantes : Accueil, Profil, Questionnaires, Candidats, FAQ, À propos et Contact.

Le menu déroulant « Profil » possede les items suivants :

- « Dashboard » lorsque le profil est ouvert avec un login et un mot de passe ou avec un login et un jeton d’accès. Avec un jeton, le tableau de bord est accessible en lecture seule.
- « créer un nouveau profil » si l’utilisateur n’est pas identifié ou « parametres du profil » si l’utilisateur est quthentifié.

L’en-tête comporte également un formulaire de connexion avec deux champs, « Login » et « Mot de passe », ainsi qu’un bouton « Charger ». L’utilisateur peut saisir un jeton d’accès à la place du mot de passe pour consulter le profil en lecture seule.

Le menu « Questionnaires » propose deux entrées : « Questionnaires transversaux » et « Questionnaires par thème ».

L’état du profil actif doit être clairement identifiable : l’interface doit indiquer si le profil est consulté en lecture seule ou si l’utilisateur dispose également des droits de modification.

## 3.2 Le footer 

Il apparait à la fin du scroll et ne contient que 2 informations : le nom du site et l’année de mise en ligne

# 4. Gestion du profil utilisateur

## 4.1 Création d’un profil

Lors de la création de son profil, l’utilisateur choisit un login unique et un mot de passe. Le login est public et permet à d’autres utilisateurs de comparer leurs réponse avec celles d’un autre utilisateur (sous réserve qu’il ait autorisé les comparaisons). Le mot de passe reste privé et permet à son propriétaire d’accéder aux fonctionnalités de modification.

Aucune information personnelle, telle qu’une adresse e-mail, un numéro de téléphone ou une identité réelle, n’est demandée lors de l’inscription.

Aucun système de récupération de compte n’est prévu. En cas de perte de ses identifiants, l’utilisateur perd définitivement l’accès en écriture à son profil.

## 4.2 Chargement d’un profil

Un utilisateur peut consulter un profil en lecture seul avec un login et un token d’accès. Pour accéder à un compte en lecture et écriture, cela nécessite le couple login + mot de passe. Les fonctionnalités accessibles dépendent du mode d’authentification.

Accès en lecture seule :

Toute personne disposant du login actuel et d’un jeton valide peut consulter les réponses du propriétaire, y compris celles des questionnaires en cours, ses résultats disponibles et son tableau de bord complet. Elle peut également utiliser ce profil comme point de départ d’une comparaison avec un autre profil, selon les conditions du § 8.1. Aucun compte personnel n’est requis. Les droits de lecture sont vérifiés côté serveur. Le jeton ne permet ni de modifier ou de valider des réponses, ni de gérer les paramètres du compte

Accès en lecture et en écriture :

Lorsque l’utilisateur renseigne un login valide accompagné du mot de passe correspondant, il dispose d’un accès complet à son profil. Il peut commencer de nouveaux questionnaires, reprendre ceux en cours et modifier ses réponses tant qu’elles ne sont pas verrouillées.

Le serveur interdit à l’utilisateur de modifier une note verrouillée, même si le questionnaire repasse en cours. Une modification de fond par l’administrateur supprime la note concernée selon le § 6.1.3.

## 4.3 Gestion d’un profil

L’utilisateur détenteur du couple login / mot de passe a accès à une page de gestion de son compte qui lui permet de :

- modifier son login
- modifier son mot de passe
- supprimer l’intégralité des données ajoutées en DB (compte utilisateur et notes aux proposition)
- Une case « Autoriser les comparaisons avec les personnes qui connaissent mon login »
- Un bouton « générer un token pour donner un accès en lecture seul à votre compte »

La case « Autoriser les comparaisons avec les personnes qui connaissent mon login » est décochée par défaut. Lorsqu’elle est cochée, une personne qui connaît le login peut sélectionner ce profil comme profil recherché, depuis son propre compte ou depuis un profil partagé auquel elle a accès. Ce réglage s’applique lorsque le profil est recherché dans le comparateur. L’accès au profil par jeton est indépendant de ce réglage.

« Toute personne disposant de votre login et de ce jeton pourra consulter toutes vos réponses, y compris celles en cours, ainsi que votre tableau de bord. Elle pourra aussi comparer votre profil à d’autres profils qui autorisent les comparaisons. Vous pouvez révoquer cet accès à tout moment. ». Un bouton de révocation du token est disponible également.

# 5. Liste des questionnaires

## 5.1 Questionnaires par thème

La page « Questionnaires par thème » est accessible depuis le menu « Questionnaires » de l’en-tête. Elle présente l’ensemble des questionnaires, regroupés par thèmes généraux.

Elle est organisée en trois niveaux : une vue d’ensemble de la progression de l’utilisateur, la liste des thèmes généraux et, pour chacun d’eux, les questionnaires correspondant aux différents thèmes.

### 5.1.1 Vue d’ensemble

En haut de la page, une vue d’ensemble indique la progression globale de l’utilisateur, exprimée par le nombre de questionnaires validés sur le nombre de questionnaires dans le périmètre. Les questionnaires sans proposition active sont exclus de la progression globale et de celle de chaque grand thème.

### 5.1.2 Thèmes généraux

Chaque thème général est présenté sous la forme d’un bloc dépliable dont l’en-tête affiche son nom et la progression de l’utilisateur, exprimée par le nombre de questionnaires validés sur le nombre de questionnaires du thème général ayant au moins une proposition active.

Deux boutons permettent d’accéder aux « Résultats du thème général » et à la « Comparaison du thème général ». Ces fonctionnalités ne deviennent accessibles que si le grand thème contient au moins un questionnaire dans le périmètre et que tous les questionnaires de ce périmètre sont validés.

### 5.1.3 Questionnaires de chaque thème général

Le statut dépend uniquement des propositions actives du questionnaire et des notes actuelles de l’utilisateur. Le site ne conserve aucun historique de validation. La jauge et le compteur indiquent le nombre de propositions actives notées, y compris depuis un autre questionnaire, sur le nombre de propositions actives.

| Statut | Condition | Actions |
| --- | --- | --- |
| Hors périmètre | Aucune proposition active. | Questionnaire désactivé et exclu de la progression. |
| À faire | Au moins une proposition active et aucune note sur ces propositions. | Démarrer |
| En cours | Au moins une proposition active notée et au moins une proposition active sans note verrouillée. | Continuer |
| Terminé | Au moins une proposition active et toutes les notes correspondantes verrouillées. | Résultats et Comparer |

Un questionnaire peut donc être « En cours » avec une jauge à 100 % si une note reste modifiable. L’utilisateur doit alors valider le questionnaire. Si toutes les notes requises sont déjà verrouillées, la validation est automatique.

Après un changement du catalogue, un questionnaire « Terminé » auquel il manque une note repasse « En cours » si au moins une note subsiste sur les propositions actives. Il repasse « À faire » si aucune ne subsiste et devient « Hors périmètre » s’il ne reste aucune proposition active. Les autres notes verrouillées restent protégées.

## 5.2 Questionnaire transversaux

Le site propose également des questionnaires transversaux, conçus pour permettre aux utilisateurs d’obtenir rapidement des résultats en évaluant un nombre limité de propositions issues de différents thèmes.

La vue d’ensemble indique le nombre de questionnaires transversaux validés sur le nombre de questionnaires transversaux ayant au moins une proposition active. Les statuts, compteurs, jauges et boutons suivent les règles du § 5.1.3.

L’administrateur choisit les propositions de chaque échantillon, identique pour tous les utilisateurs. L’ajout d’une proposition au catalogue ne modifie aucun échantillon. Les changements apportés à une proposition déjà sélectionnée s’appliquent à tous les questionnaires qui la contiennent.

# 6. Questionnaire

## 6.1. Fonctionnement des questionnaires

Tous les questionnaires, qu’ils soient par thème ou transversaux, reposent sur les mêmes règles de notation, de sauvegarde et de validation.

### 6.1.1 Évaluation des propositions

L’utilisateur évalue chaque proposition sur une échelle de valeurs entières allant de -3 à +3. L’identité du candidat associé reste masquée tant que le questionnaire n’a pas été définitivement validé.

Les réponses sont communes à tous les questionnaires contenant une même proposition. Lorsqu’une proposition est notée dans un questionnaire, sa note est automatiquement reportée dans tous les autres questionnaires où elle apparaît, y compris entre le premier et le second tour.

Une réponse reste modifiable jusqu’à son verrouillage définitif. La validation d’un questionnaire verrouille toutes les réponses aux propositions actives qu’il contient, quel que soit le questionnaire ou le tour dans lequel elles apparaissent.

La perte d’anonymat entrainée par une proposition déjà notée via un autre questionnaire validé est assumée.

### 6.1.2 Retrait et réactivation d’un candidat

Le candidat et chacune de ses propositions ont un état d’activation indépendant. Une proposition ne peut participer à une évaluation que si elle est elle-même active et si son candidat est actif.

Le retrait désactive uniquement le candidat. Toutes ses propositions deviennent inactives par héritage. Le site conserve les propositions, les notes et leurs verrouillages. Il les exclut des questionnaires, du tableau de bord, des profils partagés, des résultats et des comparaisons. Les compteurs et les statuts sont recalculés selon le § 5.1.3. Un questionnaire validé reste « Terminé » s’il conserve au moins une proposition active.

La réactivation du candidat rend de nouveau disponibles les propositions restées individuellement actives, avec leurs notes et leurs verrouillages encore présents. Les propositions retirées individuellement restent désactivées.

### 6.1.3 Modification des propositions

**Administration du catalogue**

L’administrateur utilise des commandes Artisan pour retirer ou réactiver un candidat, ajouter, corriger, modifier, désactiver ou réactiver une proposition. Il choisit explicitement entre correction et modification de fond. Chaque opération est atomique. Avant toute suppression définitive de notes, la commande présente la proposition, le changement prévu, le nombre de notes à supprimer et le nombre de questionnaires concernés. Elle demande confirmation, sauf si l’administrateur a fourni une option explicite pour automatiser cette confirmation. Un refus laisse les données intactes.

**Modification de fond**

Le nouveau texte remplace définitivement l’ancien. Le site supprime toutes les notes de cette proposition pour tous les profils, y compris les notes provisoires et verrouillées, même si la proposition ou son candidat est inactif. Il ne conserve ni version antérieure du texte ni archive des notes supprimées. Les autres propositions, leurs notes et leurs verrouillages restent intacts.

À la prochaine évaluation, la nouvelle formulation apparaît sans note présélectionnée. Le candidat, son parti et la source restent masqués pendant l’évaluation. L’utilisateur attribue une nouvelle note puis valide le questionnaire. Cette validation verrouille la note dans tous les questionnaires concernés. Ceux qui remplissent alors les conditions du § 5.1.3 retrouvent automatiquement le statut « Terminé ».

**Correction orthographique**

Une correction orthographique ou typographique conserve toutes les notes, leurs verrouillages et les statuts. Il en va de même pour une correction des métadonnées, par exemple de l’URL source, lorsque le sens et l’attribution de la proposition restent inchangés.

**Ajout**

La proposition rejoint son questionnaire thématique. L’administrateur reste seul responsable de la composition des questionnaires transversaux (§ 5.2). La nouvelle proposition active entre dans les compteurs des questionnaires qui la contiennent et doit être notée avant validation.

**Désactivation et réactivation**

Supprimer une proposition signifie la désactiver. La proposition, ses notes et leurs verrouillages restent en base. Les mêmes exclusions qu’au § 6.1.2 s’appliquent. Les questionnaires sont recalculés sur les propositions actives restantes. La réactivation rétablit les notes et les verrouillages conservés dès que le candidat est actif. Elle ne restaure jamais une note supprimée après une modification de fond.

**Questionnaire ouvert pendant un changement du catalogue**

À chaque enregistrement et à chaque validation, le serveur vérifie que les réponses portent toujours sur le contenu présenté à l’utilisateur. Il enregistre les autres réponses valides et refuse toute note envoyée pour une ancienne formulation. Il refuse aussi la validation tant qu’une proposition active doit être notée. Une simple correction orthographique ne déclenche pas ce refus.

Si une proposition a changé de fond, le site actualise le questionnaire, affiche le nouveau texte sans note présélectionnée et positionne l’utilisateur sur la première proposition à noter. Il affiche le message suivant.

> Une ou plusieurs propositions ont été modifiées depuis l’ouverture de ce questionnaire. Veuillez les évaluer avant de valider vos réponses.

### 6.1.4 Validation des questionnaires

La validation d’un questionnaire peut être manuelle ou automatique.

Validation manuelle :

Après les contrôles du § 6.1.3, la validation porte uniquement sur les propositions actives d’un questionnaire dans le périmètre. Deux situations sont possibles :

- Si toutes les propositions ont été notées, un message de félicitations confirme la validation et propose un bouton permettant d’accéder aux résultats.
- Si certaines propositions n’ont pas été notées, un message d’erreur apparaît et les propositions concernées sont signalées par un point d’exclamation.

La validation définitive verrouille toutes les réponses aux propositions actives du questionnaire, y compris lorsqu’elles apparaissent dans d’autres questionnaires.

Validation automatique :

Un questionnaire ayant au moins une proposition active est automatiquement validé lorsque toutes ses propositions actives ont déjà une note verrouillée.

Cette règle s’applique aux questionnaires par thème et aux questionnaires transversaux, au premier comme au second tour.

Le simple fait d’avoir noté toutes les propositions ne suffit donc pas à déclencher une validation automatique : toutes les réponses doivent également être verrouillées.

### 6.1.5 Accès aux résultats

Le serveur recalcule les droits d’accès et les résultats à chaque consultation. Seul un questionnaire « Terminé » donne accès à ses résultats. Pour un grand thème, au moins un questionnaire doit être dans le périmètre et chacun doit avoir le statut « Terminé ». Pour une comparaison, ces conditions doivent être remplies par les deux profils, sous réserve des autorisations du § 8.1.

Si une note requise manque après un changement du catalogue, les résultats et les comparaisons du questionnaire et du grand thème concernés sont suspendus jusqu’à validation manuelle ou automatique. Les questionnaires hors périmètre ne bloquent pas le grand thème.

Les résultats globaux restent accessibles sur les propositions actives dont la note est verrouillée. Les comparaisons globales sont recalculées sur les seules propositions actives dont les deux profils ont verrouillé la note, selon le § 8.4. Les notes supprimées ou inactives ne figurent ni dans les calculs ni sur le tableau de bord, y compris en lecture seule.

### 6.1.6 Sauvegarde des réponses

L’utilisateur peut sauvegarder manuellement ses réponses à tout moment. Un message discret apparaît en bas à gauche de l’écran pour confirmer la réussite de la sauvegarde ou signaler son échec.

Une sauvegarde automatique est également prévue, avec une fréquence indicative d’une minute, à confirmer lors de l’implémentation. En cas d’échec, trois nouvelles tentatives sont effectuées avant d’attendre le prochain cycle de sauvegarde.

Une sauvegarde est également tentée lorsque l’utilisateur quitte le questionnaire, dans la mesure où les possibilités techniques le permettent. Si des réponses n’ont pas pu être sauvegardées avant la fermeture de la page, elles peuvent être perdues.

## 6.2. Questionnaires par thème

Chaque questionnaire par thème regroupe l’intégralité des propositions recensées des candidats portant sur un thème précis, comme l’agriculture, la santé ou la fiscalité.

Chaque proposition est associée à un seul candidat. Une même mesure peut donc apparaître plusieurs fois dans un questionnaire si elle est défendue par plusieurs candidats.

Les questionnaires sont organisés par thèmes généraux, chacun regroupant plusieurs thèmes. Chaque thème correspond à un questionnaire distinct.

## 6.3. Questionnaires transversaux

Les questionnaires transversaux permettent aux utilisateurs d’obtenir rapidement des résultats en évaluant un échantillon de propositions issues de différents thèmes généraux.

Le site proposera une dizaine de questionnaires transversaux constitués manuellement, afin de présenter des échantillons représentatifs des propositions recensées. Contrairement aux questionnaires par thème, ils n’ont pas vocation à couvrir l’intégralité des propositions de la base de données.

Chaque questionnaire transversal contient le même ensemble de propositions pour tous les utilisateurs, afin de permettre la comparaison de leurs réponses.

Le nombre de propositions par questionnaire n’est pas encore définitivement fixé. Il sera déterminé une fois la base de données constituée, en tenant compte notamment du nombre de propositions disponibles pour chaque candidat.

Les questionnaires transversaux du second tour seront reconstruits pour tenir compte des deux candidats finalistes, plutôt que simplement filtrés à partir des questionnaires du premier tour. La méthode exacte de constitution des échantillons reste à définir.

# 7. Pages de résultats

## 7.1 Les différents types de résultat

Pour chaque candidat, la page présente ensemble le score d’affinité et la répartition des réponses. Ces deux indicateurs permettent de distinguer, par exemple, un score nul dû à des réponses toutes neutres d’un score nul dû à des notes positives et négatives qui se compensent.

Les candidats apparaissent dans un ordre alphabétique fixe, indépendamment de leur score. Le podium suit les règles de classement de la section 7.1.3.

Si un candidat affiché ne compte aucune proposition évaluée dans le périmètre considéré, la mention « Aucune proposition évaluée » remplace le score et le diagramme.

### 7.1.1 Le score d’affinité avec un candidat

Le score d’affinité avec un candidat est la moyenne des notes attribuées à ses propositions dans le périmètre considéré.

Pour un candidat donné, le score d’affinité est calculé selon la formule suivante :

Score d’affinité = Somme des notes attribuées aux propositions du candidat / Nombre de propositions du candidat dans le périmètre considéré.

Sous le libellé « Affinité · −3 à +3 », le score s’affiche en chiffres au centre d’un cercle, avec une décimale au maximum et un signe sauf pour zéro. Le nombre de propositions évaluées figure sous le score.

### 7.1.2 La répartition des réponses

Un diagramme circulaire en anneau représente la part des propositions évaluées du candidat dans chacune des trois catégories suivantes.

- « Accord » regroupe les notes +1, +2 et +3.
- « Neutre » correspond à la note 0.
- « Désaccord » regroupe les notes −1, −2 et −3.

La légende sous l’anneau indique pour chaque catégorie son libellé, son pourcentage avec une décimale au maximum et le nombre de propositions entre parenthèses. Ces informations restent visibles sans survol, y compris pour les catégories à 0 %.

### 7.1.3 Le podium

Il présente les deux candidats avec lesquels l’utilisateur possède les niveaux d’affinité les plus élevés. Le classement est établi successivement selon trois critères :

1. Le score d’affinité, du plus élevé au plus faible.
2. En cas d’égalité, le nombre de propositions évaluées favorablement, du plus élevé au plus faible.
3. Si l’égalité persiste, le nombre total de propositions du candidat dans le périmètre considéré, du plus élevé au plus faible.

Lorsqu’un seul candidat dispose de propositions dans le périmètre considéré, la deuxième place du podium reste vide.

### 7.1.4 Prise en compte des candidats actifs

Les scores d’affinité, les répartitions des réponses et les classements sont calculés dynamiquement, à chaque consultation, à partir des propositions actives appartenant au périmètre considéré.

Lorsqu’un candidat devient inactif, il disparaît des résultats par candidat et des podiums. Les résultats sont automatiquement recalculés sans ses propositions, sans que les questionnaires précédemment validés perdent leur statut.

Un candidat actif ne disposant d’aucune proposition dans le périmètre considéré reste distinct d’un candidat inactif : le premier peut apparaître sans score, tandis que le second n’est plus affiché.

## 7.2 Résultat d’un questionnaire

Les résultats d’un questionnaire sont accessibles uniquement lorsqu’il a le statut « Terminé » (§ 5.1.3). La validation donne donc accès aux résultats qui révèleront l’identité du candidat à l’origine de chaque proposition et permet de comparer ses résultats avec ceux d’un autre utilisateur ayant validé le même questionnaire.

La page de résultats présente trois éléments :

- Le score d’affinité avec chaque candidat (section 7.1.1).
- La répartition des réponses pour chaque candidat (section 7.1.2).
- Le détail des réponses, présentant chaque proposition accompagnée du nom du candidat correspondant et d’une échelle horizontale allant de -3 à +3, sur laquelle un curseur indique la note attribuée par l’utilisateur.

Si un candidat ne possède aucune proposition dans le questionnaire, aucun score d’affinité ne lui est attribué. Son absence de propositions doit être clairement distinguée d'une évaluation neutre.

## 7.3 Résultat d’un thème général

Les résultats d’un thème général sont accessibles lorsque ses questionnaires dans le périmètre sont tous validés et qu’il en reste au moins un (§ 6.1.5). La comparaison avec un autre profil devient également disponible, à condition que celui-ci ait validé les mêmes questionnaires.

Les résultats sont calculés à partir de l’ensemble des propositions actives des questionnaires du thème général. Le score d’affinité de chaque candidat correspond à la moyenne des notes attribuées à ses propositions, et non à la moyenne des scores obtenus dans les différents questionnaires.

La page présente trois éléments :

- Le score d’affinité avec chaque candidat (section 7.1.1).
- La répartition des réponses pour chaque candidat (section 7.1.2).
- Un podium pour chaque questionnaire du thème général ayant au moins une proposition active, mettant en évidence les deux candidats avec lesquels l’utilisateur présente les niveaux d’affinité les plus élevés dans le questionnaire concerné.

## 7.4 Résultats globaux

Depuis son tableau de bord, l’utilisateur peut à tout moment consulter ses résultats globaux. Le calcul porte sur les propositions actives dont la note est verrouillée et suit les mêmes règles d’agrégation que pour un thème général.

La page présente trois éléments :

- Le score d’affinité avec chaque candidat (section 7.1.1).
- La répartition des réponses pour chaque candidat (section 7.1.2).
- Un podium pour chaque thème général, mettant en évidence les deux candidats avec lesquels l’utilisateur présente les niveaux d’affinité les plus élevés dans le thème général concerné.

Les résultats s’accompagnent d’un niveau de fiabilité. Ce niveau de fiabilité est calculé en fonction de la représentativité des propositions notées par l’utilisateur.

# 8 Le comparateur

## 8.1 Les différentes métriques de comparaison

Les pages de comparaison permettent de confronter les réponses de deux utilisateurs afin de mesurer leurs convergences et leurs divergences politiques. Pour lancer une comparaison, l’utilisateur doit renseigner le login d’un second profil.

Pour comparer un questionnaire ou un grand thème, les deux profils doivent remplir les conditions de validation du § 6.1.5. La comparaison globale porte sur les propositions actives dont les deux profils ont verrouillé la note, sans exiger la validation de tous les questionnaires (§ 8.4).

Le profil de départ est celui du propriétaire connecté ou celui ouvert en lecture seule avec un jeton valide. La personne qui lance la comparaison renseigne le login actuel du profil recherché. Seul le profil recherché doit avoir activé l’autorisation de comparaison. Si le login est inconnu, y compris s’il s’agit d’un ancien login, le site affiche « Utilisateur inconnu ». Si le profil recherché a désactivé les comparaisons, le site affiche « Ce profil n’autorise pas les comparaisons ».

À chaque consultation, le serveur vérifie l’accès au profil de départ, l’autorisation du profil recherché et les conditions du périmètre sélectionné. Les calculs, les graphiques et les notes individuelles affichées se limitent aux propositions actives dont les réponses sont verrouillées pour les deux profils comparés.

La comparaison repose sur quatre indicateurs complémentaires.

### 8.1.1 Le score d’affinité entre les deux profils

Il mesure leur degré de proximité en calculant la distance moyenne entre les notes attribuées aux mêmes propositions, puis en convertissant cette distance en pourcentage.

Pour chaque proposition, la distance correspond à la valeur absolue de la différence entre les notes des deux utilisateurs. Cette distance est comprise entre 0 et 6.

Le score d’affinité est calculé selon la formule suivante :

Score d’affinité (%) = 100 × (1 − Somme des distances / (6 × Nombre de propositions comparées))

Un score de 100 % signifie que les deux utilisateurs ont attribué exactement les mêmes notes à toutes les propositions. Un score de 0 % signifie qu’ils ont systématiquement attribué des notes opposées aux extrêmes de l’échelle (-3 et +3).

### 8.1.2 Le taux de concordance

Il correspond au pourcentage de propositions pour lesquelles les deux utilisateurs expriment une opinion de même sens : deux notes positives, deux notes négatives ou deux notes neutres.

Taux de concordance (%) = 100 × Nombre de propositions concordantes / Nombre total de propositions comparées

### 8.1.3 Le taux d’opposition

Il correspond au pourcentage de propositions pour lesquelles les deux utilisateurs expriment des opinions de sens opposés : l’un attribue une note positive et l’autre une note négative.

Taux d’opposition (%) = 100 × Nombre de propositions opposées / Nombre total de propositions comparées

### 8.1.4 Le taux de neutralité divergente

Il correspond au pourcentage de propositions pour lesquelles un utilisateur attribue une note neutre (0) tandis que l’autre attribue une note positive ou négative.

Taux de neutralité divergente (%) = 100 × Nombre de propositions présentant une neutralité divergente / Nombre total de propositions comparées

Pour ces trois derniers indicateurs, seule la catégorie de la réponse est prise en compte, indépendamment de son intensité. Ainsi, une opposition entre +1 et -1 est comptabilisée de la même manière qu’une opposition entre +3 et -3. De même, les situations 0/+1 et 0/+3 sont toutes deux considérées comme des cas de neutralité divergente.

Les trois taux sont complémentaires et leur somme est égale à 100 %.

### 8.1.5 Les plus forts accords et désaccords

Pour chaque proposition, la distance entre les réponses des deux utilisateurs est calculée en prenant la valeur absolue de la différence entre leurs notes :

Distance = \|Note du profil A − Note du profil B\|

Cette distance est comprise entre 0 et 6.

Un encart présente les propositions sur lesquelles les deux utilisateurs ont les plus forts accords et désaccords :

- Plus forts accords : les propositions présentant les distances les plus faibles.
- Plus forts désaccords : les propositions présentant les distances les plus élevées.

Lorsque plusieurs propositions présentent la même distance minimale ou maximale, on en affiche seulement 3 de chaque.

### 8.1.6 Les résultats par candidat des deux profils

Pour chaque candidat, la page présente le score d’affinité et la répartition des réponses de chacun des deux profils selon les sections 7.1.1 et 7.1.2. Sur ordinateur comme sur mobile, les résultats du profil A apparaissent au-dessus de ceux du profil B.

### 8.1.7 Prise en compte des propositions actives

Toutes les comparaisons sont calculées dynamiquement à partir des propositions actives appartenant au périmètre considéré.

Lorsqu’un candidat est retiré, ses propositions sont exclues des calculs des scores d’affinité, des taux de concordance, d’opposition et de neutralité divergente, ainsi que de la recherche des plus forts accords et désaccords.

Les comparaisons précédemment accessibles restent disponibles dès lors que les questionnaires concernés conservent leur statut validé. Leurs résultats sont recalculés à chaque consultation.

Une comparaison reste accessible tant que la personne a accès au profil de départ, que le profil recherché autorise les comparaisons et que les deux profils remplissent les conditions du périmètre sélectionné. À chaque demande de comparaison, le serveur vérifie que le visiteur a toujours accès au profil de départ et que le profil recherché autorise la comparaison. Si ces conditions sont remplies, il calcule les résultats à partir des réponses disponibles à cet instant.

## 8.2 Comparaison pour un questionnaire donnée

La comparaison d’un questionnaire devient accessible lorsque les deux profils ont définitivement validé celui-ci.

La page reprend les indicateurs de comparaison et les résultats par candidat décrits à la section 8.1, auxquels s’ajoute le détail des réponses aux différentes propositions du questionnaire.

Pour chaque proposition, une échelle horizontale allant de -3 à +3 affiche deux curseurs représentant les notes attribuées par les utilisateurs. Chaque curseur est identifié par une couleur distincte : bleu pour le profil A et violet pour le profil B.

Les deux profils sont également identifiés par leur login afin de permettre à l’utilisateur de distinguer facilement leurs réponses.

## 8.3 Comparaison des résultats d’un thème général

La comparaison d’un grand thème exige au moins un questionnaire dans le périmètre et la validation de chacun de ces questionnaires par les deux profils (§ 6.1.5).

Les indicateurs de comparaison sont calculés à partir de toutes les propositions actives des questionnaires du thème général, selon les mêmes méthodes que pour la comparaison d’un questionnaire isolé.

La page présente les éléments suivants :

- Les indicateurs de comparaison : le score d’affinité entre les deux profils, le taux de concordance, le taux d’opposition et le taux de neutralité divergente.
- Les résultats par candidat des deux profils (section 8.1.6).
- Un podium pour chaque profil, présentant les deux candidats avec lesquels il possède le plus d’affinité sur l’ensemble du thème général.

Contrairement à la comparaison d’un questionnaire isolé, cette page ne présente pas le détail des réponses proposition par proposition.

## 8.4 Comparaison des résultats globaux

Les indicateurs de comparaison sont calculés à partir de l’ensemble des propositions actives de la base de données, selon les mêmes méthodes que pour les autres niveaux de comparaison. Ne sont prises en compte que les propositions qui dont la réponse est verrouillée par les 2 profils. Si les deux utilisateurs ont un nombre insuffisant de proposition communes alors la comparaison sera refusée. Les notes sont issues des propositions des questionnaires validés par les utilisateurs.

La page présente les éléments suivants :

- Les indicateurs de comparaison : le score d’affinité entre les deux profils, le taux de concordance, le taux d’opposition et le taux de neutralité divergente.
- Les résultats par candidat des deux profils (section 8.1.6).

Comme pour la page de résultat, on fournit un score de fiabilité basé sur la représentativité de l’échantillon des propositions notées par les 2 utilisateurs.

# 9.Pages d’informations

## 9.1 Page d’Accueil

La page d’accueil doit permettre aux visiteurs de comprendre rapidement le concept du site et de découvrir ses principales fonctionnalités, en mettant particulièrement en avant le moteur de comparaison.

Elle présente le principe d’anonymisation des propositions politiques, leur évaluation par les utilisateurs, puis la révélation de l’identité des candidats et la consultation des résultats.

Une place centrale doit être accordée au moteur de comparaison, qui permet de confronter les réponses de deux utilisateurs afin de mesurer leurs convergences et leurs divergences politiques, aussi bien sur un questionnaire précis que sur un thème général ou sur l’ensemble des propositions.

La page permet également d’accéder directement aux questionnaires, de créer un profil ou de charger un profil existant.

Texte de présentation principal :

« Évaluez les propositions des candidats à l’élection présidentielle de 2027 sans connaître leur identité, découvrez vos affinités politiques et comparez vos réponses avec celles de vos proches grâce à notre comparateur. »

## 9.2 FAQ

La FAQ doit répondre aux principales interrogations des utilisateurs concernant le fonctionnement du site, l’évaluation des propositions et l’interprétation des résultats.

Elle doit notamment expliquer :

- Pourquoi l’identité des candidats est masquée pendant les questionnaires.
- Comment fonctionne l’échelle de notation de -3 à +3.
- Comment sont calculés et interprétés les scores d’affinité avec les candidats.
- Comment fonctionne le moteur de comparaison entre deux profils.
- Pourquoi certains candidats disposent de peu de propositions, voire d’aucune, dans certains questionnaires.
- Pourquoi la validation d’un questionnaire est définitive.
- Pourquoi un questionnaire validé peut repasser « En cours » ou « À faire » après un changement du catalogue.
- Quelles sont les conséquences de la perte du login ou du mot de passe, en l’absence de procédure de récupération de compte.

## 9.3 Page « À propos »

La page « À propos » présente les objectifs du projet, sa méthodologie et les principes qui encadrent son fonctionnement.

Elle détaille également les méthodes de calcul des scores d’affinité et des indicateurs utilisés par le moteur de comparaison.

Une attention particulière est accordée aux limites méthodologiques.

Enfin, la page présente d’autres projets proposant des fonctionnalités similaires ou poursuivant des objectifs comparables.

## 9.4 Page « Contact »

La page « Contact » présente brièvement l’équipe à l’origine du projet et met à disposition un formulaire permettant aux utilisateurs de la contacter.

Ce formulaire permet notamment de signaler une erreur dans les propositions ou dans le fonctionnement du site, de poser une question ou de transmettre une remarque.

## 9.5 Page « Candidats »

La page « Candidats » présente l’ensemble des candidats à l’élection présidentielle française de 2027.

Pour chaque candidat, elle affiche les informations suivantes :

- Son nom et son prénom.
- Sa date de naissance.
- Son parti politique.
- Le nombre de propositions recensées pour chaque thème général.

La page présente uniquement les candidats actifs. Lorsqu’un candidat est retiré, il disparaît de cette page, mais ses informations et ses propositions restent conservées dans la base de données.

# 10 Gestion du premier et du second tour

## 10.1 Principe général

Le site propose deux modes de fonctionnement correspondant aux deux tours de l’élection présidentielle française de 2027 : « Premier tour » et « Second tour ».

Le passage d’un mode à l’autre s’effectue à l’aide d’un bouton situé dans l’en-tête du site. Ce bouton reste désactivé tant que les résultats officiels du premier tour ne sont pas connus et que les deux candidats finalistes n’ont pas été identifiés.

L’activation du mode « Second tour » est effectuée manuellement par l’administrateur du site.

Une fois ce mode activé, le second tour devient le mode affiché par défaut. Le premier tour reste accessible et conserve ses fonctionnalités : les utilisateurs peuvent consulter leurs réponses et leurs résultats et terminer les questionnaires qu’ils n’ont pas fait ou terminés.

Chaque changement de mode redirige automatiquement l’utilisateur vers la page d’accueil du tour sélectionné.

## 10.2 Comportement du second tour

Au second tour, les questionnaires, les résultats et les comparaisons sont automatiquement adaptés pour ne prendre en compte que les propositions des deux candidats finalistes.

Les réponses aux propositions des deux candidats finalistes sont communes aux deux tours. Toute réponse donnée au premier tour est automatiquement reportée au second tour, et inversement. Cette synchronisation reste active après l’activation du second tour : l’utilisateur peut donc continuer à compléter ses questionnaires dans l’un ou l’autre mode sans avoir à évaluer plusieurs fois une même proposition.

Lorsqu’un questionnaire a été définitivement validé au premier tour, toutes les réponses qu’il contient sont verrouillées. Si la version du second tour contient au moins une proposition active et que toutes ses notes sont ainsi verrouillées, elle est automatiquement validée, sans intervention de l’utilisateur.

La même règle de validation automatique s’applique au premier tour (§ 5.1.3).

## 10.3 Ancien utilisateur

### 10.3.1 Si un questionnaire a été validé au premier tour (Validé)

Pour les questionnaires transversaux :

Concernant les questionnaires transversaux, ils ne seront pas validés systématiquement puisqu’ils seront reconstruits pour le second tour. Ce sera du cas par cas en fonction des réponses que l’utilisateur aura donnée au premier tour.

Pour les questionnaires pas thème :

Lorsqu’un utilisateur a définitivement validé un questionnaire par thème au premier tour, toutes les réponses aux propositions qu’il contient sont verrouillées. Le questionnaire correspondant au second tour est donc automatiquement considéré comme validé, dès lors qu’il contient au moins une proposition de l’un des deux finalistes.

Les propositions des candidats éliminés sont retirées de la version du second tour, tandis que les réponses concernant les deux finalistes sont conservées.

Aucune nouvelle validation n’est nécessaire et l’utilisateur peut directement accéder aux résultats du questionnaire, recalculés à partir des seules propositions des deux finalistes.

Si le questionnaire ne contient aucune proposition des finalistes, il est considéré comme hors périmètre du second tour, conformément aux règles définies dans la section 10.5.

### 10.3.2 Questionnaire en cours au premier tour

Les réponses aux propositions actives des finalistes sont conservées. Le statut de chaque questionnaire est recalculé dans le périmètre du tour sélectionné selon le § 5.1.3. Un questionnaire peut être « En cours » au premier tour et « Terminé » au second si seules des propositions de candidats éliminés restent à noter.

L’ajout ou la modification de fond d’une proposition d’un finaliste affecte les questionnaires qui la contiennent dans les deux tours. Les autres notes verrouillées restent inchangées. Si le changement concerne uniquement un candidat éliminé, il n’affecte pas le second tour.

### 10.3.3 Questionnaire à faire au premier tour

L’utilisateur peut commencer directement au second tour. Il évalue les propositions actives des finalistes et valide le questionnaire selon les règles habituelles. Si aucune proposition active ne relève du second tour, le questionnaire est hors périmètre (§ 10.5).

### 10.3.4 Validation des questionnaires entre les deux tours

Les réponses aux propositions des deux candidats finalistes sont communes aux deux tours. Lorsqu’une proposition est évaluée dans un mode, sa note est automatiquement reportée dans l’autre.

La validation définitive d’un questionnaire verrouille toutes les réponses aux propositions actives qu’il contient, quel que soit le tour dans lequel elles apparaissent. Ces réponses ne peuvent donc plus être modifiées dans l’autre mode, même si le questionnaire correspondant n’a pas encore été validé.

Questionnaires par thème

Lorsqu’un questionnaire par thème est définitivement validé au premier tour, sa version du second tour est automatiquement validée, dès lors qu’elle contient au moins une proposition de l’un des deux finalistes.

En revanche, la validation d’un questionnaire au second tour n’entraîne pas nécessairement celle de sa version du premier tour, puisque des propositions des candidats éliminés peuvent encore nécessiter une évaluation.

Questionnaires transversaux

Les questionnaires transversaux du second tour sont reconstruits à partir des propositions des deux finalistes. Ils disposent donc de leur propre statut de validation, indépendamment des questionnaires transversaux du premier tour.

Les réponses déjà enregistrées sont automatiquement récupérées. La validation automatique suit les conditions du § 5.1.3.

Règle générale de validation automatique

Pour chaque tour, le statut est calculé selon le § 5.1.3. La validation automatique exige au moins une proposition active dans le périmètre et une note verrouillée pour chacune de ces propositions.

## 10.4 Nouvel utilisateur au second tour

Après l’activation du second tour, celui-ci devient le mode affiché par défaut pour tous les utilisateurs, qu’ils disposent déjà d’un profil ou qu’ils viennent d’en créer un.

Un nouvel utilisateur accède donc initialement aux questionnaires du second tour, qui contiennent uniquement les propositions des deux candidats finalistes. Il peut les remplir et les valider selon les règles habituelles.

Il conserve néanmoins la possibilité de passer au mode « Premier tour » pour évaluer les propositions de l’ensemble des candidats et accéder aux résultats et aux comparaisons correspondants.

Les réponses aux propositions communes aux deux tours sont automatiquement synchronisées. Leur verrouillage et la validation automatique des questionnaires suivent les règles définies dans les sections précédentes.

## 10.5 Cas particuliers des questionnaires

Le fonctionnement des questionnaires au second tour dépend du nombre de candidats finalistes disposant de propositions dans le thème concerné. Trois situations sont possibles :

Les deux finalistes disposent de propositions

Le questionnaire fonctionne normalement. L’utilisateur peut évaluer les propositions des deux candidats et accéder aux résultats après validation définitive.

Un seul finaliste dispose de propositions

Le questionnaire reste accessible et peut être validé normalement. Les résultats affichent les deux finalistes, mais aucun score d’affinité n’est calculé pour le candidat ne disposant d’aucune proposition.

Aucun des deux finalistes ne dispose de propositions

Le questionnaire reste visible dans la liste, mais il est désactivé et ne peut pas être rempli. Il est exclu du calcul de la progression.

Un message explicatif apparaît sous son intitulé : « Aucun des candidats présents au second tour ne possède de proposition dans ce questionnaire. »

Cette règle s’applique également aux questionnaires validés au premier tour qui ne contiennent plus aucune proposition au second tour. Ils sont considérés comme hors périmètre et non comme des questionnaires validés.

Cas particulier des questionnaires transversaux

Au second tour, les questionnaires transversaux sont reconstruits à partir des propositions des deux candidats finalistes, plutôt que simplement filtrés à partir des questionnaires du premier tour.

Cette reconstruction permet d’éviter que certains questionnaires ne comportent que très peu de propositions, voire aucune, ou qu’ils soient excessivement déséquilibrés en faveur de l’un des deux candidats.

Les nouveaux échantillons sont identiques pour tous les utilisateurs afin de permettre la comparaison de leurs résultats.

Les réponses déjà attribuées aux propositions présentes dans ces nouveaux questionnaires sont automatiquement récupérées, conformément au principe de synchronisation des réponses.

La méthode exacte de constitution des échantillons sera définie une fois la base de données remplie, en fonction du nombre et de la répartition des propositions disponibles pour les deux finalistes.

## 10.6 Résultats au second tour

Au second tour, les résultats sont recalculés en prenant uniquement en compte les propositions des deux candidats finalistes. Les propositions des candidats éliminés sont exclues des calculs, mais les réponses correspondantes restent conservées et consultables dans les résultats du premier tour.

Résultats d’un questionnaire

Les scores d’affinité et les répartitions des réponses sont recalculés à partir des seules propositions des deux finalistes, selon les mêmes méthodes qu’au premier tour (sections 7.1.1 et 7.1.2).

Résultats d’un thème général

Les résultats d’un thème général sont calculés à partir des questionnaires qui contiennent au moins une proposition de l’un des deux finalistes. Les questionnaires devenus vides au second tour sont exclus des calculs.

Résultats globaux

Dans les deux cas, les candidats éliminés n’apparaissent plus dans les résultats par candidat ni dans les classements du second tour. Voir paragraphe 7.4 pour plus de détails.

Validation et progression au second tour

Pour accéder aux résultats d’un thème général, l’utilisateur doit avoir définitivement validé tous les questionnaires de ce thème contenant au moins une proposition de l’un des deux finalistes.

Dans les deux cas, les questionnaires ne contenant aucune proposition des finalistes sont considérés comme hors périmètre. Ils ne sont pris en compte ni dans le calcul de la progression ni dans les conditions de validation.

## 10.7 Comparaisons au second tour

Au second tour, les comparaisons entre deux profils sont possibles dès lors que les deux utilisateurs ont définitivement validé les questionnaires correspondant au périmètre de comparaison sélectionné.

Les réponses peuvent avoir été données au premier ou au second tour : elles sont conservées et réutilisées sans distinction.

Les indicateurs de comparaison et les résultats par candidat sont recalculés uniquement à partir des propositions des deux candidats finalistes, selon les mêmes méthodes qu’au premier tour (section 8.1). Les réponses concernant les candidats éliminés ne sont pas prises en compte.

## 10.8 Retour au premier tour

Après l’activation du second tour, le mode « Premier tour » reste entièrement accessible depuis l’en-tête du site. Les utilisateurs conservent la possibilité de commencer, compléter et valider les questionnaires du premier tour, ainsi que de consulter leurs résultats et d’effectuer des comparaisons.

Les réponses aux propositions des deux finalistes sont automatiquement synchronisées entre les deux tours. Une réponse donnée dans un mode apparaît donc également dans l’autre.

La validation définitive d’un questionnaire verrouille toutes les réponses aux propositions actives qu’il contient, dans les deux modes. Ainsi, lorsqu’un questionnaire est validé au second tour, les réponses correspondantes ne peuvent plus être modifiées au premier tour, même si le questionnaire de ce dernier n’a pas encore été validé.

Les questionnaires des deux tours conservent néanmoins leurs propres conditions de validation, puisqu’ils ne contiennent pas nécessairement les mêmes propositions.

## 10.9 Navigation entre les tours

Un bouton situé dans l’en-tête du site permet de passer du mode « Premier tour » au mode « Second tour », et inversement. Ce bouton devient actif uniquement après l’annonce des résultats officiels du premier tour et l’activation du second tour par l’administrateur.

Une fois le second tour activé, celui-ci devient le mode affiché par défaut pour tous les utilisateurs.

Chaque changement de mode redirige automatiquement l’utilisateur vers la page d’accueil du tour sélectionné, sans conserver la page précédemment consultée ni la position de défilement.

La couleur de l’en-tête est différente pour chaque mode afin que l’utilisateur puisse identifier facilement le tour de l’élection présidentielle dans lequel il se trouve.

# 11. Accessibilité

## 11.1 Adaptation aux différents formats d’écran

Le site doit être conçu selon une approche mobile-first, afin de garantir une utilisation optimale sur smartphone, tablette et ordinateur.

L’interface doit s’adapter automatiquement à la taille de l’écran. Le menu de navigation, affiché horizontalement sur ordinateur, est remplacé par un menu burger sur mobile.

Les informations relatives aux deux profils comparés doivent toujours être présentées verticalement, l’une au-dessus de l’autre, quelle que soit la taille de l’écran.

Une attention particulière doit être portée à la lisibilité des graphiques. Ceux-ci doivent rester compréhensibles sur mobile, sans nécessiter de zoom ni de défilement horizontal. Les libellés doivent rester lisibles et aucune information essentielle ne doit être accessible uniquement au survol de la souris.

De manière générale, les tableaux trop larges doivent être évités au profit de présentations verticales adaptées aux petits écrans.

## 11.2 Gestion de l’affichage des questionnaires

Outre le scroll habituel, le questionnaire possède des flèches vers le haut et vers le bas qui permettront une navigation rapide. Lorsque l’utilisateur clique sur ces flèches le questionnaire descend ou remonte vers la question sans note la plus proche.

Pour la flèche vers le haut il est possible qu’aucune question n’ait pas été noté. Dans ce cas la flèche disparait. Il en est de même pour la flèche vers le bas.

## 11.3 Cas d’une tentative de validation d’un questionnaire qui a échouée

Si un utilisateur tente de valider un questionnaire alors qu’il n’a pas répondu à toutes les propositions, l’app fait apparaitre un message explicatif. Les proposition non notées sont atteignbles rapidement grâce aux flèches de navigation rapide

# 12 Contenu du site

Les questionnaires sont répartis en 10 thèmes généraux, eux-mêmes subdivisés en 33 thèmes. Chaque thème correspond à un questionnaire.

| Thèmes généraux | Thèmes |
| --- | --- |
| 1. Finances publiques | Économies & hausses de dépenses |
|  | Dette & déficit |
|  | Fiscalité |
|  | Secteur bancaire & finance |
| 2. Intérieur & Justice | Immigration |
|  | Justice & pénitentiaire |
|  | Lutte contre le narcotrafic |
|  | Sécurité intérieure |
|  | Outre-mer |
| 3. Social & Solidarité | Allocations & prestations sociales |
|  | Santé |
|  | Culture |
|  | Logement |
|  | Transports |
| 4. Travail & Retraites | Emploi & travail |
|  | Système de retraite |
|  | Industrie & relocalisation |
|  | Entreprises |
| 5. Environnement | Énergie |
|  | Écologie |
|  | Agriculture |
| 6. Europe & international | Affaires étrangères & diplomatie |
|  | Union Européenne |
| 7. Gouvernance & République | Démocratie, élections & pouvoir législatif |
|  | Égalité, laïcité & droits individuels |
|  | Numérique & IA |
|  | Recherche & science |
| 8. Réformes de l'État | Administrations & opérateurs |
|  | Fonction publique |
| 9. Éducation & Jeunesse | Services de la petite enfance |
|  | Éducation nationale |
|  | Enseignement supérieur |
| 10. Défense | Défense & armées |

# 13 Autres projets similaires :

Cette section recense différents projets proposant des outils de comparaison de programmes politiques, d'analyse des propositions électorales ou d'aide au positionnement politique.

Concept identique :

- <https://www.candidator.fr/>
- <https://programme-candidat.fr/>
- <https://comparateur.nosservicespublics.fr/>
- <https://monvote2027.fr/>
- <https://www.ifrap.org/comparateurs/presidentielles-2027>

Concept similaire :

- <https://kinoument.fr/>
- <https://dbhq.github.io/>

A l’étranger :

- <https://www.smartvote.ch/>
- <https://ici.radio-canada.ca/info/2026/elections-quebec/comparateur-programmes-plateformes-partis/>
